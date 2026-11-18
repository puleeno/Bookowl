import { useCallback, useEffect, useState } from 'react';
import { Users, Coins, Gift, Clock, Link2, RefreshCw, AlertCircle } from 'lucide-react';
import { formatNumber } from '../utils/formatters';

interface Summary {
  customers: number;
  points_issued: number;
  points_redeemed: number;
  pending_redemptions: number;
  linked_sites: number;
}

type ViewState = 'loading' | 'ready' | 'error';

/**
 * Overview widget "Số liệu Royalty" — real per-royalty numbers from
 * GET /owlroyalty/api/dashboard/stats?royalty_external_id=… (the shell's
 * window.__OWLROYALTY_SITE__ carries the api base and royalty id).
 *
 * Registered on window.__moduleWidgets so the Dashboard SPA's OverviewPage
 * can render it (module bundles may not use React context providers here —
 * plain fetch + hooks only).
 */
export function OwlRoyaltyStatsWidget() {
  const site = (window as any).__OWLROYALTY_SITE__ ?? {};
  const apiBase: string = site.apiUrl || '/owlroyalty/api';
  const royaltyId: string = site.royaltyExternalId || '';

  const [view, setView] = useState<ViewState>('loading');
  const [summary, setSummary] = useState<Summary | null>(null);

  const load = useCallback(async () => {
    setView('loading');
    try {
      const res = await fetch(
        `${apiBase}/dashboard/stats?royalty_external_id=${encodeURIComponent(royaltyId)}`,
        { credentials: 'include', headers: { Accept: 'application/json' } },
      );
      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.error) {
        throw new Error(data.error || `HTTP ${res.status}`);
      }
      setSummary(data.summary ?? null);
      setView('ready');
    } catch {
      setView('error');
    }
  }, [apiBase, royaltyId]);

  useEffect(() => {
    if (royaltyId) void load();
    else setView('error');
  }, [royaltyId, load]);

  if (view === 'loading') {
    return (
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-5 animate-pulse">
        {Array.from({ length: 5 }).map((_, i) => (
          <div key={i} className="h-24 bg-slate-100 rounded-xl" />
        ))}
      </div>
    );
  }

  if (view === 'error' || !summary) {
    return (
      <div className="flex flex-col items-center justify-center py-6 text-center">
        <AlertCircle className="w-8 h-8 text-rose-400 mb-2" />
        <p className="text-sm text-slate-500 mb-3">Không thể tải số liệu Royalty</p>
        <button
          onClick={() => void load()}
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer"
        >
          <RefreshCw className="w-3.5 h-3.5" /> Thử lại
        </button>
      </div>
    );
  }

  const stats = [
    { label: 'Khách hàng', value: summary.customers, icon: Users, color: 'text-blue-600 bg-blue-50' },
    { label: 'Điểm phát hành', value: summary.points_issued, icon: Coins, color: 'text-emerald-600 bg-emerald-50' },
    { label: 'Điểm đã đổi', value: summary.points_redeemed, icon: Gift, color: 'text-purple-600 bg-purple-50' },
    { label: 'Chờ duyệt đổi quà', value: summary.pending_redemptions, icon: Clock, color: 'text-amber-600 bg-amber-50' },
    { label: 'Site liên kết', value: summary.linked_sites, icon: Link2, color: 'text-cyan-600 bg-cyan-50' },
  ];

  return (
    <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
      {stats.map((stat) => (
        <div key={stat.label} className="bg-white border border-slate-200 rounded-xl p-4 hover:shadow-md transition-shadow">
          <div className={`w-fit p-2 rounded-lg ${stat.color}`}>
            <stat.icon className="w-5 h-5" />
          </div>
          <div className="mt-3">
            <p className="text-2xl font-bold text-slate-900">{formatNumber(stat.value)}</p>
            <p className="text-xs text-slate-500 mt-0.5">{stat.label}</p>
          </div>
        </div>
      ))}
    </div>
  );
}
