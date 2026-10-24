<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ STORE_NAME }} — {{ PAGE_TITLE }}</title>
    <meta name="description" content="{{ STORE_SLOGAN }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="/owlpress/assets/index.js" defer></script>
    <link rel="stylesheet" href="/owlpress/assets/index.css">
</head>
<body>
    <!-- OwlPress Platform Header -->
    <div class="op-platform-bar">
        <span class="op-platform-logo">OwlPress</span>
        <span class="op-domain-pill">
            <span class="op-domain-text">{{ STORE_DOMAIN }}</span>
        </span>
    </div>

    <!-- Hero Banner -->
    <div class="op-hero" style="background-image: url('{{ STORE_BANNER }}')">
        <div class="op-hero-overlay"></div>
        <div class="op-store-profile">
            <img src="{{ STORE_LOGO }}" alt="{{ STORE_NAME }}" class="op-store-logo">
            <div class="op-store-info">
                <h1 class="op-store-name">{{ STORE_NAME }}</h1>
                <p class="op-store-slogan">"{{ STORE_SLOGAN }}"</p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="op-nav">
        <div class="op-nav-container">
            <button class="op-nav-item {{ HOME_ACTIVE }}" data-tab="home">Trang Chủ</button>
            <button class="op-nav-item {{ CATALOG_ACTIVE }}" data-tab="catalog">Danh Mục Sách</button>
            <button class="op-nav-item {{ ABOUT_ACTIVE }}" data-tab="about">Giới Thiệu</button>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="op-main">
        {{ OP_CONTENT }}
    </main>

    <!-- Footer -->
    <footer class="op-footer">
        <div class="op-footer-bottom">
            <span>© {{ CURRENT_YEAR }} {{ STORE_NAME }} — Powered by OwlPress</span>
        </div>
    </footer>

    <script>
        // OwlPress frontend bridge
    </script>
</body>
</html>
