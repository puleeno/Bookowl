<?php

declare(strict_types=1);

namespace PrestoWorld\Foundation\Admin;

use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use Witals\Framework\Application;

/**
 * Registers a Seller Center subsystem ("phân hệ") into the dashboard menu
 * context. Modules call register() from their boot() phase; the Dashboard
 * SPA renders the catalog from the serialized `subsystems` state built by
 * SpaController from the `dashboard-subsystems` menu group.
 * 
 * Sections (top-level sidebar categories):
 * - overview: Dashboard
 * - ecommerce: Orders, Products, Customers, Bills, Invoices, Ecom
 * - content: Products, Posts, Pages, Media
 * - analytics: Reports, Revenue
 * - crm: Messages, Support
 * - modules: Modules, Plugins
 * - appearance: Themes
 * - tools: Site Health
 * - settings: General, Writing, Reading, Discussion, Media, Permalink, Privacy
 */
final class DashboardSubsystem
{
    public static function register(
        Application $app,
        string $id,
        string $label,
        string $subLabel,
        string $icon,
        int $priority,
        string $section = 'ecommerce', // Default section for subsystems
        string $source = 'module',
    ): void {
        if (!$app->has(MenuContextRepository::class)) {
            return;
        }

        $menu = $app->make(MenuContextRepository::class);
        if (!$menu instanceof MenuContextRepository) {
            return;
        }

        // Register the subsystem group in the specified section
        $menu->registerGroup(
            $id,
            $label,
            icon: $icon,
            attributes: ['section' => $section, 'subLabel' => $subLabel],
            priority: $priority,
        );

        // Register the screen item within the subsystem group
        $menu->registerItem(
            $id,
            $label,
            '#/' . $id,
            icon: $icon,
            attributes: ['subLabel' => $subLabel, 'section' => $section],
            priority: $priority,
            id: $id,
            screenId: $id,
        );

        self::registerScreen($app, $id, $label, $icon, $priority, $source);
    }

    private static function registerScreen(
        Application $app,
        string $id,
        string $label,
        string $icon,
        int $priority,
        string $source,
    ): void {
        if (
            !$app->has(DashboardScreenRegistryInterface::class)
            || !class_exists(\PrestoWorld\Admin\Screen\Screen::class)
        ) {
            return;
        }

        $registry = $app->make(DashboardScreenRegistryInterface::class);
        if (!$registry instanceof DashboardScreenRegistryInterface) {
            return;
        }

        if ($registry->getScreen($id) !== null) {
            return;
        }

        $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
            id: $id,
            title: $label,
            icon: $icon,
            position: $priority,
            component: null,
            source: $source,
        ));
    }
}
