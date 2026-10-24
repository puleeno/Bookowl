<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental;

use PrestoWorld\Modules\BookRental\Contracts\BookRentalItemRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalPriceTierRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalServiceInterface;

final class BookRentalService implements BookRentalServiceInterface
{
    public function __construct(
        protected BookRentalPriceTierRepositoryInterface $priceTierRepo,
        protected BookRentalRepositoryInterface $rentalRepo,
        protected BookRentalItemRepositoryInterface $itemRepo,
    ) {
    }

    public function calculate(string $businessId, int $salePriceTotal, int $rentalDays): array
    {
        if ($rentalDays < 1) {
            $rentalDays = 1;
        }

        $tier = $this->priceTierRepo->findActiveByDays($businessId, $rentalDays);
        $dailyFee = $tier ? (int) $tier['daily_fee'] : 0;
        $depositPercent = $tier ? (int) $tier['deposit_percent'] : 100;

        $depositAmount = (int) round($salePriceTotal * $depositPercent / 100);
        $rentalFee = (int) round($dailyFee * $rentalDays);
        $refundAmount = $depositAmount - $rentalFee;
        if ($refundAmount < 0) {
            $refundAmount = 0;
        }

        return [
            'deposit_amount' => $depositAmount,
            'rental_fee' => $rentalFee,
            'refund_amount' => $refundAmount,
            'total_days' => $rentalDays,
            'price_tier' => $tier,
        ];
    }

    public function rent(string $businessId, array $data): array
    {
        $salePriceTotal = (int) ($data['sale_price_total'] ?? 0);
        $rentalDays = (int) ($data['rental_days'] ?? 1);

        $calc = $this->calculate($businessId, $salePriceTotal, $rentalDays);

        $now = time();
        $dueDate = (int) ($data['due_date'] ?? ($now + ($rentalDays * 86400)));

        $rentalData = [
            'code' => (string) ($data['code'] ?? ''),
            'customer_name' => (string) ($data['customer_name'] ?? ''),
            'customer_phone' => (string) ($data['customer_phone'] ?? ''),
            'customer_address' => (string) ($data['customer_address'] ?? ''),
            'rental_date' => (int) ($data['rental_date'] ?? $now),
            'due_date' => $dueDate,
            'total_days' => $calc['total_days'],
            'sale_price_total' => $salePriceTotal,
            'deposit_amount' => $calc['deposit_amount'],
            'rental_fee_total' => $calc['rental_fee'],
            'refund_amount' => $calc['refund_amount'],
            'status' => 'renting',
            'note' => (string) ($data['note'] ?? ''),
            'payload' => $data,
        ];

        $rentalResult = $this->rentalRepo->save($businessId, $rentalData);
        $rentalId = (int) $rentalResult['id'];

        $items = $data['items'] ?? [];
        foreach ($items as $item) {
            $itemCalc = $this->calculate($businessId, (int) ($item['sale_price'] ?? 0), $calc['total_days']);
            $this->itemRepo->save($businessId, [
                'rental_id' => $rentalId,
                'product_master_id' => (int) ($item['product_master_id'] ?? 0),
                'product_variant_id' => (int) ($item['product_variant_id'] ?? 0),
                'product_variant_option_id' => (int) ($item['product_variant_option_id'] ?? 0),
                'product_code' => (string) ($item['product_code'] ?? ''),
                'product_name' => (string) ($item['product_name'] ?? ''),
                'isbn' => (string) ($item['isbn'] ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'sale_price' => (int) ($item['sale_price'] ?? 0),
                'daily_fee' => $itemCalc['rental_fee'] > 0 ? (int) ($itemCalc['rental_fee'] / max($calc['total_days'], 1)) : 0,
                'deposit_amount' => $itemCalc['deposit_amount'],
                'rental_fee' => $itemCalc['rental_fee'],
                'refund_amount' => $itemCalc['refund_amount'],
                'status' => 'renting',
                'damage_fee' => (int) ($item['damage_fee'] ?? 0),
            ]);
        }

        return [
            'id' => $rentalId,
            'code' => $rentalData['code'],
            'status' => 'renting',
            'deposit_amount' => $calc['deposit_amount'],
            'rental_fee' => $calc['rental_fee'],
            'refund_amount' => $calc['refund_amount'],
            'total_days' => $calc['total_days'],
        ];
    }

    public function returnRental(string $businessId, string $rentalExternalId, array $data): array
    {
        $rental = $this->rentalRepo->find($businessId, $rentalExternalId);
        if (!$rental) {
            throw new \InvalidArgumentException('Không tìm thấy phiếu thuê.');
        }

        if ($rental['status'] === 'returned') {
            throw new \InvalidArgumentException('Phiếu thuê này đã được thu về.');
        }

        $returnedDate = (int) ($data['returned_date'] ?? time());
        $rentalDate = (int) $rental['rental_date'];
        $totalDays = max(1, (int) ceil(($returnedDate - $rentalDate) / 86400));

        $salePriceTotal = (int) $rental['sale_price_total'];
        $calc = $this->calculate($businessId, $salePriceTotal, $totalDays);

        $damageFeeTotal = 0;
        $items = $data['items'] ?? [];
        foreach ($items as $item) {
            $itemDamageFee = (int) ($item['damage_fee'] ?? 0);
            $damageFeeTotal += $itemDamageFee;

            $this->itemRepo->save($businessId, [
                'id' => (int) ($item['id'] ?? 0),
                'rental_id' => (int) $rental['id'],
                'status' => (string) ($item['status'] ?? 'returned'),
                'damage_fee' => $itemDamageFee,
                'updated_at' => $returnedDate,
            ]);
        }

        $rentalFeeTotal = $calc['rental_fee'] + $damageFeeTotal;
        $refundAmount = $calc['deposit_amount'] - $rentalFeeTotal;
        if ($refundAmount < 0) {
            $refundAmount = 0;
        }

        $this->rentalRepo->returnBooks($businessId, $rentalExternalId, [
            'returned_date' => $returnedDate,
            'total_days' => $totalDays,
            'rental_fee_total' => $rentalFeeTotal,
            'refund_amount' => $refundAmount,
        ]);

        return [
            'id' => (int) $rental['id'],
            'code' => (string) $rental['code'],
            'status' => 'returned',
            'total_days' => $totalDays,
            'deposit_amount' => $calc['deposit_amount'],
            'rental_fee_total' => $rentalFeeTotal,
            'damage_fee_total' => $damageFeeTotal,
            'refund_amount' => $refundAmount,
        ];
    }
}
