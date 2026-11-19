<?php
/**
 * @var \App\Services\Frontend\BookowlView $view
 * @var string $title
 * @var string $description
 * @var string $content
 * @var int $notificationCount
 * @var int $cartCount
 * @var array<string, mixed> $currentUser
 * @var string $canonical Optional canonical URL (SEO).
 * @var string $ogImage Optional Open Graph image (SEO).
 * @var string $ogType Optional Open Graph type (default "website").
 * @var string $jsonLd Optional pre-encoded JSON-LD payload for <script type="application/ld+json">.
 */
$title = $title ?? 'BookOwl';
$description = $description ?? '';
$notificationCount = $notificationCount ?? 0;
$cartCount = $cartCount ?? 0;
$currentUser = $currentUser ?? ['id' => '', 'name' => '', 'avatar' => ''];
$canonical = $canonical ?? '';
$ogImage = $ogImage ?? '';
$ogType = $ogType ?? 'website';
$jsonLd = $jsonLd ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $view->e($title) ?></title>
    <meta name="description" content="<?= $view->e($description) ?>">
    <meta property="og:title" content="<?= $view->e($title) ?>">
    <meta property="og:description" content="<?= $view->e($description) ?>">
    <meta property="og:type" content="<?= $view->e($ogType) ?>">
    <?php if ($ogImage !== ''): ?>
        <meta property="og:image" content="<?= $view->e($ogImage) ?>">
    <?php endif; ?>
    <?php if ($canonical !== ''): ?>
        <link rel="canonical" href="<?= $view->e($canonical) ?>">
        <meta property="og:url" content="<?= $view->e($canonical) ?>">
    <?php endif; ?>
    <?php if ($jsonLd !== ''): ?>
        <script type="application/ld+json"><?= $jsonLd ?></script>
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/frontend/bookowl.css">
    <script src="/assets/frontend/islands.js" defer></script>
    <script src="/assets/frontend/social-feed.js" defer></script>
</head>
<body class="min-h-screen bg-slate-100 flex flex-col font-sans transition-colors">
<div class="w-full bg-slate-50/50 min-h-screen flex flex-col overflow-x-hidden">
    <?= $view->partial('navbar', [
        'notificationCount' => $notificationCount,
        'cartCount' => $cartCount,
        'currentUser' => $currentUser,
    ]) ?>
    <main class="flex-1 bg-slate-50/50 pb-20 md:pb-6">
        <?= $content ?>
    </main>
    <?= $view->partial('bottom-nav') ?>
</div>
<div id="bookowl-toast" class="hidden fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl items-center gap-2 border border-slate-700 animate-in slide-in-from-top-2"></div>
</body>
</html>
