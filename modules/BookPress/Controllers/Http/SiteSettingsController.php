<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * BookPress sub-site settings API — store/site info + vouchers.
 *
 *   GET  /bookpress/api/{siteId}/site
 *   PUT  /bookpress/api/{siteId}/site
 *   GET  /bookpress/api/{siteId}/vouchers
 *   POST /bookpress/api/{siteId}/vouchers
 *   PUT  /bookpress/api/{siteId}/vouchers/{id}
 *   DELETE /bookpress/api/{siteId}/vouchers/{id}
 */
final class SiteSettingsController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private StoreRepositoryInterface $stores,
        private SubsiteRepositoryInterface $subsites,
        private VoucherRepositoryInterface $vouchers,
    ) {
        parent::__construct($sites);
    }

    public function handle(Request $request, string $siteId): Response
    {
        if (($denied = $this->authorize($request, $siteId)) !== null) {
            return $denied;
        }

        try {
            $method = strtoupper($request->method());
            $path = rtrim($request->path(), '/');
            $base = $this->base($siteId);
            $tail = substr($path, strlen($base));
            $tail = $tail === false ? '' : trim($tail, '/');

            if ($tail === 'site') {
                return match ($method) {
                    'GET' => $this->showSite(),
                    'PUT', 'POST' => $this->updateSite($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($tail === 'vouchers' || str_starts_with($tail, 'vouchers/')) {
                return $this->vouchers($request, $method, $tail);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function showSite(): Response
    {
        return $this->ok([
            'site' => [
                'subsite_id' => $this->subsiteId(),
                'subsite' => $this->context['subsite'],
                'store' => $this->context['store'],
            ],
        ]);
    }

    private function updateSite(Request $request): Response
    {
        $body = $this->body($request);

        $storeFields = array_intersect_key($body, array_flip([
            'store_name', 'slug', 'slogan', 'description', 'logo', 'banner',
            'theme', 'location', 'phone', 'email', 'status',
        ]));

        if ($storeFields !== []) {
            $store = array_merge($this->context['store'], $storeFields);
            $this->stores->save($this->businessId(), $store);
        }

        $subsiteFields = array_intersect_key($body, array_flip([
            'title', 'description', 'theme', 'layout', 'is_active', 'custom_domain',
        ]));

        if ($subsiteFields !== []) {
            $subsite = array_merge($this->context['subsite'], $subsiteFields);
            $this->subsites->save($this->businessId(), $subsite);
        }

        return $this->showSite();
    }

    private function vouchers(Request $request, string $method, string $tail): Response
    {
        $id = $tail === 'vouchers' ? '' : substr($tail, strlen('vouchers/'));

        if ($id === '') {
            return match ($method) {
                'GET' => $this->listVouchers($request),
                'POST' => $this->saveVoucher($request, ''),
                default => $this->error('Method not allowed', 405),
            };
        }

        return match ($method) {
            'GET' => $this->showVoucher($id),
            'PUT', 'POST' => $this->saveVoucher($request, $id),
            'DELETE' => $this->ok(['deleted' => $this->vouchers->delete($this->businessId(), $id)]),
            default => $this->error('Method not allowed', 405),
        };
    }

    private function listVouchers(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));

        $result = $this->vouchers->search($this->businessId(), [
            'store_id' => $this->storeId(),
            'keyword' => (string) $request->query('keyword', ''),
        ], ($page - 1) * $perPage, $perPage);

        return $this->ok([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    private function showVoucher(string $id): Response
    {
        $voucher = $this->vouchers->findById($this->businessId(), $id);
        if ($voucher === null) {
            return $this->error('Voucher không tồn tại.', 404);
        }

        return $this->ok(['voucher' => $voucher]);
    }

    private function saveVoucher(Request $request, string $id): Response
    {
        $body = $this->body($request);
        if (trim((string) ($body['code'] ?? '')) === '') {
            throw new \InvalidArgumentException('Vui lòng nhập mã voucher.');
        }

        $body['store_id'] = $this->storeId();
        if ($id !== '') {
            $body['external_id'] = $id;
        }

        return $this->ok(['voucher' => $this->vouchers->save($this->businessId(), $body)], $id === '' ? 201 : 200);
    }

    private function base(string $siteId): string
    {
        $prefix = rtrim((string) app()->config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/' . $siteId;
    }
}
