# AGENTS.md — BookPress & Gutenberg Theme

## Context Loader Architecture

Base loader: `Presto\Context\Loader` (`framework/presto/Context/Loader.php`).
- Renders layouts in resolve order: STORAGE (user-edited) → THEME (default) → fallback canvas.
- Canvas + regions model: `render()` → `loadLayout()` → `renderRegions()` → `renderCanvas()`.
- Hybrid SSR/CSR: blocks render via gutenberg-core `BlockRenderer` + `BlockParser`; fallback legacy parser.
- `renderTemplate()` renders a template file (HTML with block comments) via BlockRenderer.
- Template path resolution: absolute → STORAGE → THEME (templates/ + root).

Wrappers:
- `PrestoWorld\Modules\ContextBuilder\ContextLoader` adds `setThemeDir()/getThemeDir()`.
- `BookPressContextLoader` (`modules/BookPress/ContextLoader/BookPressContextLoader.php`): multi-tenant subsite rendering, per-subsite theme dir, `{{ VAR }}` placeholder substitution, admin bar, canvas wrapping.
- `OwlPressContextLoader`: same for OwlPress (single-site, không phải BookPress subsite).

## URL Structure / Domain Rules (BẮT BUỘC - DO NOT VIOLATE)

- Internal routing shape (chỉ nội bộ, nginx/app rewrite): `/bookpress/{siteId}/...` và `/bookpress/{siteId}/site-editor/{contextType}`.
- **Public URL cho tenant BookPress KHÔNG dùng prefix `/bookpress/{siteId}`**. Tenant domain đã map tới site nên dùng path sạch:
  - `https://{tenant-domain}/` (storefront)
  - `https://{tenant-domain}/dashboard/...`
  - `https://{tenant-domain}/site-editor/{contextType}`
  - `https://{tenant-domain}/api/<path>` (site API sạch; host xác định site)
  - `https://{tenant-domain}/api/headless/...` (Headless CMS)
- **BookPress OCU (id=2, subsite `bookowl`)**: domain public chuẩn là `https://ocu.bookowl.org` (đã map `/bookpress/bookowl`). Ví dụ: `https://ocu.bookowl.org/api/headless/ecommerce/products`.
- **Không dùng `ocu.bookpress.org` làm endpoint public** khi DNS/SSL chưa trỏ về origin này.
- Khi viết docs/code/example/integration, luôn dùng domain tenant + clean path; không phát minh URL nội bộ `/bookpress/{siteId}/...` cho bên thứ 3.

## OwlPress (single site) - Domain/Logic (BẮT BUỘC)

- OwlPress là **một site duy nhất** (dropshipping), **không phải BookPress subsite** và **không đi qua BookPress tenant rewrite**.
- Internal route: `/owlpress/*` (`site_id=owlpress`). Public domains (mapped to `/owlpress`): `sach.bookowl.org`, `owlpress.bookowl.org` (và `market.bookowl.org` nếu dùng).
- `modules/BookPress/Module.php` tenant-rewrite middleware phải **bỏ qua `site_id === 'owlpress'`**.
- Model dữ liệu OwlPress: site dropshipping tổng hợp sản phẩm từ tất cả shop/cá nhân bán trên hệ thống; dữ liệu dựa trên **master product**. Sản phẩm có liên kết vào master product chính là **tồn kho/nguồn bán** của sản phẩm đó (không coi OwlPress như một BookPress subsite riêng lẻ).

## Theme

- `content/themes/timeless` is the gutenberg theme.
- Context files: `storage/contexts/{context-name}/layout.html` (+ `template-canvas.php`, `render.php`).
- Regions: header, content, sidebar, footer.
- Context types: home, single, archive, product, product-list, category, brand, publisher, author, cart, checkout, account, orders, addresses, settings, ...

## Home Context

Most complex context: aggregates posts, products, categories, brands, publishers, authors.

## Nhanh.vn sync/import (MANDATORY)

- Single path only: **queue-managed** sync via `bookowl-queue` (`php witals queue:work database --queue=sync`, queue=`sync`).
- Flow: API/UI -> `NhanhConnectionService::startSync()` / `SyncEngine::enqueue()+dispatch()` -> `RunSyncJob` -> `SyncEngine::run()` -> connector puller.
- Supported/target resources go through SyncEngine resources (products, orders, customers, depots/warehouses, inventory, bills, categories, ...). `categories` is a virtual inbound resource handled by connector->CatalogImportService.
- Do NOT use or reintroduce direct import paths/commands: `nhanh:sync`, `nhanh:import`, `nhanh-orders:work`, `sync:run-job`, direct process dispatch, or ad-hoc daemons. No direct inline import from web endpoints (enqueue only).