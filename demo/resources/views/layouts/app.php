<?php
/** @var array<string,mixed> $view */
/** @var string $title */
/** @var string|null $activeTab */
/** @var array<string,mixed>|null $initialState */
$title = $title ?? 'BookOwl - Cng ng c s�ch';
$activeTab = $activeTab ?? 'home';
$initialState = $initialState ?? [];
$bodyClass = $bodyClass ?? '';
?><!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="Nn tng cng ng c s�ch BookOwl - kt ni c gi, chia s review, trao i v� mua b�n s�ch.">
    <meta property="og:title" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="Nn tng cng ng c s�ch BookOwl - kt ni c gi, chia s review, trao i v� mua b�n s�ch.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/app.css">
    <style>
        :root { color-scheme: light; }
        body { font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Helvetica Neue', Arial, sans-serif; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .safe-bottom { padding-bottom: max(env(safe-area-inset-bottom), 0px); }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 antialiased <?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>" data-active-tab="<?= htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8') ?>">
    <div id="root">
        <?= $view['slot'] ?? '' ?>
    </div>

    <?php if (!empty($initialState)): ?>
    <script type="application/json" id="bookowl-state"><?= json_encode($initialState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endif; ?>

    <script type="module" src="/islands/app.js"></script>
</body>
</html>