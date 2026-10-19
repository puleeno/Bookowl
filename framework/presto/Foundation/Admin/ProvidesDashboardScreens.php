<?php

declare(strict_types=1);

namespace PrestoWorld\Foundation\Admin;

use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenProviderInterface;
use PrestoWorld\Contracts\Admin\Screen\ScreenInterface;
use PrestoWorld\Modules\Admin\Screen\Screen;

/**
 * Trait for modules to easily provide dashboard screens with React component paths.
 * 
 * Usage in a Module class:
 * 
 * ```php
 * use PrestoWorld\Foundation\Admin\ProvidesDashboardScreens;
 * 
 * class Module extends WitalsModule {
 *     use ProvidesDashboardScreens;
 *     
 *     protected function getDashboardScreenDefinitions(): array {
 *         return [
 *             'my-screen' => [
 *                 'title' => 'My Screen',
 *                 'component' => 'MyScreen', // Maps to ../components/pages/MyScreen.tsx
 *                 'icon' => 'Box',
 *                 'position' => 10,
 *             ],
 *         ];
 *     }
 *     
 *     protected function getDashboardSubsystemDefinitions(): array {
 *         return [
 *             'my-subsystem' => [
 *                 'label' => 'My Subsystem',
 *                 'subLabel' => 'Description',
 *                 'icon' => 'Box',
 *                 'position' => 10,
 *             ],
 *         ];
 *     }
 * }
 * ```
 */
trait ProvidesDashboardScreens
{
    /**
     * @return array<string, array{
     *     title: string,
     *     component: string,
     *     icon?: string,
     *     position?: int,
     *     settings?: array
     * }>
     */
    abstract protected function getDashboardScreenDefinitions(): array;

    /**
     * @return array<string, array{
     *     label: string,
     *     subLabel: string,
     *     icon?: string,
     *     position?: int
     * }>
     */
    protected function getDashboardSubsystemDefinitions(): array
    {
        return [];
    }

    private ?DashboardScreenProviderInterface $dashboardScreenProvider = null;

    protected function getDashboardScreenProvider(): DashboardScreenProviderInterface
    {
        if ($this->dashboardScreenProvider === null) {
            $definitions = $this->getDashboardScreenDefinitions();
            $this->dashboardScreenProvider = new class($definitions) extends BaseDashboardScreenProvider {
                private array $definitions;

                public function __construct(array $definitions)
                {
                    $this->definitions = $definitions;
                }

                protected function getScreenDefinitions(): array
                {
                    return $this->definitions;
                }
            };
        }

        return $this->dashboardScreenProvider;
    }

    /**
     * Register this module's dashboard screens in the screen registry.
     * Call this from the module's boot() method.
     */
    protected function registerDashboardScreens(\Witals\Framework\Application $app): void
    {
        if (!$app->has(\PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface::class)) {
            return;
        }

        $registry = $app->make(\PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface::class);
        if (!$registry instanceof \PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface) {
            return;
        }

        $registry->addProvider($this->getDashboardScreenProvider());
    }

    /**
     * Register this module's subsystem menu items in the dashboard navigation.
     * Call this from the module's boot() method.
     */
    protected function registerDashboardSubsystems(\Witals\Framework\Application $app): void
    {
        if (!$app->has(\PrestoWorld\Contracts\Admin\Menu\MenuContextRepository::class)) {
            return;
        }

        $menu = $app->make(\PrestoWorld\Contracts\Admin\Menu\MenuContextRepository::class);
        if (!$menu instanceof \PrestoWorld\Contracts\Admin\Menu\MenuContextRepository) {
            return;
        }

        $definitions = $this->getDashboardSubsystemDefinitions();
        if (empty($definitions)) {
            return;
        }

        foreach ($definitions as $id => $def) {
            $menu->registerGroup(
                $id,
                $def['label'],
                icon: $def['icon'] ?? 'Circle',
                attributes: [
                    'section' => $def['section'] ?? 'overview',
                    'subLabel' => $def['subLabel'] ?? '',
                ],
                priority: $def['position'] ?? 10,
            );

            $menu->registerItem(
                $id,
                $def['label'],
                '#/' . $id,
                icon: $def['icon'] ?? 'Circle',
                attributes: [
                    'subLabel' => $def['subLabel'] ?? '',
                    'section' => $def['section'] ?? 'overview',
                ],
                priority: $def['position'] ?? 10,
                id: $id,
                screenId: $id,
            );
        }
    }

    /**
     * Register both screens and subsystems.
     * Call this from the module's boot() method.
     */
    protected function registerDashboard(\Witals\Framework\Application $app): void
    {
        $this->registerDashboardScreens($app);
        $this->registerDashboardSubsystems($app);
    }
}