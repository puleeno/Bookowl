<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Slug;
use PHPUnit\Framework\TestCase;

class SlugTest extends TestCase
{
    public function testVietnameseTitleBecomesAsciiSlug(): void
    {
        $this->assertSame('de-kiem-tra-hoc-ki-1', Slug::make('Đề Kiểm Tra Học Kì 1'));
        $this->assertSame('ca-phe-sua-da', Slug::make('Cà phê sữa đá'));
        $this->assertSame('duong-den', Slug::make('Đường Đen'));
        $this->assertSame('sach-tieng-viet', Slug::make('Sách Tiếng Việt'));
    }

    public function testCollapsesWhitespaceAndDashes(): void
    {
        $this->assertSame('a-b-c', Slug::make('a -- b--c'));
        $this->assertSame('spaces-inside', Slug::make('  spaces   inside  '));
        $this->assertSame('mot-hai-ba', Slug::make('--mót--hai---ba--'));
    }

    public function testKeepsAlphanumerics(): void
    {
        $this->assertSame('1984', Slug::make('1984'));
        $this->assertSame('top-10-sach', Slug::make('Top 10 Sách'));
    }

    public function testEmptyAndSymbolOnlyInput(): void
    {
        $this->assertSame('', Slug::make(''));
        $this->assertSame('', Slug::make('---'));
        $this->assertSame('', Slug::make('!!! ???'));
    }

    public function testIsIdempotent(): void
    {
        $once = Slug::make('Đề Kiểm Tra Học Kì 1');
        $this->assertSame($once, Slug::make($once));
        $this->assertSame('lich-dai-dac-biet-2026-sbh', Slug::make(Slug::make('Lịch Đại Đặc Biệt 2026 SBH')));
    }

    public function testUniqueAppendsSuffixes(): void
    {
        $used = [];

        $this->assertSame('abc', Slug::unique('abc', $used));
        $this->assertSame('abc-2', Slug::unique('abc', $used));
        $this->assertSame('abc-3', Slug::unique('abc', $used));
        $this->assertSame('other', Slug::unique('other', $used));
        $this->assertSame(['abc' => true, 'abc-2' => true, 'abc-3' => true, 'other' => true], $used);
    }

    public function testUniqueSkipsCollisionsWithPreexistingSuffixes(): void
    {
        $used = ['book' => true, 'book-2' => true];

        $this->assertSame('book-3', Slug::unique('book', $used));
    }
}
