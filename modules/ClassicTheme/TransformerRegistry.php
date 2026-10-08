<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\ClassicTheme;

use PrestoWorld\Modules\ClassicTheme\Transformers\ClassTransformer;
use PrestoWorld\Modules\ClassicTheme\Transformers\FunctionTransformer;
use PrestoWorld\Modules\ClassicTheme\Transformers\TransformerInterface;

/**
 * Lazy, O(1)-per-name transformer resolver.
 *
 * Older versions enumerated every transformer file on boot (directory walk +
 * reflection + instantiation), which made the cost scale with the total number
 * of transformers. This registry instead resolves a transformer the moment its
 * function/class is actually used:
 *
 *   1. explicit registrations win (registerInstance()/overrides.php),
 *   2. otherwise the class is derived from the name by convention:
 *      "esc_html" -> Functions\EscHtmlTransformer,
 *   3. class_exists() lets the autoloader load exactly one file.
 *
 * The resolved instance is memoised, so repeated calls are a plain array hit.
 * Runtime cost therefore depends only on how many transformers a request uses,
 * never on how many exist in total.
 */
class TransformerRegistry
{
    private const PREFIX = 'PrestoWorld\\Modules\\ClassicTheme\\Transformers\\';
    private const SUFFIX = 'Transformer';
    private const FUNCTION_DIR = 'Functions';
    private const CLASS_DIR = 'Classes';

    /** @var array<string, TransformerInterface> resolved instances keyed by handles() name */
    private static array $instances = [];

    /** @var array<string, string> explicitly registered name => FQCN */
    private static array $registered = [];

    /**
     * name => relative class ("Functions\\EscHtml__Transformer") for names that
     * do not follow the naming convention. Tiny and independent of the total
     * transformer count.
     *
     * @var array<string, string>|null
     */
    private static ?array $overrides = null;

    public static function register(string $transformerClass): void
    {
        if (!is_subclass_of($transformerClass, TransformerInterface::class)) {
            return;
        }

        $reflector = new \ReflectionClass($transformerClass);

        if ($reflector->isAbstract() || $reflector->isInstantiable() === false) {
            return;
        }

        self::registerInstance($reflector->newInstance());
    }

    public static function registerInstance(TransformerInterface $instance): void
    {
        $name = $instance->handles();
        self::$instances[$name] = $instance;
        self::$registered[$name] = $instance::class;
    }

    /**
     * Dispatch a WordPress function name to its (lazily loaded) transformer.
     *
     * @param array<array-key, mixed> $args
     */
    public static function call(string $function, array $args): mixed
    {
        $instance = self::resolve($function, self::FUNCTION_DIR);

        if (!$instance instanceof FunctionTransformer) {
            return null;
        }

        return $instance->handle(...$args);
    }

    /**
     * Define a single WordPress class (Walker, WP_Customize_Manager, ...) on demand.
     */
    public static function define(string $name): void
    {
        $instance = self::resolve($name, self::CLASS_DIR);

        if ($instance instanceof ClassTransformer) {
            $instance->define();
        }
    }

    /**
     * Resolve a transformer once and memoise it; results that cannot be
     * resolved are not cached, so a later retry still sees the real answer.
     */
    private static function resolve(string $name, string $dir): ?TransformerInterface
    {
        if (isset(self::$instances[$name])) {
            return self::$instances[$name];
        }

        $instance = self::instantiate($name, $dir);

        if ($instance !== null) {
            self::$instances[$name] = $instance;
        }

        return $instance;
    }

    public static function defineClasses(): void
    {
        foreach (self::$instances as $instance) {
            if ($instance instanceof ClassTransformer) {
                $instance->define();
            }
        }
    }

    public static function reset(): void
    {
        self::$instances = [];
        self::$registered = [];
        self::$overrides = null;
    }

    public static function hasFunction(string $name): bool
    {
        return self::resolve($name, self::FUNCTION_DIR) instanceof FunctionTransformer;
    }

    public static function hasClass(string $name): bool
    {
        return self::resolve($name, self::CLASS_DIR) instanceof ClassTransformer;
    }

    /**
     * Only used by the stub generator, never on the request path.
     */
    public static function registerFromDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $className = self::fileToClassName($file->getPathname(), $directory);

            if ($className !== null && is_subclass_of($className, TransformerInterface::class)) {
                $reflector = new \ReflectionClass($className);

                if (!$reflector->isAbstract()) {
                    self::registerInstance(new $className());
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    public static function getRegisteredFunctions(): array
    {
        return array_keys(array_filter(
            self::$instances,
            static fn (TransformerInterface $instance): bool => $instance instanceof FunctionTransformer,
        ));
    }

    /**
     * @return list<string>
     */
    public static function getRegisteredClasses(): array
    {
        return array_keys(array_filter(
            self::$instances,
            static fn (TransformerInterface $instance): bool => $instance instanceof ClassTransformer,
        ));
    }

    /**
     * Build the override table by comparing registered classes against the
     * naming convention. Used by the generator to keep overrides.php in sync.
     *
     * @return array<string, string>
     */
    public static function exportOverrides(): array
    {
        $overrides = [];

        foreach (self::$instances as $name => $instance) {
            $class = $instance::class;
            $short = substr($class, (int) strrpos($class, '\\') + 1);
            $dir = str_contains($class, '\\' . self::FUNCTION_DIR . '\\') ? self::FUNCTION_DIR : self::CLASS_DIR;

            if ($short !== self::studly($name) . self::SUFFIX) {
                $overrides[$name] = $dir . '\\' . $short;
            }
        }

        return $overrides;
    }

    public static function generateStubs(): string
    {
        $stubs = "<?php\n\n";
        $stubs .= "declare(strict_types=1);\n\n";
        $stubs .= "// This file is auto-generated by 'php witals presto:generate-stubs'.\n";
        $stubs .= "// Do not edit manually. Add/modify transformers in Transformers/ directory.\n\n";

        $functionNames = self::getRegisteredFunctions();
        sort($functionNames);

        foreach ($functionNames as $name) {
            $stubs .= self::generateFunctionStub($name);
        }

        $classNames = self::getRegisteredClasses();
        sort($classNames);

        foreach ($classNames as $name) {
            $stubs .= self::generateClassStub($name);
        }

        return $stubs;
    }

    private static function instantiate(string $name, string $dir): ?TransformerInterface
    {
        $class = self::classFor($name, $dir);

        if ($class === null) {
            return null;
        }

        $instance = new $class();

        return $instance instanceof TransformerInterface ? $instance : null;
    }

    private static function classFor(string $name, string $dir): ?string
    {
        if (isset(self::$registered[$name])) {
            return class_exists(self::$registered[$name]) ? self::$registered[$name] : null;
        }

        $overrides = self::overrides();

        if (isset($overrides[$name])) {
            $class = self::PREFIX . $overrides[$name];

            return class_exists($class) ? $class : null;
        }

        $class = self::PREFIX . $dir . '\\' . self::studly($name) . self::SUFFIX;

        return class_exists($class) ? $class : null;
    }

    /**
     * @return array<string, string>
     */
    private static function overrides(): array
    {
        if (self::$overrides === null) {
            $file = __DIR__ . '/Transformers/overrides.php';
            $data = is_file($file) ? require $file : [];

            if (!is_array($data)) {
                $data = [];
            }

            /** @var array<string, string> $data */
            self::$overrides = $data;
        }

        return self::$overrides;
    }

    private static function studly(string $name): string
    {
        $result = '';

        foreach (explode('_', $name) as $part) {
            if ($part === '') {
                continue;
            }

            $result .= ucfirst(strtolower($part));
        }

        return $result;
    }

    private static function fileToClassName(string $filePath, string $baseDir): ?string
    {
        $relativePath = str_replace($baseDir, '', $filePath);
        $relativePath = str_replace('\\', '/', $relativePath);
        $relativePath = ltrim($relativePath, '/');
        $relativePath = (string) preg_replace('/\.php$/', '', $relativePath);

        // File names match their class names verbatim (PSR-4), so do not
        // "phpize" them — that would merge e.g. EscHtml__Transformer into
        // EscHtmlTransformer and lose the esc_html__ transformer.
        $className = self::PREFIX . str_replace('/', '\\', $relativePath);

        return class_exists($className) ? $className : null;
    }

    private static function generateFunctionStub(string $name): string
    {
        $safeName = var_export($name, true);

        return <<<PHP
if (!function_exists('{$name}')) {
    function {$name}(mixed ...\$args): mixed
    {
        return \\PrestoWorld\\Modules\\ClassicTheme\\TransformerRegistry::call({$safeName}, \$args);
    }
}

PHP;
    }

    private static function generateClassStub(string $name): string
    {
        $safeName = var_export($name, true);

        return <<<PHP
if (!class_exists('{$name}', false)) {
    \\PrestoWorld\\Modules\\ClassicTheme\\TransformerRegistry::define({$safeName});
}

PHP;
    }
}