<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cycle\Database\DatabaseProviderInterface;
use PHPUnit\Framework\TestCase;
use App\Foundation\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class ApplicationTest extends TestCase
{
    /**
     * Cùng nguồn sự thật với EnsureInstalledMiddleware/InstallController:
     * `{prefix}options` có `presto_installed = 1` hay không.
     *
     * Hai test dưới đây từng hard-code trạng thái "chưa cài", nên fail trên
     * một instance đã cài (đúng như môi trường dev). Giờ kỳ vọng được suy ra
     * từ chính DB, đúng ở cả hai trạng thái.
     */
    private function isInstalled(Application $app): bool
    {
        try {
            /** @var DatabaseProviderInterface $dbal */
            $dbal = $app->make(DatabaseProviderInterface::class);
            $db = $dbal->database();

            $tablePrefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            $optionsTable = $tablePrefix . 'options';

            if (!$db->hasTable($optionsTable)) {
                return false;
            }

            $row = $db->select('option_value')
                ->from($optionsTable)
                ->where('option_name', 'presto_installed')
                ->run()
                ->fetch();

            return is_array($row) && ($row['option_value'] ?? null) === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    public function test_application_can_handle_request()
    {
        $app = new Application(dirname(__DIR__, 2));

        $request = new Request('GET', '/install');

        $response = $app->handle($request);

        $this->assertInstanceOf(Response::class, $response);

        if ($this->isInstalled($app)) {
            // Đã cài: installer chuyển về /login.
            $this->assertEquals(302, $response->getStatusCode());
            $this->assertEquals('/login', $response->getHeader('Location'));

            return;
        }

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_uninstalled_application_redirects_to_installer()
    {
        $app = new Application(dirname(__DIR__, 2));

        if ($this->isInstalled($app)) {
            $this->markTestSkipped('App is already installed — / redirects to the dashboard, not /install.');
        }

        $request = new Request('GET', '/');

        $response = $app->handle($request);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/install', $response->getHeader('Location'));
    }
}