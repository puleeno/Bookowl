import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  Users, Search, Filter, Eye, Loader2, AlertCircle, Crown, TrendingUp,
  Edit, Trash2, Plus, Download
} from 'lucide-react';
import { formatNumber, formatDate } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { Modal } from '../components/Modal';
import { ToastContainer, useToast } from '../components/Toast';

interface Customer {
  customer_external_id: string;
  customer_name: string;
  customer_mobile: string;
  customer_email: string;
  current_points: number;
  lifetime_earned: number;
  lifetime_redeemed: number;
  tier: string;
  created_at: number;
  updated_at: number;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyCustomers({ apiBase }: Props) {
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterTier, setFilterTier] = useState<string>('all');
  const [selectedCustomer, setSelectedCustomer] = useState<Customer | null>(null);
  const [showDetailModal, setShowDetailModal] = useState(false);
  const [showAdjustModal, setShowAdjustModal] = useState(false);
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-customers', royaltyId, search, filterTier],
    queryFn: () => {
      const filters: any = { keyword: search };
      if (filterTier !== 'all') filters.tier = filterTier;
      return apiRequest(`${apiBase}/customers?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify(filters))}`);
    },
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const adjustMutation = useMutation({
    mutationFn: ({ customerExternalId, points, reason }: { customerExternalId: string; points: number; reason: string }) => apiRequest(`${apiBase}/customers/${customerExternalId}/adjust?royalty_external_id=${royaltyId}`, {
      method: 'POST',
      body: JSON.stringify({ points, reason }),
    }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã điều chỉnh điểm' }); setShowAdjustModal(false); queryClient.invalidateQueries({ queryKey: ['owlroyalty-customers'] }); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const tiers = [
    { value: 'bronze', label: 'Đồng', color: 'bg-amber-100 text-amber-800', icon: '🥉' },
    { value: 'silver', label: 'Bạc', color: 'bg-gray-100 text-gray-800', icon: '🥈' },
    { value: 'gold', label: 'Vàng', color: 'bg-yellow-100 text-yellow-800', icon: '🥇' },
    { value: 'platinum', label: 'Bạch Kim', color: 'bg-slate-100 text-slate-800', icon: '💎' },
    { value: 'diamond', label: 'Kim Cương', color: 'bg-blue-100 text-blue-800', icon: '💠' },
  ];

  const handleOpenDetail = (customer: Customer) => { setSelectedCustomer(customer); setShowDetailModal(true); };
  const handleOpenAdjust = (customer: Customer) => { setSelectedCustomer(customer); setShowAdjustModal(true); };

  if (!royaltyId) {
    return <div className="p-6 text-center"><Users className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3><p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard</p></div>;
  }

  return (
    <div className="p-6 space-y-6">
      <ToastContainer />
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><h1 className="text-2xl font-bold text-gray-900">Khách Hàng & Điểm</h1><p className="text-gray-500 mt-1">Quản lý điểm tích lũy và cấp độ thành viên</p></div>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4">
          <div className="relative flex-1 max-w-md"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" /><input type="text" placeholder="Tìm kiếm (tên, SĐT, email, ID)..." value={search} onChange={e => setSearch(e.target.value)} className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" /></div>
          <select value={filterTier} onChange={e => setFilterTier(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg">
            <option value="all">Tất cả cấp độ</option>
            {tiers.map(t => <option key={t.value} value={t.value}>{t.icon} {t.label}</option>)}
          </select>
        </div>

        {isLoading ? <div className="p-8 text-center"><Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" /><p className="mt-2 text-gray-500">Đang tải...</p></div> : error ? <div className="p-8 text-center text-red-500"><AlertCircle className="w-8 h-8 mx-auto mb-2" /><p>Lỗi tải dữ liệu</p><button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button></div> : data?.items.length === 0 ? <div className="p-12 text-center"><Users className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có khách hàng</h3><p className="text-gray-500">Khách hàng sẽ xuất hiện khi tích điểm lần đầu</p></div> : (
          <div className="overflow-x-auto">
            <table className="w-full"><thead className="bg-gray-50"><tr>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Khách hàng</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cấp độ</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Điểm hiện tại</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Tổng tích lũy</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Tổng đã đổi</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ngày tham gia</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Thao tác</th>
            </tr></thead>
            <tbody className="divide-y divide-gray-200">
              {data?.items.map((c: Customer) => {
                const tier = tiers.find(t => t.value === c.tier) || tiers[0];
                return (
                  <tr key={c.customer_external_id} className="hover:bg-gray-50">
                    <td className="px-4 py-4"><p className="font-medium text-gray-900">{c.customer_name || c.customer_external_id}</p><p className="text-sm text-gray-500">{c.customer_mobile}</p>{c.customer_email && <p className="text-xs text-gray-400">{c.customer_email}</p>}</td>
                    <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${tier.color}`}>{tier.icon} {tier.label}</span></td>
                    <td className="px-4 py-4 text-right font-mono text-purple-600 text-lg">{formatNumber(c.current_points)}</td>
                    <td className="px-4 py-4 text-right font-mono text-green-600">{formatNumber(c.lifetime_earned)}</td>
                    <td className="px-4 py-4 text-right font-mono text-amber-600">{formatNumber(c.lifetime_redeemed)}</td>
                    <td className="px-4 py-4 text-sm text-gray-500">{formatDate(c.created_at * 1000)}</td>
                    <td className="px-4 py-4"><div className="flex items-center justify-end gap-2"><button onClick={() => handleOpenDetail(c)} className="p-2 text-gray-500 hover:bg-gray-100 rounded-lg"><Eye className="w-4 h-4" /></button><button onClick={() => handleOpenAdjust(c)} className="p-2 text-purple-500 hover:bg-purple-50 rounded-lg"><TrendingUp className="w-4 h-4" /></button></div></td>
                  </tr>
                );
              })}
            </tbody></table>
          </div>
        )}
      </div>

      <Modal isOpen={showDetailModal} onClose={() => setShowDetailModal(false)} title="Chi tiết khách hàng" size="lg">
        {selectedCustomer && <CustomerDetail customer={selectedCustomer} onAdjust={() => { setShowDetailModal(false); setShowAdjustModal(true); }} />}
      </Modal>

      <Modal isOpen={showAdjustModal} onClose={() => setShowAdjustModal(false)} title="Điều chỉnh điểm" size="md">
        {selectedCustomer && <AdjustPointsForm customer={selectedCustomer} onSubmit={adjustMutation.mutate} onCancel={() => setShowAdjustModal(false)} loading={adjustMutation.isPending} />}
      </Modal>
    </div>
  );
}

function CustomerDetail({ customer, onAdjust }: { customer: Customer; onAdjust: () => void }) {
  const tiers = [
    { value: 'bronze', label: 'Đồng', color: 'bg-amber-100 text-amber-800', icon: '🥉' },
    { value: 'silver', label: 'Bạc', color: 'bg-gray-100 text-gray-800', icon: '🥈' },
    { value: 'gold', label: 'Vàng', color: 'bg-yellow-100 text-yellow-800', icon: '🥇' },
    { value: 'platinum', label: 'Bạch Kim', color: 'bg-slate-100 text-slate-800', icon: '💎' },
    { value: 'diamond', label: 'Kim Cương', color: 'bg-blue-100 text-blue-800', icon: '💠' },
  ];
  const tier = tiers.find(t => t.value === customer.tier) || tiers[0];

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-4 p-4 bg-gray-50 rounded-lg">
        <div className="w-16 h-16 rounded-full bg-purple-100 flex items-center justify-center text-2xl">{tier.icon}</div>
        <div>
          <h3 className="text-lg font-bold">{customer.customer_name || customer.customer_external_id}</h3>
          <p className="text-gray-500">{customer.customer_external_id}</p>
        </div>
        <span className={`ml-auto inline-flex items-center gap-1 px-4 py-2 rounded-full text-lg font-bold ${tier.color}`}>{tier.icon} {tier.label}</span>
      </div>

      <div className="grid grid-cols-3 gap-4">
        <div className="p-4 bg-purple-50 rounded-lg text-center"><p className="text-3xl font-bold text-purple-600">{formatNumber(customer.current_points)}</p><p className="text-sm text-gray-500">Điểm hiện tại</p></div>
        <div className="p-4 bg-green-50 rounded-lg text-center"><p className="text-3xl font-bold text-green-600">{formatNumber(customer.lifetime_earned)}</p><p className="text-sm text-gray-500">Tổng tích lũy</p></div>
        <div className="p-4 bg-amber-50 rounded-lg text-center"><p className="text-3xl font-bold text-amber-600">{formatNumber(customer.lifetime_redeemed)}</p><p className="text-sm text-gray-500">Tổng đã đổi</p></div>
      </div>

      <div className="grid grid-cols-2 gap-4 text-sm">
        <div><p className="text-gray-500">SĐT</p><p>{customer.customer_mobile}</p></div>
        <div><p className="text-gray-500">Email</p><p>{customer.customer_email || '-'}</p></div>
        <div><p className="text-gray-500">Ngày tham gia</p><p>{formatDate(customer.created_at * 1000)}</p></div>
        <div><p className="text-gray-500">Cập nhật lần cuối</p><p>{formatDate(customer.updated_at * 1000)}</p></div>
      </div>

      <button onClick={onAdjust} className="btn-primary w-full">Điều chỉnh điểm</button>
    </div>
  );
}

function AdjustPointsForm({ customer, onSubmit, onCancel, loading }: any) {
  const [points, setPoints] = useState(0);
  const [reason, setReason] = useState('');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (points === 0) return;
    onSubmit({ customerExternalId: customer.customer_external_id, points, reason });
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Khách hàng</label>
        <p className="text-gray-900">{customer.customer_name || customer.customer_external_id}</p>
        <p className="text-sm text-gray-500">Điểm hiện tại: {formatNumber(customer.current_points)}</p>
      </div>
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Điểm điều chỉnh *</label>
        <input type="number" value={points} onChange={e => setPoints(parseInt(e.target.value) || 0)} placeholder="Số dương = cộng, số âm = trừ" className="w-full px-4 py-2 border border-gray-300 rounded-lg" required />
        <p className="text-xs text-gray-500 mt-1">Nhập số dương để cộng điểm, số âm để trừ điểm</p>
      </div>
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Lý do *</label>
        <textarea value={reason} onChange={e => setReason(e.target.value)} rows={3} required className="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Ví dụ: Bồi thường, khuyến mãi, sửa lỗi..." />
      </div>
      <div className="flex justify-end gap-3 pt-4 border-t">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Hủy</button>
        <button type="submit" className="btn-primary" disabled={loading || points === 0}>{loading ? <Loader2 className="w-4 h-4 animate-spin" /> : 'Áp dụng'}</button>
      </div>
    </form>
  );
}