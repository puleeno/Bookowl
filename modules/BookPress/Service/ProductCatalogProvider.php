<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Injection\Fragment;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;

/**
 * ProductCatalogProvider — builds the SSR HTML fragments for the BookPress
 * storefront (home + catalog) from real sub-site data.
 *
 * The BookPress theme templates ship with hardcoded demo products / categories
 * / sort options. This provider replaces those with data read from the
 * sub-site's own catalog (bow_products + bow_bookpress_categories), so every
 * storefront reflects the owner's real inventory instead of static markup.
 *
 * All output is plain HTML substituted into the templates via the
 * BookPressContextLoader {{ VAR }} placeholder mechanism.
 */
final class ProductCatalogProvider
{
    /** Products per page on the catalog listing. */
    public const PER_PAGE = 12;

    /** Featured products shown on the home landing section. */
    public const HOME_LIMIT = 12;

    /** Fallback cover when a product has no image. */
    private const PLACEHOLDER_IMAGE =
        '/content/themes/timeless/assets/images/vintage_book_collection_1790916263231.jpg';

    /** Cached soft-delete column probe (null = not checked yet). */
    private ?bool $hasSoftDeleteColumn = null;

    /** @var array<string, string>|null Cached config/domains.json host map. */
    private ?array $domainMapCache = null;

    private UsedBookConditionParser $conditionParser;

    private WarehouseLocator $warehouseLocator;

    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private DatabaseInterface $db,
        private string $prefix,
        ?UsedBookConditionParser $conditionParser = null,
        ?WarehouseLocator $warehouseLocator = null,
    ) {
        $this->conditionParser = $conditionParser ?? new UsedBookConditionParser();
        $this->warehouseLocator = $warehouseLocator ?? new WarehouseLocator($db, $prefix);
    }

    /**
     * Home landing data: featured (latest) products + category filter.
     *
     * @param array<string, mixed>|null $subsite resolved sub-site row, when known
     * @param string|null $host request host (clean vs prefixed URL shape)
     * @return array<string, mixed>
     */
    public function home(string $subsiteId, string $businessId, ?array $subsite = null, ?string $host = null): array
    {
        $basePath = $this->basePathFor($subsiteId, $subsite, $host);
        $categories = $this->categories($subsiteId, $businessId);
        
        // Build category hierarchy map for breadcrumb
        $catTree = $this->categoryTree($businessId, $subsiteId);
        $catById = [];
        foreach ($catTree as $cat) {
            $catById[(string) ($cat['external_id'] ?? '')] = $cat;
        }
        
        $counts = $this->categoryCounts($businessId, $subsiteId);

        $result = $this->products->search(
            $businessId,
            ['subsite_id' => $subsiteId, 'is_active' => 1],
            0,
            self::HOME_LIMIT,
            ['created_at' => 'DESC'],
        );

        $catalogUrl = $this->catalogUrl($subsiteId, $basePath);

        return [
            'home_products' => $this->cards($result['items'], $catalogUrl, $subsiteId, $basePath),
            'base_path' => $basePath,
            'result_count' => $this->formatNumber($result['total']),
            'category_count' => $this->formatNumber(count($categories)),
            'category_filter' => $this->categoryFilter($categories, $counts, '', $catalogUrl, (int) $result['total']),
            'sort_control' => $this->sortControl('newest', [], $catalogUrl),
            'catalog_url' => $catalogUrl,
        ];
    }

    /**
     * Get full category tree for hierarchy lookups.
     *
     * @return list<array<string, mixed>>
     */
    private function categoryTree(string $businessId, string $subsiteId): array
    {
        return $this->categories->tree($businessId, $subsiteId);
    }

    /**
     * Build breadcrumb HTML for product category hierarchy.
     */
    private function buildCategoryBreadcrumb(array $catById, string $categoryExternalId, string $subsiteId, ?string $basePath = null): string
    {
        $basePath ??= $this->basePathFor($subsiteId, null, null);
        $path = [];
        $currentId = $categoryExternalId;
        
        while ($currentId !== '' && isset($catById[$currentId])) {
            $cat = $catById[$currentId];
            $name = (string) ($cat['name'] ?? '');
            $slug = (string) ($cat['slug'] ?? '');
            if ($name !== '') {
                $path[] = ['name' => $name, 'slug' => $slug];
            }
            $parentId = (string) ($cat['parent_id'] ?? '');
            if ($parentId === '' || $parentId === '0' || $parentId === '0.0') {
                break;
            }
            $currentId = $parentId;
        }
        
        $path = array_reverse($path);
        if ($path === []) {
            // Fallback: default "Sách" category
            return '<a href="' . $basePath . '/catalog" class="hover:text-[#1C1C1E] transition-colors">Sách</a>';
        }
        
        $html = '';
        foreach ($path as $i => $cat) {
            $url = $basePath . '/catalog?category=' . rawurlencode($cat['slug']);
            $html .= '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '" class="hover:text-[#1C1C1E] transition-colors">' . htmlspecialchars($cat['name'], ENT_QUOTES) . '</a>';
            if ($i < count($path) - 1) {
                $html .= '<span>/</span>';
            }
        }
        
        return $html;
    }

    /**
     * Product detail data for a single product page.
     *
     * Fetches the product by external_id (the slug used in the URL), scoped to
     * the subsite. Returns an array of scalar/HTML values ready for
     * BookPressContextLoader::substitutePlaceholders() — keyed as 'product'
     * sub-array so placeholders {{ product.name }}, {{ product.price }}, etc.
     * are filled automatically.
     *
     * When the product is not found or not active, returns ['not_found' => true]
     * so the controller can serve a 404 response.
     *
     * @param array<string, mixed>|null $subsite resolved sub-site row, when known
     * @param string|null $host request host (clean vs prefixed URL shape)
     * @return array<string, mixed>
     */
    public function productDetail(string $subsiteId, string $businessId, string $productId, ?array $subsite = null, ?string $host = null): array
    {
        // Fail fast: a valid storefront request always has a subsite.
        if ($subsiteId === '') {
            return ['not_found' => true];
        }

        $basePath = $this->basePathFor($subsiteId, $subsite, $host);

        // Subsite scope is enforced at the DB level by passing $subsiteId to
        // findById(): rows with a NULL/empty subsite_id are never returned,
        // matching the strict subsite_id filter the catalog listing uses.
        $row = $this->resolveProductRow($subsiteId, $businessId, $productId);

        if ($row === null) {
            return ['not_found' => true];
        }

        // Inactive products are not storefront-visible.
        if (array_key_exists('is_active', $row) && !((bool) $row['is_active'])) {
            return ['not_found' => true];
        }

        // Extract book metadata from payload (Nhanh.vn import stores extra
        // fields like author, publisher, year, pages, images inside JSON payload).
        $payload = $row['payload'] ?? [];
        if (is_string($payload)) {
            $payload = json_decode($payload, true) ?? [];
        }
        if (!is_array($payload)) {
            $payload = [];
        }

        $name         = (string) ($row['name'] ?? '');
        $price        = (int) ($row['price'] ?? 0);
        $salePriceRaw = $row['sale_price'] ?? null;
        $salePrice    = ($salePriceRaw !== null && $salePriceRaw !== '') ? (int) $salePriceRaw : null;
        $image        = $this->resolveImage($row, $payload);
        $stock        = $this->resolveStock($row);
        $externalId   = (string) ($row['external_id'] ?? '');
        $internalId   = (string) ($row['id'] ?? '');
        $resolvedId   = $externalId !== '' ? $externalId : ($internalId !== '' ? $internalId : $productId);
        $sku          = trim((string) ($row['sku'] ?? ''));
        if ($sku === '') {
            $sku = $resolvedId;
        }
        $description  = (string) ($row['description'] ?? $row['description_short'] ?? $payload['description'] ?? '');
        // Stored tenant HTML rendered to shoppers: strip tags, escape the rest.
        $description  = htmlspecialchars(strip_tags($description), ENT_QUOTES);

        $canonicalSlug = $this->productSlugSegment($row, $resolvedId);
        $detailUrl     = $this->productUrl($subsiteId, $row, $resolvedId, $basePath);

        $author    = (string) ($payload['author'] ?? $row['author'] ?? '');
        $publisher = (string) ($payload['publisher'] ?? $payload['brand'] ?? $row['publisher'] ?? '');
        $year      = (string) ($payload['year'] ?? $payload['published_year'] ?? '');
        $pages     = (string) ($payload['pages'] ?? $payload['page_count'] ?? '');
        $brand     = (string) ($row['brand_id'] ?? $payload['brand'] ?? '');

        // Categories for this product + breadcrumb hierarchy.
        $cats = [];
        $categoryName = '';
        $categoryExternalId = '';
        $breadcrumbHtml = '';
        try {
            $cats = $this->products->categoriesOf($businessId, (string) ($row['external_id'] ?? $productId));
            if ($cats !== []) {
                $categoryName = (string) ($cats[0]['name'] ?? '');
                $categoryExternalId = (string) ($cats[0]['external_id'] ?? '');
                
                // Build breadcrumb from category tree
                $catTree = $this->categoryTree($businessId, $subsiteId);
                $catById = [];
                foreach ($catTree as $cat) {
                    $catById[(string) ($cat['external_id'] ?? '')] = $cat;
                }
                $breadcrumbHtml = $this->buildCategoryBreadcrumb($catById, $categoryExternalId, $subsiteId, $basePath);
            } else {
                // Fallback breadcrumb when product has no categories
                $breadcrumbHtml = '<a href="' . $basePath . '/catalog" class="hover:text-[#1C1C1E] transition-colors">Sách</a>';
            }
        } catch (\Throwable) {
            // Fallback on error
            $breadcrumbHtml = '<a href="' . $basePath . '/catalog" class="hover:text-[#1C1C1E] transition-colors">Sách</a>';
        }

        // Canonical rental pricing from the value-based quote.
        $basePrice     = $salePrice ?? $price;
        $rentalQuote   = RentalPricing::quote($basePrice);
        $rentalPrice   = $this->formatVnd($rentalQuote['fee']);
        $depositAmount = $rentalQuote['deposit'];
        $deposit       = $depositAmount > 0 ? $this->formatVnd($depositAmount) : '0₫';
        $refundAmount  = $rentalQuote['refund'];
        $refund        = $this->formatVnd($refundAmount);

        // Discount percentage vs. original price.
        $discountPercent = 0;
        if ($price > 0 && $salePrice !== null && $salePrice > 0 && $price > $salePrice) {
            $discountPercent = (int) round((1 - $salePrice / $price) * 100);
        }

        $displayPrice = $salePrice !== null && $salePrice > 0 ? $this->formatVnd($salePrice) : $this->formatVnd($price);
        $originalPrice = $this->formatVnd($price);

        $conditionData = $this->conditionParser->parse($payload, $name);
        // Sub-site rows can carry a legacy `demo-business` id while Nhanh
        // products/depots are keyed by the real business id (218756).
        $productBusinessId = trim((string) ($row['business_id'] ?? ''));
        $warehouse = $this->warehouseLocator->locate(
            $productBusinessId !== '' ? $productBusinessId : $businessId,
            $payload,
            $stock,
        );

        $conditionTagsHtml = '';
        foreach ($conditionData['tags'] as $tag) {
            $conditionTagsHtml .= '<span class="bp-condition-tag">'
                . htmlspecialchars($tag, ENT_QUOTES) . '</span>';
        }
        if ($conditionTagsHtml === '') {
            $conditionTagsHtml = '<span class="bp-condition-tag bp-condition-tag--muted">Chưa ghi nhận khuyết điểm cụ thể</span>';
        }

        $conditionPanel = $this->conditionPanel($conditionData, $conditionTagsHtml);
        $warehousePanel = $this->warehousePanel($warehouse);
        $galleryHtml = $this->gallery($image, $payload, $name);
        $specsHtml = $this->specifications([
            'Mã sản phẩm (SKU)' => $sku,
            'Tác giả'           => $author !== '' ? $author : '',
            'Nhà xuất bản'      => $publisher !== '' ? $publisher : '',
            'Năm xuất bản'      => $year,
            'Số trang'          => $pages !== '' ? $pages . ' trang' : '',
            'Định dạng'         => in_array('Bìa cứng', $conditionData['tags'], true) ? 'Bìa cứng' : '',
            'Tình trạng'        => $conditionData['summary'],
            'Số lượng tại kho'  => $stock > 0 ? $this->formatNumber($stock) . ' cuốn' : 'Tạm hết',
            'Vị trí lưu kho'    => $warehouse['name'] . ($warehouse['location'] !== '' ? ' — ' . $warehouse['location'] : ''),
            'Mã kho'            => $warehouse['code'],
        ]);

        // Related products (other products on the same subsite) for the
        // "Sản phẩm khác" section on the product detail page.
        $catalogUrl = $this->catalogUrl($subsiteId, $basePath);
        $relatedResult = [];
        $relatedFilters = ['subsite_id' => $subsiteId, 'is_active' => 1];
        if ($categoryExternalId !== '') {
            $relatedFilters['category_id'] = $categoryExternalId;
        }
        try {
            $relatedResult = $this->products->search(
                $businessId,
                $relatedFilters,
                0,
                12,
                ['created_at' => 'DESC'],
            );
            if (empty($relatedResult['items'])) {
                unset($relatedFilters['category_id']);
                $relatedResult = $this->products->search(
                    $businessId,
                    $relatedFilters,
                    0,
                    12,
                    ['created_at' => 'DESC'],
                );
            }
        } catch (\Throwable) {
            $relatedResult = ['items' => []];
        }
        $relatedItems = array_values(array_filter(
            is_array($relatedResult['items'] ?? null) ? $relatedResult['items'] : [],
            static function (array $p) use ($resolvedId, $externalId): bool {
                $pid = (string) ($p['external_id'] ?? $p['id'] ?? '');
                return $pid !== '' && $pid !== $resolvedId && $pid !== $externalId;
            }
        ));
        $relatedItems = array_slice($relatedItems, 0, 8);
        $relatedProductsHtml = $this->cards($relatedItems, $catalogUrl, $subsiteId, $basePath);

        return [
            'canonical_slug' => $canonicalSlug,
            'base_path' => $basePath,
            'related_products' => $relatedProductsHtml,
            'catalog_url' => $catalogUrl,
            'product' => [
                'name'             => htmlspecialchars($name, ENT_QUOTES),
                'price'            => $originalPrice,
                'sale_price'       => $displayPrice,
                'sale_price_raw'   => (string) ($salePrice ?? $price),
                'rental_price'     => $rentalPrice,
                'rental_price_raw' => (string) $rentalQuote['fee'],
                'rental_days'      => (string) RentalPricing::RENTAL_DAYS,
                'deposit'          => $deposit,
                'deposit_raw'      => (string) $depositAmount,
                'refund'           => $refund,
                'refund_raw'       => (string) $refundAmount,
                'discount_percent' => (string) $discountPercent,
                'image'            => htmlspecialchars($image, ENT_QUOTES),
                'stock'            => (string) $stock,
                'stock_label'      => $stock > 0 ? 'Còn ' . $this->formatNumber($stock) . ' cuốn' : 'Tạm hết',
                'author'           => htmlspecialchars($author !== '' ? $author : 'Đang cập nhật', ENT_QUOTES),
                'publisher'        => htmlspecialchars($publisher !== '' ? $publisher : 'Đang cập nhật', ENT_QUOTES),
                'year'             => htmlspecialchars($year !== '' ? $year : '', ENT_QUOTES),
                'pages'            => htmlspecialchars($pages !== '' ? $pages : '', ENT_QUOTES),
                'sku'              => htmlspecialchars($sku, ENT_QUOTES),
                'brand'            => htmlspecialchars($brand, ENT_QUOTES),
                'category'         => htmlspecialchars($categoryName !== '' ? $categoryName : 'Sách', ENT_QUOTES),
                'breadcrumb'       => $breadcrumbHtml,
                'description'      => $description,
                'condition'        => htmlspecialchars($conditionData['summary'], ENT_QUOTES),
                'condition_note'   => htmlspecialchars($conditionData['note'], ENT_QUOTES),
                'condition_label'  => htmlspecialchars($conditionData['label'], ENT_QUOTES),
                'condition_grade'  => htmlspecialchars($conditionData['grade'], ENT_QUOTES),
                'condition_percent' => $conditionData['percent'] !== null ? (string) $conditionData['percent'] : '',
                'condition_tags'   => $conditionTagsHtml,
                'condition_panel'  => $conditionPanel,
                'warehouse_name'   => htmlspecialchars($warehouse['name'], ENT_QUOTES),
                'warehouse_code'   => htmlspecialchars($warehouse['code'], ENT_QUOTES),
                'warehouse_address' => htmlspecialchars($warehouse['address'], ENT_QUOTES),
                'warehouse_location' => htmlspecialchars($warehouse['location'], ENT_QUOTES),
                'warehouse_stock'  => (string) $warehouse['stock'],
                'warehouse_panel'  => $warehousePanel,
                'gallery_html'     => $galleryHtml,
                'specs_html'       => $specsHtml,
                'id'               => htmlspecialchars($resolvedId, ENT_QUOTES),
                'internal_id'      => htmlspecialchars($internalId !== '' ? $internalId : $resolvedId, ENT_QUOTES),
                'slug'             => htmlspecialchars($canonicalSlug, ENT_QUOTES),
                'url'              => htmlspecialchars($detailUrl, ENT_QUOTES),
            ],
        ];
    }

    /**
     * Catalog listing data: filtered / sorted / paginated products.
     *
     * @param array<string, mixed> $query request query params (q, category, sort, page)
     * @param array<string, mixed>|null $subsite resolved sub-site row, when known
     * @param string|null $host request host (clean vs prefixed URL shape)
     *
     * @return array<string, mixed>
     */
    public function catalog(string $subsiteId, string $businessId, array $query, ?array $subsite = null, ?string $host = null): array
    {
        $basePath = $this->basePathFor($subsiteId, $subsite, $host);
        $catalogUrl = $this->catalogUrl($subsiteId, $basePath);
        $categories = $this->categories($subsiteId, $businessId);
        $counts = $this->categoryCounts($businessId, $subsiteId);

        $keyword = trim((string) ($query['q'] ?? ''));
        $categorySlug = trim((string) ($query['category'] ?? ''));
        [$sortKey, $repoSort] = $this->resolveSort((string) ($query['sort'] ?? 'newest'));
        $page = max(1, (int) ($query['page'] ?? 1));

        $filters = ['subsite_id' => $subsiteId, 'is_active' => 1];
        if ($keyword !== '') {
            $filters['keyword'] = $keyword;
        }
        if ($categorySlug !== '') {
            $category = $this->categories->findBySlug($businessId, $subsiteId, $categorySlug);
            if ($category !== null && isset($category['external_id'])) {
                $filters['category_id'] = (string) $category['external_id'];
            }
        }

        $size = self::PER_PAGE;
        $offset = ($page - 1) * $size;

        $result = $this->products->search($businessId, $filters, $offset, $size, $repoSort);
        $total = (int) $result['total'];
        $lastPage = max(1, (int) ceil($total / $size));

        // "Tất cả" always reflects the full active inventory, not the filtered subset.
        $grandTotal = ($keyword === '' && $categorySlug === '')
            ? $total
            : (int) $this->products->search($businessId, ['subsite_id' => $subsiteId, 'is_active' => 1], 0, 1)['total'];

        return [
            'result_count' => $this->formatNumber($total),
            'category_count' => $this->formatNumber(count($categories)),
            'book_grid_cards' => $result['items'] === []
                ? $this->emptyState($catalogUrl)
                : $this->cards($result['items'], $catalogUrl, $subsiteId, $basePath),
            'base_path' => $basePath,
            'category_filter' => $this->categoryFilter($categories, $counts, $categorySlug, $catalogUrl, $grandTotal, $query),
            'sort_control' => $this->sortControl($sortKey, $query, $catalogUrl),
            'pagination' => $this->pagination($page, $lastPage, $total, $query, $catalogUrl),
            'search_box' => $this->searchBox($keyword, $categorySlug, $sortKey, $catalogUrl),
            'catalog_url' => $catalogUrl,
        ];
    }

    /**
     * Resolve the requested sort key to a repository sort map.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function resolveSort(string $key): array
    {
        return match ($key) {
            'price_asc' => ['price_asc', ['price' => 'ASC']],
            'price_desc' => ['price_desc', ['price' => 'DESC']],
            'name' => ['name', ['name' => 'ASC']],
            default => ['newest', ['created_at' => 'DESC']],
        };
    }

    /**
     * Top-level storefront categories for a sub-site.
     *
     * The BookPress category table is populated from Nhanh.vn imports and can
     * contain hundreds of nested buckets (publishers, price tiers, partner
     * stores) with dangling parents. The storefront filter surfaces only the
     * strict top-level rows (no parent) — the sections a reader actually
     * browses — rather than the full import taxonomy.
     *
     * Also deduplicates by slug because the same category can come from both
     * product categories and internal categories feeds with different external_ids.
     *
     * @return list<array<string, mixed>>
     */
    private function categories(string $subsiteId, string $businessId): array
    {
        $query = $this->db->select('*')
            ->from($this->table('bookpress_categories'));
        if ($subsiteId !== '') {
            $query->where('subsite_id', $subsiteId);
        } else {
            $query->where('business_id', $businessId);
        }

        $rows = $query->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->run()
            ->fetchAll();

        $top = [];
        $seenSlugs = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $parentId = $row['parent_id'] ?? null;
            if ($parentId === null || $parentId === '' || $parentId === 0 || $parentId === '0') {
                $slug = (string) ($row['slug'] ?? '');
                if ($slug !== '' && isset($seenSlugs[$slug])) {
                    continue;
                }
                if ($slug !== '') {
                    $seenSlugs[$slug] = true;
                }
                $top[] = $row;
            }
        }

        return $top;
    }

    /**
     * Number of products per category (category external_id => count).
     *
     * @return array<string, int>
     */
    private function categoryCounts(string $businessId, string $subsiteId): array
    {
        $pivot = $this->db->hasTable($this->table('product_categories'))
            ? $this->table('product_categories')
            : $this->table('bookpress_product_categories');

        if (!$this->db->hasTable($pivot) || !$this->db->hasTable($this->table('products'))) {
            return [];
        }

        $query = $this->db->select(
            new Fragment('pc.category_id AS category_id'),
            new Fragment('COUNT(DISTINCT p.id) AS cnt'),
        )
            ->from($pivot . ' AS pc')
            ->join('INNER', $this->table('products') . ' AS p')
            ->on('p.external_id', 'pc.product_id')
            ->where('p.subsite_id', $subsiteId)
            ->where('pc.business_id', $businessId);

        if ($this->productsHaveSoftDeleteColumn()) {
            $query->where('p.is_deleted', 0);
        }

        $rows = $query
            ->groupBy('pc.category_id')
            ->run()
            ->fetchAll();

        $counts = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $id = (string) ($row['category_id'] ?? '');
            if ($id !== '') {
                $counts[$id] = (int) ($row['cnt'] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * @param list<array<string, mixed>> $categories
     * @param array<string, int>         $counts
     * @param array<string, mixed>       $query
     */
    private function categoryFilter(
        array $categories,
        array $counts,
        string $activeSlug,
        string $catalogUrl,
        int $totalProducts,
        array $query = [],
    ): string {
        $base = $this->buildUrl($catalogUrl, array_merge($query, ['category' => null, 'page' => null]));

        $total = $totalProducts;

        $items = [];
        $items[] = $this->categoryItem('', 'Tất cả', $total, $activeSlug === '', $base);

        foreach ($categories as $category) {
            $slug = (string) ($category['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $name = (string) ($category['name'] ?? $slug);
            $count = (int) ($counts[(string) ($category['external_id'] ?? '')] ?? 0);
            $url = $this->buildUrl($catalogUrl, array_merge($query, [
                'category' => $slug,
                'page' => null,
            ]));
            $items[] = $this->categoryItem($slug, $name, $count, $activeSlug === $slug, $url);
        }

        return implode('', $items);
    }

    private function categoryItem(string $slug, string $name, int $count, bool $active, string $url): string
    {
        $activeClass = $active
            ? 'bg-[#1C1C1E] text-white shadow-xs font-semibold'
            : 'text-[#4A4A4A] hover:bg-[#FAF9F5] hover:text-[#1C1C1E]';
        $countClass = $active ? 'text-white/80' : 'text-[#8C877D]';

        // Hide the badge for empty categories (except "Tất cả") so the list
        // stays clean until products are linked to categories.
        $badge = ($count > 0 || $slug === '')
            ? '<span class="text-[10px] font-mono shrink-0 ml-2 ' . $countClass . '">' . $this->formatNumber($count) . '</span>'
            : '';

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '" class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium transition-all flex items-center justify-between '
            . $activeClass . '"><span class="truncate">' . htmlspecialchars($name, ENT_QUOTES)
            . '</span>' . $badge . '</a>';
    }

    /**
     * @param array<string, mixed> $query
     */
    private function sortControl(string $activeKey, array $query, string $catalogUrl): string
    {
        $options = [
            'newest' => 'Sắp xếp: Nổi bật nhất',
            'price_asc' => 'Giá: Thấp đến Cao',
            'price_desc' => 'Giá: Cao đến Thấp',
            'name' => 'Tên: A → Z',
        ];

        $hidden = '';
        $q = (string) ($query['q'] ?? '');
        $category = (string) ($query['category'] ?? '');
        if ($q !== '') {
            $hidden .= '<input type="hidden" name="q" value="' . htmlspecialchars($q, ENT_QUOTES) . '" />';
        }
        if ($category !== '') {
            $hidden .= '<input type="hidden" name="category" value="' . htmlspecialchars($category, ENT_QUOTES) . '" />';
        }

        $select = '<select name="sort" data-bp-sort class="bg-transparent text-xs font-medium text-[#1C1C1E] focus:outline-none cursor-pointer pr-1">';
        foreach ($options as $value => $label) {
            $selected = $value === $activeKey ? ' selected' : '';
            $select .= '<option value="' . $value . '"' . $selected . '>' . htmlspecialchars($label, ENT_QUOTES) . '</option>';
        }
        $select .= '</select>';

        return '<form method="get" action="' . htmlspecialchars($catalogUrl, ENT_QUOTES) . '" class="flex items-center gap-2 bg-white border border-[#DDD9CE] rounded-xl px-3 py-1.5 shadow-xs">'
            . $hidden
            . '<svg class="w-3.5 h-3.5 text-[#8C877D]" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 16 4 4 4-4"/><path d="M7 20V4"/><path d="m21 8-4-4-4 4"/><path d="M17 4v16"/></svg>'
            . $select
            . '</form>';
    }

    /**
     * @param array<string, mixed> $query
     */
    private function searchBox(string $keyword, string $category, string $sortKey, string $catalogUrl): string
    {
        $hidden = '';
        if ($category !== '') {
            $hidden .= '<input type="hidden" name="category" value="' . htmlspecialchars($category, ENT_QUOTES) . '" />';
        }
        if ($sortKey !== '' && $sortKey !== 'newest') {
            $hidden .= '<input type="hidden" name="sort" value="' . htmlspecialchars($sortKey, ENT_QUOTES) . '" />';
        }

        return '<form method="get" action="' . htmlspecialchars($catalogUrl, ENT_QUOTES) . '" class="flex items-center gap-2">'
            . $hidden
            . '<div class="relative flex-1">'
            . '<svg class="w-4 h-4 text-[#8C877D] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>'
            . '<input type="text" name="q" value="' . htmlspecialchars($keyword, ENT_QUOTES) . '" placeholder="Tìm sách, tác giả..." class="w-full pl-9 pr-3 py-2 bg-white border border-[#DDD9CE] rounded-xl text-xs text-[#1C1C1E] placeholder:text-[#8C877D] focus:outline-none focus:ring-2 focus:ring-[#E05A38]/30 focus:border-[#E05A38] transition-all" />'
            . '</div>'
            . '<button type="submit" class="px-3 py-2 bg-[#1C1C1E] hover:bg-[#333336] text-white rounded-xl text-xs font-medium transition-colors active:scale-95 shadow-xs">Tìm</button>'
            . '</form>';
    }

    /**
     * @param array<string, mixed> $query
     */
    private function pagination(int $page, int $lastPage, int $total, array $query, string $catalogUrl): string
    {
        if ($total === 0) {
            return '';
        }

        $links = [];
        if ($page > 1) {
            $links[] = $this->pageLink($page - 1, '‹', $query, $catalogUrl, 'px-3 py-2');
        }

        $start = max(1, $page - 2);
        $end = min($lastPage, $page + 2);
        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $page;
            $class = $active
                ? 'px-3 py-2 rounded-lg text-xs font-semibold bg-[#1C1C1E] text-white shadow-xs'
                : 'px-3 py-2 rounded-lg text-xs font-medium text-[#4A4A4A] hover:bg-[#FAF9F5] hover:text-[#1C1C1E] transition-all';
            $links[] = $this->pageLink($i, (string) $i, $query, $catalogUrl, $class);
        }

        if ($page < $lastPage) {
            $links[] = $this->pageLink($page + 1, '›', $query, $catalogUrl, 'px-3 py-2');
        }

        return '<nav class="flex items-center justify-center gap-1.5 mt-8" aria-label="Pagination">' . implode('', $links) . '</nav>';
    }

    /**
     * @param array<string, mixed> $query
     */
    private function pageLink(int $page, string $label, array $query, string $catalogUrl, string $class): string
    {
        $url = $this->buildUrl($catalogUrl, array_merge($query, ['page' => $page]));

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '" class="' . $class . '">' . htmlspecialchars($label, ENT_QUOTES) . '</a>';
    }

    /**
     * @param list<array<string, mixed>> $products
     */
    private function cards(array $products, string $catalogUrl, string $subsiteId = '', ?string $basePath = null): string
    {
        $html = '';
        foreach ($products as $product) {
            $html .= $this->card($product, $catalogUrl, $subsiteId, $basePath);
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $product
     */
    private function card(array $product, string $catalogUrl, string $subsiteId = '', ?string $basePath = null): string
    {
        $id = (string) ($product['external_id'] ?? $product['id'] ?? '');
        $name = (string) ($product['name'] ?? '');
        $payload = $product['payload'] ?? [];
        if (is_string($payload)) {
            $payload = json_decode($payload, true) ?? [];
        }
        $image = $this->resolveImage($product, is_array($payload) ? $payload : []);

        $price = (int) ($product['price'] ?? 0);
        $salePrice = $product['sale_price'] ?? null;
        $salePrice = $salePrice === null || $salePrice === '' ? null : (int) $salePrice;
        $stock = $this->resolveStock($product);

        $detailUrl = '#';
        if ($id !== '') {
            if ($basePath !== null) {
                $detailUrl = $this->productUrl($subsiteId, $product, $id, $basePath);
            } elseif ($subsiteId !== '') {
                $detailUrl = $this->productUrl($subsiteId, $product, $id);
            } elseif ($catalogUrl !== '') {
                $basePrefix = preg_replace('#/catalog/?$#', '', rtrim($catalogUrl, '/')) ?? rtrim($catalogUrl, '/');
                $detailUrl = $basePrefix . '/product/' . rawurlencode($this->productSlugSegment($product, $id));
            }
        }
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES);
        $saleBasis = $salePrice !== null && $salePrice > 0 ? $salePrice : $price;
        $rentalLabel = 'Thuê ' . $this->formatVnd(RentalPricing::quote($saleBasis)['fee']);

        $discountBadge = '';
        if ($salePrice !== null && $salePrice > 0 && $price > $salePrice) {
            $percent = (int) round((1 - $salePrice / $price) * 100);
            if ($percent > 0) {
                $discountBadge = '<div class="absolute top-2.5 left-2.5 bg-[#1C1C1E] text-white text-[11px] font-mono px-2 py-0.5 rounded font-medium shadow-xs">-' . $percent . '%</div>';
            }
        }

        $priceBlock = '<span class="text-[10px] text-[#8C877D] block">Giá mua đứt:</span>'
            . '<span class="font-mono text-sm sm:text-base font-bold text-[#1C1C1E]">'
            . ($salePrice !== null && $salePrice > 0 ? $this->formatVnd($salePrice) : $this->formatVnd($price))
            . '</span>';
        $originalPrice = ($salePrice !== null && $salePrice > 0 && $price > $salePrice)
            ? '<span class="text-[11px] font-mono text-[#9E9A90] line-through">' . $this->formatVnd($price) . '</span>'
            : '';

        $stockLabel = $stock > 0 ? 'Còn ' . $this->formatNumber($stock) . ' cuốn' : 'Tạm hết';

        return '<div class="group flex flex-col bg-white border border-[#E8E6DF] rounded-2xl overflow-hidden hover:border-[#1C1C1E] transition-all hover:shadow-lg duration-200">'
            . '<div class="relative aspect-[3/4] bg-[#F5F3EC] overflow-hidden cursor-pointer">'
            . '<a href="' . $e($detailUrl) . '"><img class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-300" src="' . $e($image) . '" alt="' . $e($name) . '" loading="lazy" /></a>'
            . $discountBadge
            . '<div class="absolute top-2.5 right-2.5 bg-[#E05A38] text-white text-[10px] font-semibold px-2 py-0.5 rounded shadow-xs flex items-center gap-1"><svg class="w-2.5 h-2.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg><span>' . $e($rentalLabel) . '</span></div>'
            . '<div class="absolute bottom-2 left-2 right-2 flex items-center justify-between pointer-events-none"><span class="text-[10px] bg-black/75 text-white/95 px-2 py-0.5 rounded backdrop-blur-xs flex items-center gap-1 truncate max-w-[85%]"><svg class="w-2.5 h-2.5 text-[#E05A38] shrink-0" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg><span>' . $e($stockLabel) . '</span></span></div>'
            . '</div>'
            . '<div class="p-3.5 sm:p-4 flex-1 flex flex-col justify-between space-y-3">'
            . '<div class="space-y-1.5">'
            . '<div class="flex items-center gap-1.5 text-[11px] text-[#706D65] truncate"><span class="font-semibold text-[#1C1C1E]">' . $e($stockLabel) . '</span></div>'
            . '<h3 class="font-serif text-sm sm:text-base font-semibold text-[#1C1C1E] leading-snug line-clamp-2 hover:text-[#E05A38] cursor-pointer transition-colors"><a href="' . $e($detailUrl) . '">' . $e($name) . '</a></h3>'
            . '</div>'
            . '<div class="pt-2.5 border-t border-[#F0EFEA] space-y-2"><div class="flex items-baseline justify-between"><div>' . $priceBlock . '</div>' . $originalPrice . '</div>'
            . '<div class="grid grid-cols-2 gap-1.5 pt-1">'
            . '<a href="' . $e($detailUrl) . '" class="py-1.5 px-2 bg-[#FAF9F5] border border-[#DDD9CE] hover:border-[#E05A38] hover:text-[#E05A38] text-[#1C1C1E] rounded-xl text-[11px] font-semibold transition-colors flex items-center justify-center gap-1 active:scale-95 shadow-xs"><span>' . $e($rentalLabel) . '</span></a>'
            . '<a href="' . $e($detailUrl) . '" class="py-1.5 px-2 bg-[#1C1C1E] hover:bg-[#333336] text-white rounded-xl text-[11px] font-medium transition-colors flex items-center justify-center gap-1 active:scale-95 shadow-xs"><svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg><span>Mua ngay</span></a>'
            . '</div></div>'
            . '</div></div>';
    }

    private function emptyState(string $catalogUrl): string
    {
        return '<div class="col-span-full flex flex-col items-center justify-center py-16 text-center">'
            . '<p class="text-sm text-[#706D65]">Không tìm thấy sách phù hợp.</p>'
            . '<a href="' . htmlspecialchars($catalogUrl, ENT_QUOTES) . '" class="mt-3 text-xs font-semibold text-[#E05A38] hover:underline">Xem tất cả sách</a>'
            . '</div>';
    }

    /**
     * Build a URL with query params, dropping null / empty values.
     *
     * @param array<string, mixed> $params
     */
    private function buildUrl(string $base, array $params): string
    {
        $clean = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $clean[$key] = $value;
        }

        $query = http_build_query($clean);

        return $query === '' ? $base : $base . '?' . $query;
    }

    private function catalogUrl(string $subsiteId, ?string $basePath = null): string
    {
        $basePath ??= $this->basePathFor($subsiteId, null, null);

        return $basePath . '/catalog';
    }

    /**
     * Storefront prefix for a sub-site on the current host: '' on a clean
     * tenant host (custom domain / {site}.bookowl.org / domains.json host),
     * '/bookpress/{siteId}' on the main host. The sub-site row is passed by
     * the controller when available; otherwise it is looked up fail-soft
     * (provider unit tests run without a subsites table).
     *
     * @param array<string, mixed>|null $subsite
     */
    private function basePathFor(string $subsiteId, ?array $subsite, ?string $host): string
    {
        $resolved = $subsite ?? $this->lookupSubsite($subsiteId) ?? ['subsite_id' => $subsiteId];

        $host ??= StorefrontUrl::hostFromHeaders(
            $_SERVER['HTTP_HOST'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );

        return StorefrontUrl::basePath($resolved, $host, $this->domainMap());
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lookupSubsite(string $subsiteId): ?array
    {
        if ($subsiteId === '') {
            return null;
        }

        try {
            $table = $this->table('bookpress_subsites');
            if (!$this->db->hasTable($table)) {
                return null;
            }

            $row = $this->db->select('*')
                ->from($table)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();

            if ($row === false || !is_array($row)) {
                return null;
            }

            $out = [];
            foreach ($row as $key => $value) {
                if (is_string($key)) {
                    $out[$key] = $value;
                }
            }

            return $out;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, string>
     */
    private function domainMap(): array
    {
        return $this->domainMapCache ??= StorefrontUrl::domainMapFromFile();
    }

    private function table(string $name): string
    {
        return $this->prefix . $name;
    }

    /**
     * Whether bow_products has the soft-delete flag.
     *
     * The column is added by the 2026_12_12_000001_bow_products_soft_delete
     * migration. Installs that have not run it yet must keep rendering, so the
     * check is defensive and cached for the lifetime of this provider.
     */
    private function productsHaveSoftDeleteColumn(): bool
    {
        if ($this->hasSoftDeleteColumn !== null) {
            return $this->hasSoftDeleteColumn;
        }

        try {
            $table = $this->table('products');
            if (!$this->db->hasTable($table)) {
                return $this->hasSoftDeleteColumn = false;
            }

            $resolved = $this->db->table($table);

            return $this->hasSoftDeleteColumn =
                $resolved instanceof \Cycle\Database\Table
                && $resolved->getSchema()->hasColumn('is_deleted');
        } catch (\Throwable) {
            return $this->hasSoftDeleteColumn = false;
        }
    }

    /**
     * Fahasa-style condition panel tailored for used books: grade, percentage
     * bar, concrete defect tags and an explicit note about real photos.
     *
     * @param array<string, mixed> $condition
     */
    private function conditionPanel(array $condition, string $tagsHtml): string
    {
        $percent = $condition['percent'];
        $grade = htmlspecialchars((string) $condition['grade'], ENT_QUOTES);
        $label = htmlspecialchars((string) $condition['label'], ENT_QUOTES);
        $note = htmlspecialchars((string) $condition['note'], ENT_QUOTES);
        $tone = !$condition['has_data'] ? 'unknown'
            : ($percent !== null && $percent >= 90 ? 'excellent'
                : ($percent !== null && $percent >= 75 ? 'good' : 'fair'));

        $bar = '';
        if ($percent !== null) {
            $width = max(0, min(100, $percent));
            $bar = '<div class="bp-condition-meter" role="img" aria-label="Độ mới ' . $width . '%">'
                . '<div class="bp-condition-meter__fill bp-condition-meter__fill--' . $tone . '" style="width:' . $width . '%"></div>'
                . '</div>'
                . '<div class="bp-condition-meter__scale"><span>0%</span><span>Độ mới ' . $width . '%</span><span>100%</span></div>';
        }

        return '<div class="bp-condition bp-condition--' . $tone . '">'
            . '<div class="bp-condition__head">'
            . '<div class="bp-condition__icon" aria-hidden="true">'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>'
            . '</div>'
            . '<div class="bp-condition__titles">'
            . '<div class="bp-condition__eyebrow">Tình trạng sách cũ · Kiểm định thực tế</div>'
            . '<div class="bp-condition__title"><span>' . $label . '</span><span class="bp-condition__grade">' . $grade . '</span></div>'
            . '</div>'
            . '</div>'
            . $bar
            . '<div class="bp-condition__tags">' . $tagsHtml . '</div>'
            . '<p class="bp-condition__note">' . $note . '</p>'
            . '</div>';
    }

    /**
     * Warehouse / storage location card backed by real Nhanh depot inventory.
     *
     * @param array<string, mixed> $warehouse
     */
    private function warehousePanel(array $warehouse): string
    {
        $name = htmlspecialchars((string) $warehouse['name'], ENT_QUOTES);
        $code = htmlspecialchars((string) $warehouse['code'], ENT_QUOTES);
        $address = htmlspecialchars((string) $warehouse['address'], ENT_QUOTES);
        $location = htmlspecialchars((string) $warehouse['location'], ENT_QUOTES);
        $stock = max(0, (int) $warehouse['stock']);

        $details = [];
        if ($location !== '') {
            $details[] = '<div class="bp-warehouse__row"><span>Vị trí:</span><strong>' . $location . '</strong></div>';
        }
        if ($address !== '') {
            $details[] = '<div class="bp-warehouse__row"><span>Địa chỉ kho:</span><span>' . $address . '</span></div>';
        }
        if ($code !== '') {
            $details[] = '<div class="bp-warehouse__row"><span>Mã kho:</span><span class="bp-mono">' . $code . '</span></div>';
        }
        $details[] = '<div class="bp-warehouse__row"><span>Số cuốn sẵn tại kho:</span><strong>'
            . ($stock > 0 ? $this->formatNumber($stock) . ' cuốn' : 'Tạm hết')
            . '</strong></div>';

        $hint = $warehouse['is_known']
            ? 'Có thể đến đọc thử trực tiếp tại kho hoặc đặt giao hàng nhanh trong ngày.'
            : 'Thông tin kho đang được đồng bộ; liên hệ cửa hàng để xác nhận vị trí lưu kho.';

        return '<div class="bp-warehouse">'
            . '<div class="bp-warehouse__head">'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>'
            . '<div><div class="bp-warehouse__eyebrow">Vị trí lưu kho hiện tại</div>'
            . '<div class="bp-warehouse__name">' . $name . '</div></div>'
            . '</div>'
            . '<div class="bp-warehouse__details">' . implode('', $details) . '</div>'
            . '<p class="bp-warehouse__hint">' . htmlspecialchars($hint, ENT_QUOTES) . '</p>'
            . '</div>';
    }

    /**
     * Main image + clickable thumbnails (Nhanh `images.avatar` + `images.others`).
     *
     * @param array<string, mixed> $payload
     */
    private function gallery(string $cover, array $payload, string $name): string
    {
        $images = [];
        $payloadImages = $payload['images'] ?? [];
        if (is_array($payloadImages)) {
            foreach ([$payloadImages['avatar'] ?? null, ...(is_array($payloadImages['others'] ?? null) ? $payloadImages['others'] : [])] as $url) {
                if (!is_string($url)) {
                    continue;
                }
                $url = trim($url);
                if ($url !== '' && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://') || str_starts_with($url, '/'))) {
                    $images[$url] = true;
                }
            }
        }
        $images[$cover] = true;
        $list = array_keys($images);
        if ($list === []) {
            $list = [self::PLACEHOLDER_IMAGE];
        }

        $alt = htmlspecialchars($name, ENT_QUOTES);
        $main = '<div class="bp-gallery__stage">'
            . '<img data-bp-gallery-main src="' . htmlspecialchars($list[0], ENT_QUOTES) . '" alt="' . $alt . '" />'
            . '<span class="bp-gallery__counter" data-bp-gallery-counter>1 / ' . count($list) . '</span>'
            . '</div>';

        $thumbs = '';
        if (count($list) > 1) {
            $thumbs = '<div class="bp-gallery__thumbs">';
            foreach ($list as $index => $url) {
                $thumbs .= '<button type="button" class="bp-gallery__thumb' . ($index === 0 ? ' is-active' : '') . '"'
                    . ' data-bp-gallery-src="' . htmlspecialchars($url, ENT_QUOTES) . '"'
                    . ' data-bp-gallery-index="' . ($index + 1) . '"'
                    . ' aria-label="Xem ảnh ' . ($index + 1) . '">'
                    . '<img src="' . htmlspecialchars($url, ENT_QUOTES) . '" alt="" loading="lazy" />'
                    . '</button>';
            }
            $thumbs .= '</div>';
        }

        return '<div class="bp-gallery">' . $main . $thumbs . '</div>';
    }

    /**
     * @param array<string, string> $rows
     */
    private function specifications(array $rows): string
    {
        $html = '<dl class="bp-specs">';
        foreach ($rows as $label => $value) {
            $value = trim($value);
            if ($value === '') {
                continue;
            }
            $html .= '<div class="bp-specs__row"><dt>' . htmlspecialchars($label, ENT_QUOTES) . '</dt>'
                . '<dd>' . htmlspecialchars($value, ENT_QUOTES) . '</dd></div>';
        }

        return $html . '</dl>';
    }

    private function formatVnd(int $amount): string
    {
        return $this->formatNumber($amount) . '₫';
    }

    private function formatNumber(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    /**
     * Resolve a product row from either raw ID/external_id or pretty
     * `<slug>-<id>.html` URL segments.
     *
     * @return array<string, mixed>|null
     */
    private function resolveProductRow(string $subsiteId, string $businessId, string $slugOrId): ?array
    {
        $slugOrId = trim($slugOrId);
        if ($slugOrId === '') {
            return null;
        }

        // Soft-deleted products (excluded import categories) stay stored
        // for order history but are not storefront-visible.
        $visible = static fn (?array $row): ?array => $row !== null && empty($row['is_deleted']) ? $row : null;

        $row = $visible($this->products->findById($businessId, $slugOrId, $subsiteId));
        if ($row !== null) {
            return $row;
        }

        $stem = str_ends_with(strtolower($slugOrId), '.html')
            ? substr($slugOrId, 0, -5)
            : $slugOrId;

        if ($stem !== $slugOrId) {
            $row = $visible($this->products->findById($businessId, $stem, $subsiteId));
            if ($row !== null) {
                return $row;
            }
        }

        // Try splitting at trailing hyphens from right to left (supports both
        // `<slug>-40111` and `<slug>-book-1` where external_id contains `-`).
        $pos = strlen($stem);
        for ($i = 0; $i < 4; $i++) {
            $dash = strrpos(substr($stem, 0, $pos), '-');
            if ($dash === false) {
                break;
            }
            $candidateId = substr($stem, $dash + 1);
            if ($candidateId !== '') {
                $row = $visible($this->products->findById($businessId, $candidateId, $subsiteId));
                if ($row !== null) {
                    return $row;
                }
            }
            $pos = $dash;
        }

        return null;
    }

    /**
     * Build the canonical `<slug>-<id>.html` segment for a product URL.
     *
     * @param array<string, mixed> $product
     */
    private function productSlugSegment(array $product, string $fallbackId = ''): string
    {
        $id = (string) ($product['external_id'] ?? $fallbackId);
        if ($id === '') {
            $id = (string) ($product['id'] ?? '');
        }
        $slug = trim((string) ($product['slug'] ?? ''));
        if ($slug === '') {
            $slug = $this->slugify((string) ($product['name'] ?? ''));
        } else {
            $slug = $this->slugify($slug);
        }

        if ($id === '') {
            return $slug !== '' ? $slug . '.html' : '';
        }

        if ($slug === '' || $slug === $this->slugify($id)) {
            return $id . '.html';
        }

        return $slug . '-' . $id . '.html';
    }

    /**
     * Build the product detail URL under the sub-site's storefront prefix:
     * `/bookpress/{subsiteId}/product/{slug}-{id}.html` on the main host,
     * `/product/{slug}-{id}.html` on a clean tenant host.
     *
     * @param array<string, mixed> $product
     */
    private function productUrl(string $subsiteId, array $product, string $fallbackId = '', ?string $basePath = null): string
    {
        $segment = $this->productSlugSegment($product, $fallbackId);
        if ($segment === '' || ($subsiteId === '' && $basePath === null)) {
            return '#';
        }

        $basePath ??= $this->basePathFor($subsiteId, null, null);

        return $basePath . '/product/' . rawurlencode($segment);
    }

    /**
     * Resolve effective stock: use `stock_available` when inventory reservation
     * is tracked (`stock_on_hand` or `stock_reserved` > 0), otherwise fall back
     * to `stock` (populated from Nhanh.vn `inventory.remain`).
     *
     * @param array<string, mixed> $row
     */
    private function resolveStock(array $row): int
    {
        $onHand = (int) ($row['stock_on_hand'] ?? 0);
        $reserved = (int) ($row['stock_reserved'] ?? 0);
        $available = $row['stock_available'] ?? null;

        if ($onHand > 0 || $reserved > 0) {
            return max(0, (int) ($available ?? 0));
        }

        return max(0, (int) ($available ?? 0), (int) ($row['stock'] ?? 0));
    }

    /**
     * Resolve product cover URL from column, images list, or Nhanh payload.
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed> $payload
     */
    private function resolveImage(array $row, array $payload): string
    {
        $candidates = [];

        if (!empty($row['image']) && is_string($row['image'])) {
            $candidates[] = $row['image'];
        }

        $rowImages = $row['images'] ?? null;
        if (is_string($rowImages) && $rowImages !== '') {
            $decoded = json_decode($rowImages, true);
            if (is_array($decoded)) {
                $rowImages = $decoded;
            }
        }
        if (is_array($rowImages)) {
            if (!empty($rowImages['avatar']) && is_string($rowImages['avatar'])) {
                $candidates[] = $rowImages['avatar'];
            }
            foreach ($rowImages as $img) {
                if (is_string($img)) {
                    $candidates[] = $img;
                }
            }
        }

        $payloadImages = $payload['images'] ?? null;
        if (is_array($payloadImages)) {
            if (!empty($payloadImages['avatar']) && is_string($payloadImages['avatar'])) {
                $candidates[] = $payloadImages['avatar'];
            }
            if (!empty($payloadImages['others']) && is_array($payloadImages['others'])) {
                foreach ($payloadImages['others'] as $other) {
                    if (is_string($other)) {
                        $candidates[] = $other;
                    }
                }
            }
        }
        if (!empty($payload['image']) && is_string($payload['image'])) {
            $candidates[] = $payload['image'];
        }

        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate !== '' && (str_starts_with($candidate, 'http://') || str_starts_with($candidate, 'https://') || str_starts_with($candidate, '/'))) {
                return $candidate;
            }
        }

        return self::PLACEHOLDER_IMAGE;
    }

    private function slugify(string $value): string
    {
        $from = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'đ','è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ','ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ','ỳ','ý','ỵ','ỷ','ỹ',
            'À','Á','Ạ','Ả','Ã','Â','Ầ','Ấ','Ậ','Ẩ','Ẫ','Ă','Ằ','Ắ','Ặ','Ẳ','Ẵ',
            'Đ','È','É','Ẹ','Ẻ','Ẽ','Ê','Ề','Ế','Ệ','Ể','Ễ','Ì','Í','Ị','Ỉ','Ĩ',
            'Ò','Ó','Ọ','Ỏ','Õ','Ô','Ồ','Ố','Ộ','Ổ','Ỗ','Ơ','Ờ','Ớ','Ợ','Ở','Ỡ',
            'Ù','Ú','Ụ','Ủ','Ũ','Ư','Ừ','Ứ','Ự','Ử','Ữ','Ỳ','Ý','Ỵ','Ỷ','Ỹ',
        ];
        $to = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'd','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y',
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'd','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y',
        ];
        $ascii = str_replace($from, $to, $value);
        $slug = strtolower(trim($ascii));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

        return trim($slug, '-');
    }
}