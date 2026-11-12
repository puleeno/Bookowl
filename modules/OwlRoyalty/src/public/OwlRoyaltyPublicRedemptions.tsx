import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { ShoppingBag, Package, Clock, CheckCircle, XCircle, Truck, RotateCcw, ChevronRight } from 'lucide-react';
import { formatNumber, formatDate, formatRelativeTime } from '../utils/formatters';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicRedemptions({ apiBase }: Props) {
  const { slug } = useParams<{ slug: string }>();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState<string>('all');

  useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/redemptions?royalty_external_id=${slug}`)
      .then(r => r.json())
      .then(d => { setData(d); setLoading(false); })
      .catch(() => setLoading(false));
  }, [slug, apiBase]);

  if (loading) {
    return <div className="flex items-center justify-center min-h-[400px]"><div className="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin" /></div>;
  }

  if (!data?.redemptions) {
    return <div className="text-center py-16"><ShoppingBag className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h1 className="text-2xl font-bold text-gray-900 mb-2">Cần đăng nhập</h1><p className="text-gray-500">Vui lòng đăng nhập để xem lịch sử đổi quà</p></div>;
  }

  const { royalty, redemptions } = data;
  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';

  const statusFilters = [
    { value: 'all', label: 'Tất cả' },
    { value: 'pending', label: 'Chờ xử lý' },
    { value: 'confirmed', label: 'Đã xác nhận' },
    { value: 'shipped', label: 'Đang giao' },
    { value: 'delivered', label: 'Đã nhận' },
    { value: 'cancelled', label: 'Đã hủy' },
    { value: 'rejected', label: 'Từ chối' },
  ];

  const filtered = filterStatus === 'all' ? redemptions : redemptions.filter((r: any) => r.status === filterStatus);

  const statusConfig: Record<string, { label: string; color: string; icon: any }> = {
    pending: { label: 'Chờ xử lý', color: 'bg-amber-100 text-amber-800', icon: Clock },
    confirmed: { label: 'Đã xác nhận', color: 'bg-blue-100 text-blue-800', icon: CheckCircle },
    shipped: { label: 'Đang giao', color: 'bg-purple-100 text-purple-800', icon: Truck },
    delivered: { label: 'Đã nhận', color: 'bg-green-100 text-green-800', icon: CheckCircle },
    cancelled: { label: 'Đã hủy', color: 'bg-red-100 text-red-800', icon: XCircle },
    rejected: { label: 'Từ chối', color: 'bg-gray-100 text-gray-800', icon: XCircle },
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Lịch sử đổi quà</h1>
          <p className="text-gray-500">Hệ thống: {royalty.title}</p>
        </div>
      </div>

      <div className="flex flex-wrap gap-2 mb-6">
        {statusFilters.map(f => (
          <button
            key={f.value}
            onClick={() => setFilterStatus(f.value)}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
              filterStatus === f.value
                ? 'bg-purple-600 text-white'
                : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
            }`}
          >
            {f.label}
          </button>
        ))}
      </div>

      {filtered.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-gray-200">
          <ShoppingBag className="w-16 h-16 text-gray-300 mx-auto mb-4" />
          <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có đơn đổi quà nào</h3>
          <p className="text-gray-500 mb-4">Bạn chưa đổi quà nào trong hệ thống này</p>
          <Link to={`/owlroyalty/${slug}/gifts`} className="btn-primary inline-flex"><Package className="w-4 h-4 mr-2" />Xem quà tặng</Link>
        </div>
      ) : (
        <div className="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead><tr className="bg-gray-50 border-b border-gray-200"><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Quà tặng</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Điểm</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Trạng thái</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Ngày đặt</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Giao hàng</th></tr></thead>
              <tbody className="divide-y divide-gray-100">
                {filtered.map((r: any) => {
                  const cfg = statusConfig[r.status] || { label: r.status, color: 'bg-gray-100 text-gray-800', icon: Package };
                  const Icon = cfg.icon;
                  return (
                    <tr key={r.id} className="hover:bg-gray-50">
                      <td className="px-4 py-4">
                        <p className="font-medium text-gray-900">{r.gift_title}</p>
                        <p className="text-sm text-gray-500">x{r.quantity} • Mã: #{r.id}</p>
                      </td>
                      <td className="px-4 py-4 text-right font-mono text-purple-600">{currencySymbol} {formatNumber(r.points_spent)}</td>
                      <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${cfg.color}`}><Icon className="w-3 h-3" />{cfg.label}</span></td>
                      <td className="px-4 py-4 text-sm text-gray-500">{formatDate(r.created_at * 1000)}</td>
                      <td className="px-4 py-4 text-sm text-gray-500">
                        {r.shipping_name && <p>{r.shipping_name}</p>}
                        {r.shipping_mobile && <p>{r.shipping_mobile}</p>}
                        {r.tracking_code && <p className="text-purple-600 font-medium">Mã VĐ: {r.tracking_code}</p>}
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

function Link({ to, children, className, ...props }: any) {
  return <a href={to} className={className} {...props}>{children}</a>;
}