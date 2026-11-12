import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import {
  Package, Plus, Search, Filter, Edit, Trash2, Eye, CheckCircle, XCircle,
  Loader2, Tag, Truck, RotateCcw, Save, X, Settings, AlertCircle, Check
} from 'lucide-react';
import { formatNumber, formatDate, formatRelativeTime } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { Modal } from '../components/Modal';
import { ToastContainer, useToast } from '../components/Toast';
import { DataTable } from '../components/DataTable';

interface Gift {
  external_id: string;
  title: string;
  description: string;
  image: string;
  points_cost: number;
  stock: number;
  max_per_customer: number;
  type: string;
  is_active: boolean;
  sort_order: number;
  available_from: number | null;
  available_until: number | null;
  already_redeemed?: number;
  remaining_quota?: number;
  can_redeem?: boolean;
  created_at: number;
  updated_at: number;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyGifts({ apiBase }: Props) {
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterType, setFilterType] = useState<string>('all');
  const [filterStatus, setFilterStatus] = useState<'all' | 'active' | 'inactive'>('all');
  const [selectedGift, setSelectedGift] = useState<Gift | null>(null);
  const [showModal, setShowModal] = useState(false);
  const [editing, setEditing] = useState(false);
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-gifts', royaltyId, search, filterType, filterStatus],
    queryFn: () => apiRequest(`${apiBase}/gifts?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify({ keyword: search, type: filterType !== 'all' ? filterType : undefined, is_active: filterStatus !== 'all' ? filterStatus === 'active' : undefined }))}`),
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const createMutation = useMutation({
    mutationFn: (gift: Partial<Gift>) => apiRequest(`${apiBase}/gifts`, {
      method: 'POST',
      body: JSON.stringify({ ...gift, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã tạo quà tặng' });
      setShowModal(false);
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-gifts'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const updateMutation = useMutation({
    mutationFn: (gift: Partial<Gift> & { external_id: string }) => apiRequest(`${apiBase}/gifts/${gift.external_id}`, {
      method: 'PUT',
      body: JSON.stringify({ ...gift, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã cập nhật' });
      setShowModal(false);
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-gifts'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const deleteMutation = useMutation({
    mutationFn: (externalId: string) => apiRequest(`${apiBase}/gifts/${externalId}?royalty_external_id=${royaltyId}`, { method: 'DELETE' }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã xóa' });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-gifts'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const toggleStatusMutation = useMutation({
    mutationFn: ({ externalId, isActive }: { externalId: string; isActive: boolean }) => apiRequest(`${apiBase}/gifts/${externalId}`, {
      method: 'PATCH',
      body: JSON.stringify({ is_active: isActive, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['owlroyalty-gifts'] }),
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const handleOpenCreate = () => {
    setEditing(false);
    setSelectedGift(null);
    setShowModal(true);
  };

  const handleEdit = (gift: Gift) => {
    setEditing(true);
    setSelectedGift(gift);
    setShowModal(true);
  };

  const handleDelete = (gift: Gift) => {
    if (!window.confirm(`Xóa "${gift.title}"?`)) return;
    deleteMutation.mutate(gift.external_id);
  };

  const handleToggleStatus = (gift: Gift) => {
    toggleStatusMutation.mutate({ externalId: gift.external_id, isActive: !gift.is_active });
  };

  const giftTypes = [
    { value: 'physical', label: 'Vật lý', icon: Package },
    { value: 'digital', label: 'Số', icon: Tag },
    { value: 'voucher', label: 'Voucher', icon: Tag },
    { value: 'experience', label: 'Trải nghiệm', icon: Settings },
  ];

  const typeLabels: Record<string, string> = {
    physical: 'Vật lý',
    digital: 'Số',
    voucher: 'Voucher',
    experience: 'Trải nghiệm',
  };

  if (!royaltyId) {
    return (
      <div className="owlroyalty-gifts p-6 text-center">
        <Package className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3>
        <p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard để quản lý quà tặng</p>
      </div>
    );
  }

  return (
    <div className="owlroyalty-gifts p-6 space-y-6">
      <ToastContainer />

      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Quà Tặng & Đổi Quà</h1>
          <p className="text-gray-500 mt-1">Quản lý các quà tặng có sẵn để khách hàng đổi điểm</p>
        </div>
        <button onClick={handleOpenCreate} className="btn-primary flex items-center gap-2 px-4 py-2">
          <Plus className="w-4 h-4" />
          Thêm quà tặng
        </button>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4">
          <div className="relative flex-1 max-w-md">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" />
            <input
              type="text"
              placeholder="Tìm kiếm quà tặng..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
            />
          </div>
          <select
            value={filterType}
            onChange={(e) => setFilterType(e.target.value)}
            className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
          >
            <option value="all">Tất cả loại</option>
            {giftTypes.map(t => <option key={t.value} value={t.value}>{t.label}</option>)}
          </select>
          <select
            value={filterStatus}
            onChange={(e) => setFilterStatus(e.target.value as any)}
            className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
          >
            <option value="all">Tất cả trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="inactive">Tạm dừng</option>
          </select>
        </div>

        {isLoading ? (
          <div className="p-8 text-center">
            <Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" />
            <p className="mt-2 text-gray-500">Đang tải...</p>
          </div>
        ) : error ? (
          <div className="p-8 text-center text-red-500">
            <AlertCircle className="w-8 h-8 mx-auto mb-2" />
            <p>Không thể tải dữ liệu</p>
            <button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button>
          </div>
        ) : data?.items.length === 0 ? (
          <div className="p-12 text-center">
            <Package className="w-16 h-16 text-gray-300 mx-auto mb-4" />
            <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có quà tặng nào</h3>
            <p className="text-gray-500 mb-4">Tạo quà tặng đầu tiên để khách hàng bắt đầu đổi điểm</p>
            <button onClick={handleOpenCreate} className="btn-primary">
              <Plus className="w-4 h-4 mr-2" />
              Thêm quà tặng
            </button>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quà tặng</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Loại</th>
                  <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Giá (điểm)</th>
                  <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Kho / Giới hạn</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
                  <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-200">
                {data?.items.map((gift: Gift) => (
                  <tr key={gift.external_id} className="hover:bg-gray-50">
                    <td className="px-4 py-4">
                      <div className="flex items-center gap-3">
                        {gift.image && (
                          <img src={gift.image} alt={gift.title} className="w-12 h-12 rounded-lg object-cover" />
                        )}
                        <div>
                          <p className="font-medium text-gray-900">{gift.title}</p>
                          {gift.description && <p className="text-sm text-gray-500 line-clamp-1">{gift.description}</p>}
                          <p className="text-xs text-gray-400">ID: {gift.external_id}</p>
                        </div>
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <span className="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                        {typeLabels[gift.type] || gift.type}
                      </span>
                    </td>
                    <td className="px-4 py-4 text-right">
                      <span className="font-mono font-medium text-purple-600">{formatNumber(gift.points_cost)}</span>
                    </td>
                    <td className="px-4 py-4 text-right">
                      <div className="space-y-1 text-sm">
                        <span className={gift.stock === -1 ? 'text-gray-500' : gift.stock <= 5 ? 'text-amber-600' : 'text-gray-900'}>
                          {gift.stock === -1 ? '∞ Không giới hạn' : `Còn ${gift.stock}`}
                        </span>
                        <span className="text-gray-500">Max/KH: {gift.max_per_customer}</span>
                        {gift.remaining_quota !== undefined && (
                          <span className={gift.remaining_quota <= 0 ? 'text-red-600' : 'text-gray-500'}>
                            Còn: {gift.remaining_quota}
                          </span>
                        )}
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <div className="flex items-center gap-2">
                        <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${
                          gift.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                        }`}>
                          {gift.is_active ? <CheckCircle className="w-3 h-3" /> : <XCircle className="w-3 h-3" />}
                          {gift.is_active ? 'Hoạt động' : 'Tạm dừng'}
                        </span>
                        {gift.available_from && gift.available_from > Date.now() / 1000 && (
                          <span className="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">
                            Chưa mở
                          </span>
                        )}
                        {gift.available_until && gift.available_until < Date.now() / 1000 && (
                          <span className="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">
                            Hết hạn
                          </span>
                        )}
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => handleEdit(gift)} className="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg" title="Sửa">
                          <Edit className="w-4 h-4" />
                        </button>
                        <button onClick={() => handleToggleStatus(gift)} className={`p-2 rounded-lg ${gift.is_active ? 'text-amber-500 hover:bg-amber-50' : 'text-green-500 hover:bg-green-50'}`} title={gift.is_active ? 'Tạm dừng' : 'Kích hoạt'}>
                          {gift.is_active ? <RotateCcw className="w-4 h-4" /> : <Check className="w-4 h-4" />}
                        </button>
                        <button onClick={() => handleDelete(gift)} className="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Xóa">
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <Modal isOpen={showModal} onClose={() => setShowModal(false)} title={editing ? 'Sửa quà tặng' : 'Thêm quà tặng mới'} size="lg">
        <GiftForm
          gift={selectedGift}
          onSubmit={editing ? updateMutation.mutate : createMutation.mutate}
          onCancel={() => setShowModal(false)}
          loading={createMutation.isPending || updateMutation.isPending}
          giftTypes={giftTypes}
        />
      </Modal>
    </div>
  );
}

function GiftForm({ gift, onSubmit, onCancel, loading, giftTypes }: any) {
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    image: '',
    points_cost: 0,
    stock: -1,
    max_per_customer: 1,
    type: 'physical',
    is_active: true,
    sort_order: 0,
    available_from: '',
    available_until: '',
  });

  useEffect(() => {
    if (gift) {
      setFormData({
        title: gift.title,
        description: gift.description || '',
        image: gift.image || '',
        points_cost: gift.points_cost,
        stock: gift.stock,
        max_per_customer: gift.max_per_customer,
        type: gift.type,
        is_active: gift.is_active,
        sort_order: gift.sort_order,
        available_from: gift.available_from ? new Date(gift.available_from * 1000).toISOString().slice(0, 16) : '',
        available_until: gift.available_until ? new Date(gift.available_until * 1000).toISOString().slice(0, 16) : '',
      });
    } else {
      setFormData({
        title: '', description: '', image: '', points_cost: 0, stock: -1,
        max_per_customer: 1, type: 'physical', is_active: true, sort_order: 0,
        available_from: '', available_until: '',
      });
    }
  }, [gift]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = {
      ...formData,
      available_from: formData.available_from ? new Date(formData.available_from).getTime() / 1000 : null,
      available_until: formData.available_until ? new Date(formData.available_until).getTime() / 1000 : null,
    };
    if (gift) payload.external_id = gift.external_id;
    onSubmit(payload);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4 max-h-[70vh] overflow-y-auto pr-2">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div className="md:col-span-2">
          <label className="block text-sm font-medium text-gray-700 mb-1">Tên quà tặng *</label>
          <input type="text" value={formData.title} onChange={e => setFormData({ ...formData, title: e.target.value })} required className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div className="md:col-span-2">
          <label className="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
          <textarea value={formData.description} onChange={e => setFormData({ ...formData, description: e.target.value })} rows={3} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Hình ảnh (URL)</label>
          <input type="text" value={formData.image} onChange={e => setFormData({ ...formData, image: e.target.value })} placeholder="https://..." className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Loại quà *</label>
          <select value={formData.type} onChange={e => setFormData({ ...formData, type: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
            {giftTypes.map((t: any) => <option key={t.value} value={t.value}>{t.label}</option>)}
          </select>
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Giá (điểm) *</label>
          <input type="number" min="0" value={formData.points_cost} onChange={e => setFormData({ ...formData, points_cost: parseInt(e.target.value) || 0 })} required className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Tồn kho (-1 = không giới hạn)</label>
          <input type="number" value={formData.stock} onChange={e => setFormData({ ...formData, stock: parseInt(e.target.value) || -1 })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Giới hạn/khách hàng</label>
          <input type="number" min="1" value={formData.max_per_customer} onChange={e => setFormData({ ...formData, max_per_customer: parseInt(e.target.value) || 1 })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Thứ tự hiển thị</label>
          <input type="number" value={formData.sort_order} onChange={e => setFormData({ ...formData, sort_order: parseInt(e.target.value) || 0 })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Có sẵn từ</label>
          <input type="datetime-local" value={formData.available_from} onChange={e => setFormData({ ...formData, available_from: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Hết hạn lúc</label>
          <input type="datetime-local" value={formData.available_until} onChange={e => setFormData({ ...formData, available_until: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" />
        </div>
        <div className="md:col-span-2 flex items-center">
          <input type="checkbox" id="is_active" checked={formData.is_active} onChange={e => setFormData({ ...formData, is_active: e.target.checked })} className="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500" />
          <label htmlFor="is_active" className="ml-2 text-sm text-gray-700">Đang hoạt động</label>
        </div>
      </div>

      <div className="flex justify-end gap-3 pt-4 border-t mt-4">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Hủy</button>
        <button type="submit" className="btn-primary" disabled={loading}>
          {loading ? <Loader2 className="w-4 h-4 animate-spin" /> : {gift ? 'Cập nhật' : 'Tạo quà tặng'}}
        </button>
      </div>
    </form>
  );
}