import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  Settings, Plus, Search, Filter, Edit, Trash2, Loader2, AlertCircle,
  Tag, Package, Zap, BarChart2, Download, Upload
} from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { Modal } from '../components/Modal';
import { ToastContainer, useToast } from '../components/Toast';

interface ProductCredit {
  product_external_id: string;
  bookpress_subsite_id: string;
  ceiling_price: number;
  points_rate: string;
  fixed_points: number;
  calculation_mode: string;
  is_active: boolean;
  product_name?: string;
  product_sku?: string;
  subsite_title?: string;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyProductCredits({ apiBase }: Props) {
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterSubsite, setFilterSubsite] = useState<string>('all');
  const [filterMode, setFilterMode] = useState<string>('all');
  const [filterStatus, setFilterStatus] = useState<'all' | 'active' | 'inactive'>('all');
  const [selectedCredit, setSelectedCredit] = useState<ProductCredit | null>(null);
  const [showModal, setShowModal] = useState(false);
  const [editing, setEditing] = useState(false);
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-product-credits', royaltyId, search, filterSubsite, filterMode, filterStatus],
    queryFn: () => {
      const filters: any = { keyword: search };
      if (filterSubsite !== 'all') filters.bookpress_subsite_id = filterSubsite;
      if (filterMode !== 'all') filters.calculation_mode = filterMode;
      if (filterStatus !== 'all') filters.is_active = filterStatus === 'active';
      return apiRequest(`${apiBase}/product-credits?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify(filters))}`);
    },
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const subsitesQuery = useQuery({
    queryKey: ['owlroyalty-subsites-for-credits', royaltyId],
    queryFn: () => apiRequest(`${apiBase}/linked-sites?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify({ status: 'active' }))}`),
    enabled: !!royaltyId,
  });

  const createMutation = useMutation({
    mutationFn: (credit: Partial<ProductCredit>) => apiRequest(`${apiBase}/product-credits`, {
      method: 'POST',
      body: JSON.stringify({ ...credit, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã thêm cấu hình' }); setShowModal(false); queryClient.invalidateQueries({ queryKey: ['owlroyalty-product-credits'] }); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const updateMutation = useMutation({
    mutationFn: (credit: Partial<ProductCredit> & { product_external_id: string }) => apiRequest(`${apiBase}/product-credits/${credit.product_external_id}`, {
      method: 'PUT',
      body: JSON.stringify({ ...credit, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã cập nhật' }); setShowModal(false); queryClient.invalidateQueries({ queryKey: ['owlroyalty-product-credits'] }); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const deleteMutation = useMutation({
    mutationFn: (productExternalId: string) => apiRequest(`${apiBase}/product-credits/${productExternalId}?royalty_external_id=${royaltyId}`, { method: 'DELETE' }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã xóa' }); queryClient.invalidateQueries({ queryKey: ['owlroyalty-product-credits'] }); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const toggleMutation = useMutation({
    mutationFn: ({ productExternalId, isActive }: { productExternalId: string; isActive: boolean }) => apiRequest(`${apiBase}/product-credits/${productExternalId}`, {
      method: 'PATCH',
      body: JSON.stringify({ is_active: isActive, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['owlroyalty-product-credits'] }),
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const bulkMutation = useMutation({
    mutationFn: (items: Partial<ProductCredit>[]) => apiRequest(`${apiBase}/product-credits/bulk`, {
      method: 'PUT',
      body: JSON.stringify({ items, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => { toast({ type: 'success', message: 'Đã cập nhật hàng loạt' }); queryClient.invalidateQueries({ queryKey: ['owlroyalty-product-credits'] }); },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const modes = [
    { value: 'rate', label: 'Theo tỷ lệ (%)', icon: Zap },
    { value: 'fixed', label: 'Điểm cố định', icon: Tag },
    { value: 'hybrid', label: 'Kết hợp', icon: Package },
  ];

  const handleOpenCreate = () => { setEditing(false); setSelectedCredit(null); setShowModal(true); };
  const handleEdit = (credit: ProductCredit) => { setEditing(true); setSelectedCredit(credit); setShowModal(true); };
  const handleDelete = (credit: ProductCredit) => { if (!window.confirm(`Xóa cấu hình cho sản phẩm ${credit.product_external_id}?`)) return; deleteMutation.mutate(credit.product_external_id); };
  const handleToggle = (credit: ProductCredit) => toggleMutation.mutate({ productExternalId: credit.product_external_id, isActive: !credit.is_active });

  const subsites = subsitesQuery.data?.items || [];

  if (!royaltyId) {
    return (
      <div className="p-6 text-center">
        <Settings className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3>
        <p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard</p>
      </div>
    );
  }

  return (
    <div className="p-6 space-y-6">
      <ToastContainer />
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Cấu Hình Tích Điểm Sản Phẩm</h1>
          <p className="text-gray-500 mt-1">Định nghĩa cách tính điểm cho từng sản phẩm trên các BookPress liên kết (dùng giá trần để đảm bảo công bằng)</p>
        </div>
        <div className="flex gap-2">
          <button onClick={handleOpenCreate} className="btn-primary flex items-center gap-2"><Plus className="w-4 h-4" />Thêm cấu hình</button>
          <button onClick={() => bulkMutation.mutate(data?.items || [])} className="btn-secondary" disabled={!data?.items?.length}>Cập nhật hàng loạt</button>
        </div>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4 flex-wrap">
          <div className="relative flex-1 min-w-[200px]"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" /><input type="text" placeholder="Tìm sản phẩm (tên, SKU, ID)..." value={search} onChange={e => setSearch(e.target.value)} className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500" /></div>
          <select value={filterSubsite} onChange={e => setFilterSubsite(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg"><option value="all">Tất cả BookPress</option>{subsites.map((s: any) => <option key={s.bookpress_subsite_id} value={s.bookpress_subsite_id}>{s.subsite?.title || s.bookpress_subsite_id}</option>)}</select>
          <select value={filterMode} onChange={e => setFilterMode(e.target.value)} className="px-4 py-2 border border-gray-300 rounded-lg"><option value="all">Tất cả chế độ</option>{modes.map(m => <option key={m.value} value={m.value}>{m.label}</option>)}</select>
          <select value={filterStatus} onChange={e => setFilterStatus(e.target.value as any)} className="px-4 py-2 border border-gray-300 rounded-lg"><option value="all">Tất cả</option><option value="active">Hoạt động</option><option value="inactive">Tạm dừng</option></select>
        </div>

        {isLoading ? <div className="p-8 text-center"><Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" /><p className="mt-2 text-gray-500">Đang tải...</p></div> : error ? <div className="p-8 text-center text-red-500"><AlertCircle className="w-8 h-8 mx-auto mb-2" /><p>Lỗi tải dữ liệu</p><button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button></div> : data?.items.length === 0 ? <div className="p-12 text-center"><Settings className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có cấu hình</h3><p className="text-gray-500 mb-4">Thêm cấu hình tích điểm cho sản phẩm đầu tiên</p><button onClick={handleOpenCreate} className="btn-primary"><Plus className="w-4 h-4 mr-2" />Thêm cấu hình</button></div> : (
          <div className="overflow-x-auto">
            <table className="w-full"><thead className="bg-gray-50"><tr>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sản phẩm</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">BookPress</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Chế độ</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Giá trần</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Tỷ lệ / Cố định</th>
              <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
              <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Thao tác</th>
            </tr></thead>
            <tbody className="divide-y divide-gray-200">
              {data?.items.map((credit: ProductCredit) => {
                const mode = modes.find(m => m.value === credit.calculation_mode);
                return (
                  <tr key={credit.product_external_id} className="hover:bg-gray-50">
                    <td className="px-4 py-4"><p className="font-medium text-gray-900">{credit.product_name || credit.product_external_id}</p><p className="text-sm text-gray-500">SKU: {credit.product_sku || '-'}</p></td>
                    <td className="px-4 py-4"><p className="text-gray-900">{credit.subsite_title || credit.bookpress_subsite_id}</p></td>
                    <td className="px-4 py-4"><span className="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">{mode?.label || credit.calculation_mode}</span></td>
                    <td className="px-4 py-4 text-right font-mono text-gray-900">{formatNumber(credit.ceiling_price)}</td>
                    <td className="px-4 py-4 text-right font-mono text-gray-900">{credit.calculation_mode === 'fixed' ? formatNumber(credit.fixed_points) + ' điểm' : (parseFloat(credit.points_rate) * 100).toFixed(2) + '%'}</td>
                    <td className="px-4 py-4"><span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${credit.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}`}>{credit.is_active ? 'Hoạt động' : 'Tạm dừng'}</span></td>
                    <td className="px-4 py-4">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => handleEdit(credit)} className="p-2 text-gray-500 hover:bg-gray-100 rounded-lg"><Edit className="w-4 h-4" /></button>
                        <button onClick={() => handleToggle(credit)} className={credit.is_active ? 'p-2 rounded-lg text-amber-500 hover:bg-amber-50' : 'p-2 rounded-lg text-green-500 hover:bg-green-50'}>
                            {credit.is_active ? <RotateCcw className="w-4 h-4" /> : <Check className="w-4 h-4" />}
                          </button>
                        <button onClick={() => handleDelete(credit)} className="p-2 text-red-500 hover:bg-red-50 rounded-lg"><Trash2 className="w-4 h-4" /></button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody></table>
          </div>
        )}
      </div>

      <Modal isOpen={showModal} onClose={() => setShowModal(false)} title={editing ? 'Sửa cấu hình' : 'Thêm cấu hình tích điểm'} size="lg">
        <ProductCreditForm credit={selectedCredit} onSubmit={editing ? updateMutation.mutate : createMutation.mutate} onCancel={() => setShowModal(false)} loading={createMutation.isPending || updateMutation.isPending} modes={modes} subsites={subsites} />
      </Modal>
    </div>
  );
}

function ProductCreditForm({ credit, onSubmit, onCancel, loading, modes, subsites }: any) {
  const [formData, setFormData] = useState({
    product_external_id: '', bookpress_subsite_id: '', ceiling_price: 0,
    points_rate: '0.01', fixed_points: 0, calculation_mode: 'rate', is_active: true,
  });

  useEffect(() => {
    if (credit) {
      setFormData({
        product_external_id: credit.product_external_id,
        bookpress_subsite_id: credit.bookpress_subsite_id,
        ceiling_price: credit.ceiling_price,
        points_rate: credit.points_rate,
        fixed_points: credit.fixed_points,
        calculation_mode: credit.calculation_mode,
        is_active: credit.is_active,
      });
    }
  }, [credit]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = { ...formData };
    if (credit) payload.product_external_id = credit.product_external_id;
    onSubmit(payload);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div className="md:col-span-2">
          <label className="block text-sm font-medium text-gray-700 mb-1">Product External ID *</label>
          <input type="text" value={formData.product_external_id} onChange={e => setFormData({ ...formData, product_external_id: e.target.value })} placeholder="SKU hoặc ID sản phẩm" className="w-full px-4 py-2 border border-gray-300 rounded-lg" required disabled={editing} />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">BookPress *</label>
          <select value={formData.bookpress_subsite_id} onChange={e => setFormData({ ...formData, bookpress_subsite_id: e.target.value })} required className="w-full px-4 py-2 border border-gray-300 rounded-lg">
            <option value="">-- Chọn BookPress --</option>
            {subsites.map((s: any) => <option key={s.bookpress_subsite_id} value={s.bookpress_subsite_id}>{s.subsite?.title || s.bookpress_subsite_id}</option>)}
          </select>
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Chế độ tính *</label>
          <select value={formData.calculation_mode} onChange={e => setFormData({ ...formData, calculation_mode: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg">
            {modes.map((m: any) => <option key={m.value} value={m.value}>{m.label}</option>)}
          </select>
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Giá trần (VNĐ) *</label>
          <input type="number" min="0" value={formData.ceiling_price} onChange={e => setFormData({ ...formData, ceiling_price: parseInt(e.target.value) || 0 })} className="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Giá gốc của chủ shop" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Tỷ lệ điểm (%)</label>
          <input type="number" step="0.0001" min="0" value={formData.points_rate} onChange={e => setFormData({ ...formData, points_rate: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="0.01 = 1%" />
        </div>
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Điểm cố định/đơn vị</label>
          <input type="number" min="0" value={formData.fixed_points} onChange={e => setFormData({ ...formData, fixed_points: parseInt(e.target.value) || 0 })} className="w-full px-4 py-2 border border-gray-300 rounded-lg" />
        </div>
        <div className="md:col-span-2 flex items-center">
          <input type="checkbox" id="is_active" checked={formData.is_active} onChange={e => setFormData({ ...formData, is_active: e.target.checked })} className="w-4 h-4 text-purple-600" />
          <label htmlFor="is_active" className="ml-2 text-sm text-gray-700">Hoạt động</label>
        </div>
      </div>
      <div className="flex justify-end gap-3 pt-4 border-t">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Hủy</button>
        <button type="submit" className="btn-primary" disabled={loading}>{loading ? <Loader2 className="w-4 h-4 animate-spin" /> : (credit ? 'Cập nhật' : 'Tạo cấu hình')}</button>
      </div>
    </form>
  );
}