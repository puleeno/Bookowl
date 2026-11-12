import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import {
  Activity, Search, Filter, Loader2, AlertCircle, TrendingUp, TrendingDown,
  Minus, Plus, RotateCcw, Clock, Download, Calendar
} from 'lucide-react';
import { formatNumber, formatDate, formatRelativeTime } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { ToastContainer, useToast } from '../components/Toast';

interface Transaction {
  id: number;
  customer_external_id: string;
  type: string;
  points: number;
  balance_before: number;
  balance_after: number;
  reference_type: string | null;
  reference_id: string | null;
  description: string | null;
  meta: any;
  created_at: number;
}

interface Summary {
  earned: number;
  redeemed: number;
  expired: number;
  adjusted: number;
  total_transactions: number;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyTransactions({ apiBase }: Props) {
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterType, setFilterType] = useState<string>('all');
  const [filterCustomer, setFilterCustomer] = useState<string>('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data: transactions, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-transactions', royaltyId, search, filterType, filterCustomer, dateFrom, dateTo],
    queryFn: () => {
      const filters: any = { keyword: search };
      if (filterType !== 'all') filters.type = filterType;
      if (filterCustomer) filters.customer_external_id = filterCustomer;
      if (dateFrom) filters.from_date = new Date(dateFrom).getTime() / 1000;
      if (dateTo) filters.to_date = new Date(dateTo).getTime() / 1000;
      return apiRequest(`${apiBase}/transactions?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify(filters))}`);
    },
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const { data: summary } = useQuery({
    queryKey: ['owlroyalty-transactions-summary', royaltyId, dateFrom, dateTo],
    queryFn: () => {
      const from = dateFrom ? new Date(dateFrom).getTime() / 1000 : 0;
      const to = dateTo ? new Date(dateTo).getTime() / 1000 : Date.now() / 1000;
      return apiRequest(`${apiBase}/transactions/summary?royalty_external_id=${royaltyId}&from=${from}&to=${to}`);
    },
    enabled: !!royaltyId,
    staleTime: 60000,
  });

  const typeConfig: Record<string, { label: string; color: string; icon: any }> = {
    earn: { label: 'Tích điểm', color: 'text-green-600', icon: TrendingUp },
    purchase: { label: 'Mua hàng', color: 'text-blue-600', icon: TrendingUp },
    redeem: { label: 'Đổi quà', color: 'text-amber-600', icon: TrendingDown },
    expire: { label: 'Hết hạn', color: 'text-red-600', icon: Minus },
    adjust: { label: 'Điều chỉnh', color: 'text-purple-600', icon: RotateCcw },
  };

  if (!royaltyId) {
    return <div className="p-6 text-center"><Activity className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3><p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard</p></div>;
  }

  return (
    <div className="p-6 space-y-6">
      <ToastContainer />
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><h1 className="text-2xl font-bold text-gray-900">Lịch Sử Giao Dịch</h1><p className="text-gray-500 mt-1">Theo dõi tất cả các giao dịch điểm trong hệ thống</p></div>
      </div>

      {summary && (
        <div className="grid grid-cols-2 md:grid-cols-5 gap-4">
          <div className="p-4 bg-green-50 rounded-xl"><p className="text-sm text-gray-500">Điểm đã phát</p><p className="text-2xl font-bold text-green-600">{formatNumber(summary.earned)}</p></div>
          <div className="p-4 bg-amber-50 rounded-xl"><p className="text-sm text-gray-500">Điểm đã đổi</p><p className="text-2xl font-bold text-amber-600">{formatNumber(summary.redeemed)}</p></div>
          <div className="p-4 bg-red-50 rounded-xl"><p className="text-sm text-gray-500">Điểm hết hạn</p><p className="text-2xl font-bold text-red-600">{formatNumber(summary.expired)}</p></div>
          <div className="p-4 bg-purple-50 rounded-xl"><p className="text-sm text-gray-500">Điều chỉnh</p><p className="text-2xl font-bold text-purple-600">{formatNumber(summary.adjusted)}</p></div>
          <div className="p-4 bg-gray-50 rounded-xl"><p className="text-sm text-gray-500">Tổng giao dịch</p><p className="text-2xl font-bold text-gray-600">{formatNumber(summary.total_transactions)}</p></div>
        </div>
      )}

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4 flex-wrap">
          <div className="relative flex-1 min-w-[200px]"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" /><input type="text" placeholder="Tìm mô tả, khách hàng..." value={search} onChange={e => setSearch(e.target.value)} className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" /></div>
          <select value={filterType} onChange={e => setFilterType(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg"><option value="all">Tất cả loại</option><option value="earn">Tích điểm</option><option value="purchase">Mua hàng</option><option value="redeem">Đổi quà</option><option value="expire">Hết hạn</option><option value="adjust">Điều chỉnh</option></select>
          <input type="text" placeholder="Customer ID" value={filterCustomer} onChange={e => setFilterCustomer(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg min-w-[150px]" />
          <input type="date" value={dateFrom} onChange={e => setDateFrom(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg" />
          <input type="date" value={dateTo} onChange={e => setDateTo(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg" />
        </div>

        {isLoading ? <div className="p-8 text-center"><Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" /><p className="mt-2 text-gray-500">Đang tải...</p></div> : error ? <div className="p-8 text-center text-red-500"><AlertCircle className="w-8 h-8 mx-auto mb-2" /><p>Lỗi tải dữ liệu</p><button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button></div> : transactions?.items.length === 0 ? <div className="p-12 text-center"><Activity className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Không có giao dịch</h3><p className="text-gray-500">Giao dịch sẽ xuất hiện tại đây khi có hoạt động tích điểm/đổi quà</p></div> : (
          <div className="overflow-x-auto">
            <table className="w-full"><thead className="bg-gray-50"><tr>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loại</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Khách hàng</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Điểm</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Số dư trước/sau</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mô tả / Tham chiếu</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thời gian</th>
            </tr></thead>
            <tbody className="divide-y divide-gray-200">
              {transactions?.items.map((txn: Transaction) => {
                const cfg = typeConfig[txn.type] || { label: txn.type, color: 'text-gray-600', icon: Activity };
                const Icon = cfg.icon;
                const isPositive = txn.points > 0;
                return (
                  <tr key={txn.id} className="hover:bg-gray-50">
                    <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-2 py-1 rounded-full text-sm font-medium ${isPositive ? 'bg-green-50' : 'bg-amber-50'} ${cfg.color}`}><Icon className="w-3 h-3" />{cfg.label}</span></td>
                    <td className="px-4 py-4"><p className="font-medium text-gray-900">{txn.customer_external_id}</p>{txn.meta?.product_name && <p className="text-xs text-gray-400">{txn.meta.product_name}</p>}</td>
                    <td className="px-4 py-4 text-right font-mono {isPositive ? 'text-green-600' : 'text-red-600'}">{isPositive ? '+' : ''}{formatNumber(txn.points)}</td>
                    <td className="px-4 py-4 text-right text-sm"><p className="text-gray-500">Trước: {formatNumber(txn.balance_before)}</p><p className="font-medium">Sau: {formatNumber(txn.balance_after)}</p></td>
                    <td className="px-4 py-4 text-sm text-gray-700"><p className="font-medium">{txn.description || '-'}</p>{txn.reference_type && <p className="text-xs text-gray-400">{txn.reference_type}: {txn.reference_id}</p>}</td>
                    <td className="px-4 py-4 text-sm text-gray-500">{formatDate(txn.created_at * 1000)}</td>
                  </tr>
                );
              })}
            </tbody></table>
          </div>
        )}
      </div>
    </div>
  );
}