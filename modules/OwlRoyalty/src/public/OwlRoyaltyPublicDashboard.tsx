import { useCallback, useEffect, useRef, useState } from 'react';
import { Package, TrendingUp, TrendingDown, ChevronRight, User, Target, LogIn, RefreshCw } from 'lucide-react';
import { formatNumber, formatRelativeTime } from '../utils/formatters';
import { getPublicState, getInitialData, loginUrl } from './publicState';

interface Props {
  apiBase: string;
}

/** Next-tier thresholds — mirrors CustomerPointsRepository::calculateTier(). */
const TIER_NEXT_POINTS: Record<string, number> = {
  bronze: 10000,
  silver: 100000,
  gold: 500000,
  platinum: 1000000,
  diamond: 0,
};

type ViewState = 'loading' | 'guest' | 'no-points' | 'ready' | 'error';

export function OwlRoyaltyPublicDashboard({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';

  // Hybrid render: the shell resolves the auth state server-side (guest /
  // no-points / ready) exactly like the API would — adopt it and skip the
  // mount fetch so hydration doesn't flash the spinner.
  const initial = getInitialData();
  const [view, setView] = useState<ViewState>((initial?.view as ViewState) || 'loading');
  const [data, setData] = useState<any>(initial?.data ?? null);
  // Only skip the mount fetch when the snapshot actually resolved a view —
  // otherwise we'd sit on the spinner with nothing to recover it.
  const skipMountRef = useRef(!!initial && !!initial.view);

  const load = useCallback(() => {
    if (!slug) return;
    setView('loading');
    fetch(`${apiBase}/customer/dashboard?royalty_external_id=${encodeURIComponent(slug)}`)
      .then(async res => {
        if (res.status === 401) {
          setView('guest');
          return;
        }
        if (res.status === 404) {
          setView('no-points');
          return;
        }
        const body = await res.json().catch(() => null);
        if (res.ok && body?.customer) {
          setData(body);
          setView('ready');
        } else {
          setView('error');
        }
      })
      .catch(() => setView('error'));
  }, [slug, apiBase]);

  useEffect(() => {
    if (skipMountRef.current) {
      skipMountRef.current = false;
      return;
    }
    load();
  }, [load]);

  if (view === 'loading') {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <div className="w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" />
      </div>
    );
  }

  if (view === 'guest') {
    return (
      <div className="text-center py-20">
        <User className="w-16 h-16 text-line mx-auto mb-4" />
        <h1 className="text-2xl font-semibold text-ink mb-2">Cần đăng nhập</h1>
        <p className="text-muted mb-6">Vui lòng đăng nhập để xem bảng điểm của bạn</p>
        <a href={loginUrl()} className="btn-primary">
          <LogIn className="w-4 h-4 mr-2" /> Đăng nhập
        </a>
      </div>
    );
  }

  if (view === 'no-points') {
    return (
      <div className="text-center py-20">
        <Target className="w-16 h-16 text-line mx-auto mb-4" />
        <h1 className="text-2xl font-semibold text-ink mb-2">Chưa có điểm tích lũy</h1>
        <p className="text-muted mb-6 max-w-md mx-auto">
          Bạn chưa có điểm trong hệ thống này. Mua hàng tại các BookPress liên kết để bắt đầu tích
          điểm, rồi đổi lấy quà tặng bạn yêu thích.
        </p>
        <div className="flex flex-wrap gap-3 justify-center">
          <a href={`/owlroyalty/${slug}/gifts`} className="btn-primary">
            <Package className="w-4 h-4 mr-2" /> Xem quà tặng
          </a>
          <a href={`/owlroyalty/${slug}`} className="btn-secondary">
            Về trang chủ
          </a>
        </div>
      </div>
    );
  }

  if (view === 'error' || !data?.customer) {
    return (
      <div className="text-center py-20">
        <h1 className="text-2xl font-semibold text-ink mb-2">Không thể tải bảng điểm</h1>
        <p className="text-muted mb-6">Đã có lỗi xảy ra. Vui lòng thử lại.</p>
        <button className="btn-primary" onClick={load}>
          <RefreshCw className="w-4 h-4 mr-2" /> Thử lại
        </button>
      </div>
    );
  }

  const { royalty, customer, available_gifts, recent_transactions } = data;
  const currencySymbol = royalty?.currency_symbol || '🪙';
  const currencyLabel = royalty?.currency_label || 'xu';
  const tier = customer.tier || 'bronze';
  const tierLabel = customer.tier_label || 'Đồng';
  const tierIcon = customer.tier_icon || '🥉';
  const nextThreshold = TIER_NEXT_POINTS[tier] ?? 0;
  const isMaxTier = tier === 'diamond' || nextThreshold === 0;
  const toNextTier = isMaxTier ? 0 : Math.max(0, nextThreshold - customer.current_points);

  return (
    <div className="space-y-8">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6">
        <div>
          <p className="text-xs font-medium tracking-wide text-forest uppercase">Bảng điểm thành viên</p>
          <h1 className="text-3xl sm:text-4xl font-semibold text-ink mt-1">Điểm của bạn</h1>
          <p className="text-muted mt-2">Hệ thống: {royalty?.title}</p>
        </div>
        <div className="px-5 py-3 bg-forest-soft rounded-xl shrink-0">
          <p className="text-sm text-forest font-medium">Số dư hiện tại</p>
          <p className="text-2xl font-bold text-forest tabular-nums">
            {currencySymbol} {formatNumber(customer.current_points)}{' '}
            <span className="text-sm font-medium">{currencyLabel}</span>
          </p>
        </div>
      </div>

      {/* Tier & points */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 bg-white rounded-2xl border border-line p-6 shadow-sm">
          <div className="flex items-center gap-4 mb-6">
            <div className="w-16 h-16 rounded-2xl bg-forest-soft flex items-center justify-center text-3xl">
              {tierIcon}
            </div>
            <div>
              <h2 className="text-xl font-semibold text-ink">Cấp độ {tierLabel}</h2>
              <p className="text-muted">
                Điểm hiện hiện tại:{' '}
                <span className="font-bold text-forest tabular-nums">
                  {formatNumber(customer.current_points)}
                </span>{' '}
                {currencySymbol} {currencyLabel}
              </p>
            </div>
          </div>
          <div className="grid grid-cols-3 gap-4">
            <StatCard label="Tổng tích lũy" value={formatNumber(customer.lifetime_earned)} icon={TrendingUp} color="green" />
            <StatCard label="Đã đổi quà" value={formatNumber(customer.lifetime_redeemed)} icon={TrendingDown} color="amber" />
            <StatCard
              label={isMaxTier ? 'Cấp cao nhất' : 'Cần để cấp tiếp'}
              value={isMaxTier ? '—' : formatNumber(toNextTier)}
              icon={Target}
              color="forest"
            />
          </div>
        </div>

        <div className="bg-white rounded-2xl border border-line p-6 shadow-sm">
          <h3 className="font-semibold text-ink mb-4">Thông tin tài khoản</h3>
          <div className="space-y-3">
            <InfoRow label="Tên" value={customer.customer_name || 'Chưa cập nhật'} />
            <InfoRow label="Số điện thoại" value={customer.customer_mobile || 'Chưa cập nhật'} />
            <InfoRow label="Email" value={customer.customer_email || 'Chưa cập nhật'} />
            <InfoRow label="ID khách hàng" value={customer.customer_external_id || '—'} />
          </div>
          <a href={`/owlroyalty/${slug}/gifts`} className="mt-5 w-full btn-primary justify-center">
            <Package className="w-4 h-4 mr-2" /> Xem quà tặng &amp; đổi điểm
          </a>
        </div>
      </div>

      {/* Available gifts */}
      <div className="bg-white rounded-2xl border border-line p-6 shadow-sm">
        <div className="flex items-center justify-between mb-6">
          <h2 className="text-xl font-semibold text-ink">Quà tặng có thể đổi</h2>
          <a
            href={`/owlroyalty/${slug}/gifts`}
            className="text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1"
          >
            Xem tất cả <ChevronRight className="w-4 h-4" />
          </a>
        </div>
        {!available_gifts || available_gifts.length === 0 ? (
          <div className="text-center py-8">
            <Package className="w-12 h-12 text-line mx-auto mb-3" />
            <p className="text-muted">Chưa có quà tặng nào phù hợp với điểm của bạn</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {available_gifts.slice(0, 8).map((gift: any) => (
              <PublicGiftCard
                key={gift.external_id}
                gift={gift}
                currencySymbol={currencySymbol}
                currencyLabel={currencyLabel}
                customerPoints={customer.current_points}
                slug={slug}
              />
            ))}
          </div>
        )}
      </div>

      {/* Recent transactions */}
      <div className="bg-white rounded-2xl border border-line p-6 shadow-sm">
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-xl font-semibold text-ink">Giao dịch gần đây</h2>
          <a href={`/owlroyalty/${slug}/history`} className="text-forest hover:text-forest-hover text-sm font-medium">
            Xem tất cả
          </a>
        </div>
        {!recent_transactions || recent_transactions.length === 0 ? (
          <div className="text-center py-8">
            <TrendingUp className="w-12 h-12 text-line mx-auto mb-3" />
            <p className="text-muted">Chưa có giao dịch nào</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-line">
                  <th className="px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider">Loại</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider">Mô tả</th>
                  <th className="px-4 py-3 text-right text-xs font-medium text-muted uppercase tracking-wider">Điểm</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider">Thời gian</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {recent_transactions.slice(0, 10).map((txn: any, i: number) => {
                  const positive = txn.points > 0;
                  return (
                    <tr key={i} className="hover:bg-cream">
                      <td className="px-4 py-3">
                        <span
                          className={`inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${
                            positive ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700'
                          }`}
                        >
                          {positive ? <TrendingUp className="w-3 h-3" /> : <TrendingDown className="w-3 h-3" />}
                          {txn.type === 'purchase' ? 'Mua hàng' : txn.type === 'redeem' ? 'Đổi quà' : txn.type_label || 'Tích điểm'}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-sm text-gray-700">{txn.description}</td>
                      <td
                        className={`px-4 py-3 text-right font-mono tabular-nums ${
                          positive ? 'text-green-600' : 'text-amber-600'
                        }`}
                      >
                        {positive ? '+' : ''}
                        {formatNumber(txn.points)}
                      </td>
                      <td className="px-4 py-3 text-sm text-muted" suppressHydrationWarning>
                        {txn.created_at ? formatRelativeTime(txn.created_at * 1000) : '—'}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}

function StatCard({
  label,
  value,
  icon: Icon,
  color,
}: {
  label: string;
  value: string;
  icon: React.ComponentType<{ className?: string }>;
  color: 'green' | 'amber' | 'forest';
}) {
  const colors = {
    green: 'bg-green-50 text-green-600',
    amber: 'bg-amber-50 text-amber-600',
    forest: 'bg-forest-soft text-forest',
  };
  return (
    <div className="p-4 rounded-xl bg-cream">
      <div className={`p-2 rounded-lg w-fit ${colors[color]}`}>
        <Icon className="w-5 h-5" />
      </div>
      <p className="mt-3 text-2xl font-bold text-ink tabular-nums">{value}</p>
      <p className="text-sm text-muted">{label}</p>
    </div>
  );
}

function InfoRow({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex justify-between gap-3">
      <span className="text-muted shrink-0">{label}</span>
      <span className="font-medium text-ink text-right truncate">{value}</span>
    </div>
  );
}

function PublicGiftCard({ gift, currencySymbol, currencyLabel, customerPoints, slug }: any) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);

  return (
    <a href={`/owlroyalty/${slug}/gifts`} className="card h-full flex flex-col hover:shadow-md transition-shadow">
      {gift.image && (
        <div className="h-32 overflow-hidden">
          <img src={gift.image} alt={gift.title} className="w-full h-full object-cover" />
        </div>
      )}
      <div className="p-3 flex-1 flex flex-col">
        <h3 className="font-medium text-ink line-clamp-1 mb-1 text-sm">{gift.title}</h3>
        <div className="flex items-center justify-between mb-2">
          <span className="text-lg font-bold text-forest tabular-nums">
            {currencySymbol} {formatNumber(gift.points_cost)}
          </span>
          {gift.stock > 0 && <span className="text-xs text-muted">Còn {gift.stock}</span>}
        </div>
        {!canRedeem ? (
          <span className="text-xs text-muted">Cần thêm {formatNumber(shortfall)} {currencyLabel}</span>
        ) : (
          <span className="text-xs text-forest font-medium">Đủ điểm để đổi</span>
        )}
      </div>
    </a>
  );
}
