<?php

declare(strict_types=1);

namespace PrestoWorld\Admin;

use Witals\Framework\Module\Module as WitalsModule;
use Witals\Framework\Contracts\View\Factory as ViewFactory;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository as MenuContract;
use PrestoWorld\Contracts\Admin\AdminBar\AdminBarContext as AdminBarContextContract;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Admin\Dashboard\DashboardWidget;

class Module extends WitalsModule
{
    protected bool $skinsRegistered = false;

    public function getName(): string
    {
        return 'PrestoWorld Admin Engine';
    }

    public function register(): void
    {
        $this->registerSkinManager();
        $this->registerMenuRepository();
        $this->registerAdminBar();
        $this->registerDashboard();
    }

    public function boot(): void
    {
        $this->registerSkins();
        $this->setActiveSkinFromConfig();
        $this->registerCoreSubsystems();
    }

    // ── Skin ─────────────────────────────────────────────────────

    protected function registerSkinManager(): void
    {
        $this->app->singleton(\PrestoWorld\Admin\SkinManager::class, fn() => new \PrestoWorld\Admin\SkinManager());
        $this->app->alias(\PrestoWorld\Admin\SkinManager::class, 'admin.skins');
    }

    protected function registerSkins(): void
    {
        if ($this->skinsRegistered) return;

        $sm = $this->app->make(\PrestoWorld\Admin\SkinManager::class);
        $this->registerPrestoModernSkin($sm);
        $this->registerPrestoSpaSkin($sm);
        $this->registerWordPressSkin($sm);

        $this->skinsRegistered = true;
    }

    protected function registerPrestoModernSkin(\PrestoWorld\Admin\SkinManager $manager): void
    {
        $view = $this->app->make(ViewFactory::class);
        $skin = new \PrestoWorld\Admin\Skins\PrestoModern\PrestoModernSkin($view);

        // Inject admin bar context
        $adminBar = $this->app->make(AdminBarContextContract::class);
        $skin->setAdminBar($adminBar);

        $manager->registerSkin($skin, $skin::getManifest());
    }

    protected function registerPrestoSpaSkin(\PrestoWorld\Admin\SkinManager $manager): void
    {
        $assets = $this->app->make(\Witals\Framework\Support\Assets\Contracts\AssetRegistryInterface::class);
        $skin = new \PrestoWorld\Admin\Skins\PrestoSpa\PrestoSpaSkin($assets);
        $manager->registerSkin($skin, $skin::getManifest());
    }

    protected function registerWordPressSkin(\PrestoWorld\Admin\SkinManager $manager): void
    {
        $view = $this->app->make(ViewFactory::class);
        $skin = new \PrestoWorld\Bridge\WordPress\Admin\Skins\WordPressSkin($view);
        $manager->registerSkin($skin, \PrestoWorld\Bridge\WordPress\Admin\Skins\WordPressSkin::getManifest());
    }

    protected function setActiveSkinFromConfig(): void
    {
        $skinName = $this->app->config('admin.skin', 'presto-spa');
        $skinManager = $this->app->make(\PrestoWorld\Admin\SkinManager::class);

        if ($skinManager->hasSkin($skinName)) {
            $skinManager->setActiveSkin($skinName);
        }
    }

    // ── Menu ─────────────────────────────────────────────────────

    protected function registerMenuRepository(): void
    {
        $this->app->singleton(MenuContract::class, function () {
            $menu = new \PrestoWorld\Admin\Menu\MenuContextRepository();

            $this->registerDefaultMenuItems($menu);

            return $menu;
        });
        $this->app->alias(MenuContract::class, 'admin.menu');
    }

    protected function registerDefaultMenuItems(MenuContract $menu): void
    {
        $m = 1; // Dashboard
        $menu->registerGroup('dashboard-group', 'Dashboard', icon: 'LayoutDashboard', priority: $m++, attributes: ['section' => 'overview']);
        $menu->registerItem('dashboard-group', 'Dashboard', '#/dashboard', icon: 'LayoutDashboard', priority: 10, id: 'dashboard', screenId: 'dashboard');

        $m++; // Posts
        $menu->registerGroup('posts-group', 'Posts', icon: 'FileText', priority: $m++, attributes: ['section' => 'posts']);
        $menu->registerItem('posts-group', 'All Posts', '#/posts', icon: 'FileText', priority: 10, id: 'posts', screenId: 'posts');
        $menu->registerItem('posts-group', 'Add New', '#/post-new', icon: 'Plus', priority: 20, id: 'post-new', screenId: 'post-new');
        $menu->registerItem('posts-group', 'Categories', '#/edit-tags?taxonomy=category', icon: 'BookOpen', priority: 30, id: 'post-categories', screenId: 'edit-tags');
        $menu->registerItem('posts-group', 'Tags', '#/edit-tags?taxonomy=post_tag', icon: 'Tags', priority: 40, id: 'post-tags', screenId: 'edit-tags');

        $m++; // Media
        $menu->registerSection('media', 'Media', 'Image', $m);
        $menu->registerGroup('media-group', 'Media', icon: 'Image', priority: $m++, attributes: ['section' => 'media']);
        $menu->registerItem('media-group', 'Library', '#/upload', icon: 'Image', priority: 10, id: 'media', screenId: 'upload');
        $menu->registerItem('media-group', 'Add New', '#/media-new', icon: 'Plus', priority: 20, id: 'media-new', screenId: 'media-new');

        $m++; // Pages
        $menu->registerGroup('pages-group', 'Pages', icon: 'File', priority: $m++, attributes: ['section' => 'pages']);
        $menu->registerItem('pages-group', 'All Pages', '#/edit-pages', icon: 'File', priority: 10, id: 'pages', screenId: 'edit-pages');
        $menu->registerItem('pages-group', 'Add New', '#/post-new?post_type=page', icon: 'Plus', priority: 20, id: 'page-new', screenId: 'page-new');

        $m++; // Comments
        $menu->registerGroup('comments-group', 'Comments', icon: 'MessageSquare', priority: $m++, attributes: ['section' => 'crm']);
        $menu->registerItem('comments-group', 'All Comments', '#/edit-comments', icon: 'MessageSquare', priority: 10, id: 'comments', screenId: 'edit-comments');

        $m++; // Appearance
        $menu->registerGroup('appearance-group', 'Appearance', icon: 'Palette', priority: $m++, attributes: ['section' => 'appearance']);
        $menu->registerItem('appearance-group', 'Themes', '#/themes', icon: 'Palette', priority: 10, id: 'themes', screenId: 'themes');
        $menu->registerItem('appearance-group', 'Customize', '#/customize', icon: 'Wrench', priority: 20, id: 'customize', screenId: 'customize');
        $menu->registerItem('appearance-group', 'Widgets', '#/widgets', icon: 'Blocks', priority: 30, id: 'widgets', screenId: 'widgets');
        $menu->registerItem('appearance-group', 'Menus', '#/nav-menus', icon: 'Menu', priority: 40, id: 'menus', screenId: 'nav-menus');
        $menu->registerItem('appearance-group', 'Theme Editor', '#/theme-editor', icon: 'Code', priority: 50, id: 'theme-editor', screenId: 'theme-editor');

        $m++; // Plugins
        $menu->registerGroup('plugins-group', 'Plugins', icon: 'Puzzle', priority: $m++, attributes: ['section' => 'modules']);
        $menu->registerItem('plugins-group', 'Installed Plugins', '#/plugins', icon: 'Puzzle', priority: 10, id: 'plugins', screenId: 'plugins');
        $menu->registerItem('plugins-group', 'Add New', '#/plugin-install', icon: 'Plus', priority: 20, id: 'plugin-install', screenId: 'plugin-install');
        $menu->registerItem('plugins-group', 'Plugin Editor', '#/plugin-editor', icon: 'Code', priority: 30, id: 'plugin-editor', screenId: 'plugin-editor');

        $m++; // Users
        $menu->registerGroup('users-group', 'Users', icon: 'User', priority: $m++, attributes: ['section' => 'settings']);
        $menu->registerItem('users-group', 'All Users', '#/users', icon: 'User', priority: 10, id: 'users', screenId: 'users');
        $menu->registerItem('users-group', 'Add New', '#/user-new', icon: 'Plus', priority: 20, id: 'user-new', screenId: 'user-new');
        $menu->registerItem('users-group', 'Profile', '#/profile', icon: 'UserCheck', priority: 30, id: 'profile', screenId: 'profile');

        $m++; // Tools
        $menu->registerGroup('tools-group', 'Tools', icon: 'ToolSvg', priority: $m++, attributes: ['section' => 'tools']);
        $menu->registerItem('tools-group', 'Available Tools', '#/tools', icon: 'ToolSvg', priority: 10, id: 'tools', screenId: 'tools');
        $menu->registerItem('tools-group', 'Import', '#/import', icon: 'ToolSvg', priority: 20, id: 'import', screenId: 'import');
        $menu->registerItem('tools-group', 'Export', '#/export', icon: 'ToolSvg', priority: 30, id: 'export', screenId: 'export');
        $menu->registerItem('tools-group', 'Site Health', '#/site-health', icon: 'ToolSvg', priority: 40, id: 'site-health', screenId: 'site-health');

        $m++; // Settings
        $menu->registerGroup('settings-group', 'Settings', icon: 'Settings', priority: $m++, attributes: ['section' => 'settings']);
        $menu->registerItem('settings-group', 'General', '#/settings', icon: 'Settings', priority: 10, id: 'settings', screenId: 'settings');
        $menu->registerItem('settings-group', 'Writing', '#/options-writing', icon: 'Edit', priority: 20, id: 'options-writing', screenId: 'options-writing');
        $menu->registerItem('settings-group', 'Reading', '#/options-reading', icon: 'BookOpen', priority: 30, id: 'options-reading', screenId: 'options-reading');
        $menu->registerItem('settings-group', 'Discussion', '#/options-discussion', icon: 'MessageSquare', priority: 40, id: 'options-discussion', screenId: 'options-discussion');
        $menu->registerItem('settings-group', 'Media', '#/options-media', icon: 'Image', priority: 50, id: 'options-media', screenId: 'options-media');
        $menu->registerItem('settings-group', 'Permalinks', '#/options-permalink', icon: 'Link', priority: 60, id: 'options-permalink', screenId: 'options-permalink');
        $menu->registerItem('settings-group', 'Privacy', '#/options-privacy', icon: 'Shield', priority: 70, id: 'options-privacy', screenId: 'options-privacy');
    }

    // ── Admin Bar ──────────────────────────────────────────

    protected function registerAdminBar(): void
    {
        $this->app->singleton(AdminBarContextContract::class, function () {
            $bar = new \PrestoWorld\Admin\AdminBar\AdminBarContext();

            $this->registerDefaultAdminBarItems($bar);

            return $bar;
        });
        $this->app->alias(AdminBarContextContract::class, 'admin.bar');
    }

    protected function registerDefaultAdminBarItems(AdminBarContextContract $bar): void
    {
        // Context Builder — standalone Site Editor (không qua admin SPA).
        $bar->addItem(new \PrestoWorld\Admin\AdminBar\AdminBarItem(
            id: 'context-builder',
            label: 'Context Builder',
            icon: 'LayoutTemplate',
            href: '/site-editor',
            type: 'link',
        ));

        // Visit Site
        $bar->addItem(new \PrestoWorld\Admin\AdminBar\AdminBarItem(
            id: 'visit-site',
            label: 'Visit Site',
            icon: 'Globe',
            href: '/',
            type: 'link',
        ));

        // New Post
        $bar->addItem(new \PrestoWorld\Admin\AdminBar\AdminBarItem(
            id: 'new-post',
            label: 'New Post',
            icon: 'Plus',
            href: '/post-new',
            type: 'link',
        ));

        // Comments
        $bar->addItem(new \PrestoWorld\Admin\AdminBar\AdminBarItem(
            id: 'comments',
            label: 'Comments',
            icon: 'MessageSquare',
            href: '/edit-comments',
            type: 'link',
            badge: 0,
        ));
    }

    // ── Dashboard, Widgets & Screens ─────────────────────────────

    protected function registerDashboard(): void
    {
        $this->app->singleton(
            \PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface::class,
            fn() => new \PrestoWorld\Admin\Dashboard\DashboardScreenRegistry(),
        );
        $this->app->alias(\PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface::class, 'admin.screens');

        $this->app->singleton(
            \PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository::class,
            fn() => new \PrestoWorld\Admin\Dashboard\DashboardWidgetRepository(),
        );

        $this->registerDefaultScreens();
        $this->registerDashboardWidgets();
    }

    /**
     * Seed the screen registry with the core screens derived from the
     * registered admin menu. Modules/plugins/themes can override or add
     * screens through DashboardScreenRegistry or the 'admin.screen.register'
     * action later.
     */
    protected function registerDefaultScreens(): void
    {
        /** @var \PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface $registry */
        $registry = $this->app->make(\PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface::class);
        /** @var MenuContract $menu */
        $menu = $this->app->make(MenuContract::class);

        $position = 10;
        foreach ($menu->getTree() as $section) {
            foreach ($section['groups'] ?? [] as $group) {
                foreach ($group['items'] ?? [] as $item) {
                    $screenId = $item['screenId'] ?? '';
                    if ($screenId === '' || $screenId === null) {
                        continue;
                    }

                    $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                        id: $screenId,
                        title: $item['label'] ?? '',
                        icon: $item['icon'] ?? 'Circle',
                        position: $position,
                        component: null,
                        source: 'core',
                    ));

                    $position += 10;
                }
            }
        }
    }

    /**
     * Platform-level Seller Center subsystems owned by the Admin engine.
     * Feature modules register their own subsystems on top of these.
     */
    protected function registerCoreSubsystems(): void
    {
        DashboardSubsystem::register(
            $this->app,
            'overview',
            'Tổng Quan',
            'Bảng điều khiển kinh doanh',
            'LayoutDashboard',
            10,
            'core',
            'overview',
        );
        DashboardSubsystem::register(
            $this->app,
            'messages',
            'Tin Nhắn & CSKH',
            'Hộp thư đa kênh SNS',
            'MessageSquare',
            40,
            'core',
            'crm',
        );
        DashboardSubsystem::register(
            $this->app,
            'analytics',
            'Phân Tích & Tối Ưu',
            'Hiệu suất, Phễu CVR, Tốc độ web',
            'BarChart2',
            50,
            'core',
            'analytics',
        );
        DashboardSubsystem::register(
            $this->app,
            'cache',
            'Cache & Bộ Nhớ Đệm',
            'Quản lý toàn bộ cache: xoá, bật/tắt, TTL, thống kê',
            'Zap',
            60,
            'core',
            'tools',
        );
    }

    protected function registerDashboardWidgets(): void
    {
        $repo = $this->app->make(\PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository::class);
        $column = fn(int $idx) => $idx <= 2 ? 1 : 2;

        $widgets = [
            ['at-a-glance', 'At a Glance', '<div class="pw-dashboard-stats"><div class="pw-stat"><span class="pw-stat__value">—</span><span class="pw-stat__label">Posts</span></div><div class="pw-stat"><span class="pw-stat__value">—</span><span class="pw-stat__label">Users</span></div></div>'],
            ['quick-draft', 'Quick Draft', '<form class="pw-quick-draft"><textarea class="pw-quick-draft__input" placeholder="What\'s on your mind?" rows="3"></textarea><button class="pw-quick-draft__submit" type="submit">Save Draft</button></form>'],
            ['activity', 'Activity', '<div class="pw-activity"><p class="pw-activity__empty">No recent activity.</p></div>'],
            ['events-news', 'Events & News', '<div class="pw-news"><p class="pw-news__empty">No recent news.</p></div>'],
        ];

        foreach ($widgets as $i => [$id, $title, $content]) {
            $repo->registerWidget(new DashboardWidget(
                id: $id,
                title: $title,
                content: $content,
                priority: $i + 1,
                column: $column($i + 1),
            ));
        }
    }
}
