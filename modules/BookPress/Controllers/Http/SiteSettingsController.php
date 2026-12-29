<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\DomainProvisioningAgent;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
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
        private ?DomainRepositoryInterface $domainRepo = null,
        private ?DomainProvisioningAgent $provisioningAgent = null,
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

            if ($tail === '' || $tail === 'site') {
                return match ($method) {
                    'GET' => $this->showSite(),
                    'PUT', 'POST' => $this->updateSite($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($tail === 'domain') {
                return match ($method) {
                    'GET' => $this->showDomain(),
                    'PUT', 'POST' => $this->updateSite($request),
                    'DELETE' => $this->clearDomain(),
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
        $subsite = $this->context['subsite'];

        return $this->ok([
            'site' => [
                'subsite_id' => $this->subsiteId(),
                'subsite' => $subsite,
                'store' => $this->context['store'],
                'custom_domain' => StorefrontUrl::customDomainOf($subsite),
                'storefront_url' => $this->storefrontUrl($subsite),
                'domain' => $this->domainPayload($subsite),
            ],
        ]);
    }

    private function showDomain(): Response
    {
        return $this->ok([
            'domain' => $this->domainPayload($this->context['subsite']),
            'custom_domain' => StorefrontUrl::customDomainOf($this->context['subsite']),
            'storefront_url' => $this->storefrontUrl($this->context['subsite']),
        ]);
    }

    private function clearDomain(): Response
    {
        $oldDomain = StorefrontUrl::customDomainOf($this->context['subsite']);

        $subsite = array_merge($this->context['subsite'], ['custom_domain' => null]);
        $this->subsites->save($this->businessId(), $subsite);

        $fresh = $this->freshSubsite();
        if ($fresh !== null) {
            $this->context['subsite'] = $fresh;
            $subsite = $fresh;
        }

        $this->syncDomainRow(null, false, $subsite);

        // Agent-driven server deconfiguration: remove nginx vhost + domains.json entry.
        if ($oldDomain !== null && $this->provisioningAgent !== null) {
            $this->provisioningAgent->deprovision($this->context['subsite'], $oldDomain);
        }

        return $this->showDomain();
    }

    /**
     * @param array<string, mixed> $subsite
     * @return array<string, mixed>
     */
    private function domainPayload(array $subsite): array
    {
        $customDomain = StorefrontUrl::customDomainOf($subsite);

        return [
            'custom_domain' => $customDomain,
            'is_custom_domain' => $customDomain !== null,
            'ssl_status' => (string) ($subsite['ssl_status'] ?? 'none'),
            'ssl_active' => (string) ($subsite['ssl_status'] ?? 'none') === 'active',
            'storefront_url' => $this->storefrontUrl($subsite),
            'clean_base_path' => '',
            'prefixed_base_path' => StorefrontUrl::canonicalOrigin($subsite)
                ?? (StorefrontUrl::defaultOrigin($subsite) ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $subsite
     */
    private function storefrontUrl(array $subsite): string
    {
        $absolute = StorefrontUrl::absoluteUrl($subsite, '');

        if ($absolute !== null) {
            return rtrim($absolute, '/');
        }

        $suffix = (string) (getenv('BOOKPRESS_DOMAIN_SUFFIX') ?: 'bookowl.org');

        return 'https://' . $this->subsiteId() . '.' . $suffix;
    }

    private function updateSite(Request $request): Response
    {
        $body = $this->body($request);

        // Dashboard sends the store display name as "name" (siteState.store.name).
        if (!isset($body['store_name']) && isset($body['name']) && is_string($body['name'])) {
            $body['store_name'] = $body['name'];
        }

        // Validate the custom domain BEFORE any write so a bad/conflicting
        // value never leaves a half-updated site behind. Throws
        // InvalidArgumentException (→ 400) on invalid input.
        [$domainFields, $domainChange, $sslActive] = $this->customDomainChanges($body);

        $storeFields = array_intersect_key($body, array_flip([
            'store_name', 'slug', 'slogan', 'description', 'logo', 'banner',
            'theme', 'location', 'phone', 'email', 'status',
        ]));

        if ($storeFields !== []) {
            $store = array_merge($this->context['store'], $storeFields);
            $this->stores->save($this->businessId(), $store);
        }

        $subsiteFields = array_intersect_key($body, array_flip([
            'title', 'description', 'theme', 'layout', 'is_active',
        ]));

        // custom_domain / ssl_status are applied via $domainFields below.
        $subsiteFields = array_merge($subsiteFields, $domainFields);

        // Capture the old custom domain before the merge so we can
        // deprovision it from nginx/SSL when the domain is cleared or replaced.
        $oldDomain = StorefrontUrl::customDomainOf($this->context['subsite']);

        if ($subsiteFields !== []) {
            $subsite = array_merge($this->context['subsite'], $subsiteFields);
            $this->subsites->save($this->businessId(), $subsite);
            // Refresh the cached context so showSite() reflects the write
            // (custom_domain, theme, …) in the same response.
            $fresh = $this->freshSubsite();
            if ($fresh !== null) {
                $this->context['subsite'] = $fresh;
            }
        }

        if ($domainChange) {
            $this->syncDomainRow($domainFields['custom_domain'] ?? null, $sslActive, $this->context['subsite']);

            // Agent-driven server configuration: nginx vhost + SSL + domains.json.
            $newDomain = $domainFields['custom_domain'] ?? null;
            $agent = $this->provisioningAgent;
            if ($agent !== null) {
                if ($newDomain !== null) {
                    $sslEmail = function_exists('config')
                        ? (string) config('bookpress.ssl.email', '')
                        : (string) (getenv('BOOKPRESS_SSL_EMAIL') ?: '');
                    $agent->provision(
                        $this->context['subsite'],
                        $newDomain,
                        $sslActive,
                        $sslEmail,
                    );
                } elseif ($oldDomain !== null) {
                    $agent->deprovision($this->context['subsite'], $oldDomain);
                }
            }
        }

        return $this->showSite();
    }

    /**
     * Normalize + validate a custom_domain change from the request body.
     *
     * @param array<string, mixed> $body
     * @return array{0: array<string, mixed>, 1: bool, 2: bool}
     *         [subsite fields to merge, whether the domain is being changed, ssl active]
     */
    private function customDomainChanges(array $body): array
    {
        $hasDomain = array_key_exists('custom_domain', $body) || array_key_exists('domain', $body);
        $hasSsl = array_key_exists('ssl_active', $body)
            || array_key_exists('custom_domain_ssl_active', $body)
            || array_key_exists('ssl_status', $body);

        if (!$hasDomain && !$hasSsl) {
            return [[], false, false];
        }

        $fields = [];
        $changed = false;
        $sslActive = (string) ($this->context['subsite']['ssl_status'] ?? 'none') === 'active';

        if ($hasSsl) {
            $sslActive = $hasDomain
                ? filter_var($body['ssl_active'] ?? $body['custom_domain_ssl_active'] ?? (($body['ssl_status'] ?? '') === 'active'), FILTER_VALIDATE_BOOLEAN)
                : ((string) ($body['ssl_status'] ?? '') === 'active'
                    || filter_var($body['ssl_active'] ?? $body['custom_domain_ssl_active'] ?? false, FILTER_VALIDATE_BOOLEAN));
        }

        if ($hasDomain) {
            $raw = $body['custom_domain'] ?? $body['domain'] ?? null;
            $normalized = StorefrontUrl::validateDomain(is_scalar($raw) ? (string) $raw : '');

            if ($normalized !== null) {
                $this->assertDomainAvailable($normalized);
            }

            $fields['custom_domain'] = $normalized;
            $changed = true;
            // Keep ssl_status consistent with the checkbox when the domain
            // itself changes; clearing the domain drops the SSL claim.
            $fields['ssl_status'] = $normalized !== null && $sslActive ? 'active' : 'none';
        } elseif ($hasSsl) {
            $fields['ssl_status'] = $sslActive ? 'active' : 'none';
        }

        return [$fields, $changed, $sslActive];
    }

    /**
     * Reject a domain already owned by another sub-site (DB row, dedicated
     * store_domains row, or the static nginx host map).
     */
    private function assertDomainAvailable(string $normalized): void
    {
        $siteId = $this->subsiteId();
        $canonical = StorefrontUrl::canonicalHost($normalized);
        $variants = array_values(array_unique(array_filter([
            $normalized,
            $canonical,
            $canonical !== null && str_starts_with($normalized, 'www.') ? $canonical : null,
            $canonical !== null ? 'www.' . $canonical : null,
        ])));

        foreach ($variants as $variant) {
            $other = $this->subsites->findByDomain($this->businessId(), $variant);
            if ($other !== null && (string) ($other['subsite_id'] ?? '') !== $siteId) {
                throw new \InvalidArgumentException(
                    'Tên miền "' . $normalized . '" đã được cửa hàng khác sử dụng.'
                );
            }
        }

        $domainRepo = $this->domainRepository();
        if ($domainRepo !== null) {
            $row = $domainRepo->findByDomain($this->businessId(), $normalized);
            if ($row !== null) {
                $owner = (string) ($row['subsite_id'] ?? '');
                $subsite = $this->context['subsite'];
                $mine = [(string) ($subsite['external_id'] ?? ''), $siteId];
                if ($owner !== '' && !in_array($owner, $mine, true)) {
                    throw new \InvalidArgumentException(
                        'Tên miền "' . $normalized . '" đã được cửa hàng khác sử dụng.'
                    );
                }
            }
        }

        if ($canonical !== null) {
            $mapped = StorefrontUrl::domainMapFromFile()[$canonical] ?? null;
            if ($mapped !== null && $mapped !== $siteId) {
                throw new \InvalidArgumentException(
                    'Tên miền "' . $normalized . '" đã được cửa hàng khác sử dụng.'
                );
            }
        }
    }

    /**
     * Mirror subsites.custom_domain into bookpress_store_domains so the
     * dedicated-domain resolver (and headless API) see the same mapping.
     * Best-effort: URL generation reads subsites.custom_domain directly.
     *
     * @param array<string, mixed>|null $subsite
     */
    private function syncDomainRow(?string $normalized, bool $sslActive, ?array $subsite): void
    {
        $domainRepo = $this->domainRepository();
        if ($domainRepo === null || $subsite === null) {
            return;
        }

        try {
            $businessId = $this->businessId();
            $external = trim((string) ($subsite['external_id'] ?? ''));
            $slug = trim((string) ($subsite['subsite_id'] ?? $this->subsiteId()));
            if ($external === '') {
                $external = $slug;
            }

            $rows = [];
            foreach (array_unique([$external, $slug]) as $ownerId) {
                if ($ownerId === '') {
                    continue;
                }
                foreach ($domainRepo->findBySubsiteId($businessId, $ownerId) as $row) {
                    $rows[(string) ($row['external_id'] ?? '')] = $row;
                }
            }

            if ($normalized === null) {
                foreach ($rows as $rowExternal => $row) {
                    if ($rowExternal !== '') {
                        $domainRepo->delete($businessId, $rowExternal);
                    }
                }
                return;
            }

            $existing = array_values($rows)[0] ?? $domainRepo->findByDomain($businessId, $normalized);

            $domainRepo->save($businessId, [
                'external_id' => (string) ($existing['external_id'] ?? ('bpdom_' . preg_replace('/[^a-z0-9_-]+/i', '_', $slug))),
                'business_id' => $businessId,
                'subsite_id' => $external,
                'domain' => $normalized,
                'is_primary' => true,
                'status' => $sslActive ? 'active' : 'pending',
                'ssl_status' => $sslActive ? 'active' : 'none',
                'activated_at' => $sslActive ? time() : null,
            ]);
        } catch (\Throwable) {
            // Best-effort mirror — never fail the settings save over it.
        }
    }

    private function domainRepository(): ?DomainRepositoryInterface
    {
        if ($this->domainRepo !== null) {
            return $this->domainRepo;
        }

        try {
            if (function_exists('app')) {
                $resolved = app(DomainRepositoryInterface::class);
                if ($resolved instanceof DomainRepositoryInterface) {
                    return $this->domainRepo = $resolved;
                }
            }
        } catch (\Throwable) {
            // fall through — sync is best-effort
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function freshSubsite(): ?array
    {
        try {
            // findById() keys on external_id; the route carries the slug.
            $row = $this->subsites->findBySiteId($this->businessId(), $this->subsiteId());
            if ($row === null) {
                $external = trim((string) ($this->context['subsite']['external_id'] ?? ''));
                $row = $external !== '' ? $this->subsites->findById($this->businessId(), $external) : null;
            }

            return $row;
        } catch (\Throwable) {
            return null;
        }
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
