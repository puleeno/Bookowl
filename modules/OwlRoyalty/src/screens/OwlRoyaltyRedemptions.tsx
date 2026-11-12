import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  ShoppingBag, Search, Filter, Eye, Loader2, AlertCircle, CheckCircle, XCircle,
  Truck, RotateCcw, Check, Send, Clock, User, MapPin, Phone, Mail
} from 'lucide-react';
import { formatNumber, formatDate, formatRelativeTime } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { Modal } from '../components/Modal';
import { ToastContainer, useToast } from '../components/Toast';

interface Redemption {
  id: number;
  customer_external_id: string;
  gift_external_id: string;
  gift_title: string;
  points_spent: number;
  quantity: number;
  status: string;
  shipping_name: string | null;
  shipping_mobile: string | null;
  shipping_address: string | null;
  shipping_note: string | null;
  processed_at: number | null;
  processed_by: string | null;
  tracking_code: string | null;
  created_at: number;
  updated_at: number;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyRedemptions({ apiBase }: Props) {
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterStatus, setFilterStatus] = useState<'all' | 'pending' | 'confirmed' | 'shipped' | 'delivered' | 'cancelled' | 'rejected'>('all');
  const [selectedRedemption, setSelectedRedemption] = useState<Redemption | null>(null);
  const [showDetailModal, setShowDetailModal] = useState(false);
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-redemptions', royaltyId, search, filterStatus],
    queryFn: () => {
      const filters: any = { keyword: search };
      if (filterStatus !== 'all') filters.status = filterStatus;
      return apiRequest(`${apiBase}/redemptions?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify(filters))}`);
    },
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const processMutation = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => apiRequest(`${apiBase}/redemptions/${id}/process`, {
      method: 'POST',
      body: JSON.stringify({ royalty_external_id: royaltyId, status }),
    }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã cập nhật trạng thái' }); queryClient.invalidateQueries({ queryKey: ['owlroyalty-redemptions'] }); setShowDetailModal(false); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const statusConfig: Record<string, { label: string; color: string; icon: any; next: string[] }> = {
    pending: { label: 'Chờ xử lý', color: 'bg-amber-100 text-amber-800', icon: Clock, next: ['confirmed', 'rejected', 'cancelled'] },
    confirmed: { label: 'Đã xác nhận', color: 'bg-blue-100 text-blue-800', icon: CheckCircle, next: ['shipped', 'cancelled'] },
    shipped: { label: 'Đang giao', color: 'bg-purple-100 text-purple-800', icon: Truck, next: ['delivered', 'cancelled'] },
    delivered: { label: 'Đã nhận', color: 'bg-green-100 text-green-800', icon: Check, next: [] },
    cancelled: { label: 'Đã hủy', color: 'bg-red-100 text-red-800', icon: XCircle, next: [] },
    rejected: { label: 'Từ chối', color: 'bg-gray-100 text-gray-800', icon: XCircle, next: [] },
  };

  const handleOpenDetail = (redemption: Redemption) => { setSelectedRedemption(redemption); setShowDetailModal(true); };
  const handleProcess = (id: number, status: string) => processMutation.mutate({ id, status });

  if (!royaltyId) {
    return <div className="p-6 text-center"><ShoppingBag className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3><p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard</p></div>;
  }

  return (
    <div className="p-6 space-y-6">
      <ToastContainer />
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div><h1 className="text-2xl font-bold text-gray-900">Quản Lý Đổi Quà</h1><p className="text-gray-500 mt-1">Xử lý các yêu cầu đổi quà từ khách hàng</p></div>
        {data && <span className="px-3 py-1 bg-amber-100 text-amber-800 rounded-full text-sm font-medium">{data.pending_count || 0} đơn chờ xử lý</span>}
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4">
          <div className="relative flex-1 max-w-md"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" /><input type="text" placeholder="Tìm khách hàng, quà..." value={search} onChange={e => setSearch(e.target.value)} className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" /></div>
          <select value={filterStatus} onChange={e => setFilterStatus(e.target.value as any)} className="px-4 py-2 border border-gray-300 rounded-lg">
            <option value="all">Tất cả</option>
            <option value="pending">Chờ xử lý</option>
            <option value="confirmed">Đã xác nhận</option>
            <option value="shipped">Đang giao</option>
            <option value="delivered">Đã nhận</option>
            <option value="cancelled">Đã hủy</option>
            <option value="rejected">Từ chối</option>
          </select>
        </div>

        {isLoading ? <div className="p-8 text-center"><Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" /><p className="mt-2 text-gray-500">Đang tải...</p></div> : error ? <div className="p-8 text-center text-red-500"><AlertCircle className="w-8 h-8 mx-auto mb-2" /><p>Lỗi tải dữ liệu</p><button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button></div> : data?.items.length === 0 ? <div className="p-12 text-center"><ShoppingBag className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có đơn đổi quà</h3><p className="text-gray-500">Đơn đổi quà sẽ xuất hiện ở đây khi khách hàng đổi điểm</p></div> : (
          <div className="overflow-x-auto">
            <table className="w-full"><thead className="bg-gray-50"><tr>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Đơn đổi quà</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Khách hàng</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Điểm</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thông tin giao hàng</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ngày tạo</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Thao tác</th>
            </tr></thead>
            <tbody className="divide-y divide-gray-200">
              {data?.items.map((r: Redemption) => {
                const cfg = statusConfig[r.status] || { label: r.status, color: 'bg-gray-100 text-gray-800', icon: AlertCircle, next: [] };
                const Icon = cfg.icon;
                return (
                  <tr key={r.id} className="hover:bg-gray-50">
                    <td className="px-4 py-4"><p className="font-medium text-gray-900">{r.gift_title}</p><p className="text-sm text-gray-500">ID: {r.id} | Quà: {r.gift_external_id}</p><p className="text-xs text-gray-400">x{r.quantity}</p></td>
                    <td className="px-4 py-4"><p className="text-gray-900">{r.customer_external_id}</p></td>
                    <td className="px-4 py-4 text-right font-mono text-purple-600">{formatNumber(r.points_spent)} điểm</td>
                    <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${cfg.color}`}><Icon className="w-3 h-3" />{cfg.label}</span></td>
                    <td className="px-4 py-4 text-sm text-gray-500">
                      {r.shipping_name && <p>{r.shipping_name}</p>}
                      {r.shipping_mobile && <p>{r.shipping_mobile}</p>}
                      {r.shipping_address && <p className="line-clamp-1">{r.shipping_address}</p>}
                    </td>
                    <td className="px-4 py-4 text-sm text-gray-500">{formatDate(r.created_at * 1000)}</td>
                    <td className="px-4 py-4">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => handleOpenDetail(r)} className="p-2 text-gray-500 hover:bg-gray-100 rounded-lg"><Eye className="w-4 h-4" /></button>
                        {cfg.next.length > 0 && (
                          <div className="relative">
                            <button className="btn-secondary text-xs px-3 py-1">Xử lý <ChevronDown className="w-3 h-3 ml-1" /></button>
                            <div className="absolute right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg min-w-[140px] z-10 py-1">
                              {cfg.next.map(s => {
                                const nextCfg = statusConfig[s];
                                const NextIcon = nextCfg?.icon;
                                return <button key={s} onClick={() => handleProcess(r.id, s)} className="w-full px-4 py-2 text-left text-sm hover:bg-gray-50 flex items-center gap-2">{NextIcon && <NextIcon className="w-4 h-4" />}{nextCfg?.label || s}</button>;
                              })}
                            </div>
                          </div>
                        )}
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody></table>
          </div>
        )}
      </div>

      <Modal isOpen={showDetailModal} onClose={() => setShowDetailModal(false)} title="Chi tiết đơn đổi quà" size="lg">
        {selectedRedemption && <RedemptionDetail redemption={selectedRedemption} />}
      </Modal>
    </div>
  );
}

function RedemptionDetail({ redemption }: { redemption: Redemption }) {
  const statusConfig: Record<string, { label: string; color: string }> = {
    pending: { label: 'Chờ xử lý', color: 'bg-amber-100 text-amber-800' },
    confirmed: { label: 'Đã xác nhận', color: 'bg-blue-100 text-blue-800' },
    shipped: { label: 'Đang giao', color: 'bg-purple-100 text-purple-800' },
    delivered: { label: 'Đã nhận', color: 'bg-green-100 text-green-800' },
    cancelled: { label: 'Đã hủy', color: 'bg-red-100 text-red-800' },
    rejected: { label: 'Từ chối', color: 'bg-gray-100 text-gray-800' },
  };
  const cfg = statusConfig[redemption.status] || { label: redemption.status, color: 'bg-gray-100 text-gray-800' };

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-2 gap-4">
        <div><p className="text-sm text-gray-500">Mã đơn</p><p className="font-mono font-medium">#{redemption.id}</p></div>
        <div><p className="text-sm text-gray-500">Trạng thái</p><span className={`inline-flex px-3 py-1 rounded-full text-sm font-medium ${cfg.color}`}>{cfg.label}</span></div>
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Quà tặng</p><p className="font-medium">{redemption.gift_title} (x{redemption.quantity})</p></div>
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Điểm đã đổi</p><p className="font-medium text-purple-600">{formatNumber(redemption.points_spent)} điểm</p></div>
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Khách hàng</p><p className="font-medium">{redemption.customer_external_id}</p></div>
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Thông tin giao hàng</p><div className="space-y-1 text-sm text-gray-700">
          {redemption.shipping_name && <p><strong>Tên:</strong> {redemption.shipping_name}</p>}
          {redemption.shipping_mobile && <p><strong>SĐT:</strong> {redemption.shipping_mobile}</p>}
          {redemption.shipping_address && <p><strong>Địa chỉ:</strong> {redemption.shipping_address}</p>}
          {redemption.shipping_note && <p><strong>Ghi chú:</strong> {redemption.shipping_note}</p>}
        </div></div>
        {redemption.tracking_code && <div className="md:col-span-2"><p className="text-sm text-gray-500">Mã vận đơn</p><p className="font-mono">{redemption.tracking_code}</p></div>}
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Xử lý bởi</p><p className="text-gray-700">{redemption.processed_by || 'Chưa xử lý'}</p></div>
        <div className="md:col-span-2"><p className="text-sm text-gray-500">Ngày tạo / Cập nhật</p><p className="text-gray-700">{formatDate(redemption.created_at * 1000)} / {formatDate(redemption.updated_at * 1000)}</p></div>
      </div>
    </div>
  );
}