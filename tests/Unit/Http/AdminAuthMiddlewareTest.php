<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Middleware\AdminAuthMiddleware;
use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class AdminAuthMiddlewareTest extends TestCase
{
    public function test_acl_root_role_allows_dashboard_access_for_token_user_id(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getPayload')->willReturn([
            'user_id' => 1,
            'role' => 'subscriber',
        ]);

        $auth = $this->createMock(AuthContextInterface::class);
        $auth->method('getToken')->willReturn($token);
        $auth->method('getActor')->willReturn(null);

        $accessControl = $this->getMockBuilder(AccessControlManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['hasRole'])
            ->getMock();
        $accessControl->expects($this->once())
            ->method('hasRole')
            ->with('1', 'root')
            ->willReturn(true);

        $middleware = new AdminAuthMiddleware($auth, $accessControl);
        $response = $middleware->handle(
            new Request('GET', '/dashboard'),
            static fn (): Response => Response::html('dashboard'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('dashboard', $response->getContent());
    }

    public function test_subscriber_is_redirected_to_home_from_dashboard(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getPayload')->willReturn([
            'user_id' => 1,
            'role' => 'subscriber',
        ]);

        $auth = $this->createMock(AuthContextInterface::class);
        $auth->method('getToken')->willReturn($token);
        $auth->method('getActor')->willReturn(null);

        $accessControl = $this->getMockBuilder(AccessControlManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['hasRole'])
            ->getMock();
        $accessControl->expects($this->once())
            ->method('hasRole')
            ->with('1', 'root')
            ->willReturn(false);

        $middleware = new AdminAuthMiddleware($auth, $accessControl);
        $response = $middleware->handle(
            new Request('GET', '/dashboard'),
            static fn (): Response => Response::html('dashboard'),
        );

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', $response->getHeader('Location'));
    }

    /**
     * @dataProvider dashboardAdminRoles
     */
    public function test_admin_role_token_can_access_dashboard(string $role): void
    {
        $middleware = new AdminAuthMiddleware(
            $this->authWithRole($role),
            $this->denyingAccessControl(),
        );
        $response = $middleware->handle(
            new Request('GET', '/dashboard'),
            static fn (): Response => Response::html('dashboard'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('dashboard', $response->getContent());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function dashboardAdminRoles(): array
    {
        return [
            'admin' => ['admin'],
            'administrator' => ['administrator'],
            'super_admin' => ['super_admin'],
            'root' => ['root'],
        ];
    }

    public function test_editor_is_redirected_to_home_from_dashboard(): void
    {
        $middleware = new AdminAuthMiddleware(
            $this->authWithRole('editor'),
            $this->denyingAccessControl(),
        );
        $response = $middleware->handle(
            new Request('GET', '/dashboard/orders'),
            static fn (): Response => Response::html('dashboard'),
        );

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', $response->getHeader('Location'));
    }

    public function test_editor_can_still_access_site_editor(): void
    {
        $middleware = new AdminAuthMiddleware(
            $this->authWithRole('editor'),
            $this->denyingAccessControl(),
        );
        $response = $middleware->handle(
            new Request('GET', '/site-editor'),
            static fn (): Response => Response::html('editor'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('editor', $response->getContent());
    }

    public function test_subscriber_on_admin_api_still_gets_forbidden(): void
    {
        $middleware = new AdminAuthMiddleware(
            $this->authWithRole('subscriber'),
            $this->denyingAccessControl(),
        );
        $response = $middleware->handle(
            new Request('GET', '/api/admin/users'),
            static fn (): Response => Response::html('users'),
        );

        $this->assertSame(403, $response->getStatusCode());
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

    private function denyingAccessControl(): AccessControlManager
    {
        $accessControl = $this->getMockBuilder(AccessControlManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['hasRole'])
            ->getMock();
        $accessControl->method('hasRole')->willReturn(false);

        return $accessControl;
    }
}
