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
- `OwlPressContextLoader`: same for OwlPress.

## URL Structure (do not change)

- `/bookpress/{siteId}/...`
- `/bookpress/{siteId}/site-editor/{contextType}`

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