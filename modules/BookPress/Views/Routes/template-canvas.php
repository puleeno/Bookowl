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
    <script src="/bookpress/assets/index.js" defer></script>
    <link rel="stylesheet" href="/bookpress/assets/index.css">
</head>
<body>
    <!-- BookPress Platform Domain Bar Header -->
    <div class="bp-platform-bar">
        <span class="bp-platform-logo">BookPress</span>
        <span class="bp-domain-pill">
            <span class="bp-domain-text">{{ STORE_DOMAIN }}</span>
            {{ SSL_BADGE }}
        </span>
        <button class="bp-copy-btn" onclick="copyDomain()">{{ COPY_ICON }}</button>
    </div>

    <!-- Hero Banner -->
    <div class="bp-hero" style="background-image: url('{{ STORE_BANNER }}')">
        <div class="bp-hero-overlay"></div>
        <div class="bp-store-profile">
            <img src="{{ STORE_LOGO }}" alt="{{ STORE_NAME }}" class="bp-store-logo">
            <div class="bp-store-info">
                <h1 class="bp-store-name">{{ STORE_NAME }} {{ VERIFIED_BADGE }}</h1>
                <p class="bp-store-slogan">"{{ STORE_SLOGAN }}"</p>
                <div class="bp-store-stats">
                    <span class="bp-rating">★ {{ STORE_RATING }} ({{ STORE_REVIEWS }} đánh giá)</span>
                    <span>{{ STORE_FOLLOWERS }} người theo dõi</span>
                    <span>Đã bán {{ STORE_SALES }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="bp-nav">
        <div class="bp-nav-container">
            <button class="bp-nav-item {{ HOME_ACTIVE }}" data-tab="home">Trang Chủ Shop</button>
            <button class="bp-nav-item {{ CATALOG_ACTIVE }}" data-tab="catalog">Tất Cả Sách</button>
            <button class="bp-nav-item {{ VOUCHERS_ACTIVE }}" data-tab="vouchers">Voucher Shop</button>
            <button class="bp-nav-item {{ ABOUT_ACTIVE }}" data-tab="about">Giới Thiệu & Liên Hệ</button>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="bp-main">
        {{ BP_CONTENT }}
    </main>

    <!-- Footer -->
    <footer class="bp-footer">
        <div class="bp-footer-top">
            <div class="bp-footer-col">
                <h4 class="bp-footer-title">Về Chúng Tôi</h4>
                {{ ABOUT_CONTENT }}
            </div>
            <div class="bp-footer-col">
                <h4 class="bp-footer-title">Chính Sách</h4>
                <ul>
                    <li><a href="/bookpress/{{ SUBSITE_ID }}/privacy">Chính sách bảo mật</a></li>
                    <li><a href="/bookpress/{{ SUBSITE_ID }}/shipping">Chính sách vận chuyển</a></li>
                    <li><a href="/bookpress/{{ SUBSITE_ID }}/returns">Chính sách đổi trả</a></li>
                </ul>
            </div>
            <div class="bp-footer-col">
                <h4 class="bp-footer-title">Liên Hệ</h4>
                <p>{{ STORE_PHONE }}</p>
                <p>{{ STORE_EMAIL }}</p>
                <p>{{ STORE_LOCATION }}</p>
            </div>
        </div>
        <div class="bp-footer-bottom">
            <span>© {{ CURRENT_YEAR }} {{ STORE_NAME }} — Powered by BookPress</span>
        </div>
    </footer>

    <script>
        function copyDomain() {
            navigator.clipboard.writeText("{{ STORE_DOMAIN }}");
        }
    </script>
</body>
</html>
