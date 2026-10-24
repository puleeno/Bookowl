<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Http;

use PrestoWorld\Modules\BookRental\Contracts\BookRentalItemRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalPriceTierRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalServiceInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Frontend REST API for book rental.
 *
 * Routes (registered by BookRental\Module::boot):
 *   POST   /api/rental/calculate   calculate deposit + fee from sale price & days
 *   POST   /api/rental             rent books (take deposit, hand over books)
 *   GET    /api/rental/{id}        rental detail
 *   POST   /api/rental/{id}/return return books (refund deposit minus fee)
 *   GET    /api/rental             list rentals (search/status/pagination)
 */
final class BookRentalController
{
    private const PREFIX = '/api/rental';

    public function __construct(
        protected Application $app,
        protected BookRentalServiceInterface $service,
        protected BookRentalRepositoryInterface $rentalRepo,
        protected BookRentalItemRepositoryInterface $itemRepo,
        protected BookRentalPriceTierRepositoryInterface $priceTierRepo,
    ) {
    }

    public function handle(Request $request, ?string $id = null): Response
    {
        $method = strtoupper($request->method());
        $path = rtrim($request->path(), '/');

        try {
            if ($path === self::PREFIX . '/calculate') {
                return $method === 'POST'
                    ? $this->calculate($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === self::PREFIX . '/tiers') {
                return match ($method) {
                    'GET' => $this->listTiers($request),
                    'POST' => $this->saveTier($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if (str_starts_with($path, self::PREFIX . '/tiers/')) {
                $tierId = basename($path);
                return match ($method) {
                    'DELETE' => $this->deleteTier($tierId),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($path === self::PREFIX) {
                return match ($method) {
                    'GET' => $this->listRentals($request),
                    'POST' => $this->rent($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($id !== null && $id !== '') {
                if (str_ends_with($path, '/return')) {
                    return $method === 'POST'
                        ? $this->returnBooks($request, $id)
                        : $this->error('Method not allowed', 405);
                }

                return match ($method) {
                    'GET' => $this->getRental($id),
                    default => $this->error('Method not allowed', 405),
                };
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
        $input = $request->getJson() ?? [];
        $salePriceTotal = (int) ($input['sale_price_total'] ?? 0);
        $rentalDays = max(1, (int) ($input['rental_days'] ?? 1));
        $businessId = $this->businessId();

        $calc = $this->service->calculate($businessId, $salePriceTotal, $rentalDays);

        return Response::json([
            'success' => true,
            'data' => [
                'deposit_amount' => $calc['deposit_amount'],
                'rental_fee' => $calc['rental_fee'],
                'refund_amount' => $calc['refund_amount'],
                'total_days' => $calc['total_days'],
                'price_tier' => $calc['price_tier'],
            ],
        ]);
    }

    private function rent(Request $request): Response
    {
        $input = $request->getJson() ?? [];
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

        return Response::json([
            'success' => true,
            'data' => $result,
        ], 201);
    }

    private function getRental(string $id): Response
    {
        $businessId = $this->businessId();
        $rental = $this->rentalRepo->find($businessId, $id);
        if (!$rental) {
            return $this->error('Rental not found', 404);
        }

        $items = $this->rentalItems($businessId, (int) $rental['id']);

        return Response::json([
            'success' => true,
            'data' => array_merge($rental, ['items' => $items]),
        ]);
    }

    private function returnBooks(Request $request, string $id): Response
    {
        $input = $request->getJson() ?? [];
        $businessId = $this->businessId();

        $result = $this->service->returnRental($businessId, $id, [
            'returned_date' => (int) ($input['returned_date'] ?? time()),
            'items' => is_array($input['items'] ?? null) ? $input['items'] : [],
        ]);

        return Response::json([
            'success' => true,
            'data' => $result,
        ]);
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

        $sort = [];
        $order = strtolower((string) $request->query('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort['created_at'] = $order;

        $result = $this->rentalRepo->search($businessId, $filters, $offset, $perPage, $sort);

        return Response::json([
            'success' => true,
            'data' => [
                'items' => $result['items'],
                'total' => (int) $result['total'],
                'page' => $page,
                'perPage' => $perPage,
            ],
        ]);
    }

    private function listTiers(Request $request): Response
    {
        $businessId = $this->businessId();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 100)));
        $offset = ($page - 1) * $perPage;

        $result = $this->priceTierRepo->search(
            $businessId,
            [],
            $offset,
            $perPage,
            ['sort_order' => 'asc'],
        );

        return Response::json([
            'success' => true,
            'data' => [
                'items' => $result['items'],
                'total' => (int) $result['total'],
                'page' => $page,
                'perPage' => $perPage,
            ],
        ]);
    }

    private function saveTier(Request $request): Response
    {
        $input = $request->getJson() ?? [];
        $result = $this->priceTierRepo->save($this->businessId(), $input);

        return Response::json([
            'success' => true,
            'data' => $result,
        ], $result['status'] === 'created' ? 201 : 200);
    }

    private function deleteTier(string $id): Response
    {
        if (!$this->priceTierRepo->delete($this->businessId(), $id)) {
            return $this->error('Price tier not found', 404);
        }

        return Response::json(['success' => true]);
    }

    private function rentalItems(string $businessId, int $rentalId): array
    {
        $result = $this->itemRepo->search($businessId, ['rental_id' => $rentalId], 0, 100, ['created_at' => 'asc']);

        return $result['items'] ?? [];
    }

    private function businessId(): string
    {
        $value = $this->app->config('book-rental.headless.business_id', '');
        if (!is_string($value) || $value === '') {
            $value = (string) $this->app->config('book-catalog.headless.business_id', '');
        }
        if (!is_string($value) || $value === '') {
            $value = (string) $this->app->config('ecommerce.headless.business_id', '');
        }

        return is_string($value) ? $value : '';
    }

    private function error(string $message, int $status): Response
    {
        return Response::json(['success' => false, 'error' => $message], $status);
    }
}
