import {
  Gift, Package, Link, Settings, ShoppingBag, Users, Sparkles, Activity,
  LayoutDashboard, ChevronRight, type LucideIcon,
} from 'lucide-react';
import type { DashboardWidgetProps } from './types';

const ICONS: Record<string, LucideIcon> = {
  Gift,
  Package,
  Link,
  Settings,
  ShoppingBag,
  Users,
  Sparkles,
  Activity,
  LayoutDashboard,
};

interface ShortcutItem {
  id: string;
  label: string;
  icon?: string;
}

/**
 * Overview widget "Chức năng Royalty" — shortcut grid into the console's
 * screens. The screen list is shipped server-side in widget props.items
 * (same ids/titles/icons as the sidebar menu), so adding a new console screen
 * automatically extends this grid.
 */
export function OwlRoyaltyShortcutsWidget({ props, onNavigate }: DashboardWidgetProps) {
  const items = (Array.isArray(props?.items) ? props.items : []) as ShortcutItem[];

  if (items.length === 0) return null;

  return (
    <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
      {items.map((item) => {
        const Icon = ICONS[item.icon ?? ''] ?? Sparkles;
        return (
          <button
            key={item.id}
            type="button"
            onClick={() => onNavigate?.(item.id)}
            className="group flex items-center gap-3 bg-white border border-slate-200 rounded-xl p-3.5 text-left hover:border-blue-300 hover:shadow-md transition-all cursor-pointer"
          >
            <div className="p-2 rounded-lg bg-slate-100 text-slate-500 group-hover:bg-blue-50 group-hover:text-blue-600 transition-colors">
              <Icon className="w-5 h-5" />
            </div>
            <span className="min-w-0 flex-1 text-xs font-semibold text-slate-700 group-hover:text-slate-900 leading-snug">
              {item.label}
            </span>
            <ChevronRight className="w-4 h-4 text-slate-300 group-hover:text-blue-500 shrink-0" />
          </button>
        );
      })}
    </div>
  );
}
