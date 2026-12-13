<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Controllers\Admin\SpaController;
use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\Admin\SkinManager;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Contracts\Container;
use Witals\Framework\Http\Request;

class SpaControllerDashboardAccessTest extends TestCase
{
    public function test_dashboard_redirects_subscriber_to_home(): void
    {
        $controller = $this->makeController($this->authWithRole('subscriber'));

        $response = $controller->dashboard(new Request('GET', '/dashboard'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', $response->getHeader('Location'));
    }

    public function test_dashboard_record_redirects_subscriber_to_home(): void
    {
        $controller = $this->makeController($this->authWithRole('subscriber'));

        $response = $controller->dashboardRecord(new Request('GET', '/dashboard/orders/42'), 'orders', '42');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', $response->getHeader('Location'));
    }

    public function test_dashboard_redirects_guest_to_login(): void
    {
        $auth = $this->createMock(AuthContextInterface::class);
        $auth->method('getToken')->willReturn(null);

        $controller = $this->makeController($auth);

        $response = $controller->dashboard(new Request('GET', '/dashboard'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringStartsWith('/login?redirect=', (string) $response->getHeader('Location'));
    }

    private function makeController(AuthContextInterface $auth): SpaController
    {
        $accessControl = $this->getMockBuilder(AccessControlManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['hasRole'])
            ->getMock();
        $accessControl->method('hasRole')->willReturn(false);

        return new SpaController(
            $this->createMock(SkinManager::class),
            $this->createMock(MenuContextRepository::class),
            $this->createMock(DashboardWidgetRepository::class),
            $this->createMock(DashboardScreenRegistryInterface::class),
            $auth,
            $accessControl,
            $this->createMock(Container::class),
        );
    }

    private function authWithRole(string $role): AuthContextInterface
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getPayload')->willReturn([
            'user_id' => 7,
            'role' => $role,
        ]);

        $auth = $this->createMock(AuthContextInterface::class);
        $auth->method('getToken')->willReturn($token);
        $auth->method('getActor')->willReturn(null);

        return $auth;
    }
}
