<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\ClassicTheme;

use PrestoWorld\Modules\ClassicTheme\TransformerRegistry;

class FunctionsLoader
{
    private string $themePath;

    private bool $loaded = false;

    private bool $stubsLoaded = false;

    private array $loadedFiles = [];

    public function __construct(string $themePath)
    {
        $this->themePath = rtrim($themePath, '/');
    }

    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;

        putenv('PW_THEME_DIR=' . $this->themePath);
        $this->configureLegacyTheme();
        $this->loadTransformers();
        $this->loadStubs();

        $functionsFile = $this->themePath . '/functions.php';

        if (file_exists($functionsFile)) {
            $this->loadFile($functionsFile);
        }

        // Mark as loaded even if the file failed — partial loading may have
        // registered some functions/classes before the error.
        $this->loaded = true;
    }

    /**
     * Point the Core legacy layer (get_template_directory/get_stylesheet_directory)
     * at the classic theme being loaded. The global shims resolve those calls
     * through PrestoWorld\Core\ThemeManager, which reads Config/SiteInfo.
     */
    private function configureLegacyTheme(): void
    {
        if (!class_exists(\PrestoWorld\Core\Config::class)) {
            return;
        }

        $themePath = rtrim($this->themePath, '/');
        $name = basename($themePath);

        \PrestoWorld\Core\Config::set('theme_dir', dirname($themePath));
        \PrestoWorld\Core\Config::set('template', $name);
        \PrestoWorld\Core\Config::set('stylesheet', $name);
    }

    public function loadTransformers(): void
    {
        // Transformers are resolved lazily by TransformerRegistry on first use,
        // so there is nothing to enumerate or register here.
    }

    public function loadStubs(): void
    {
        if ($this->stubsLoaded) {
            return;
        }

        $this->stubsLoaded = true;
        $stubsFile = __DIR__ . '/wp-stubs.php';

        if (file_exists($stubsFile)) {
            $this->loadFile($stubsFile);
        }
    }

    public function isLoaded(): bool
    {
        return $this->loaded;
    }

    public function reset(): void
    {
        $this->loaded = false;
        $this->loadedFiles = [];
    }

    public function requireOnce(string $path): void
    {
        $realPath = realpath($path);

        if ($realPath === false) {
            return;
        }

        if (in_array($realPath, $this->loadedFiles, true)) {
            return;
        }

        $this->loadedFiles[] = $realPath;
        $this->loadFile($realPath);
    }

    private function loadFile(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        $themePath = $this->themePath;

        try {
            (function () use ($path, $themePath) {
                require $path;
            })();
        } catch (\Throwable $e) {
            // Theme functions.php may depend on WordPress not being available
            // in non-WP contexts. Partial loading is acceptable — some
            // functions/classes may still have been defined before the error.
        }
    }
}
