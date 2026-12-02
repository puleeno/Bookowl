<?php
/**
 * BookPress product detail page – SSR rendering for a single product.
 * URL: /bookpress/{siteId}/product/{id}
 */

/** @var \App\Services\Frontend\BookowlView $view */
/** @var array<string, mixed> $product */
/** @var string $siteId */
/** @var string $productId */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $view->e($product['name'] ?? 'Sản phẩm') ?> – BookPress</title>
    <link rel="stylesheet" href="/content/themes/timeless/assets/css/dist/theme.css" />
    <style>
        .bp-product-hero { display: flex; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 2rem; }
        .bp-product-gallery { flex: 0 0 440px; }
        .bp-product-info { flex: 1; min-width: 240px; }
        .bp-price { font-size: 1.5rem; font-weight: 700; color: #0f172a; }
        .bp-old-price { text-decoration: line-through; color: #6b7280; margin-left: 0.5rem; }
        .bp-add-to-cart { margin-top: 1rem; }
        .bp-description { margin-top: 2rem; }
    </style>
</head>
<body>
    <?= $view->partial('frontend/partials/navbar.php') ?>
    <main class="container mx-auto p-4">
        <?php if (empty($product)): ?>
            <p class="text-red-600">Sản phẩm không tồn tại.</p>
        <?php else: ?>
            <div class="bp-product-hero">
                <div class="bp-product-gallery">
                    <?php if (!empty($product['images'])): ?>
                        <img src="<?= $view->e($product['images'][0] ?? '') ?>" alt="<?= $view->e($product['name']) ?>" class="w-full h-auto rounded-lg" />
                    <?php else: ?>
                        <img src="/content/themes/timeless/assets/img/placeholder.png" alt="Placeholder" class="w-full h-auto rounded-lg" />
                    <?php endif; ?>
                </div>
                <div class="bp-product-info">
                    <h1 class="text-2xl font-bold mb-2"><?= $view->e($product['name']) ?></h1>
                    <p class="text-sm text-gray-600 mb-2">ISBN: <?= $view->e($product['isbn'] ?? '-') ?></p>
                    <div class="flex items-baseline">
                        <span class="bp-price"><?= $view->e($product['sale_price'] ?? $product['price'] ?? '0₫') ?></span>
                        <?php if (!empty($product['original_price']) && $product['original_price'] !== $product['sale_price']): ?>
                            <span class="bp-old-price"><?= $view->e($product['original_price'] ?? $product['price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($product['stock_label'])): ?>
                        <p class="mt-2 text-sm font-semibold <?= (int)($product['stock'] ?? 0) > 0 ? 'text-green-700' : 'text-red-600' ?>">
                            <?= $view->e($product['stock_label']) ?>
                        </p>
                    <?php endif; ?>
                    <form method="POST" action="/gio-hang/add" class="bp-add-to-cart">
                        <input type="hidden" name="product_id" value="<?= $view->e($product['id']) ?>" />
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition" <?= (int)($product['stock'] ?? 0) <= 0 ? 'disabled' : '' ?>>
                            Thêm vào giỏ hàng
                        </button>
                    </form>
                </div>
            </div>
            <div class="bp-description">
                <h2 class="text-xl font-semibold mb-2">Mô tả sản phẩm</h2>
                <div class="prose max-w-none">
                    <?= $view->e($product['description'] ?? '') ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
    <?= $view->partial('frontend/partials/footer.php') ?>
</body>
</html>
