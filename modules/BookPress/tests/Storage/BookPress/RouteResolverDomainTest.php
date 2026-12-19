<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Storage\BookPress;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Storage\BookPress\RouteResolverRepository;

/**
 * RouteResolverRepository domain resolution.
 *
 * Regression: sachcugiare.vn is nginx-mapped to the `cheephub` sub-site and
 * may be configured either in bow_bookpress_subsites.custom_domain (the
 * dashboard "Tên miền riêng" setting) or in config/domains.json. Both must
 * resolve, and getStoreUrl() must produce the clean absolute URL
 * (https://sachcugiare.vn/cart) when addressed by site slug.
 */
final class RouteResolverDomainTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private string $domainsJson;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 5);
        foreach (['002_bookpress_subsites', '003_bookpress_store_domains', '010_split_bookpress_owners'] as $name) {
            (require $root . '/modules/BookPress/Migrations/' . $name . '.php')->up($this->db, self::PREFIX);
        }

        $now = time();

        // cheephub: custom domain saved via the dashboard setting.
        // Note external_id (sub_1) differs from the slug (cheephub) — URL
        // helpers are addressed by slug in the storefront.
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'business_id' => 'demo-business',
            'external_id' => 'sub_1',
            'store_id' => '1',
            'subsite_id' => 'cheephub',
            'slug' => 'cheephub',
            'title' => 'CheepHub',
            'theme' => 'timeless',
            'custom_domain' => 'sachcugiare.vn',
            'ssl_status' => 'active',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        // plain: no custom domain anywhere.
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'business_id' => 'demo-business',
            'external_id' => 'sub_2',
            'store_id' => '2',
            'subsite_id' => 'plain',
            'slug' => 'plain',
            'title' => 'Plain',
            'theme' => 'timeless',
            'custom_domain' => null,
            'ssl_status' => 'none',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        // Temp domains.json mirroring the nginx host map.
        $this->domainsJson = (string) tempnam(sys_get_temp_dir(), 'bp-domains-');
        file_put_contents($this->domainsJson, json_encode([
            'domains' => [
                ['domain' => 'bookowl.org', 'site_id' => 'main', 'ssl_enabled' => true],
                ['domain' => 'mapped.vn', 'site_id' => 'plain', 'ssl_enabled' => true],
            ],
        ]));
    }

    protected function tearDown(): void
    {
        if (is_file($this->domainsJson)) {
            unlink($this->domainsJson);
        }
        parent::tearDown();
    }

    private function resolver(): RouteResolverRepository
    {
        return new RouteResolverRepository($this->db, self::PREFIX, $this->domainsJson);
    }

    public function test_resolve_by_custom_domain_and_www_variant(): void
    {
        $resolver = $this->resolver();

        $this->assertSame('cheephub', $resolver->resolveByDomain('sachcugiare.vn')['subsite_id'] ?? null);
        $this->assertSame('cheephub', $resolver->resolveByDomain('www.sachcugiare.vn')['subsite_id'] ?? null);
        $this->assertSame('cheephub', $resolver->resolveByDomain('https://sachcugiare.vn/')['subsite_id'] ?? null);
    }

    public function test_resolve_by_domains_json_map(): void
    {
        $this->assertSame('plain', $this->resolver()->resolveByDomain('mapped.vn')['subsite_id'] ?? null);
    }

    public function test_resolve_by_tenant_subdomain(): void
    {
        $this->assertSame('cheephub', $this->resolver()->resolveByDomain('cheephub.bookowl.org')['subsite_id'] ?? null);
    }

    public function test_resolve_by_domain_unknown_and_main_host(): void
    {
        $resolver = $this->resolver();

        $this->assertNull($resolver->resolveByDomain('unknown.example.vn'));
        $this->assertNull($resolver->resolveByDomain('bookowl.org'));
        $this->assertNull($resolver->resolveByDomain('missing.bookowl.org'));
        $this->assertNull($resolver->resolveByDomain(''));
    }

    public function test_get_store_url_uses_clean_custom_domain_by_slug(): void
    {
        $resolver = $this->resolver();

        $this->assertSame('https://sachcugiare.vn/cart', $resolver->getStoreUrl('cheephub', 'cart'));
        $this->assertSame('https://sachcugiare.vn', $resolver->getStoreUrl('cheephub'));
        // Also addressable by external_id (headless callers).
        $this->assertSame('https://sachcugiare.vn/cart', $resolver->getStoreUrl('sub_1', 'cart'));
    }

    public function test_get_store_url_uses_domains_json_when_no_db_domain(): void
    {
        $this->assertSame('https://mapped.vn/cart', $this->resolver()->getStoreUrl('plain', 'cart'));
    }

    public function test_get_store_url_falls_back_to_default_subdomain_without_any_domain(): void
    {
        $resolver = new RouteResolverRepository($this->db, self::PREFIX, '/nonexistent/domains.json');

        // Known sub-site without any domain mapping: canonical origin is
        // its default tenant subdomain — the prefixed shape is internal.
        $this->assertSame('https://plain.bookowl.org/cart', $resolver->getStoreUrl('plain', 'cart'));
        // The DB custom domain still wins without the static map.
        $this->assertSame('https://sachcugiare.vn/cart', $resolver->getStoreUrl('cheephub', 'cart'));
        // Unknown sub-site: nothing canonical to point at, keep prefixed.
        $this->assertSame('/bookpress/nope/cart', $resolver->getStoreUrl('nope', 'cart'));
    }
}
