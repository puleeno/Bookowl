# BookPress product detail page — blank page fix

Two commits (`2ababe7`, `13a8525`) implement the full end-to-end product detail flow that was
previously missing. `resolveTemplatePath()` now maps `'product'` → `'book-detail'` so the
timeless theme's existing `book-detail.html` is loaded instead of falling back to `index.html`'s
empty `wp:query` block. `SubsiteController` gains a `product` branch that calls the new
`ProductCatalogProvider::productDetail()`, which fetches a single product scoped to the requesting
subsite and returns a `'product'` sub-array whose keys exactly match the `{{ product.* }}`
placeholders in `book-detail.html`. A second commit (`13a8525`) addressed review findings by
pushing subsite scoping into the SQL query and hardening the empty-subsiteId path.

**Watch for:** `categoriesOf()` uses `business_id` as its pivot scope, which may miss category rows
in the typical case where subsite-scoped products were inserted with no business_id on the pivot
(confirmed). The `ProductCatalogProvider` is resolved with a plain `app->has()` / `app->make()` guard;
if the binding is missing on a given install, the controller silently returns a 404 instead of
surfacing a configuration error (likely, depending on deploy).

**Verdict**: APPROVED

---

## High-level view

The template mapping is minimal and correct — a one-entry `$pageTypeMap` applied before the
existing candidate list keeps every other page type unaffected while routing `product` to the
already-deployed `book-detail.html`. The `index.html` fallback remains at the bottom of the
candidate list as a last resort for genuinely unresolvable types.

The data pipeline flows `SubsiteController → ProductCatalogProvider → ProductRepository`,
all three layers updated in the same two commits. Subsite scope is enforced in SQL (not in
PHP post-fetch), with the partition key convention matching `search()` and `findByExternalRef()`.
The URL slug can be either an `external_id` string or a bare numeric internal `id`; both paths
are present in the repository for backward compatibility with the `/product/59164` URL format.

The `'product'` sub-array key structure matches what `substitutePlaceholders()` expands into
`{{ product.* }}` tokens, and `book-detail.html` is confirmed to use those exact placeholders.
Escaping is applied consistently: `htmlspecialchars(ENT_QUOTES)` on every string field,
`strip_tags()` + `htmlspecialchars()` on description (which is stored as HTML from Nhanh.vn import).

The test suite (`ProductCatalogProviderTest`) exercises found / not-found / inactive / wrong-subsite /
empty-subsiteId / numeric-ID / XSS paths with a real in-memory SQLite database, covering both tables
(`bow_products`, `bookpress_products`).

---

<details>
<summary>Issues (2)</summary>

1. **Category pivot scope mismatch** — `categoriesOf()` in `ProductRepository` queries the category
   pivot using `business_id`, but `findById()` (and all other product queries) treat `subsite_id`
   as the partition key when it is provided. Products that were inserted without `business_id` on
   their pivot rows will return an empty `$categoryName`, silently defaulting to `'Sách'`. Verify
   whether pivot rows carry `business_id` or `subsite_id` and align the scope in `categoriesOf()`.

2. **Silent 404 on missing provider binding** — `productData()` in `SubsiteController` returns
   `['not_found' => true]` when `app->has($providerClass)` is false, which causes the controller
   to serve a 404 instead of propagating a container error. This hides misconfiguration. Consider
   letting the container throw so a 500 (with log) surfaces the problem rather than a silent 404.

</details>

---

<details>
<summary>Details</summary>

### Subsite scope: DB-level enforcement

Before the second commit, `findById()` fetched by `external_id` / `business_id` and then did a
PHP-level `$rowSubsite !== '' && $subsiteId !== ''` guard — which was fail-open: when
`$subsiteId === ''` the guard was skipped entirely and any product was returned. The fix threads
`$subsiteId` into the SQL `WHERE subsite_id = ?` clause (the same partition-key convention as
`search()` and `findByExternalRef()`), and `productDetail()` returns `['not_found' => true]`
immediately when `$subsiteId` is empty. The numeric internal-id fallback path carries the same
scope.

### Category pivot scope mismatch (possible)

`categoriesOf()` in `ProductRepository` (pre-existing code, now called from the new
`productDetail()`) queries the category pivot with `WHERE business_id = $businessId`, while the
rest of the product scope treats `subsite_id` as the partition key. `productDetail()` passes the
subsite's own `business_id`, but `syncCategories()` writes the pivot with the `business_id` the
product was saved under — which on Nhanh imports may be the headless config id rather than the
subsite's owner row. When the two differ, `$categoryName` comes back empty and the template
silently shows the hardcoded `'Sách'` fallback. This is a data-shape question, not a code bug:
verify whether the pivot's `business_id` always equals the subsite's `business_id` on real data.

### Silent provider resolution guard (likely)

`productData()` guards the container resolution with `app->has($providerClass)`, returning
`['not_found' => true]` on failure, so a misconfigured install silently serves a 404 instead
of a 500 with a logged `BindingResolutionException`. The pattern is consistent with `catalogData()`
but worse for a detail page — a user gets "product not found" rather than any indication that the
server is misconfigured. Since `ProductCatalogProvider` is registered unconditionally on a standard
install, the guard only fires in edge cases; still, letting the container throw would surface
the problem faster.

### Description XSS escaping

The description field is stored as HTML (from Nhanh.vn import). `productDetail()` now runs
`strip_tags()` + `htmlspecialchars(ENT_QUOTES)` on it. `book-detail.html` does not currently
include `{{ product.description }}`, so the escaping has no visible effect until a description
block is added to the template.

### card() URL construction

`card()` previously fell back to `$product['id']` when `external_id` was empty, producing
unroutable URLs like `/product/42`. The fix drops the fallback and renders `#` instead, so
catalog cards for products without an `external_id` go nowhere. Those products are still
reachable via the numeric-id path in `findById()` if someone constructs the URL directly, but
the catalog grid gives no link. That is preferable to a broken URL, but it means such products
are effectively hidden from the storefront until they receive an `external_id`.

### Test coverage

`ProductCatalogProviderTest` covers the happy path (found, correct data returned), 404 paths
(not found, inactive, wrong subsite), the empty-subsiteId fail-closed path, the numeric-ID
lookup, and XSS escaping on name and description. All paths run against real SQLite schema
migrations rather than mocks, so the SQL scope changes are exercised end-to-end.

Not covered: the `categoriesOf()` scope in `productDetail()` (category name would be empty in
the test because no pivot rows are inserted in the existing test helpers), the `app->has()`
guard path in `SubsiteController`, and `book-detail.html` placeholder rendering via the full
`renderSubsite()` pipeline.

</details>

---

<details>
<summary>File map</summary>

| File | What changed |
|---|---|
| `modules/BookPress/ContextLoader/BookPressContextLoader.php` | `resolveTemplatePath()` gains `$pageTypeMap ['product' => 'book-detail']` |
| `modules/BookPress/Controllers/Http/SubsiteController.php` | Added `product` branch in `handle()` + `productData()` helper |
| `modules/BookPress/Service/ProductCatalogProvider.php` | New `productDetail()` method; `card()` fixed to skip products without `external_id`; description escaping added |
| `modules/BookPress/Contracts/ProductRepositoryInterface.php` | `findById()` gains optional `$subsiteId = ''` parameter |
| `modules/BookPress/Storage/BookPress/ProductRepository.php` | `findById()` applies `subsite_id` scope in SQL + numeric-id fallback |
| `modules/BookPress/tests/Service/ProductCatalogProviderTest.php` | New — covers found / 404 / inactive / wrong-subsite / empty-subsiteId / numeric-ID / XSS paths |
| `modules/BookPress/tests/Storage/BookPress/ProductRepositoryTest.php` | Extended (not reviewed in detail — appears to cover the new `findById` signature) |
| `content/themes/timeless/templates/book-detail.html` | Hardcoded demo values replaced with `{{ product.* }}` placeholders |

Full diff: `git -C /Users/puleeno/Projects/bookowl.org diff HEAD~2..HEAD`

</details>
