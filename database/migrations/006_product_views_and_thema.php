<?php

declare(strict_types=1);

use App\Support\Slug;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 006_product_views_and_thema
 *
 * Adds a `view_count` column to bow_product_masters (incremented on every
 * book detail view) and backfills `subject_codes` with Thema codes derived
 * from each title's subject keywords.
 *
 * The catalog has no explicit product→category link (subject_codes /
 * categories were empty on every master), so this backfill maps common
 * Vietnamese school-subject keywords to Thema codes. Titles with no
 * keyword match fall back to JN (Education).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_masters';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        if (!$schema->hasColumn('view_count')) {
            $schema->column('view_count')->bigInteger()->defaultValue(0);
        }
        $schema->save();

        $this->backfillSubjectCodes($db, $name);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_masters';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        if ($schema->hasColumn('view_count')) {
            $schema->declareDropped('view_count');
        }
        $schema->save();
    }

    private function backfillSubjectCodes(DatabaseInterface $db, string $name): void
    {
        $rows = $db->select('id', 'title', 'subject_codes')
            ->from($name)
            ->run()
            ->fetchAll();

        foreach ($rows as $row) {
            $row = (array) $row;
            $existing = trim((string) ($row['subject_codes'] ?? ''));
            if ($existing !== '' && $existing !== '[]') {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $codes = $this->classify($title);
            $encoded = json_encode($codes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                continue;
            }

            $db->update($name, ['subject_codes' => $encoded], ['id' => (int) $row['id']])->run();
        }
    }

    /**
     * Map a Vietnamese title to a list of Thema codes by keyword. Accents
     * are folded via Slug::make so "Toán", "Toan", "toán" all match.
     *
     * @return list<string>
     */
    private function classify(string $title): array
    {
        $h = ' ' . str_replace('-', ' ', Slug::make($title)) . ' ';

        $map = [
            'PB' => [' toan ', ' dai so ', ' hinh hoc ', ' giai tich ', ' xac suat ', ' thong ke '],
            'CJ' => [' tieng anh ', ' anh van ', ' tieng phap ', ' tieng nhat ', ' tieng han ', ' tieng trung ', ' ngoai ngu '],
            'DS' => [' tieng viet ', ' ngu van ', ' viet van ', ' tap doc ', ' tap viet ', ' luyen viet ', ' chinh ta '],
            'F' => [' van hoc ', ' thuyet minh ', ' tu bach ', ' phan tich van ', ' tac pham '],
            'P' => [' vat ly ', ' hoa hoc ', ' sinh hoc ', ' khoa hoc ', ' ly thuyet ', ' thuc hanh '],
            'N' => [' lich su ', ' su hoc ', ' lich su nuoc '],
            'R' => [' dia ly ', ' dia li ', ' tu nhien ', ' moi truong '],
            'U' => [' tin hoc ', ' cong nghe thong tin ', ' lap trinh ', ' may tinh ', ' mang may tinh '],
            'K' => [' kinh te ', ' ke toan ', ' tai chinh ', ' kinh doanh ', ' quan tri ', ' marketing ', ' ngan hang ', ' bao hiem '],
            'J' => [' dao duc ', ' giao duc cong dan ', ' cong dan ', ' xa hoi ', ' kinh te chinh tri '],
            'JM' => [' tam ly ', ' tam ly hoc ', ' nuoi day con ', ' lam cha me ', ' hai yen '],
            'QD' => [' triet hoc ', ' triet ly ', ' tu duy ', ' tri tue '],
            'Y' => [' thieu nhi ', ' thieu dong ', ' nhi dong ', ' tranh sach ', ' co tich '],
            'A' => [' my thuat ', ' hoi hoa ', ' am nhac ', ' nhac ly ', ' san khau ', ' dien anh '],
            'T' => [' cong nghe ', ' ky thuat ', ' co khi ', ' dien tu ', ' tu dong hoa ', ' xay dung '],
            'V' => [' suc khoe ', ' the duc ', ' the thao ', ' bong da ', ' bong ro ', ' duong dai '],
            'WT' => [' du lich ', ' dia danh ', ' kham pha '],
            'G' => [' tu dien ', ' cam nang ', ' tham khao ', ' phu luc '],
            'JN' => [' giao duc ', ' giao trinh ', ' tai lieu ', ' on tap ', ' kiem tra ', ' de thi ', ' bai tap ', ' sach giao khoa ', ' sgk ', ' sach bai tap ', ' sbt '],
            'VS' => [' ky nang ', ' phat trien ban than ', ' dong luc ', ' doc sach '],
            'VF' => [' gia dinh ', ' hon nhan ', ' tinh yeu ', ' tre em '],
        ];

        $codes = [];
        foreach ($map as $code => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($h, $kw)) {
                    $codes[] = $code;
                    break;
                }
            }
        }

        if ($codes === []) {
            $codes[] = 'JN';
        }

        return array_values(array_unique($codes));
    }
};
