<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use DateTimeInterface;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncDirection;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncTrigger;
use PrestoWorld\Core\SyncCore\Engine\SyncEngine;
use PrestoWorld\Core\SyncCore\Storage\SyncJobRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncRecordRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncSettingsRepository;
use PrestoWorld\Modules\BookPress\Controllers\Http\NhanhAccountController;
use PrestoWorld\Modules\Ecommerce\Services\NhanhClientInterface;
use PrestoWorld\Modules\NhanhSync\Nhanh\NhanhConnector;
use PrestoWorld\Modules\NhanhSync\Service\NhanhConnectionService;
use PrestoWorld\Modules\NhanhSync\Tests\Fakes\FakeConnectionRepository;
use Tests\Unit\SyncCore\Fakes\FakeConnector;
use Tests\Unit\SyncCore\Fakes\FakeRegistry;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Queue\Contracts\QueueInterface;
use Witals\Framework\Queue\QueueManager;

/**
 * HTTP contract of the per-account Nhanh.vn API:
 * auth gate, status mapping, request routing and payload shaping.
 * Scope always comes from the auth token's user_id.
 */
class NhanhAccountControllerTest extends TestCase
{
    private const PREFIX = 'pw_';

    private Application $app;

    private object $auth;

    private SyncJobRepository $jobs;

    private FakeConnectionRepository $connections;

    private NhanhAccountController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new \Cycle\Database\Config\DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new \Cycle\Database\Config\SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $db = (new \Cycle\Database\DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 5);
        // The app helpers (auth_user(), …) are guarded — load them for tests.
        if (!function_exists('auth_user')) {
            require $root . '/app/Support/helpers.php';
        }
        (require $root . '/framework/presto/SyncCore/migrations/001_sync_tables.php')->up($db, self::PREFIX);
        (require $root . '/framework/presto/SyncCore/migrations/002_sync_scope.php')->up($db, self::PREFIX);

        $this->connections = new FakeConnectionRepository();
        $this->jobs = new SyncJobRepository($db, self::PREFIX);
        $syncSettings = new SyncSettingsRepository($db, self::PREFIX);

        $queue = $this->createMock(QueueInterface::class);
        $queueManager = new QueueManager([
            'default' => 'q',
            'connections' => ['q' => ['driver' => $queue]],
        ]);

        $this->app = new class($queueManager) extends Application {
            public function __construct(private QueueManager $queue)
            {
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return $default;
            }

            public function has(string $abstract): bool
            {
                if ($abstract === QueueManager::class) {
                    return true;
                }

                return parent::has($abstract);
            }

            public function make(string $abstract, array $parameters = []): mixed
            {
                if ($abstract === QueueManager::class) {
                    return $this->queue;
                }

                return parent::make($abstract, $parameters);
            }
        };
        Container::setInstance($this->app);

        $this->auth = new class implements AuthContextInterface {
            public ?TokenInterface $token = null;

            public function start(TokenInterface $token, ?object $actor = null): void
            {
                $this->token = $token;
            }

            public function getToken(): ?TokenInterface
            {
                return $this->token;
            }

            public function getActor(): ?object
            {
                return null;
            }

            public function close(): void
            {
                $this->token = null;
            }

            public function isClosed(): bool
            {
                return $this->token === null;
            }
        };
        $this->app->instance(AuthContextInterface::class, $this->auth);

        $registry = new FakeRegistry();
        $registry->register(new FakeConnector());
        $engine = new SyncEngine(
            $this->app,
            $registry,
            $syncSettings,
            $this->jobs,
            new SyncRecordRepository($db, self::PREFIX),
            new SyncMappingRepository($db, self::PREFIX),
        );

        $service = new NhanhConnectionService(
            $this->app,
            $this->connections,
            $syncSettings,
            $this->jobs,
            $engine,
            (new \ReflectionClass(NhanhConnector::class))->newInstanceWithoutConstructor(),
            new class implements NhanhClientInterface {
                public function baseUrl(string $host): string { return ''; }
                public function post(string $host, string $path, array $query = [], array $body = [], array $headers = []): array {
                    return ['status' => 200, 'body' => [], 'raw' => '{}'];
                }
                public function getAccessToken(string $appId, string $accessCode, string $secretKey, string $verifyCode = ''): array {
                    return [
                        'status' => 200,
                        'body' => ['code' => 1, 'data' => ['accessToken' => 'EXCHANGED_TOKEN', 'version' => '3.0']],
                        'raw' => '{}',
                    ];
                }
                public function checkAccessToken(string $appId, string $businessId, string $accessToken, string $secretKey = ''): array {
                    return ['status' => 200, 'body' => [], 'raw' => '{}'];
                }
                public function postWithAuth(string $host, string $path, string $accessToken, array $query = [], array $body = []): array {
                    return ['status' => 200, 'body' => [], 'raw' => '{}'];
                }
            },
        );

        $this->controller = new NhanhAccountController($service, $this->auth);

        $this->loginAs('42');
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    public function test_unauthenticated_request_gets_401(): void
    {
        $this->auth->token = null;

        $response = $this->handle('GET', '/bookpress/api/nhanh/connection');

        $this->assertSame(401, $response->getStatusCode());
        $this->assertFalse($this->payload($response)['success'] ?? true);
    }

    public function test_show_connection_without_one_returns_200_with_null(): void
    {
        $response = $this->handle('GET', '/bookpress/api/nhanh/connection');

        $this->assertSame(200, $response->getStatusCode());
        $payload = $this->payload($response);
        $this->assertTrue($payload['success']);
        $this->assertArrayHasKey('connection', $payload['data']);
        $this->assertNull($payload['data']['connection']);
    }

    public function test_save_connection_round_trip_never_exposes_the_token(): void
    {
        $save = $this->handle('POST', '/bookpress/api/nhanh/connection', [
            'app_id' => 'APP1',
            'business_id' => 'BIZ1',
            'access_code' => 'ACCESS_CODE',
            'secret_key' => 'SECRET_KEY',
        ]);

        $this->assertSame(200, $save->getStatusCode());
        $this->assertStringNotContainsString('EXCHANGED_TOKEN', $save->getContent());

        $show = $this->handle('GET', '/bookpress/api/nhanh/connection');
        $connection = $this->payload($show)['data']['connection'];

        $this->assertSame('APP1', $connection['app_id']);
        $this->assertSame('BIZ1', $connection['business_id']);
        $this->assertTrue($connection['access_token_set']);
        $this->assertStringNotContainsString('EXCHANGED_TOKEN', $show->getContent());
        $this->assertArrayHasKey('stats', $this->payload($show)['data']);
    }

    public function test_save_connection_validation_maps_to_400(): void
    {
        $response = $this->handle('POST', '/bookpress/api/nhanh/connection', [
            'app_id' => 'APP1',
            // business_id missing
        ]);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertStringContainsString('Vui lòng nhập', $this->payload($response)['error'] ?? '');
    }

    public function test_sync_without_connection_maps_to_409(): void
    {
        $response = $this->handle('POST', '/bookpress/api/nhanh/sync', ['resources' => ['products']]);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertStringContainsString('Chưa kết nối Nhanh.vn', $this->payload($response)['error'] ?? '');
    }

    public function test_sync_with_connection_creates_a_scoped_job(): void
    {
        $this->connect();

        $response = $this->handle('POST', '/bookpress/api/nhanh/sync', [
            'resources' => ['products'],
            'options' => ['page_size' => 25],
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $jobs = $this->payload($response)['data']['jobs'] ?? [];
        $this->assertCount(1, $jobs);
        $this->assertSame('account', $jobs[0]['scope_type']);
        $this->assertSame('42', $jobs[0]['scope_id']);
        $this->assertSame('BIZ1', $jobs[0]['options']['business_id'] ?? null);
    }

    public function test_jobs_endpoint_only_lists_the_own_scope(): void
    {
        $mine = $this->jobs->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], 0, SyncScope::account('42'));
        $this->jobs->create('nhanh', SyncDirection::INBOUND, 'orders', SyncTrigger::MANUAL, [], 0, SyncScope::account('43'));
        $this->jobs->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL); // global

        $response = $this->handle('GET', '/bookpress/api/nhanh/jobs?page=1&per_page=10');
        $data = $this->payload($response)['data'];

        $this->assertSame(1, $data['total']);
        $this->assertSame($mine, $data['items'][0]['id']);
    }

    public function test_job_detail_and_cancel_enforce_ownership(): void
    {
        $foreign = $this->jobs->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], 0, SyncScope::account('43'));
        $mine = $this->jobs->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], 0, SyncScope::account('42'));

        // Someone else's job is simply "not found" for this account.
        $notFound = $this->handle('GET', "/bookpress/api/nhanh/jobs/{$foreign}");
        $this->assertSame(404, $notFound->getStatusCode());

        $found = $this->handle('GET', "/bookpress/api/nhanh/jobs/{$mine}");
        $this->assertSame(200, $found->getStatusCode());
        $this->assertSame($mine, $this->payload($found)['data']['job']['id']);

        // Cancelling a foreign job also 404s and leaves it untouched.
        $cancelForeign = $this->handle('POST', "/bookpress/api/nhanh/jobs/{$foreign}/cancel");
        $this->assertSame(404, $cancelForeign->getStatusCode());
        $this->assertSame('queued', $this->jobs->find($foreign)?->status);

        $cancelMine = $this->handle('POST', "/bookpress/api/nhanh/jobs/{$mine}/cancel");
        $this->assertSame(200, $cancelMine->getStatusCode());
        $this->assertSame('cancelled', $this->payload($cancelMine)['data']['job']['status']);
    }

    public function test_missing_job_returns_404(): void
    {
        $response = $this->handle('GET', '/bookpress/api/nhanh/jobs/999999');

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_disconnect_then_sync_again_maps_to_409(): void
    {
        $this->connect();

        $delete = $this->handle('DELETE', '/bookpress/api/nhanh/connection');
        $this->assertSame(200, $delete->getStatusCode());
        $this->assertTrue($this->payload($delete)['data']['deleted'] ?? false);

        $sync = $this->handle('POST', '/bookpress/api/nhanh/sync', ['resources' => ['products']]);
        $this->assertSame(409, $sync->getStatusCode());
    }

    public function test_method_not_allowed_maps_to_405(): void
    {
        $response = $this->handle('PATCH', '/bookpress/api/nhanh/connection');

        $this->assertSame(405, $response->getStatusCode());
    }

    public function test_unknown_path_maps_to_404(): void
    {
        $response = $this->handle('GET', '/bookpress/api/nhanh/nope');

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_resources_endpoint_reports_connection_state(): void
    {
        $response = $this->handle('GET', '/bookpress/api/nhanh/resources');
        $data = $this->payload($response)['data'];

        $this->assertFalse($data['connected']);
        $this->assertNotEmpty($data['resources']);

        $this->connect();
        $connected = $this->payload($this->handle('GET', '/bookpress/api/nhanh/resources'))['data'];
        $this->assertTrue($connected['connected']);
    }

    private function connect(): void
    {
        $this->connections->save(new \PrestoWorld\Modules\NhanhSync\Dto\NhanhConnection(
            id: 0,
            scopeType: 'account',
            scopeId: '42',
            businessId: 'BIZ1',
            appId: 'APP1',
            accessToken: 'TOK1',
            secretKey: '',
            status: 'active',
            lastTestAt: 0,
            lastSyncAt: 0,
            settings: [],
            createdAt: 0,
            updatedAt: 0,
        ));
    }

    private function loginAs(string $userId): void
    {
        $this->auth->token = new class($userId) implements TokenInterface {
            public function __construct(private string $userId)
            {
            }

            public function getID(): string
            {
                return 'tok-' . $this->userId;
            }

            public function getPayload(): array
            {
                return ['user_id' => $this->userId];
            }

            public function getExpiresAt(): ?DateTimeInterface
            {
                return null;
            }
        };
    }

    private function handle(string $method, string $uri, array $post = []): \Witals\Framework\Http\Response
    {
        return $this->controller->handle(new Request($method, $uri, [], [], $post));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(\Witals\Framework\Http\Response $response): array
    {
        return json_decode($response->getContent(), true) ?: [];
    }
}
