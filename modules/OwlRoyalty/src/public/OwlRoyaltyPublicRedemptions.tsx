import { useCallback, useEffect, useRef, useState } from 'react';
import { ShoppingBag, Package, Clock, CheckCircle, XCircle, Truck, LogIn } from 'lucide-react';
import { formatNumber, formatDate } from '../utils/formatters';
import { getPublicState, getInitialData, loginUrl } from './publicState';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicRedemptions({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';
  const fallbackRoyalty = state?.royalty || null;

  // Hybrid render: adopt the shell's snapshot (guest flag or payload).
  const initial = getInitialData();
  const [data, setData] = useState<any>(initial?.data ?? null);
  const [loading, setLoading] = useState(initial ? false : true);
  const [needsLogin, setNeedsLogin] = useState(initial?.view === 'guest');
  const [filterStatus, setFilterStatus] = useState<string>('all');
  const skipMountRef = useRef(!!initial && (initial.view === 'guest' || !!initial.data));

  const load = useCallback(() => {
    if (!slug) return;
    setLoading(true);
    fetch(`${apiBase}/customer/redemptions?royalty_external_id=${encodeURIComponent(slug)}`)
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

  if (needsLogin || (!data?.redemptions && !data)) {
    return (
      <div className="text-center py-16 bg-white rounded-2xl border border-line">
        <ShoppingBag className="w-16 h-16 text-line mx-auto mb-4" />
        <h1 className="text-2xl font-semibold text-ink mb-2">Cần đăng nhập</h1>
        <p className="text-muted mb-6">Đăng nhập để xem lịch sử đổi quà của bạn.</p>
        <a href={loginUrl()} className="btn-primary inline-flex">
          <LogIn className="w-4 h-4 mr-2" /> Đăng nhập
        </a>
      </div>
    );
  }

  const { royalty, redemptions } = data;
  const currencySymbol = royalty?.currency_symbol || '🪙';

  const statusFilters = [
    { value: 'all', label: 'Tất cả' },
    { value: 'pending', label: 'Chờ xử lý' },
    { value: 'confirmed', label: 'Đã xác nhận' },
    { value: 'shipped', label: 'Đang giao' },
    { value: 'delivered', label: 'Đã nhận' },
    { value: 'cancelled', label: 'Đã hủy' },
    { value: 'rejected', label: 'Từ chối' },
  ];

  const filtered =
    filterStatus === 'all' ? redemptions : redemptions.filter((r: any) => r.status === filterStatus);

  const statusConfig: Record<string, { label: string; color: string; icon: any }> = {
    pending: { label: 'Chờ xử lý', color: 'bg-amber-100 text-amber-800', icon: Clock },
    confirmed: { label: 'Đã xác nhận', color: 'bg-blue-100 text-blue-800', icon: CheckCircle },
    shipped: { label: 'Đang giao', color: 'bg-forest-soft text-forest', icon: Truck },
    delivered: { label: 'Đã nhận', color: 'bg-green-100 text-green-800', icon: CheckCircle },
    cancelled: { label: 'Đã hủy', color: 'bg-red-100 text-red-800', icon: XCircle },
    rejected: { label: 'Từ chối', color: 'bg-gray-100 text-gray-800', icon: XCircle },
  };

  return (
    <div className="space-y-6">
      <div className="border-b border-line pb-6">
        <p className="text-xs font-medium tracking-wide text-forest uppercase">
          Đổi quà · Theo dõi đơn hàng
        </p>
        <h1 className="text-3xl sm:text-4xl font-semibold text-ink mt-1">Lịch sử đổi quà</h1>
        <p className="text-muted mt-2">Hệ thống: {royalty?.title || fallbackRoyalty?.title}</p>
      </div>

      <div className="flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit">
        {statusFilters.map(f => (
          <button
            key={f.value}
            onClick={() => setFilterStatus(f.value)}
            className={`px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${
              filterStatus === f.value ? 'bg-white text-ink shadow-xs' : 'text-muted hover:text-ink'
            }`}
          >
            {f.label}
          </button>
        ))}
      </div>

      {filtered.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-line">
          <ShoppingBag className="w-16 h-16 text-line mx-auto mb-4" />
          <h3 className="text-lg font-medium text-ink mb-1">Chưa có đơn đổi quà nào</h3>
          <p className="text-muted mb-4">Bạn chưa đổi quà nào trong hệ thống này</p>
          <a href={`/owlroyalty/${slug}/gifts`} className="btn-primary inline-flex">
            <Package className="w-4 h-4 mr-2" /> Xem quà tặng
          </a>
        </div>
      ) : (
        <div className="bg-white rounded-2xl border border-line overflow-hidden shadow-sm">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="bg-sand border-b border-line">
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Quà tặng</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Điểm</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Trạng thái</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Ngày đặt</th>
                  <th className="px-4 py-3 text-left text-sm font-medium text-muted">Giao hàng</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {filtered.map((r: any) => {
                  const cfg = statusConfig[r.status] || {
                    label: r.status,
                    color: 'bg-gray-100 text-gray-800',
                    icon: Package,
                  };
                  const Icon = cfg.icon;
                  return (
                    <tr key={r.id} className="hover:bg-cream/60">
                      <td className="px-4 py-4">
                        <p className="font-medium text-ink">{r.gift_title}</p>
                        <p className="text-sm text-muted">
                          x{r.quantity} • Mã: #{r.id}
                        </p>
                      </td>
                      <td className="px-4 py-4 text-right font-medium text-forest tabular-nums">
                        {currencySymbol} {formatNumber(r.points_spent)}
                      </td>
                      <td className="px-4 py-4">
                        <span
                          className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${cfg.color}`}
                        >
                          <Icon className="w-3 h-3" />
                          {cfg.label}
                        </span>
                      </td>
                      {/* Date renders in the viewer's timezone — allow the
                          client to patch the text without a hydration
                          warning when server/client zones differ. */}
                      <td className="px-4 py-4 text-sm text-muted" suppressHydrationWarning>
                        {formatDate(r.created_at * 1000)}
                      </td>
                      <td className="px-4 py-4 text-sm text-muted">
                        {r.shipping_name && <p>{r.shipping_name}</p>}
                        {r.shipping_mobile && <p>{r.shipping_mobile}</p>}
                        {r.tracking_code && (
                          <p className="text-forest font-medium">Mã VĐ: {r.tracking_code}</p>
                        )}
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
