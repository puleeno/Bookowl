<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\ContextLoader;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\ContextLoader\BookPressGutenbergTemplateSource;
use PrestoWorld\Modules\BookPress\ContextLoader\BookPressThemeRepository;
use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\BookPress\BookPressTemplateRepository;

final class BookPressTemplatesTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;
    private BookPressTemplateRepository $repo;
    private string $tempDir;
    private string $themeDir;
    private string $storageDir;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 4);
        $migration = require $root . '/modules/BookPress/Migrations/016_bookpress_templates.php';
        $migration->up($this->db, self::PREFIX);

        $this->repo = new BookPressTemplateRepository($this->db, self::PREFIX);

        $this->tempDir = sys_get_temp_dir() . '/bp_templates_test_' . bin2hex(random_bytes(4));
        $this->themeDir = $this->tempDir . '/themes/timeless';
        $this->storageDir = $this->tempDir . '/storage/contexts';

        mkdir($this->themeDir . '/templates', 0777, true);
        mkdir($this->themeDir . '/parts', 0777, true);
        mkdir($this->storageDir, 0777, true);

        file_put_contents($this->themeDir . '/templates/home.html', '<p>Theme Home</p>');
        file_put_contents($this->themeDir . '/parts/header.html', '<header>Theme Header</header>');
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
        parent::tearDown();
    }

    public function test_database_overrides_are_isolated_by_subsite_and_theme(): void
    {
        $this->repo->saveTemplate(
            'biz1',
            '1',
            'cheephub',
            'timeless',
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            'home',
            '<p>Cheephub Timeless Home</p>',
        );

        $this->repo->saveTemplate(
            'biz1',
            '2',
            'otherstore',
            'timeless',
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            'home',
            '<p>Otherstore Timeless Home</p>',
        );

        $this->repo->saveTemplate(
            'biz1',
            '1',
            'cheephub',
            'twentytwentyfive',
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            'home',
            '<p>Cheephub TT5 Home</p>',
        );

        $a = $this->repo->findTemplate('cheephub', 'timeless', BookPressTemplateRepositoryInterface::TYPE_TEMPLATE, 'home');
        $b = $this->repo->findTemplate('otherstore', 'timeless', BookPressTemplateRepositoryInterface::TYPE_TEMPLATE, 'home');
        $c = $this->repo->findTemplate('cheephub', 'twentytwentyfive', BookPressTemplateRepositoryInterface::TYPE_TEMPLATE, 'home');

        $this->assertSame('<p>Cheephub Timeless Home</p>', $a['content'] ?? null);
        $this->assertSame('<p>Otherstore Timeless Home</p>', $b['content'] ?? null);
        $this->assertSame('<p>Cheephub TT5 Home</p>', $c['content'] ?? null);
    }

    public function test_bookpress_theme_repository_uses_db_first_then_theme_without_touching_global_storage(): void
    {
        // Put a file in global storage to verify BookPressThemeRepository ignores it.
        file_put_contents($this->storageDir . '/home.html', '<p>Global Storage Home</p>');

        $themeRepo = new BookPressThemeRepository(
            $this->themeDir,
            'timeless',
            $this->storageDir,
            'cheephub',
            'biz1',
            '1',
            $this->repo,
        );

        // Before DB save: falls back to theme default, ignoring global storage.
        $this->assertFalse($themeRepo->hasTemplateOverride('home'));
        $this->assertSame('<p>Theme Home</p>', $themeRepo->templateContent('home'));

        // Write to DB via BookPressThemeRepository.
        $this->assertTrue($themeRepo->writeTemplate('home', '<p>DB Edited Home</p>'));
        $this->assertTrue($themeRepo->hasTemplateOverride('home'));
        $this->assertSame('<p>DB Edited Home</p>', $themeRepo->templateContent('home'));
        // Global storage was untouched.
        $this->assertSame('<p>Global Storage Home</p>', file_get_contents($this->storageDir . '/home.html'));

        // Delete DB override -> reverts to theme default.
        $this->assertTrue($themeRepo->deleteTemplate('home'));
        $this->assertFalse($themeRepo->hasTemplateOverride('home'));
        $this->assertSame('<p>Theme Home</p>', $themeRepo->templateContent('home'));
    }

    public function test_bookpress_gutenberg_template_source_resolves_db_part_before_theme_part(): void
    {
        $source = new BookPressGutenbergTemplateSource('cheephub', 'timeless', $this->themeDir, $this->repo);

        $this->assertSame('<header>Theme Header</header>', $source->findPart('header')?->content);

        $this->repo->saveTemplate(
            'biz1',
            '1',
            'cheephub',
            'timeless',
            BookPressTemplateRepositoryInterface::TYPE_PART,
            'header',
            '<header>DB Header</header>',
            ['area' => 'header', 'title' => 'Header'],
        );

        $part = $source->findPart('header');
        $this->assertNotNull($part);
        $this->assertSame('<header>DB Header</header>', $part->content);
        $this->assertSame('header', $part->area);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
