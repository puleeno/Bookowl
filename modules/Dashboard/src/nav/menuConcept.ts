/**
 * Dashboard sidebar menu concept (JS contract for PHP registration).
 *
 * PHP registers menu data via:
 * - `PrestoWorld\Foundation\Admin\DashboardSubsystem::register($app, $id, $label, $subLabel, $icon, $priority, $source, $section)`
 *   → creates a top-level subsystem group (Level 1 rail) and screen.
 * - `MenuContextRepository::registerGroup/registerItem` / providers + filters
 *   → builds section/group/item trees serialized by `SpaController::buildMenuSections()`.
 * - Hooks: `admin.dashboard.nav`, `admin.screen.register`, `admin.dashboard.widgets`.
 *
 * Initial SPA state (`window.__INITIAL_DASHBOARD_STATE__` / `/api/admin/initial-state`):
 * - `subsystems: DashboardSubsystemNavItem[]`  → Level 1 rail entries (direct screens)
 * - `menuSections: DashboardMenuSection[]`     → Level 1 rail entries with nested Level 2+ items
 *
 * Rendering model:
 * - Level 1: icon rail of groups (subsystems + menu sections). Click selects group and toggles Level 2 drawer.
 * - Level 2: drawer listing items of the active group. Items may nest recursively (`items`/`children`).
 */
import type { ComponentType } from 'react';
import type { MenuItem, MenuSection, SubsystemNavItem } from '../types';

export type DashboardSubsystemNavItem = SubsystemNavItem;
export type DashboardMenuSection = MenuSection;
export type DashboardMenuItem = MenuItem;

export type IconComponent = ComponentType<{ className?: string }>;

export interface NavItem {
  id: string;
  label: string;
  iconName?: string;
  screenId?: string;
  url?: string;
  priority?: number;
  items?: NavItem[];
}

export interface NavGroup {
  key: string;
  label: string;
  iconName?: string;
  kind: 'subsystem' | 'section';
  screenId?: string;
  items: NavItem[];
}

export const SidebarLevel = {
  Group: 1,
  Item: 2,
} as const;

export type SidebarLevel = (typeof SidebarLevel)[keyof typeof SidebarLevel];

export interface SidebarMenuGroup {
  key: string;
  kind: 'subsystem' | 'section';
  level: typeof SidebarLevel.Group;
  title: string;
  subtitle?: string;
  iconName?: string;
  navId?: string;
  section?: DashboardMenuSection;
}

export interface SidebarMenuNode {
  id: string;
  label: string;
  icon?: string;
  screenId?: string;
  url?: string;
  priority?: number;
  items: SidebarMenuNode[];
}

export function resolveMenuItemId(item: { id?: string; screenId?: string } | null | undefined): string {
  if (!item) return '';
  return item.screenId ?? item.id ?? '';
}

function asArray<T>(value: T[] | undefined | null): T[] {
  return Array.isArray(value) ? value : [];
}

/**
 * Normalize a PHP/menu item into a recursive sidebar node.
 * Accepts both `items` and `children` (PHP MenuItem serializes both).
 */
export function normalizeMenuNode(raw: any): SidebarMenuNode | null {
  if (!raw || typeof raw !== 'object') return null;
  const id = String(raw.id ?? raw.screenId ?? '');
  const label = String(raw.label ?? raw.title ?? id);
  if (!id && !label) return null;
  const childrenRaw = [...asArray(raw.items), ...asArray(raw.children)];
  const seen = new Set<string>();
  const items: SidebarMenuNode[] = [];
  for (const child of childrenRaw) {
    const node = normalizeMenuNode(child);
    if (!node) continue;
    const key = `${node.id}|${node.screenId ?? ''}|${node.label}`;
    if (seen.has(key)) continue;
    seen.add(key);
    items.push(node);
  }
  items.sort((a, b) => (a.priority ?? 10) - (b.priority ?? 10));
  return {
    id: id || label,
    label,
    icon: raw.icon ?? undefined,
    screenId: raw.screenId ?? raw.id ?? undefined,
    url: raw.url ?? undefined,
    priority: typeof raw.priority === 'number' ? raw.priority : undefined,
    items,
  };
}

/**
 * Normalize sections coming from PHP so the sidebar can render 2+ levels reliably.
 * - Ensures `items` arrays exist
 * - Merges `children` into `items`
 * - Sorts by priority
 */
export function normalizeMenuSections(sections: DashboardMenuSection[] | undefined | null): DashboardMenuSection[] {
  return asArray(sections)
    .map((section) => {
      const nodes = asArray((section as any).items)
        .map((item) => normalizeMenuNode(item))
        .filter((n): n is SidebarMenuNode => n !== null);
      return {
        ...section,
        id: String((section as any).id ?? ''),
        title: String((section as any).title ?? (section as any).label ?? ''),
        priority: typeof (section as any).priority === 'number' ? (section as any).priority : 10,
        items: nodes as any,
      } as DashboardMenuSection;
    })
    .sort((a, b) => (a.priority ?? 10) - (b.priority ?? 10));
}

export function normalizeSubsystemNav(items: DashboardSubsystemNavItem[] | undefined | null): DashboardSubsystemNavItem[] {
  return asArray(items)
    .map((item) => ({
      ...item,
      id: String(item.id ?? item.screenId ?? ''),
      label: String(item.label ?? ''),
      subLabel: item.subLabel ?? '',
      screenId: item.screenId ?? item.id ?? undefined,
      priority: typeof item.priority === 'number' ? item.priority : 10,
    }))
    .filter((item) => item.id || item.label)
    .sort((a, b) => (a.priority ?? 10) - (b.priority ?? 10));
}

/**
 * Build Level-1 navigation groups from backend-registered subsystems and menu sections.
 * Each group represents a cluster of related features (e.g. Bán hàng, Kho hàng, Thống kê).
 * Subsystems with nested `items` become groups with Level-2 children.
 * Menu sections are rendered as groups whose items are their nested entries.
 */
export function buildNavGroups(
  subsystems: DashboardSubsystemNavItem[] | undefined | null,
  menuSections: DashboardMenuSection[] | undefined | null,
): NavGroup[] {
  const groups: NavGroup[] = [];

  for (const sub of asArray(subsystems)) {
    const id = sub.screenId ?? sub.id;
    groups.push({
      key: `sub:${sub.id}`,
      label: sub.label,
      iconName: sub.icon,
      kind: 'subsystem',
      screenId: id,
      items: asArray(sub.items).map((child) => ({
        id: child.screenId ?? child.id,
        label: child.label,
        iconName: child.icon,
        screenId: child.screenId,
        url: child.url,
        priority: child.priority,
      })),
    });
  }

  for (const section of asArray(menuSections)) {
    groups.push({
      key: `sec:${section.id}`,
      label: section.title,
      iconName: section.icon,
      kind: 'section',
      screenId: section.screenId,
      items: asArray(section.items).map((item) => ({
        id: item.screenId ?? item.id,
        label: item.label,
        iconName: item.icon,
        screenId: item.screenId,
        url: item.url,
        priority: item.priority,
        items: asArray(item.items ?? item.children).map((grandchild: any) => ({
          id: grandchild.screenId ?? grandchild.id,
          label: grandchild.label,
          iconName: grandchild.icon,
          screenId: grandchild.screenId,
          url: grandchild.url,
          priority: grandchild.priority,
        })),
      })),
    });
  }

  return groups.sort((a, b) => {
    const pa = Math.min(...a.items.map((i) => i.priority ?? 100), 100);
    const pb = Math.min(...b.items.map((i) => i.priority ?? 100), 100);
    return pa - pb;
  });
}

/**
 * Helper concept for PHP registrars (documentation aid in JS):
 * - Level 1 group: provide a subsystem (`subsystems[]`) or a menu section (`menuSections[]`).
 * - Level 2+ entries: provide nested `items` (preferred) or `children` on section items.
 * - Each item should include `id`/`screenId`, `label`, optional `icon`, `priority`, and optional nested `items`.
 */
export const PhpMenuRegistrationConcept = {
  initialStateKeys: ['subsystems', 'menuSections', 'screens'] as const,
  level1Sources: ['subsystems', 'menuSections'] as const,
  nestedKeys: ['items', 'children'] as const,
  subsystemFields: ['id', 'label', 'subLabel', 'icon', 'screenId', 'priority'] as const,
  sectionFields: ['id', 'title', 'icon', 'priority', 'screenId', 'items'] as const,
  itemFields: ['id', 'label', 'icon', 'url', 'screenId', 'priority', 'items'] as const,
} as const;
