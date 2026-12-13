<?php

declare(strict_types=1);

namespace Tests\Unit\WpRest;

use App\Foundation\Application;
use App\Http\Controllers\SiteEditorController;
use App\Http\Controllers\WpRest\TemplatesController;
use PHPUnit\Framework\TestCase;
use PrestoWorld\WpRest\LayeredGutenbergTemplateSource;
use Witals\Framework\Auth\AuthContext;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;

final class GutenbergTemplateLayersTest extends TestCase
{
    private string $tempDir;
    private string $themeDir;
    private string $storageDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . '/pw_gutenberg_layers_' . bin2hex(random_bytes(4));
        $this->themeDir = $this->tempDir . '/themes/timeless';
        $this->storageDir = $this->tempDir . '/storage/contexts';

        mkdir($this->themeDir . '/templates', 0777, true);
        mkdir($this->themeDir . '/parts', 0777, true);
        mkdir($this->storageDir . '/parts', 0777, true);

        file_put_contents($this->themeDir . '/templates/home.html', '<p>Theme Home</p>');
        file_put_contents($this->themeDir . '/templates/single.html', '<p>Theme Single</p>');
        file_put_contents($this->themeDir . '/templates/index.html', '<p>Theme Index</p>');
        file_put_contents($this->themeDir . '/parts/header.html', '<header>Theme Header</header>');
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
        parent::tearDown();
    }

    public function test_prestoworld_layered_source_prefers_storage_over_theme(): void
    {
        $source = new LayeredGutenbergTemplateSource($this->themeDir, $this->storageDir);

        $this->assertSame('<p>Theme Home</p>', $source->findTemplate('home')?->content);
        $this->assertSame('<header>Theme Header</header>', $source->findPart('header')?->content);

        file_put_contents($this->storageDir . '/home.html', '<p>Storage Home</p>');
        file_put_contents($this->storageDir . '/parts/header.html', '<header>Storage Header</header>');

        $this->assertSame('<p>Storage Home</p>', $source->findTemplate('home')?->content);
        $this->assertSame('<header>Storage Header</header>', $source->findPart('header')?->content);
    }

    public function test_templates_controller_accepts_double_slash_single_slash_and_bare_slug(): void
    {
        $app = $this->makeTestApp();
        $controller = new TemplatesController($app);

        foreach (['timeless//home', 'timeless/home', 'home'] as $id) {
            $req = new Request('GET', '/wp-json/wp/v2/templates/' . $id);
            $res = $controller->show($req, $id);
            $this->assertSame(200, $res->getStatusCode(), "Failed for id=$id");
            $data = json_decode($res->getContent(), true);
            $this->assertSame('timeless//home', $data['id'] ?? null);
            $this->assertSame('<p>Theme Home</p>', $data['content']['raw'] ?? null);
        }

        // Mismatched theme id returns 404
        $badReq = new Request('GET', '/wp-json/wp/v2/templates/other//home');
        $badRes = $controller->show($badReq, 'other//home');
        $this->assertSame(404, $badRes->getStatusCode());
    }

    public function test_site_editor_controller_canonicalizes_bare_post_id_and_resolves_rendered_template(): void
    {
        $app = $this->makeTestApp();
        $auth = new AuthContext();
        $auth->start(new class implements TokenInterface {
            public function getId(): string { return 'tok1'; }
            public function getPayload(): array { return ['user_id' => '1', 'role' => 'admin', 'name' => 'Admin']; }
            public function isExpired(): bool { return false; }
            public function getExpiresAt(): ?\DateTimeInterface { return null; }
        });

        $ctrl = new SiteEditorController($app, $auth);

        // Bare ?postType=wp_template&postId=home -> canonical timeless//home
        $resHome = $ctrl->show(
            new Request('GET', '/site-editor/home', [], ['postType' => 'wp_template', 'postId' => 'home']),
            null,
            'home',
        );
        $this->assertSame(200, $resHome->getStatusCode());
        $this->assertStringContainsString('var targetPostId = "timeless//home";', $resHome->getContent());

        // Context "post" maps to rendered template "single"
        $resPost = $ctrl->show(new Request('GET', '/site-editor/post'), null, 'post');
        $this->assertSame(200, $resPost->getStatusCode());
        $this->assertStringContainsString('var targetPostId = "timeless//single";', $resPost->getContent());
    }

    public function test_site_editor_injects_theme_stylesheet_into_canvas_assets(): void
    {
        mkdir($this->themeDir . '/assets/css/dist', 0777, true);
        file_put_contents($this->themeDir . '/assets/css/dist/theme.css', 'body{color:#111}');

        $app = $this->makeTestApp();
        $auth = new AuthContext();
        $auth->start(new class implements TokenInterface {
            public function getId(): string { return 'tok1'; }
            public function getPayload(): array { return ['user_id' => '1', 'role' => 'admin', 'name' => 'Admin']; }
            public function isExpired(): bool { return false; }
            public function getExpiresAt(): ?\DateTimeInterface { return null; }
        });

        $ctrl = new SiteEditorController($app, $auth);
        $response = $ctrl->show(new Request('GET', '/site-editor/home'), null, 'home');
        $content = $response->getContent();

        // The editor canvas is an iframe with its own document: the theme
        // stylesheet has to be declared through __unstableResolvedAssets or
        // the template renders unstyled.
        $this->assertStringContainsString('__unstableResolvedAssets', $content);
        $this->assertStringContainsString('/themes/timeless/assets/css/dist/theme.css', $content);
    }

    private function makeTestApp(): Application
    {
        $themeDir = $this->themeDir;
        $storageBase = $this->tempDir;

        return new class($storageBase, $themeDir) extends Application {
            public function __construct(
                string $basePath,
                private string $testThemeDir,
            ) {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'theme.active' => 'timeless',
                    'theme.path' => $this->testThemeDir,
                    default => $default,
                };
            }
        };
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
