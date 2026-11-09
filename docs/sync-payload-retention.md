# Lưu trữ Payload Sync — TTL 90 ngày + Sheet Backup

> Tài liệu đầy đủ cho vòng đời payload sync: **ghi version mỗi lần sync →
> TTL 90 ngày → backup lên sheet (CSV/Google Sheets) → xóa payload khỏi
> DB**. Bao gồm schema, repository API, flow archive, command, cấu hình
> backend, hướng dẫn Apps Script và runbook cron.

> Pipeline import (normalize/validate/lock) xem
> [nhanh-import-pipeline.md](nhanh-import-pipeline.md).

---

## 1. Tổng quan & mục đích

Mỗi lần sync (pull catalog Nhanh.vn, …) hệ thống giữ **nguyên văn payload
gốc** của từng bản ghi như một **version** — đủ dữ liệu cho thống kê,
xử lý lại và đối chiếu. Nhưng payload thô phình to nhanh và không được để
lại vĩnh viễn, nên:

| Chính sách | Thực hiện |
|---|---|
| Mỗi sync = 1 version | `SyncPayloadVersionRepository::record()` — `version` tăng +1 theo reference |
| Giữ **90 ngày** | `expires_at = synced_at + 90 * 86400` (hằng `TTL_DAYS = 90`) |
| Hết hạn → **backup sheet trước** | `SheetArchiveInterface::archive(rows)` — CSV hoặc Google Sheets |
| Backup xong mới xóa | `markArchived()` → `status='archived'`, `payload = NULL` |
| Thất bại → **không mất dữ liệu** | Exception → không dòng nào bị đánh dấu → cron lần sau retry |

**Sheet là bản backup của record** (backup of record): sau khi archive,
payload chỉ tồn tại trên sheet/CSV; DB chỉ còn metadata + `archive_ref`
(trỏ ngược lại bản backup).

```
 sync pull/	import
      │
      ▼
┌─────────────────────┐   record()  version++
│ bow_sync_payload_   │ ◄── expires_at = synced_at + 90d
│ versions (active)   │
└─────────┬───────────┘
          │  cron: sync:archive-expired (hằng ngày)
          ▼
  findExpired() ──► SheetArchiveInterface::archive(rows)
                          │
              ┌───────────┴────────────┐
              ▼                        ▼
     CsvSheetArchive          GoogleSheetsArchive
     storage/archive/*.csv    POST → Apps Script → Google Sheet
              │                        │
              └───────────┬────────────┘
                          ▼  (chỉ khi ghi backup THÀNH CÔNG)
              markArchived(): status='archived',
              archived_at, archive_ref, payload=NULL
```

## 2. Schema — `bow_sync_payload_versions`

Migration: `framework/presto/SyncCore/migrations/003_sync_payload_versions.php`.

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | PK | |
| `mapping_id` | bigint | FK logic → `bow_sync_mappings` (1 reference → N version) |
| `platform` | varchar(48) | `nhanh`, … |
| `scope_type` | varchar(16) | `global` \| `account` \| … (phân vùng theo tài khoản) |
| `scope_id` | varchar(64) | id của scope (`account:<userId>`, …) |
| `resource` | varchar(96) | `product`, `category`, … |
| `external_id` | varchar(96) | id phía Nhanh (truncate 96 ký tự) |
| `version` | int | Tăng +1 mỗi sync cùng reference |
| `payload` | longText NULL | JSON raw đúng như nhận; **`NULL` sau archive** |
| `synced_at` | bigint | Thời điểm sync — khóa xử lý & thống kê |
| `expires_at` | bigint | `synced_at + 90 ngày` |
| `status` | varchar(16) | `active` → `archived` |
| `archived_at` | bigint NULL | Thời điểm backup |
| `archive_ref` | varchar(512) NULL | Tham chiếu bản backup (xem §6) |
| `created_at` | bigint | |

Index:

- **UNIQUE** `(platform, scope_type, scope_id, resource, external_id, version)`
  — mỗi reference đúng 1 dòng/version (mirror key của `sync_mappings`);
- `(mapping_id)` — join reference;
- `(status, expires_at)` — **queue archive** (`findExpired`);
- `(synced_at)` — thống kê/`findBetween`.

Denormalised (`platform/scope/resource/external_id` nằm trực tiếp trên
version): stats và export sheet **không cần join** và **sống sót** khi
mapping bị xóa.

## 3. Repository API — `SyncPayloadVersionRepository`

`framework/presto/SyncCore/Storage/SyncPayloadVersionRepository.php`,
bind singleton trong `SyncCore/Module`.

| Method | Signature rút gọn | Ý nghĩa |
|---|---|---|
| `TTL_DAYS` | hằng `= 90` | Số ngày giữ payload |
| `record()` | `(mappingId, platform, resource, externalId, payload, ?scope): int` | Append version mới; `version` = max + 1; array → JSON, string → giữ nguyên; `externalId=''` → return `0` (không ghi) |
| `findExpired()` | `(limit=500, ?now): array` | Rows `status='active' AND expires_at <= now`, cũ nhất trước — **hàng đợi archive** |
| `markArchived()` | `(id, archiveRef, ?now): bool` | `status='archived'`, `archived_at`, `archive_ref` (truncate 512), **`payload = NULL`** |
| `findBetween()` | `(from, to, ?platform, limit=100, offset=0): array` | Rows sync trong khoảng `[from, to]` (unix, inclusive), mới nhất trước — dùng cho xử lý/thống kê theo `synced_at` |
| `stats()` | `(?platform, ?from, ?to, ?scope): array` | `total`, `active`, `archived`, `pending_archive` (đã hết hạn chưa archive), `first_synced_at`, `last_synced_at` |

Ghi version xảy ra trong import: `CatalogImportService` gọi `record()` cho
từng sản phẩm/danh mục (`modules/BookPress/Service/CatalogImportService.php`).

## 4. Flow archive — `PayloadArchiveService`

`framework/presto/SyncCore/Archive/PayloadArchiveService.php`:

```php
archiveExpired(int $limit = 500, bool $dryRun = false)
  : array{pending: int, archived: int, ref: string|null}
```

Semantics (quan trọng cho vận hành):

1. `findExpired($limit)` — không có dòng nào → `{pending: 0, …}` (không
   đụng sheet);
2. `$dryRun` → chỉ trả `{pending: n}` — **không ghi gì**;
3. Ghi backup **TRƯỚC** qua `SheetArchiveInterface::archive($rows)`:
   - ref rỗng → `RuntimeException` (“empty reference; nothing was marked
     archived”);
   - backend ném exception (HTTP lỗi, thiếu URL, I/O) → **làn lan không
     xảy ra**: mọi row vẫn `active`;
4. Chỉ sau khi có ref mới `markArchived()` từng dòng
   (`status='archived'`, `payload=NULL`).

**Retry**: vì không có cờ “đang xử lý”, lần chạy sau tự lấy lại đúng các
row còn `active AND expires_at <= now` — thất bại giữa chừng chỉ tốn
ghi sheet lần sau, không mất dữ liệu, không archive hai lần.

## 5. Command — `php witals sync:archive-expired`

`framework/presto/SyncCore/Console/SyncArchiveExpiredCommand.php`.

| Flag | Mặc định | Ý nghĩa |
|---|---|---|
| `--limit=N` | `500` | Số dòng tối đa mỗi lần chạy (`<1` → về 500) |
| `--dry-run` | — | Chỉ báo số dòng đến hạn, không write |

Output / exit code:

| Thông điệp | Exit | Khi nào |
|---|---|---|
| `No expired payload versions.` | 0 | Không có dòng đến hạn |
| `N payload version(s) due for archive.` | 0 | `--dry-run`, có dòng đến hạn |
| `Archived N payload version(s) -> <ref>` | 0 | Archive thành công |
| `PayloadArchiveService is not bound in the container.` | 1 | Container thiếu binding |

Ném exception (HTTP sheet lỗi, …) → command fail với stack trace; **đúng
hành vi** — lần chạy sau retry.

Ví dụ:

```bash
php witals sync:archive-expired                 # lô mặc định 500
php witals sync:archive-expired --limit=1000
php witals sync:archive-expired --dry-run       # chỉ báo số dòng
```

## 6. Backend backup (SheetArchiveInterface)

Contract: `framework/presto/SyncCore/Domain/Contracts/SheetArchiveInterface.php`

```php
/** @param list<array<string,mixed>> $rows findExpired() output
 *  @return string reference của bản backup (vd. sheet!range, csv:file#L1-L500) */
public function archive(array $rows): string;
```

Binding trong `SyncCore/Module`: đọc `sync.sheet_archive` +
`sync.sheet_webhook_url` từ `config/sync.php`.

### 6.1 CSV (mặc định) — `CsvSheetArchive`

- Append một file/ngày: `storage/archive/sync-payloads-YYYY-MM-DD.csv`
  (thư mục runtime nằm dưới `storage/.gitignore` — **không commit**);
- Header `CsvSheetArchive::HEADER` (11 cột):

  ```
  archived_at, platform, resource, external_id, scope_type, scope_id,
  version, synced_at, expires_at, mapping_id, payload
  ```

  — `toRow()` là hàm chung: `GoogleSheetsArchive` dùng đúng hàng/cột này;
- Ref: `csv:<file>#L<a>-L<b>` (dòng đầu–dòng cuối của lô).

### 6.2 Google Sheets — `GoogleSheetsArchive`

`framework/presto/SyncCore/Archive/GoogleSheetsArchive.php` — POST một
batch JSON/lần chạy tới Apps Script web app (**không OAuth, không
service-account JSON**):

```json
{
  "archived_at": "2026-11-09T03:00:00+07:00",
  "columns": ["archived_at", "platform", "..."],
  "rows": [["...", "..."], ["...", "..."]]
}
```

- Rows dựng qua `CsvSheetArchive::toRow()` → **cột giống hệt bản CSV**;
- **Response**: ưu tiên JSON `{"ref": "<sheet!range>"}`; body plain-text
  cũng được nhận làm ref; không có gì → `sheet:http-<status>`;
- **Lỗi**: HTTP không phải 2xx hoặc network → `RuntimeException`
  (kèm status + 200 ký tự body) → mọi row giữ `active` để retry;
- **Thiếu URL** (`SYNC_SHEET_ARCHIVE_URL` rỗng) → throw ngay — nhưng
  `Module` đã **fallback về CSV** từ trước nên archive không bao giờ dừng;
  operator thấy ref dạng `csv:` là biết webhook chưa cấu hình;
- Transport có thể **inject** cho test
  (`fn(string $url, array $payload): array{status, body}`).

### 6.3 Viết backend riêng

1. Implement `SheetArchiveInterface` (class bất kỳ);
2. Đặt vào `config/sync.php` env `SYNC_SHEET_ARCHIVE=<FQCN>`;
3. `Module` resolve qua container (`$app->make($class)`) nếu nó là
   `SheetArchiveInterface` — command và service **không đổi**.

## 7. Cấu hình

`config/sync.php`:

| Env | Key | Mặc định | Ghi chú |
|---|---|---|---|
| `SYNC_SHEET_ARCHIVE` | `sheet_archive` | `PrestoWorld\Core\SyncCore\Archive\CsvSheetArchive` | Backend class |
| `SYNC_SHEET_ARCHIVE_URL` | `sheet_webhook_url` | `''` | Apps Script `/exec` URL — chỉ cần với `GoogleSheetsArchive` |

```env
SYNC_SHEET_ARCHIVE=PrestoWorld\Core\SyncCore\Archive\GoogleSheetsArchive
SYNC_SHEET_ARCHIVE_URL=https://script.google.com/macros/s/<DEPLOY_ID>/exec
```

- Thiếu URL khi đang chọn GoogleSheets → `Module` tự fallback CSV
  (archive luôn chạy; ref `csv:` = tín hiệu cấu hình thiếu);
- TTL hiện **hard-code** `SyncPayloadVersionRepository::TTL_DAYS = 90`
  (ghi lúc `record()`); đổi TTL không ảnh hưởng row đã ghi.

## 8. Hướng dẫn Google Sheets (Apps Script) — một lần

1. Tạo Google Sheet mới → **Extensions → Apps Script**, dán:

   ```javascript
   function doPost(e) {
     const body = JSON.parse(e.postData.contents);
     const ss = SpreadsheetApp.getActiveSpreadsheet();
     let sheet = ss.getSheetByName('Sync Payloads') || ss.insertSheet('Sync Payloads');
     const rows = [body.columns].concat(body.rows);
     sheet.getRange(sheet.getLastRow() + 1, 1, rows.length, rows.length[0]).setValues(rows);
     const range = sheet.getName() + '!A' + (sheet.getLastRow() - rows.length + 2);
     return ContentService.createTextOutput(JSON.stringify({ ref: range }))
       .setMimeType(ContentService.MimeType.JSON);
   }
   ```

   (Ghi header + rows, trả về `{"ref": "<tên sheet>!<đầu range>"}`.)

2. **Deploy → New deployment → Web app** → Execute as *Me*, access
   *Anyone* → copy URL `/exec`;
3. Đặt 2 env ở mục 7, restart app;
4. Kiểm tra: `php witals sync:archive-expired --dry-run` → chạy thật →
   phải thấy `Archived N … -> Sync Payloads!A…` và dòng xuất hiện trên
   sheet; `payload` trong DB thành `NULL`.

## 9. Runbook cron

```cron
0 3 * * *  cd /path/to/bookowl.org && php witals sync:archive-expired >> storage/logs/sync-archive.log 2>&1
```

- Chạy hằng ngày (TTL 90 ngày nên backlog rất nhỏ; `--limit=500` đủ;
  nếu trễ nhiều ngày thì `--limit=1000`);
- **Lưu log** để xem `Archived N … -> <ref>` (ref = bằng chứng backup);
- Kiểm tra định kỳ (tùy chọn):

  ```bash
  # số dòng sắp đến hạn
  php witals sync:archive-expired --dry-run

  # thống kê từ SQL / repo stats()
  # pending_archive = active AND expires_at <= now (nên ≈ 0 sau cron)
  ```

## 10. Thống kê & truy vấn

`SyncPayloadVersionRepository::stats(platform?, from?, to?, scope?)`:

| Key | Ý nghĩa |
|---|---|
| `total` | Tổng version |
| `active` | Còn payload trong DB |
| `archived` | Đã backup, payload=NULL |
| `pending_archive` | **Hết hạn chưa archive** — nên ≈ 0 (cron đều) |
| `first_synced_at` / `last_synced_at` | Khoảng sync |

`findBetween(from, to, …)` cho luồng xử lý/thống kê theo `synced_at`
(mới nhất trước, phân trang).

## 11. Kiểm thử

```bash
vendor/bin/phpunit tests/Unit/SyncCore/          # 45/45
vendor/bin/phpunit tests/Unit/SyncCore/SyncPayloadArchiveTest.php
vendor/bin/phpunit tests/Unit/SyncCore/GoogleSheetsArchiveTest.php
```

| Test | Bao phủ |
|---|---|
| `test_record_appends_incrementing_versions_with_90_day_ttl` | version +1, `expires_at = synced_at + 90d` |
| `test_versions_are_scoped_per_account` | Cách ly version theo scope |
| `test_archive_moves_expired_rows_to_sheet_and_clears_payload` | Ghi sheet → archived → payload NULL |
| `test_dry_run_reports_due_rows_without_writing` | `--dry-run` không write |
| `test_failed_sheet_write_leaves_rows_active_for_retry` | Sheet lỗi → row còn `active` |
| `test_stats_are_keyed_on_synced_at` | `stats()` / `pending_archive` |
| `test_csv_sheet_archive_writes_one_file_per_day` | CSV 1 file/ngày + ref |
| `GoogleSheetsArchiveTest` (5 test) | Batch đúng thứ tự + ref JSON; HTTP lỗi → throw; thiếu URL → throw; plain-text body; rỗng → không POST (transport injected) |

## 12. Troubleshooting

| Triệu chứng | Nguyên nhân / Cách xử lý |
|---|---|
| `Archived … -> csv:<file>#…` dù đã set Google Sheets | Thiếu `SYNC_SHEET_ARCHIVE_URL` (hoặc rỗng) → Module fallback CSV. Bổ sung env + restart |
| Command ném `Google Sheets webhook URL is not configured` | Gọi `GoogleSheetsArchive` trực tiếp qua container trong khi URL rỗng — đặt `SYNC_SHEET_ARCHIVE_URL` |
| `Google Sheets archive failed: HTTP 4xx/5xx` | Apps Script deploy sai (access ≠ Anyone?) hoặc quota — sửa script/deploy; **dữ liệu vẫn an toàn** (row active), chạy lại |
| `Sheet archive returned an empty reference` | Script trả body rỗng/plain-text trống — trả JSON `{"ref": …}` |
| `pending_archive` tăng dần | Cron không chạy (hoặc fail lặp) — xem log cron, chạy tay `sync:archive-expired` |
| Payload vẫn còn trong DB quá 90 ngày | Chưa chạy cron archive — TTL chỉ **đánh dấu** đến hạn, không tự xóa |
| Sheet thiếu dòng | So `archive_ref` trên row với ref in ra lúc archive; xem log; `--dry-run` trước để biết bao nhiêu dòng đến hạn |
| Muốn giữ payload lâu hơn 90 ngày | Đổi `TTL_DAYS` (ảnh hưởng row ghi **sau** thay đổi) hoặc chưa chạy archive |
