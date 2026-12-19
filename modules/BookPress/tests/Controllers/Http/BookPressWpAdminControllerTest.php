<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository;
use PrestoWorld\Modules\BookPress\Controllers\Http\BookPressWpAdminController;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;

class BookPressWpAdminControllerTest extends TestCase
{
    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $controller = $this->makeController(null);
        $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login?redirect=', $response->getHeader('Location'));
    }

    public function test_custom_login_url_redirects_to_custom_login(): void
    {
        putenv('BOOKPRESS_LOGIN_URL=/login-bookpress');
        try {
            $controller = $this->makeController(null);
            $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress');

            $this->assertSame(302, $response->getStatusCode());
            $this->assertSame('/login-bookpress?redirect=' . urlencode('/bookpress/demo-bookpress/wp-admin'), $response->getHeader('Location'));
        } finally {
            putenv('BOOKPRESS_LOGIN_URL');
        }
    }

    public function test_custom_login_url_on_custom_domain_uses_custom_login_not_sso(): void
    {
        putenv('BOOKPRESS_LOGIN_URL=https://login.bookowl.org');
        try {
            $controller = $this->makeController(null);
            $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress', ['Host' => 'sachcugiare.vn']);

            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringStartsWith('https://login.bookowl.org?redirect=', $response->getHeader('Location'));
            $this->assertStringNotContainsString('/sso/init', $response->getHeader('Location'));
        } finally {
            putenv('BOOKPRESS_LOGIN_URL');
        }
    }

    public function test_non_owner_gets_403(): void
    {
        $auth = $this->makeAuth('999');
        $controller = $this->makeController($auth);
        $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress');

        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringContainsString('Forbidden', $response->getContent());
    }

    public function test_nonexistent_subsite_returns_404(): void
    {
        $auth = $this->makeAuth('1');
        $controller = $this->makeController($auth, resolve: false);
        $response = $controller(new Request('GET', '/bookpress/nonexistent/wp-admin'), 'nonexistent');

        $this->assertSame(404, $response->getStatusCode());
        $this->assertStringContainsString('Subsite not found', $response->getContent());
    }

    public function test_owner_can_access_own_subsite(): void
    {
        $auth = $this->makeAuth('1');
        $controller = $this->makeController($auth);
        $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('BookPress WP Admin', $response->getContent());
    }

    public function test_root_user_can_access_any_subsite(): void
    {
        $auth = $this->makeAuth('1', isRoot: true);
        $controller = $this->makeController($auth);
        $response = $controller(new Request('GET', '/bookpress/demo-bookpress/wp-admin'), 'demo-bookpress');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('BookPress WP Admin', $response->getContent());
    }

    public function test_admin_ajax_returns_not_implemented(): void
    {
        $auth = $this->makeAuth('1');
        $controller = $this->makeController($auth);
        $response = $controller->adminAjax(
            new Request('POST', '/bookpress/demo-bookpress/wp-admin/admin-ajax.php?action=test'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
        $this->assertStringContainsString('not implemented', $data['error']);
    }

    // --- Helpers ---

    private function makeAuth(?string $userId, bool $isRoot = false): AuthContextInterface
    {
        return new class($userId, $isRoot) implements AuthContextInterface {
            public function __construct(
                private ?string $userId,
                private bool $isRoot,
            ) {}

            public function start(TokenInterface $token, ?object $actor = null): void {}
            public function getToken(): ?TokenInterface
            {
                if ($this->userId === null) {
                    return null;
                }
                $payload = ['user_id' => $this->userId];
                if ($this->isRoot) {
                    $payload['is_root'] = true;
                }
                return new class($payload) implements TokenInterface {
                    public function __construct(private array $payload) {}
                    public function getID(): string { return 'token-1'; }
                    public function getPayload(): array { return $this->payload; }
                    public function getExpiresAt(): ?\DateTimeInterface { return null; }
                };
            }
            public function getActor(): ?object { return null; }
            public function close(): void {}
            public function isClosed(): bool { return false; }
        };
    }

    private function makeController(?AuthContextInterface $auth, bool $resolve = true): BookPressWpAdminController
    {
        $menu = $this->createMock(MenuContextRepository::class);
        $widgets = $this->createMock(DashboardWidgetRepository::class);

        $sites = new class($resolve) extends SiteContextResolver {
            public function __construct(private bool $resolve) {}
            public function resolve(string $siteId): ?array
            {
                if (!$this->resolve) {
                    return null;
                }
                return [
                    'subsite' => ['subsite_id' => 'demo-bookpress', 'title' => 'Demo BookPress', 'theme' => 'amber', 'layout' => 'default', 'is_active' => true],
                    'store' => ['id' => '1', 'store_name' => 'Demo Store', 'theme' => 'amber'],
                    'business_id' => 'biz-1',
                    'store_id' => '1',
                    'owner_id' => '1',
                ];
            }
        };

        $container = new \Witals\Framework\Container\Container();

        // Bind a fake SkinManager with a mock WordPress classic skin
        $skin = $this->createMock(\PrestoWorld\Contracts\Admin\SkinInterface::class);
        $skin->method('getName')->willReturn('wordpress-classic');
        $skin->method('getRenderMode')->willReturn('ssr');
        $skin->method('renderLayout')->willReturn('<html><body>BookPress WP Admin</body></html>');

        $skinManager = new \PrestoWorld\Admin\SkinManager();
        $skinManager->registerSkin($skin);
        $container->instance(\PrestoWorld\Admin\SkinManager::class, $skinManager);

        return new BookPressWpAdminController(
            $container,
            $menu,
            $widgets,
            $sites,
            $auth,
        );
    }
}