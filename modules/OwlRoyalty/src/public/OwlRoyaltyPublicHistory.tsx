import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { Activity, TrendingUp, TrendingDown, Minus, RotateCcw, Clock, ChevronRight } from 'lucide-react';
import { formatNumber, formatDate, formatRelativeTime } from '../utils/formatters';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicHistory({ apiBase }: Props) {
  const { slug } = useParams<{ slug: string }>();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [filterType, setFilterType] = useState<string>('all');

  useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/history?royalty_external_id=${slug}`)
      .then(r => r.json())
      .then(d => { setData(d); setLoading(false); })
      .catch(() => setLoading(false));
  }, [slug, apiBase]);

  if (loading) {
    return <div className="flex items-center justify-center min-h-[400px]"><div className="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin" /></div>;
  }

  if (!data?.transactions) {
    return <div className="text-center py-16"><Activity className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h1 className="text-2xl font-bold text-gray-900 mb-2">Cần đăng nhập</h1><p className="text-gray-500">Vui lòng đăng nhập để xem lịch sử giao dịch</p></div>;
  }

  const { royalty, transactions } = data;
  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';

  const typeFilters = [
    { value: 'all', label: 'Tất cả' },
    { value: 'purchase', label: 'Mua hàng' },
    { value: 'earn', label: 'Tích điểm' },
    { value: 'redeem', label: 'Đổi quà' },
    { value: 'expire', label: 'Hết hạn' },
    { value: 'adjust', label: 'Điều chỉnh' },
  ];

  const filtered = filterType === 'all' ? transactions : transactions.filter((t: any) => t.type === filterType);

  const typeConfig: Record<string, { label: string; color: string; icon: any }> = {
    purchase: { label: 'Mua hàng', color: 'text-blue-600', icon: TrendingUp },
    earn: { label: 'Tích điểm', color: 'text-green-600', icon: TrendingUp },
    redeem: { label: 'Đổi quà', color: 'text-amber-600', icon: TrendingDown },
    expire: { label: 'Hết hạn', color: 'text-red-600', icon: Minus },
    adjust: { label: 'Điều chỉnh', color: 'text-purple-600', icon: RotateCcw },
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Lịch sử giao dịch điểm</h1>
          <p className="text-gray-500">Hệ thống: {royalty.title}</p>
        </div>
      </div>

      <div className="flex flex-wrap gap-2 mb-6">
        {typeFilters.map(f => (
          <button
            key={f.value}
            onClick={() => setFilterType(f.value)}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
              filterType === f.value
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
          <Activity className="w-16 h-16 text-gray-300 mx-auto mb-4" />
          <h3 className="text-lg font-medium text-gray-900 mb-1">Không có giao dịch nào</h3>
          <p className="text-gray-500">Không tìm thấy giao dịch phù hợp với bộ lọc</p>
        </div>
      ) : (
        <div className="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead><tr className="bg-gray-50 border-b border-gray-200"><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Loại</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Mô tả</th><th className="px-4 py-3 text-right text-sm font-medium text-gray-500">Điểm</th><th className="px-4 py-3 text-right text-sm font-medium text-gray-500">Số dư</th><th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Thời gian</th></tr></thead>
              <tbody className="divide-y divide-gray-100">
                {filtered.map((txn: any, i: number) => {
                  const cfg = typeConfig[txn.type] || { label: txn.type, color: 'text-gray-600', icon: Activity };
                  const Icon = cfg.icon;
                  const isPositive = txn.points > 0;
                  return (
                    <tr key={i} className="hover:bg-gray-50">
                      <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${isPositive ? 'bg-green-50' : 'bg-amber-50'} ${cfg.color}`}><Icon className="w-3 h-3" />{cfg.label}</span></td>
                      <td className="px-4 py-4 text-sm text-gray-700">{txn.description}</td>
                      <td className="px-4 py-4 text-right font-mono {isPositive ? 'text-green-600' : 'text-amber-600'}">{isPositive ? '+' : ''}{formatNumber(txn.points)}</td>
                      <td className="px-4 py-4 text-right text-sm text-gray-500">{formatNumber(txn.balance_after)}</td>
                      <td className="px-4 py-4 text-sm text-gray-500">{formatDate(txn.created_at * 1000)}</td>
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