<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Witals\Framework\Application;
use Witals\Framework\Console\Commands\ModulePublishCommand;
use Witals\Framework\Module\ModulePublisher;

class ModulePublisherTest extends TestCase
{
    private string $baseDir;
    private Application $app;
    /** @var callable|null */
    private $savedErrorHandler;
    /** @var callable|null */
    private $savedExceptionHandler;

    protected function setUp(): void
    {
        $this->baseDir = sys_get_temp_dir() . '/module_publish_test_' . uniqid();
        mkdir($this->baseDir . '/config', 0755, true);
        mkdir($this->baseDir . '/database/migrations', 0755, true);
        mkdir($this->baseDir . '/modules/Foo/config', 0755, true);
        mkdir($this->baseDir . '/modules/Foo/migrations', 0755, true);
        mkdir($this->baseDir . '/modules/Bar', 0755, true);

        file_put_contents($this->baseDir . '/modules/Foo/config/foo.php', "<?php return ['a' => 1];\n");
        file_put_contents($this->baseDir . '/modules/Foo/migrations/001_x.php', "<?php return [];\n");

        $this->savedErrorHandler = set_error_handler(null);
        $this->savedExceptionHandler = set_exception_handler(null);
        $this->app = new Application($this->baseDir);
    }

    protected function tearDown(): void
    {
        set_error_handler($this->savedErrorHandler);
        set_exception_handler($this->savedExceptionHandler);
        $this->removeDirectory($this->baseDir);
    }

    public function testSourcesFindsOnlyModulesWithAssets(): void
    {
        $publisher = new ModulePublisher($this->app, [$this->baseDir . '/modules']);

        $this->assertSame([$this->baseDir . '/modules/Foo'], $publisher->sources(ModulePublisher::KIND_CONFIG));
        $this->assertSame([$this->baseDir . '/modules/Foo'], $publisher->sources(ModulePublisher::KIND_MIGRATION));
        $this->assertSame([$this->baseDir . '/modules'], $publisher->modulePaths());

        $defaulted = new ModulePublisher($this->app);
        $this->assertSame(
            [
                $this->app->basePath('modules'),
                $this->app->basePath('framework/witals/modules'),
                $this->app->basePath('framework/presto/modules'),
            ],
            $defaulted->modulePaths(),
        );
    }

    public function testPublishCopiesIntoRoot(): void
    {
        $report = $this->publisher()->publishAll(false);

        $this->assertSame(['Foo/foo.php'], $report['config']['copied']);
        $this->assertSame(['Foo/001_x.php'], $report['migrations']['copied']);
        $this->assertSame(
            "<?php return ['a' => 1];\n",
            file_get_contents($this->baseDir . '/config/foo.php'),
        );
        $this->assertFileExists($this->baseDir . '/database/migrations/001_x.php');
    }

    public function testPublishSkipsExistingUnlessForced(): void
    {
        $this->publisher()->publishAll(false);

        file_put_contents($this->baseDir . '/modules/Foo/config/foo.php', "<?php return ['a' => 2];\n");

        $skipped = $this->publisher()->publishAll(false);
        $this->assertSame(['Foo/foo.php'], $skipped['config']['skipped']);
        $this->assertSame([], $skipped['config']['copied']);
        $this->assertSame(
            "<?php return ['a' => 1];\n",
            file_get_contents($this->baseDir . '/config/foo.php'),
        );

        $forced = $this->publisher()->publishAll(true);
        $this->assertSame(['Foo/foo.php'], $forced['config']['overwritten']);
        $this->assertSame(
            "<?php return ['a' => 2];\n",
            file_get_contents($this->baseDir . '/config/foo.php'),
        );
    }

    public function testCreatesTargetDirectoriesWhenMissing(): void
    {
        rmdir($this->baseDir . '/config');

        $this->publisher()->publishConfigs(false);

        $this->assertFileExists($this->baseDir . '/config/foo.php');
    }

    public function testCommandPublishesAndReportsStatus(): void
    {
        $command = new ModulePublishCommand($this->app);

        ob_start();
        $exit = $command->handle(['--force']);
        $output = (string) ob_get_clean();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[config]', $output);
        $this->assertStringContainsString('copied      Foo/foo.php', $output);
        $this->assertStringContainsString('[migrations]', $output);
        $this->assertFileExists($this->baseDir . '/config/foo.php');
    }

    public function testCommandHonoursConfigOnlyFlag(): void
    {
        $command = new ModulePublishCommand($this->app);

        ob_start();
        $exit = $command->handle(['--config']);
        $output = (string) ob_get_clean();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[config]', $output);
        $this->assertStringNotContainsString('[migrations]', $output);
        $this->assertFileDoesNotExist($this->baseDir . '/database/migrations/001_x.php');
    }

    private function publisher(): ModulePublisher
    {
        return new ModulePublisher($this->app, [$this->baseDir . '/modules']);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $entries = scandir($dir) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }
}
