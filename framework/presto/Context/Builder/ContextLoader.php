<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\ContextBuilder;

use Presto\Context\Loader as BaseLoader;

/**
 * ContextLoader — extends \\Presto\\Context\\Loader với khả năng đổi theme
 * động (per-subsite / per-context-type).
 *
 * Kế thừa toàn bộ kiến trúc context loader từ framework/presto/Context,
 * sử dụng gutenberg-core (BlockRenderer + BlockParser) để parse và render
 * layout.html (STORAGE → THEME → fallback).
 *
 * Hỗ trợ setThemeDir()/getThemeDir() để đổi theme directory tại runtime
 * (ví dụ mỗi subsite có theme WordPress riêng).
 */
class ContextLoader extends BaseLoader
{
    public function __construct(
        BlockRegistry $blocks,
        string $storageDir,
        string $themeDir = '',
    ) {
        parent::__construct($blocks, $storageDir, $themeDir);
    }

    /**
     * Đổi theme directory tại runtime (ví dụ mỗi subsite có theme riêng).
     */
    public function setThemeDir(string $themeDir): void
    {
        $this->themeDir = $themeDir;
    }

    /**
     * Lấy theme directory hiện tại.
     *
     * @return string
     */
    public function getThemeDir(): string
    {
        return $this->themeDir;
    }

    /**
     * Lấy storage directory hiện tại.
     *
     * @return string
     */
    public function getStorageDir(): string
    {
        return $this->storageDir;
    }
}
