# Media Relations — quan hệ ảnh ↔ products / posts / feeds

> Bảng `bow_media_relations` (migration `2026_12_13_000001_media_relations`):
> nguồn sự thật cho câu hỏi "ảnh này thuộc đối tượng nào, vai trò gì,
> đã map master chưa, upload lên Blogger site nào rồi".

## Vì sao cần bảng này

`bow_media` chỉ nói file tồn tại và có `blogger_status` toàn cục của chính nó.
Trước bảng này, muốn biết ảnh đã map master chưa, agents panel phải dò mờ
theo `bow_product_masters.cover_image` khớp `url`/`relative_path` — dễ thiếu
thông tin (ảnh gallery, ảnh trong bài post, ảnh của feed đều không thấy),
không biết ảnh thuộc site BISAC cấp 2 nào, và cùng một ảnh dùng cho nhiều
sản phẩm thì trạng thái upload bị trộn lẫn.

`bow_media_relations` lưu từng quan hệ riêng lẻ để upload Blogger có tổ chức:
mỗi quan hệ biết target + role + master + site đích + trạng thái upload của
chính nó.

## Schema

| Cột | Ý nghĩa |
|---|---|
| `id` | PK |
| `business_id` | Tenant sở hữu quan hệ (`''` = toàn cục, vd ảnh master dùng chung) |
| `media_id` | `bow_media.id` |
| `target_type` | `product` \| `master_product` \| `post` \| `feed` \| `facebook_post` |
| `target_id` | Định danh target dạng chuỗi: product = `bow_products.external_id`, master/post/facebook_post = `id`, feed = `bow_social_posts.id` (uuid) |
| `target_subsite_id` | Subsite BookPress của target (nếu có) |
| `relation_role` | `cover` \| `gallery` \| `thumbnail` \| `content_image` \| `avatar` \| `attachment` |
| `sort_order`, `is_primary` | Thứ tự hiển thị; ảnh chính của target |
| `master_id` | Master đã resolve tại thời điểm gắn (denormalize từ `bow_products.master_id` hoặc chính target master) — cột để gate upload kiểm tra nhanh |
| `blogger_bisac_code`, `blogger_blog_id` | Mã site cấp 1/2 và blog đích đã xác định |
| `blogger_status`, `blogger_url`, `blogger_synced_at` | Trạng thái upload Blogger **theo từng quan hệ** (song song với `blogger_*` trên `bow_media`) |
| `meta` | JSON mở rộng (nguồn gắn, crawl id, …) |
| `created_at`, `updated_at` | Mốc thời gian |

- Unique: `(business_id, media_id, target_type, target_id, relation_role)` — gắn lại không trùng.
- Index: `(business_id, target_type, target_id)`, `media_id`, `master_id`, `blogger_status`.
- Không FK cứng (đúng convention các bảng `bow_*`); `target_type` mở rộng bằng chuỗi mới không cần sửa schema.

## Target types

| `target_type` | Bảng đích | `target_id` |
|---|---|---|
| `product` | `bow_products` (BookPress) | `external_id` |
| `master_product` | `bow_product_masters` | `id` |
| `post` | `bow_posts` | `id` |
| `feed` | `bow_social_posts` (SocialFeed) | `id` (uuid) |
| `facebook_post` | `bow_facebook_posts` | `id` |

## Model & Repository (`app/Models/MediaRelation.php`, `app/Repositories/MediaRelationRepository.php`)

```php
$repo = new MediaRelationRepository($db, $prefix);

// Gắn/gỡ tay (upsert theo unique key)
$repo->attach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1', MediaRelation::ROLE_COVER, [
    'is_primary' => true,
    'master_id' => 42,               // từ bow_products.master_id
    'target_subsite_id' => 'sub-1',
]);
$repo->detach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1');

// Đọc quan hệ
$repo->forMedia($mediaId);                       // mọi quan hệ của 1 ảnh
$repo->forMediaMany([$id1, $id2]);               // theo lô (danh sách media, tránh N+1)
$repo->forTarget(MediaRelation::TARGET_PRODUCT, 'EXT-1');

// Gate upload Blogger: chỉ upload khi resolve được master > 0
$masterId = $repo->resolveMasterId($mediaId);    // ?int — ưu tiên quan hệ master_product, sau đó master_id denorm
$repo->isMapped($mediaId);

// Đồng bộ hàng loạt từ cột ảnh hiện có (ảnh chưa có trong bow_media thì bỏ qua, không gắn quan hệ ma)
$repo->syncProductImages($productRow);   // bow_products.image → cover, .images → gallery, denorm master_id + subsite
$repo->syncMasterImages($masterRow);     // cover_image → cover, cover_images → gallery
$repo->syncPostImages($postRow);         // meta.thumbnail_id → thumbnail chính, meta gallery/URL ảnh → gallery

// Sau khi upload thật lên Blogger (theo từng quan hệ)
$repo->markBloggerUploaded($relationId, $blogId, $bisacCode, $bloggerUrl);
$repo->markBloggerFailed($relationId);
```

## Luồng upload Blogger dùng bảng này thế nào

1. Resolve quan hệ của ảnh → `resolveMasterId()`. Chưa có master → **không upload** (gate của agents core: `Syncer.sync_image(..., mapping_json)` với `master_id` lấy từ đây).
2. Từ master suy ra mã BISAC, quy về site cấp 2 (thuật toán ở agents `bisac` module) → `blogger_bisac_code`/`blogger_blog_id` của quan hệ.
3. Upload + verify xong → `markBloggerUploaded(...)` ghi `blogger_url` vào quan hệ (và cập nhật `blogger_*` trên `bow_media` như trước); thất bại → `markBloggerFailed(...)`, giữ nguyên file để retry.

## Các điểm đã nối

- **Media Library API** (`MediaLibraryController`): mỗi item kèm `relations[]`, `masterId`, `mapped` (nạp theo lô cho trang hiện tại); `GET /stats` thêm `mappedMedia`/`unmappedMedia` để thấy ảnh chưa map.
- **Agents panel** (`agents/panel/src/media.rs`): `master_id`/`mapped` suy ra **theo thứ tự**: quan hệ `master_product` trong `media_relations` → `master_id` denorm của quan hệ `product` → fallback cũ (khớp `cover_image` của master có `subject_codes`). Nếu DB mirror của panel chưa có bảng `media_relations`, panel tự thử lại bằng cách cũ (không sập feed). `pending` chỉ đếm ảnh đã map.

## Áp dụng migration

Chạy migration `2026_12_13_000001_media_relations` theo cơ chế migration của
framework (cùng cách các migration trong `database/migrations/` khác).
Bảng tạo bằng Cycle schema builder nên chạy được trên cả MySQL (prod)
và SQLite (test). Sau khi migrate, chạy đồng bộ quan hệ cho dữ liệu cũ bằng
`syncProductImages()` / `syncMasterImages()` / `syncPostImages()` trên từng
row tương ứng.

## Kiểm thử

`vendor/bin/phpunit tests/Unit/MediaRelationRepositoryTest.php` — 7 test:
attach/upsert/detach, resolve master (product denorm, master trực tiếp,
chưa map), sync ảnh từ product/master/post, đánh dấu blogger
uploaded/failed, model fromArray/toArray.
