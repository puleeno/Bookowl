import React, { useEffect, useReducer } from 'react';
import type { DashboardWidget } from '../../types';
import { StatCard } from '../StatCard';
import { QuickDraft } from '../QuickDraft';
import { ActivityLog } from '../ActivityLog';
import { EventsNews } from '../EventsNews';

interface OverviewPageProps {
  widgets: DashboardWidget[];
  onNavigate?: (screenId: string) => void;
}

/** Props every widget component receives (built-ins only use `content`). */
interface WidgetComponentProps {
  content: string;
  widget: DashboardWidget;
  props: DashboardWidget['props'];
  onNavigate?: (screenId: string) => void;
}

const componentMap: Record<string, React.FC<WidgetComponentProps>> = {
  StatCards: StatCard as unknown as React.FC<WidgetComponentProps>,
  QuickDraft: QuickDraft as unknown as React.FC<WidgetComponentProps>,
  ActivityLog: ActivityLog as unknown as React.FC<WidgetComponentProps>,
  EventsNews: EventsNews as unknown as React.FC<WidgetComponentProps>,
};

/**
 * Widgets published by module bundles via `window.__moduleWidgets`
 * (e.g. OwlRoyalty registers OwlRoyaltyStats/OwlRoyaltyShortcuts for the
 * site-scoped royalty console). Module bundles are preloaded before render
 * (main.tsx awaits menuBundles), but we re-render on their registration event
 * as a safety net against a slow/failed preload.
 */
function moduleWidget(componentName: string): React.FC<WidgetComponentProps> | undefined {
  return ((window as any).__moduleWidgets ?? {})[componentName];
}

export const OverviewPage: React.FC<OverviewPageProps> = ({ widgets, onNavigate }) => {
  const [, bump] = useReducer((n: number) => n + 1, 0);

  useEffect(() => {
    window.addEventListener('presto:module-widgets-registered', bump);
    return () => window.removeEventListener('presto:module-widgets-registered', bump);
  }, []);

  const visibleWidgets = widgets.filter((w) => w.visible).sort((a, b) => a.priority - b.priority);

  return (
    <div className="space-y-4 animate-in fade-in duration-200 max-w-7xl mx-auto">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl sm:text-2xl font-bold text-slate-900">Bảng Điều Khiển</h1>
          <p className="text-sm text-slate-500 mt-1">Tổng quan trạng thái hệ thống và hoạt động gần đây</p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {visibleWidgets.map((widget) => {
          const Component = componentMap[widget.component] ?? moduleWidget(widget.component);
          return (
            <div
              key={widget.id}
              className={`bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 ${widget.grid === 'full' ? 'lg:col-span-2' : ''}`}
            >
              <div className="flex items-center justify-between mb-4">
                <h2 className="text-base font-semibold text-slate-900">{widget.title}</h2>
              </div>
              {Component ? (
                <Component
                  content={widget.props.content}
                  widget={widget}
                  props={widget.props}
                  onNavigate={onNavigate}
                />
              ) : (
                <div className="text-slate-500 text-sm">Component not found: {widget.component}</div>
              )}
            </div>
          );
        })}
      </div>

      {visibleWidgets.length === 0 && (
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
          <p className="text-slate-500">Chưa có widget nào. Hãy thêm widget từ Cài đặt màn hình.</p>
        </div>
      )}
    </div>
  );
};
