# Queue System

Tài liệu này mô tả hệ thống queue của Witals Framework sau khi refactor sang
**registry + factory**. Mục tiêu: switch driver bằng config/extension, không hard-code
danh sách driver vào `QueueManager`.

## Kiến trúc

```
Job (ShouldQueue)
  -> QueueManager (facade + registry)
       -> QueueInterface connection
            -> SyncQueue / NullQueue / DatabaseQueue / RedisQueue / custom
       -> JobInterface (worker view)
       -> Worker (daemon)
       -> FailedJobProviderInterface (database/null/custom)
```

### Thành phần chính

| Thành phần | File | Vai trò |
| --- | --- | --- |
| `QueueInterface` | `vendor/witals/framework/src/Queue/Contracts/QueueInterface.php` | Contract push/pop/later/bulk của mọi driver |
| `JobInterface` | `vendor/witals/framework/src/Queue/Contracts/JobInterface.php` | Trạng thái một job khi worker xử lý |
| `QueueManager` | `vendor/witals/framework/src/Queue/QueueManager.php` | Registry driver, resolve connection, failed provider |
| `Worker` | `vendor/witals/framework/src/Queue/Worker.php` | Vòng lặp daemon, retry, timeout, memory |
| `QueueWorkCommand` | `vendor/witals/framework/src/Queue/Console/QueueWorkCommand.php` | CLI `queue:work` |
| `Job` | `vendor/witals/framework/src/Queue/Job.php` | Base class cho job serializable |
| `Queueable` | `vendor/witals/framework/src/Queue/Queueable.php` | Trait `onQueue()`, `delay()`... |

## Config

File `config/queue.php`:

```php
return [
    'default' => getenv('QUEUE_CONNECTION') ?: 'database',

    'connections' => [
        'sync' => ['driver' => 'sync'],
        'database' => [
            'driver' => 'database',
            'connection' => 'presto',
            'table' => 'bow_jobs',
            'queue' => 'sync',
            'retry_after' => 1800,
            'after_commit' => false,
        ],
        'redis' => [
            'driver' => 'redis',
            'queue' => 'sync',
            'retry_after' => 1800,
            'block_for' => 5,
            'client' => null,
            'host' => '127.0.0.1',
            'port' => 6379,
            'password' => null,
            'database' => 0,
            'timeout' => 1.0,
            'persistent' => false,
        ],
    ],

    'failed' => [
        'driver' => getenv('QUEUE_FAILED_DRIVER') ?: 'database',
        'connection' => getenv('QUEUE_DB_CONNECTION') ?: 'presto',
        'table' => 'bow_failed_jobs',
    ],
];
```

### Built-in driver

| Driver | Ý nghĩa | Ghi chú |
| --- | --- | --- |
| `sync` | Chạy job ngay trong request | Không cần worker |
| `null` | Bỏ qua job | Dùng cho test/no-op |
| `database` | Lưu vào bảng jobs | Cần worker |
| `redis` | Lưu vào Redis list/zset | Cần worker + Redis client |

## Switch driver

Không cần sửa code. Đổi `.env`:

```bash
QUEUE_CONNECTION=database   # sync, null, redis, hoặc alias/custom
QUEUE_NAME=sync
QUEUE_RETRY_AFTER=1800
```

Worker tự đọc connection và queue name từ config:

```bash
php witals queue:work
# tương đương: queue:work <QUEUE_CONNECTION> --queue=<queue của connection>
```

Hoặc override trực tiếp:

```bash
php witals queue:work redis --queue=sync --sleep=1 --max-tries=1
```

## Driver registry

`QueueManager` không còn `match` driver. Driver có thể được đăng ký bằng alias:

```php
$manager = $app->make(Witals\Framework\Queue\QueueManager::class);

$manager->extend('sqs', fn (array $config) => new App\Queue\SqsQueue(
    region: $config['region'],
    queue: $config['queue'],
));

$manager->extendFailedJobProvider('custom', fn (array $config) => new App\Queue\CustomFailedJobs());
```

`extend()` cũng có thể ghi đè built-in driver:

```php
$manager->extend('database', fn () => new App\Queue\DatabaseQueue());
```

### Các cách resolve driver

1. **Alias đã đăng ký** (`extend` / built-in).
2. **Class implement `QueueInterface`** trong config:
   ```php
   'connections' => [
       'sqs' => [
           'driver' => App\Queue\SqsQueue::class,
           'queue' => 'sync',
           'region' => 'ap-southeast-1',
       ],
   ],
   ```
3. **`factory` callable** trong config:
   ```php
   'connections' => [
       'custom' => [
           'driver' => 'ignored',
           'factory' => [App\Queue\CustomDriverFactory::class, 'create'],
           'queue' => 'sync',
       ],
   ],
   ```
4. **Callable driver**:
   ```php
   'driver' => fn (array $config, QueueManager $manager) => new App\Queue\CustomQueue(...),
   ```
5. **Instance** đã implement `QueueInterface`:
   ```php
   'driver' => new App\Queue\CustomQueue(...),
   ```

### Instantiate class

Khi driver là class, `QueueManager` sẽ thử các cách sau:

1. Bind trong container (`$app->make($class)`).
2. `public static function fromConfig(array $config, QueueManager $manager): self`.
3. Constructor nhận `array $config`.
4. Constructor nhận named arguments khớp key trong config.

Ví dụ constructor named:

```php
class SqsQueue implements QueueInterface
{
    public function __construct(
        public string $region,
        public string $queue = 'default',
    ) {
    }
}
```

Ví dụ `fromConfig`:

```php
class SqsQueue implements QueueInterface
{
    public static function fromConfig(array $config, QueueManager $manager): self
    {
        return new self(
            region: $config['region'],
            queue: $config['queue'] ?? 'default',
        );
    }
}
```

## Job

### Tạo job

```php
use Witals\Framework\Queue\Job;

final class SendWelcomeEmail extends Job
{
    public ?string $queue = 'mail';
    public ?int $maxTries = 3;
    public ?int $timeout = 60;
    public ?array $backoff = [10, 30, 60];

    public function __construct(
        private int $userId,
    ) {
    }

    public function handle(): void
    {
        // logic gửi email
    }

    public function failed(\Throwable $e): void
    {
        // xử lý khi job fail vĩnh viễn
    }

    public function displayName(): string
    {
        return 'send-welcome-email:' . $this->userId;
    }
}
```

### Queueable API

`Job` dùng trait `Queueable`, hỗ trợ:

- `onQueue(string $queue): self`
- `onConnection(string $connection): self`
- `delay(int|DateTimeInterface|DateInterval $delay): self`
- `middleware(): array`
- `timeout(): ?int`
- `maxTries(): ?int`
- `maxExceptions(): ?int`
- `backoff(): ?array`

### Push job

```php
$manager = $app->make(Witals\Framework\Queue\QueueManager::class);

// queue mặc định của job
$manager->push(new SendWelcomeEmail($userId));

// override queue
$manager->push((new SendWelcomeEmail($userId))->onQueue('high'), 'high');

// delay
$manager->later(60, new SendWelcomeEmail($userId));

// connection cụ thể
$manager->connection('redis')->push(new SendWelcomeEmail($userId));

// bulk
$manager->bulk([
    new SendWelcomeEmail(1),
    new SendWelcomeEmail(2),
]);
```

### Job trong SyncCore

`RunSyncJob` chỉ serialize ID của sync job:

```php
final class RunSyncJob extends Job
{
    public ?string $queue = 'sync';
    public ?int $maxTries = 1;

    public function __construct(private int $syncJobId) {}

    public function handle(): void
    {
        app(SyncEngine::class)->run($this->syncJobId);
    }
}
```

Worker tự resolve `SyncEngine` từ container trong process riêng, nên job payload nhỏ và an toàn.

## Worker

### Lệnh cơ bản

```bash
php witals queue:work [connection] [options]
```

Nếu không truyền `connection`, worker dùng `QUEUE_CONNECTION`.

### Options

| Option | Mặc định | Ý nghĩa |
| --- | --- | --- |
| `--queue` | queue của connection | Queue để listen |
| `--sleep` | `3` | Giây chờ khi queue rỗng |
| `--max-tries` | `0` | Số lần thử tối đa (`0` = không giới hạn) |
| `--backoff` | `0` | Giây chờ trước retry |
| `--timeout` | `60` | Số giây tối đa cho một child process |
| `--memory` | `128` | Giới hạn RAM (MB), worker tự thoát khi vượt |
| `--rest` | `0` | Giây chờ trước khi restart worker |

### Vòng lặp daemon

1. `pop()` job từ connection/queue.
2. Nếu có job: `runJob()`.
3. Nếu không có: `sleep(--sleep)`.
4. Nếu RAM vượt `--memory`: stop.
5. Nếu `--rest > 0`: restart sau số giây đó.

### Xử lý lỗi

- Job thành công: `delete()`.
- Job throw exception:
  - Nếu `maxTries > 0` và `attempts >= maxTries`: gọi `failed()`, log failed job, `delete()`.
  - Nếu còn retry: `release(backoff)`.
- Worker exception: log, sleep, kiểm tra memory.

### Failed jobs

```bash
php witals queue:failed
php witals queue:retry <id>
php witals queue:retry all
php witals queue:forget <id>
php witals queue:flush
```

Failed provider được resolve từ config `failed`:

```php
'failed' => [
    'driver' => 'database',   // database, null, hoặc alias/custom
    'connection' => 'presto',
    'table' => 'bow_failed_jobs',
],
```

Hoặc class:

```php
'failed' => [
    'driver' => App\Queue\CustomFailedJobs::class,
],
```

## FailedJobProviderInterface

```php
interface FailedJobProviderInterface
{
    public function log(string $connection, string $queue, string $payload, \Throwable $exception): string;
    public function all(): array;
    public function find(string $id): ?array;
    public function forget(string $id): bool;
    public function flush(): int;
}
```

## DatabaseQueue

### Schema

```sql
CREATE TABLE bow_jobs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    reserved_at INT NULL,
    available_at INT NOT NULL,
    created_at INT NOT NULL,
    INDEX (queue, reserved_at, available_at)
);
```

### Cơ chế

- `push()`: insert row `reserved_at = null`, `available_at = now`.
- `later()`: insert row với `available_at = now + delay`.
- `pop()`:
  1. Release các job reserved quá `retry_after`.
  2. Lấy job chưa reserved và `available_at <= now`.
  3. Mark reserved + tăng attempts.
- `deleteReserved()`: xoá row sau khi job xử lý xong.
- `releaseReserved()`: trả job về queue để retry.

### Lưu ý

- Lock không atomic (select rồi update), chỉ an toàn với **một worker**.
- Không chạy hai worker cùng queue nếu không có cơ chế lock khác.
- `retry_after` phải lớn hơn thời gian job chạy lâu nhất.

## RedisQueue

### Key pattern

```
queues:{queue}              # list job payload
queues:{queue}:delayed      # zset job payload theo available_at
```

### Cơ chế

- `push()`: `RPUSH queues:{queue}`.
- `later()`: `ZADD queues:{queue}:delayed available_at payload`.
- `pop()`:
  1. Migrate expired delayed jobs sang list.
  2. `BLPOP queues:{queue} block_for`.
- `release()`: trả về list hoặc delayed zset theo delay.

### Redis client

`client` có thể là:

- object Redis client,
- callable factory,
- class string,
- `null`: auto-detect `ext-redis` hoặc `predis/predis`.

Config Redis:

```php
'redis' => [
    'driver' => 'redis',
    'queue' => 'sync',
    'retry_after' => 1800,
    'block_for' => 5,
    'client' => null,
    'host' => '127.0.0.1',
    'port' => 6379,
    'password' => null,
    'database' => 0,
    'timeout' => 1.0,
    'persistent' => false,
],
```

## Failed jobs table

```sql
CREATE TABLE bow_failed_jobs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    connection VARCHAR(255),
    queue VARCHAR(255),
    payload LONGTEXT,
    exception LONGTEXT,
    failed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## Middleware

Job có thể khai báo middleware:

```php
public function middleware(): array
{
    return [
        App\Queue\Middleware\RateLimited::class,
        function (object $job, callable $next) {
            // before
            $next($job);
            // after
        },
    ];
}
```

Worker sẽ chạy pipeline middleware trước `handle()`.

## Logging

`QueueManager` hỗ trợ logger:

```php
$manager->setLogger($app->make(Psr\Log\LoggerInterface::class));
```

`QueueWorkCommand` tự bind logger nếu container có `Psr\Log\LoggerInterface`.

Worker log các event:
- `Processing job: ...`
- `Job processed: ...`
- `Job failed: ...`
- `Job released for retry: ...`
- `Job deleted after max tries: ...`

## Testing

### Sync driver

Dùng `sync` driver để job chạy ngay trong test:

```php
'connections' => [
    'sync' => ['driver' => 'sync'],
],
'default' => 'sync',
```

### Null driver

Dùng `null` driver để bỏ qua job:

```php
'connections' => [
    'null' => ['driver' => 'null'],
],
'default' => 'null',
```

### Fake driver

```php
$manager->extend('fake', fn () => new FakeQueue());
```

## Best practices

1. Job phải serializable: chỉ lưu ID, không lưu object lớn/database connection.
2. `maxTries` nên nhỏ cho job không idempotent.
3. Job nên idempotent nếu bật retry.
4. Không chạy hai worker cùng database queue.
5. Restart worker sau deploy.
6. Dùng `--rest` để tránh rò rỉ bộ nhớ.
7. Dùng `--memory` để worker tự thoát an toàn.
8. Failed job chỉ retry khi job idempotent.

## Known limitations

1. Database lock không atomic.
2. `SyncEngine::run()` chưa hỗ trợ resume job một phần.
3. Redis client phải cung cấp thủ công nếu không có ext-redis/predis.
4. `QueueManager` cache connection theo tên; đổi config runtime cần `purge()`.
5. Job payload dùng `serialize()`, không hỗ trợ closure trong job.

## Files liên quan

- `framework/witals/src/Queue/QueueManager.php`
- `framework/witals/src/Queue/QueueServiceProvider.php`
- `framework/witals/src/Queue/Worker.php`
- `framework/witals/src/Queue/Job.php`
- `framework/witals/src/Queue/Contracts/QueueInterface.php`
- `framework/witals/src/Queue/Contracts/JobInterface.php`
- `framework/witals/src/Queue/Drivers/DatabaseQueue.php`
- `framework/witals/src/Queue/Drivers/RedisQueue.php`
- `framework/witals/src/Queue/Drivers/SyncQueue.php`
- `framework/witals/src/Queue/Drivers/NullQueue.php`
- `framework/witals/src/Queue/Console/QueueWorkCommand.php`
- `app/Providers/QueueServiceProvider.php`
- `app/Queue/QueueManager.php`
- `app/Queue/DatabaseQueue.php`
- `app/Queue/DatabaseFailedJobProvider.php`
- `config/queue.php`
- `modules/SyncCore/Jobs/RunSyncJob.php`
- `modules/SyncCore/Engine/SyncEngine.php`
- `tests/Unit/QueueManagerTest.php`
