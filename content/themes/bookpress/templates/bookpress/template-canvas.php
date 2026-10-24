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
    <link rel="stylesheet" href="/content/themes/bookpress/assets/css/amber.css">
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
    <div class="bp-hero" style="background-image: linear-gradient(135deg, var(--bp-color-primary) 0%, var(--bp-color-primary-dark) 100%);">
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
        <button class="bp-nav-item {{ HOME_ACTIVE }}" data-tab="home">Trang Chủ</button>
        <button class="bp-nav-item {{ CATALOG_ACTIVE }}" data-tab="catalog">Danh Mục Sách</button>
        <button class="bp-nav-item {{ ABOUT_ACTIVE }}" data-tab="about">Giới Thiệu</button>
        <button class="bp-nav-item {{ VOUCHERS_ACTIVE }}" data-tab="vouchers">Mã Giảm Giá</button>
    </nav>

    <!-- Main Content -->
    <main class="bp-main">
        {{ OP_CONTENT }}
    </main>

    <!-- Footer -->
    <footer class="bp-footer">
        <div class="bp-footer-bottom">
            <span>© {{ CURRENT_YEAR }} {{ STORE_NAME }} — Powered by BookPress</span>
        </div>
    </footer>

    <script>
        function copyDomain() {
            const text = document.querySelector('.bp-domain-text')?.textContent || '';
            navigator.clipboard.writeText(text);
        }
        // Highlight active nav
        document.querySelectorAll('.bp-nav-item').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.bp-nav-item').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });
    </script>
</body>
</html>
