<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Service\UsedBookConditionParser;
use PrestoWorld\Modules\BookPress\Service\WarehouseLocator;

/**
 * Used-book condition parsing and depot/warehouse resolution for the
 * Fahasa-style product detail page.
 */
class UsedBookDetailDataTest extends TestCase
{
    private UsedBookConditionParser $parser;

    protected function setUp(): void
    {
        $this->parser = new UsedBookConditionParser();
    }

    public function testParsesPercentageAndCompoundDefect(): void
    {
        $result = $this->parser->parse(
            [],
            'Bộ 2 tập luyện nhớ chữ Hán mới 90% ố nhẹ 2019 HCM1406 Phạm Dương Châu SÁCH HỌC NGOẠI NGỮ',
        );

        self::assertSame(90, $result['percent']);
        self::assertSame('Mới 90%', $result['label']);
        self::assertSame('Rất tốt', $result['grade']);
        self::assertSame('Mới 90% · Ố nhẹ', $result['summary']);
        self::assertSame(['Ố nhẹ'], $result['tags']);
        self::assertTrue($result['has_data']);
    }

    public function testDoesNotDuplicateSingleCharacterDefects(): void
    {
        $result = $this->parser->parse([], 'Sách cũ 2016 mới 80% ố có highlight GIÁO TRÌNH HCM3012');

        self::assertSame(['Có highlight', 'Ố'], $result['tags']);
        self::assertSame('Mới 80% · Có highlight, Ố', $result['summary']);
    }

    public function testSealedBookIsGradedAsNew(): void
    {
        $result = $this->parser->parse([], 'Đi tìm Alaska - John Green mới 90% còn seal (Sách văn học) NTC');

        self::assertSame('Như mới', $result['grade']);
        self::assertSame('Mới 90% · Nguyên seal', $result['label']);
    }

    public function testExplicitPayloadFieldsWin(): void
    {
        $result = $this->parser->parse(
            ['condition' => 'Mới 88%', 'condition_note' => 'Góc bìa hơi mòn', 'condition_percent' => 88],
            'Tên sách không chứa tình trạng',
        );

        self::assertSame(88, $result['percent']);
        self::assertStringContainsString('Góc bìa hơi mòn', $result['note']);
        self::assertTrue($result['has_data']);
    }

    public function testUnknownConditionIsExplicit(): void
    {
        $result = $this->parser->parse([], 'Tầm nguyên Từ điển - Bửu Kế HỌC NGOẠI NGỮ VAVO0810');

        self::assertSame('Đang cập nhật', $result['label']);
        self::assertSame('Đang cập nhật', $result['grade']);
        self::assertNull($result['percent']);
        self::assertFalse($result['has_data']);
    }

    public function testLocatesWarehouseByNhanhDepotApiId(): void
    {
        $config = new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'drivers' => ['sqlite' => new SQLiteDriverConfig(connection: new \Cycle\Database\Config\SQLite\MemoryConnectionConfig())],
        ]);
        $db = (new DatabaseManager($config))->database('default');
        $db->execute('CREATE TABLE pw_depots (id INTEGER PRIMARY KEY, business_id TEXT, name TEXT, code TEXT, address TEXT, payload TEXT)');
        $db->insert('pw_depots')->values([
            'business_id' => '218756',
            'name'        => 'Cheephub',
            'code'        => 'DP-218756-1',
            'address'     => '737/12 Lạc long quân',
            'payload'     => json_encode([
                'id'       => 226215,
                'name'     => 'Cheephub',
                'code'     => 'DP-218756-1',
                'location' => ['districtName' => 'Quận Tân Bình', 'cityName' => 'Hồ Chí Minh', 'address' => '737/12 Lạc long quân Phường 10 Quận Tân Bình TPHCM'],
            ], JSON_UNESCAPED_UNICODE),
        ])->run();

        $locator = new WarehouseLocator($db, 'pw_');
        $result = $locator->locate('218756', [
            'inventory' => [
                'depots' => [['id' => 226215, 'available' => 1, 'remain' => 1]],
                'available' => 1,
            ],
        ], 1);

        self::assertTrue($result['is_known']);
        self::assertSame('Kho Cheephub', $result['name']);
        self::assertSame('DP-218756-1', $result['code']);
        self::assertSame('Quận Tân Bình, Hồ Chí Minh', $result['location']);
        self::assertSame(1, $result['stock']);
    }
}
