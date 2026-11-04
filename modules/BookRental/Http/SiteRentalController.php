<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Http;

use PrestoWorld\Modules\BookPress\Controllers\Http\AbstractSiteController;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalItemRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalPriceTierRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalServiceInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

final class SiteRentalController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private BookRentalServiceInterface $service,
        private BookRentalRepositoryInterface $rentalRepo,
        private BookRentalItemRepositoryInterface $itemRepo,
        private BookRentalPriceTierRepositoryInterface $priceTierRepo,
    ) {
        parent::__construct($sites);
    }

    public function handle(Request $request, string $siteId, ?string $id = null): Response
    {
        if (($denied = $this->authorize($request, $siteId)) !== null) {
            return $denied;
        }

        $method = strtoupper($request->method());
        $path = rtrim($request->path(), '/');
        $base = rtrim((string) (function_exists('app') ? app()->config('bookpress.route_prefix', '/bookpress') : '/bookpress'), '/') . '/api/' . $siteId . '/rental';
        $tail = substr($path, strlen($base));
        $tail = $tail === false ? '' : trim($tail, '/');

        try {
            if ($tail === 'calculate') {
                return $method === 'POST' ? $this->calculate($request) : $this->error('Method not allowed', 405);
            }

            if ($tail === 'tiers') {
                return match ($method) {
                    'GET' => $this->listTiers($request),
                    'POST' => $this->saveTier($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if (str_starts_with($tail, 'tiers/')) {
                $tierId = basename($tail);
                return match ($method) {
                    'DELETE' => $this->deleteTier($tierId),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($tail === '') {
                return match ($method) {
                    'GET' => $this->listRentals($request),
                    'POST' => $this->rent($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($id !== null && $id !== '') {
                if ($tail === $id . '/return') {
                    return $method === 'POST' ? $this->returnBooks($request, $id) : $this->error('Method not allowed', 405);
                }
                if ($tail === $id) {
                    return $method === 'GET' ? $this->getRental($id) : $this->error('Method not allowed', 405);
                }
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function calculate(Request $request): Response
    {
        $input = $this->body($request);
        $salePriceTotal = (int) ($input['sale_price_total'] ?? 0);
        $rentalDays = max(1, (int) ($input['rental_days'] ?? 1));
        $businessId = $this->businessId();
        $calc = $this->service->calculate($businessId, $salePriceTotal, $rentalDays);
        return $this->ok([
            'deposit_amount' => $calc['deposit_amount'],
            'rental_fee' => $calc['rental_fee'],
            'refund_amount' => $calc['refund_amount'],
            'total_days' => $calc['total_days'],
            'price_tier' => $calc['price_tier'],
        ]);
    }

    private function rent(Request $request): Response
    {
        $input = $this->body($request);
        $businessId = $this->businessId();
        $required = ['customer_name', 'customer_phone'];
        foreach ($required as $field) {
            if (trim((string) ($input[$field] ?? '')) === '') {
                return $this->error(ucfirst($field) . ' is required', 422);
            }
        }
        $items = is_array($input['items'] ?? null) ? $input['items'] : [];
        if ($items === []) {
            return $this->error('At least one book item is required', 422);
        }
        $result = $this->service->rent($businessId, [
            'code' => (string) ($input['code'] ?? ''),
            'customer_name' => (string) $input['customer_name'],
            'customer_phone' => (string) $input['customer_phone'],
            'customer_address' => (string) ($input['customer_address'] ?? ''),
            'rental_date' => (int) ($input['rental_date'] ?? time()),
            'due_date' => (int) ($input['due_date'] ?? 0),
            'rental_days' => max(1, (int) ($input['rental_days'] ?? 1)),
            'sale_price_total' => (int) ($input['sale_price_total'] ?? 0),
            'note' => (string) ($input['note'] ?? ''),
            'items' => array_values($items),
        ]);
        return $this->ok($result, 201);
    }

    private function getRental(string $id): Response
    {
        $businessId = $this->businessId();
        $rental = $this->rentalRepo->find($businessId, $id);
        if (!$rental) {
            return $this->error('Rental not found', 404);
        }
        $items = $this->rentalItems($businessId, (int) $rental['id']);
        return $this->ok(array_merge($rental, ['items' => $items]));
    }

    private function returnBooks(Request $request, string $id): Response
    {
        $input = $this->body($request);
        $businessId = $this->businessId();
        $result = $this->service->returnRental($businessId, $id, [
            'returned_date' => (int) ($input['returned_date'] ?? time()),
            'items' => is_array($input['items'] ?? null) ? $input['items'] : [],
        ]);
        return $this->ok($result);
    }

    private function listRentals(Request $request): Response
    {
        $businessId = $this->businessId();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));
        $offset = ($page - 1) * $perPage;
        $filters = [];
        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $filters['status'] = $status;
        }
        $phone = trim((string) $request->query('phone', ''));
        if ($phone !== '') {
            $filters['customer_phone'] = $phone;
        }
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $filters['q'] = $q;
        }
        $order = strtolower((string) $request->query('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = ['created_at' => $order];
        $result = $this->rentalRepo->search($businessId, $filters, $offset, $perPage, $sort);
        return $this->ok([
            'items' => $result['items'],
            'total' => (int) $result['total'],
            'page' => $page,
            'perPage' => $perPage,
        ]);
    }

    private function listTiers(Request $request): Response
    {
        $businessId = $this->businessId();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 100)));
        $offset = ($page - 1) * $perPage;
        $result = $this->priceTierRepo->search($businessId, [], $offset, $perPage, ['sort_order' => 'asc']);
        return $this->ok([
            'items' => $result['items'],
            'total' => (int) $result['total'],
            'page' => $page,
            'perPage' => $perPage,
        ]);
    }

    private function saveTier(Request $request): Response
    {
        $input = $this->body($request);
        $result = $this->priceTierRepo->save($this->businessId(), $input);
        return $this->ok($result, $result['status'] === 'created' ? 201 : 200);
    }

    private function deleteTier(string $id): Response
    {
        if (!$this->priceTierRepo->delete($this->businessId(), $id)) {
            return $this->error('Price tier not found', 404);
        }
        return $this->ok([]);
    }

    private function rentalItems(string $businessId, int $rentalId): array
    {
        $result = $this->itemRepo->search($businessId, ['rental_id' => $rentalId], 0, 100, ['created_at' => 'asc']);
        return $result['items'] ?? [];
    }
}
