import { useCallback, useEffect, useRef, useState } from 'react';
import { Activity, TrendingUp, TrendingDown, Minus, RotateCcw, LogIn } from 'lucide-react';
import { formatNumber, formatDate } from '../utils/formatters';
import { getPublicState, getInitialData, loginUrl } from './publicState';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicHistory({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';
  const fallbackRoyalty = state?.royalty || null;

  // Hybrid render: adopt the shell's snapshot (guest flag or payload).
  const initial = getInitialData();
  const [data, setData] = useState<any>(initial?.data ?? null);
  const [loading, setLoading] = useState(initial ? false : true);
  const [needsLogin, setNeedsLogin] = useState(initial?.view === 'guest');
  const [filterType, setFilterType] = useState<string>('all');
  const skipMountRef = useRef(!!initial && (initial.view === 'guest' || !!initial.data));

  const load = useCallback(() => {
    if (!slug) return;
    setLoading(true);
    fetch(`${apiBase}/customer/history?royalty_external_id=${encodeURIComponent(slug)}`)
      .then(r => {
        if (r.status === 401) {
          setNeedsLogin(true);
          setLoading(false);
          return null;
        }
        return r.ok ? r.json() : null;
      })
      .then(d => {
        if (d) setData(d);
        setLoading(false);
      })
      .catch(() => setLoading(false));
  }, [slug, apiBase]);

  useEffect(() => {
    if (skipMountRef.current) {
      skipMountRef.current = false;
      return;
    }
    load();
  }, [load]);

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <div className="w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" />
      </div>
    );
  }

  if (needsLogin || !data?.transactions) {
    return (
      <div className="text-center py-16 bg-white rounded-2xl border border-line">
        <Activity className="w-16 h-16 text-line mx-auto mb-4" />
        <h1 className="text-2xl font-semibold text-ink mb-2">Cần đăng nhập</h1>
        <p className="text-muted mb-6">Đăng nhập để xem lịch sử giao dịch điểm của bạn.</p>
        <a href={loginUrl()} className="btn-primary inline-flex">
          <LogIn className="w-4 h-4 mr-2" /> Đăng nhập
        </a>
      </div>
    );
  }

  const { royalty, transactions } = data;

  const typeFilters = [
    { value: 'all', label: 'Tất cả' },
    { value: 'purchase', label: 'Mua hàng' },
    { value: 'earn', label: 'Tích điểm' },
    { value: 'redeem', label: 'Đổi quà' },
    { value: 'expire', label: 'Hết hạn' },
    { value: 'adjust', label: 'Điều chỉnh' },
  ];

  const filtered =
    filterType === 'all' ? transactions : transactions.filter((t: any) => t.type === filterType);

  const typeConfig: Record<string, { label: string; color: string; icon: any }> = {
    purchase: { label: 'Mua hàng', color: 'text-blue-600', icon: TrendingUp },
    earn: { label: 'Tích điểm', color: 'text-green-700', icon: TrendingUp },
    redeem: { label: 'Đổi quà', color: 'text-amber-600', icon: TrendingDown },
    expire: { label: 'Hết hạn', color: 'text-red-600', icon: Minus },
    adjust: { label: 'Điều chỉnh', color: 'text-forest', icon: RotateCcw },
  };

  return (
    <div className="space-y-6">
      <div className="border-b border-line pb-6">
        <p className="text-xs font-medium tracking-wide text-forest uppercase">
          Điểm thưởng · Giao dịch
        </p>
        <h1 className="text-3xl sm:text-4xl font-semibold text-ink mt-1">Lịch sử giao dịch điểm</h1>
        <p className="text-muted mt-2">Hệ thống: {royalty?.title || fallbackRoyalty?.title}</p>
      </div>

      <div className="flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit">
        {typeFilters.map(f => (
          <button
            key={f.value}
            onClick={() => setFilterType(f.value)}
            className={`px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${
              filterType === f.value ? 'bg-white text-ink shadow-xs' : 'text-muted hover:text-ink'
            }`}
          >
            {f.label}
          </button>
        ))}
      </div>

      {filtered.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-line">
          <Activity className="w-16 h-16 text-line mx-auto mb-4" />
          <h3 className="text-lg font-medium text-ink mb-1">Không có giao dịch nào</h3>
          <p className="text-muted">Không tìm thấy giao dịch phù hợp với bộ lọc</p>
        </div>
      ) : (
        <div className="bg-white rounded-2xl border border-line overflow-hidden shadow-sm">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="bg-sand border-b border-line">
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Loại</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Mô tả</th>
                  <th className="px-4 py-3 text-right text-sm font-medium text-muted">Điểm</th>
                  <th className="px-4 py-3 text-right text-sm font-medium text-muted">Số dư</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Thời gian</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {filtered.map((txn: any, i: number) => {
                  const cfg = typeConfig[txn.type] || {
                    label: txn.type,
                    color: 'text-muted',
                    icon: Activity,
                  };
                  const Icon = cfg.icon;
                  const isPositive = txn.points > 0;
                  return (
                    <tr key={txn.id ?? i} className="hover:bg-cream/60">
                      <td className="px-4 py-4">
                        <span
                          className={`inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${
                            isPositive ? 'bg-forest-soft' : 'bg-amber-50'
                          } ${cfg.color}`}
                        >
                          <Icon className="w-3 h-3" />
                          {cfg.label}
                        </span>
                      </td>
                      <td className="px-4 py-4 text-sm text-ink">{txn.description}</td>
                      <td
                        className={`px-4 py-4 text-right font-medium tabular-nums ${
                          isPositive ? 'text-green-700' : 'text-amber-600'
                        }`}
                      >
                        {isPositive ? '+' : ''}
                        {formatNumber(txn.points)}
                      </td>
                      <td className="px-4 py-4 text-right text-sm text-muted tabular-nums">
                        {formatNumber(txn.balance_after)}
                      </td>
                      {/* Date renders in the viewer's timezone — allow the
                          client to patch the text without a hydration
                          warning when server/client zones differ. */}
                      <td className="px-4 py-4 text-sm text-muted" suppressHydrationWarning>
                        {formatDate(txn.created_at * 1000)}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
