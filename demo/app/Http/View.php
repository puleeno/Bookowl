<?php

declare(strict_types=1);

namespace Bookowl\Demo\Http;

use RuntimeException;

/**
 * View layer — tương đương Stempler/Witals View\Factory nhưng dùng PHP thuần.
 * File trong resources/views/, hỗ trợ truyền biến qua extract + $view.
 */
final class View
{
    public function __construct(private string $basePath)
    {
    }

    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        $view = $data;

        ob_start();

        (static function (string $__file, array $view): void {
            extract($view, EXTR_SKIP);
            require $__file;
        })($file, $view);

        return (string) ob_get_clean();
    }

    public function exists(string $template): bool
    {
        return is_file($this->basePath . '/' . str_replace('.', '/', $template) . '.php');
    }

    private function resolve(string $template): string
    {
        $file = $this->basePath . '/' . str_replace('.', '/', $template) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('Không tìm thấy view: ' . $template);
        }

        return $file;
    }
}
