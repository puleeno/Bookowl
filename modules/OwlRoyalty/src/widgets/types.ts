/**
 * Props the Dashboard SPA's OverviewPage passes to every widget component
 * (mirrors DashboardWidget in modules/Dashboard/src/types.ts — kept local so
 * this bundle does not depend on the Dashboard module's sources).
 */
export interface DashboardWidgetProps {
  content?: string;
  widget?: {
    id: string;
    title: string;
    component: string;
    grid?: string;
    priority?: number;
    visible?: boolean;
    [key: string]: unknown;
  };
  props?: {
    content?: string;
    column?: number;
    /** Extra widget payload (e.g. shortcut items). */
    [key: string]: unknown;
  };
  onNavigate?: (screenId: string) => void;
}
