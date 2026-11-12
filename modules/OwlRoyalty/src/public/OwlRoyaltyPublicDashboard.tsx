import React, { useEffect, useState } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { Gift, Package, TrendingUp, TrendingDown, Crown, ChevronRight, Clock, ShoppingBag, User, LogOut, ArrowRight } from 'lucide-react';
import { formatNumber, formatRelativeTime, getTierLabel, getTierColor } from '../utils/formatters';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicDashboard({ apiBase }: Props) {
  const { slug } = useParams<{ slug: string }>();
  const navigate = useNavigate();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/dashboard?royalty_external_id=${slug}`)
      .then(r => r.json())
      .then(d => { setData(d); setLoading(false); })
      .catch(() => { setLoading(false); navigate(`/owlroyalty/${slug}`); });
  }, [slug, apiBase, navigate]);

  if (loading) {
    return <div className="flex items-center justify-center min-h-[400px]"><div className="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin" /></div>;
  }

  if (!data?.customer) {
    return (
      <div className="text-center py-16">
        <User className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h1 className="text-2xl font-bold text-gray-900 mb-2">Cần đăng nhập</h1>
        <p className="text-gray-500 mb-6">Vui lòng đăng nhập để xem bảng điểm của bạn</p>
        <button className="btn-primary" onClick={() => { /* login */ }}>Đăng nhập</button>
      </div>
    );
  }

  const { royalty, customer, available_gifts, recent_transactions } = data;
  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';
  const tierColor = getTierColor(customer.tier);

  return (
    <div className="space-y-8">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Bảng điểm của bạn</h1>
          <p className="text-gray-500">Hệ thống: {royalty.title}</p>
        </div>
        <div className="flex items-center gap-4">
          <div className="px-4 py-2 bg-purple-50 rounded-xl">
            <p className="text-sm text-purple-700 font-medium">{currencySymbol} {formatNumber(customer.current_points)} {currencyLabel}</p>
          </div>
        </div>
      </div>

      {/* Tier & Points */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
          <div className="flex items-center gap-4 mb-6">
            <div className={`w-16 h-16 rounded-2xl flex items-center justify-center text-3xl ${tierColor.bg}`}>{getTierIcon(customer.tier)}</div>
            <div>
              <h2 className="text-xl font-bold text-gray-900">Cấp độ {getTierLabel(customer.tier)}</h2>
              <p className="text-gray-500">Điểm hiện tại: <span className="font-bold text-purple-600">{formatNumber(customer.current_points)}</span> {currencySymbol} {currencyLabel}</p>
            </div>
          </div>
          <div className="grid grid-cols-3 gap-4">
            <StatCard label="Tổng tích lũy" value={formatNumber(customer.lifetime_earned)} icon={TrendingUp} color="green" />
            <StatCard label="Đã đổi quà" value={formatNumber(customer.lifetime_redeemed)} icon={TrendingDown} color="amber" />
            <StatCard label="Cần để cấp tiếp" value={formatNumber(getNextTierPoints(customer.tier) - customer.current_points)} icon={Target} color="purple" />
          </div>
        </div>

        <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
          <h3 className="font-semibold text-gray-900 mb-4">Thông tin tài khoản</h3>
          <div className="space-y-3">
            <InfoRow label="Tên" value={customer.customer_name || 'Chưa cập nhật'} />
            <InfoRow label="Số điện thoại" value={customer.customer_mobile || 'Chưa cập nhật'} />
            <InfoRow label="Email" value={customer.customer_email || 'Chưa cập nhật'} />
            <InfoRow label="ID khách hàng" value={customer.customer_external_id} />
          </div>
          <Link to={`/owlroyalty/${slug}/gifts`} className="mt-4 w-full btn-primary">
            <Package className="w-4 h-4 mr-2" /> Xem quà tặng & đổi điểm
          </Link>
        </div>
      </div>

      {/* Available Gifts */}
      <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
        <div className="flex items-center justify-between mb-6">
          <h2 className="text-xl font-bold text-gray-900">Quà tặng có thể đổi</h2>
          <Link to={`/owlroyalty/${slug}/gifts`} className="text-purple-600 hover:text-purple-700 text-sm font-medium flex items-center gap-1">
            Xem tất cả <ChevronRight className="w-4 h-4" />
          </Link>
        </div>
        {available_gifts.length === 0 ? (
          <div className="text-center py-8">
            <Package className="w-12 h-12 text-gray-300 mx-auto mb-3" />
            <p className="text-gray-500">Chưa có quà tặng nào phù hợp với điểm của bạn</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {available_gifts.slice(0, 8).map((gift: any) => (
              <PublicGiftCard key={gift.external_id} gift={gift} currencySymbol={currencySymbol} currencyLabel={currencyLabel} customerPoints={customer.current_points} slug={slug} />
            ))}
          </div>
        )}
      </div>

      {/* Recent Transactions */}
      <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-xl font-bold text-gray-900">Giao dịch gần đây</h2>
          <Link to={`/owlroyalty/${slug}/history`} className="text-purple-600 hover:text-purple-700 text-sm font-medium">Xem tất cả</Link>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead><tr className="border-b border-gray-200"><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Loại</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Mô tả</th><th className="px-4 py-3 text-right text-sm font-medium text-gray-500">Điểm</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Thời gian</th></tr></thead>
            <tbody className="divide-y divide-gray-100">
              {recent_transactions.slice(0, 10).map((txn: any, i: number) => (
                <tr key={i} className="hover:bg-gray-50">
                  <td className="px-4 py-3"><span className={`inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${txn.points > 0 ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700'}`}>{txn.points > 0 ? <TrendingUp className="w-3 h-3" /> : <TrendingDown className="w-3 h-3" />}{txn.type === 'purchase' ? 'Mua hàng' : txn.type === 'redeem' ? 'Đổi quà' : 'Tích điểm'}</span></td>
                  <td className="px-4 py-3 text-sm text-gray-700">{txn.description}</td>
                  <td className="px-4 py-3 text-right font-mono {txn.points > 0 ? 'text-green-600' : 'text-amber-600'}">{txn.points > 0 ? '+' : ''}{formatNumber(txn.points)}</td>
                  <td className="px-4 py-3 text-sm text-gray-500">{formatRelativeTime(txn.created_at * 1000)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

function StatCard({ label, value, icon: Icon, color }: any) {
  const colors = {
    green: 'bg-green-50 text-green-600',
    amber: 'bg-amber-50 text-amber-600',
    purple: 'bg-purple-50 text-purple-600',
  };
  return (
    <div className="p-4 rounded-xl bg-gray-50">
      <div className="flex items-center justify-between">
        <div className={`p-2 rounded-lg ${colors[color]}`}><Icon className="w-5 h-5" /></div>
      </div>
      <p className="mt-3 text-2xl font-bold text-gray-900">{value}</p>
      <p className="text-sm text-gray-500">{label}</p>
    </div>
  );
}

function InfoRow({ label, value }: any) {
  return (
    <div className="flex justify-between">
      <span className="text-gray-500">{label}</span>
      <span className="font-medium text-gray-900">{value}</span>
    </div>
  );
}

function PublicGiftCard({ gift, currencySymbol, currencyLabel, customerPoints, slug }: any) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);

  return (
    <Link to={`/owlroyalty/${slug}/gifts`} className="card h-full flex flex-col">
      {gift.image && <div className="h-32 overflow-hidden rounded-xl"><img src={gift.image} alt={gift.title} className="w-full h-full object-cover" /></div>}
      <div className="p-3 flex-1 flex flex-col">
        <h3 className="font-medium text-gray-900 line-clamp-1 mb-1 text-sm">{gift.title}</h3>
        <div className="flex items-center justify-between mb-2">
          <span className="text-lg font-bold text-purple-600">{currencySymbol} {formatNumber(gift.points_cost)}</span>
          {gift.stock !== -1 && <span className="text-xs text-gray-500">Còn {gift.stock}</span>}
        </div>
        {!canRedeem ? (
          <span className="text-xs text-gray-500">Cần thêm {formatNumber(shortfall)} {currencyLabel}</span>
        ) : (
          <span className="text-xs text-green-600 font-medium">Đủ điểm để đổi</span>
        )}
      </div>
    </Link>
  );
}

function getTierIcon(tier: string): string {
  const icons: Record<string, string> = { bronze: '🥉', silver: '🥈', gold: '🥇', platinum: '💎', diamond: '💠' };
  return icons[tier] || '🥉';
}

function getTierColor(tier: string) {
  const colors: Record<string, { bg: string; text: string }> = {
    bronze: { bg: 'bg-amber-100', text: 'text-amber-700' },
    silver: { bg: 'bg-gray-100', text: 'text-gray-700' },
    gold: { bg: 'bg-yellow-100', text: 'text-yellow-700' },
    platinum: { bg: 'bg-slate-100', text: 'text-slate-700' },
    diamond: { bg: 'bg-blue-100', text: 'text-blue-700' },
  };
  return colors[tier] || colors.bronze;
}

function getNextTierPoints(tier: string): number {
  const thresholds: Record<string, number> = { bronze: 10000, silver: 100000, gold: 500000, platinum: 1000000, diamond: 9999999 };
  return thresholds[tier] || 10000;
}