import React, { useState, useEffect, useRef } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Gift, Link as LinkIcon, Plus, Search, Loader2, AlertCircle, CheckCircle, XCircle, Clock, Eye, Trash2, TrendingUp, TrendingDown } from 'lucide-react';
import Chart from '@toast-ui/chart';
import '@toast-ui/chart/dist/toastui-chart.css';
import { formatNumber } from '../utils/formatters';
import { apiRequest, defaultApiBase } from '../utils/api';
import { StatsGrid } from '../components/StatsGrid';
import { Modal } from '../components/Modal';
import { useToast } from '../components/Toast';

interface Royalty {
  external_id: string;
  title: string;
  slug: string;
  description: string;
  currency_label: string;
  currency_symbol: string;
  points_per_currency: number;
  min_redemption_points: number;
  is_active: boolean;
  created_at: number;
  updated_at: number;
  linked_sites_count?: number;
  customers_count?: number;
  points_issued?: number;
  points_redeemed?: number;
  pending_redemptions?: number;
}

interface DashboardStats {
  total_royalties: number;
  active_royalties: number;
  total_linked_sites: number;
  total_customers: number;
  total_points_issued: number;
  total_points_redeemed: number;
  pending_redemptions: number;
}

interface DashboardResponse {
  royalties: Royalty[];
  summary: DashboardStats;
}

interface Props {
  apiBase?: string;
}

export function OwlRoyaltyDashboard({ apiBase = defaultApiBase() }: Props) {
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterStatus, setFilterStatus] = useState<'all' | 'active' | 'inactive'>('all');
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [creating, setCreating] = useState(false);
  const chartRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const el = chartRef.current;
    if (!el) return;
    try {
      const instance = new (Chart as any).Chart(el, {
        theme: { fontFamily: 'Inter, system-ui, sans-serif' },
        chart: { width: 'container', height: 260, title: 'Hoạt động Royalty theo tháng' },
        series: [{ data: [12, 19, 15, 25, 22, 30, 28] }],
        categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
        xAxis: { title: 'Tháng' },
        yAxis: { title: 'Số lượng' },
        plot: { pointLabel: true },
      } as any);
      return () => { try { instance.clear(); } catch {} };
    } catch (e) {
      console.warn('[Toast UI] chart init failed:', e);
    }
  }, []);

  const { data: dashboard, isLoading, error, refetch } = useQuery<DashboardResponse>({
    queryKey: ['owlroyalty-dashboard'],
    queryFn: () => apiRequest(`${apiBase}/dashboard`),
    staleTime: 30000,
  });

  const handleCreateRoyalty = async (data: { title: string; slug: string; description: string; subsite_id?: string }) => {
    setCreating(true);
    try {
      await apiRequest(`${apiBase}/royalties`, {
        method: 'POST',
        body: JSON.stringify(data),
      });
      toast({ type: 'success', message: 'Đã tạo hệ thống tích điểm' });
      setShowCreateModal(false);
      refetch();
    } catch (err: any) {
      toast({ type: 'error', message: err.message || 'Không thể tạo royalty' });
    } finally {
      setCreating(false);
    }
  };

  const handleToggleStatus = async (royalty: Royalty) => {
    try {
      await apiRequest(`${apiBase}/royalties/${royalty.external_id}`, {
        method: 'PATCH',
        body: JSON.stringify({ is_active: !royalty.is_active }),
      });
      toast({ type: 'success', message: royalty.is_active ? 'Đã tạm dừng' : 'Đã kích hoạt' });
      refetch();
    } catch (err: any) {
      toast({ type: 'error', message: err.message || 'Không thể thay đổi trạng thái' });
    }
  };

  const handleDelete = async (royalty: Royalty) => {
    if (!window.confirm(`Xóa "${royalty.title}"? Hành động này không thể hoàn tác.`)) return;
    try {
      await apiRequest(`${apiBase}/royalties/${royalty.external_id}`, { method: 'DELETE' });
      toast({ type: 'success', message: 'Đã xóa' });
      refetch();
    } catch (err: any) {
      toast({ type: 'error', message: err.message || 'Không thể xóa' });
    }
  };

  const filteredRoyalties = dashboard?.royalties.filter((r: Royalty) => {
    const matchesSearch = r.title.toLowerCase().includes(search.toLowerCase()) ||
      r.slug.toLowerCase().includes(search.toLowerCase());
    const matchesStatus = filterStatus === 'all' ||
      (filterStatus === 'active' && r.is_active) ||
      (filterStatus === 'inactive' && !r.is_active);
    return matchesSearch && matchesStatus;
  }) || [];

  const stats = dashboard?.summary || {
    total_royalties: 0,
    active_royalties: 0,
    total_linked_sites: 0,
    total_customers: 0,
    total_points_issued: 0,
    total_points_redeemed: 0,
    pending_redemptions: 0,
  };

  const statCards = [
    { label: 'Tổng Royalty', value: stats.total_royalties, icon: <Gift className="w-6 h-6" />, color: 'purple' as const },
    { label: 'Đang hoạt động', value: stats.active_royalties, icon: <CheckCircle className="w-6 h-6" />, color: 'green' as const },
    { label: 'BookPress liên kết', value: stats.total_linked_sites, icon: <LinkIcon className="w-6 h-6" />, color: 'blue' as const },
    { label: 'Khách hàng', value: stats.total_customers, icon: <Gift className="w-6 h-6" />, color: 'amber' as const },
    { label: 'Điểm đã phát', value: formatNumber(stats.total_points_issued), icon: <TrendingUp className="w-6 h-6" />, color: 'green' as const },
    { label: 'Điểm đã đổi', value: formatNumber(stats.total_points_redeemed), icon: <TrendingDown className="w-6 h-6" />, color: 'amber' as const },
    { label: 'Chờ xử lý', value: stats.pending_redemptions, icon: <Clock className="w-6 h-6" />, color: stats.pending_redemptions > 0 ? 'red' as const : 'gray' as const },
  ];

  return (
    <div className="owlroyalty-dashboard p-6 space-y-6">

      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Hệ Thống Tích Điểm & Đổi Quà</h1>
          <p className="text-gray-500 mt-1">Quản lý các hệ thống Royalty cho nhóm BookPress</p>
        </div>
        <button
          onClick={() => setShowCreateModal(true)}
          className="btn-primary flex items-center gap-2 px-4 py-2"
        >
          <Plus className="w-4 h-4" />
          Tạo Royalty mới
        </button>
      </div>

      <StatsGrid stats={statCards} columns={4} />

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200">
          <h3 className="text-sm font-semibold text-gray-900 uppercase tracking-wider">Hoạt động theo tháng</h3>
          <p className="text-xs text-gray-500 mt-1">Dữ liệu mẫu (samples)</p>
        </div>
        <div className="p-4">
          <div ref={chartRef} className="w-full h-[260px]" />
        </div>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4">
          <div className="relative flex-1 max-w-md">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" />
            <input
              type="text"
              placeholder="Tìm kiếm theo tên, slug..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
            />
          </div>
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
            <p>Không thể tải dữ liệu: {error.message}</p>
            <button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button>
          </div>
        ) : filteredRoyalties.length === 0 ? (
          <div className="p-12 text-center">
            <Gift className="w-16 h-16 text-gray-300 mx-auto mb-4" />
            <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có Royalty nào</h3>
            <p className="text-gray-500 mb-4">Tạo hệ thống tích điểm đầu tiên để bắt đầu</p>
            <button onClick={() => setShowCreateModal(true)} className="btn-primary">
              <Plus className="w-4 h-4 mr-2" />
              Tạo Royalty mới
            </button>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Royalty</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cấu hình</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Thống kê</th>
                  <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
                  <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-200">
                {filteredRoyalties.map((royalty: Royalty) => (
                  <tr key={royalty.external_id} className="hover:bg-gray-50">
                    <td className="px-4 py-4">
                      <div>
                        <p className="font-medium text-gray-900">{royalty.title}</p>
                        <p className="text-sm text-gray-500">{royalty.slug}</p>
                        {royalty.description && (
                          <p className="text-sm text-gray-400 line-clamp-1 mt-1">{royalty.description}</p>
                        )}
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <div className="space-y-1 text-sm">
                        <span className="inline-flex items-center gap-1 px-2 py-1 bg-purple-50 text-purple-700 rounded-full">
                          {royalty.currency_symbol} {royalty.currency_label}
                        </span>
                        <p className="text-gray-500">{royalty.points_per_currency.toLocaleString()} {royalty.currency_label}/đơn vị tiền</p>
                        <p className="text-gray-500">Tối thiểu đổi: {royalty.min_redemption_points.toLocaleString()} {royalty.currency_label}</p>
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <div className="grid grid-cols-3 gap-2 text-sm">
                        <div className="text-center p-2 bg-gray-50 rounded-lg">
                          <p className="font-medium text-gray-900">{royalty.linked_sites_count || 0}</p>
                          <p className="text-gray-500">Sites</p>
                        </div>
                        <div className="text-center p-2 bg-gray-50 rounded-lg">
                          <p className="font-medium text-gray-900">{royalty.customers_count || 0}</p>
                          <p className="text-gray-500">KH</p>
                        </div>
                        <div className="text-center p-2 bg-gray-50 rounded-lg">
                          <p className="font-medium text-gray-900">{formatNumber(royalty.points_issued || 0)}</p>
                          <p className="text-gray-500">Điểm</p>
                        </div>
                      </div>
                    </td>
                    <td className="px-4 py-4">
                      <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${
                        royalty.is_active
                          ? 'bg-green-100 text-green-800'
                          : 'bg-gray-100 text-gray-800'
                      }`}>
                        {royalty.is_active ? (
                          <>
                            <CheckCircle className="w-3 h-3" /> Hoạt động
                          </>
                        ) : (
                          <>
                            <XCircle className="w-3 h-3" /> Tạm dừng
                          </>
                        )}
                      </span>
                      {royalty.pending_redemptions && royalty.pending_redemptions > 0 && (
                        <span className="ml-2 inline-flex items-center gap-1 px-2 py-1 bg-amber-100 text-amber-800 rounded-full text-xs">
                          <Clock className="w-3 h-3" /> {royalty.pending_redemptions} chờ
                        </span>
                      )}
                    </td>
                    <td className="px-4 py-4">
                      <div className="flex items-center justify-end gap-2">
                        <a
                          href={`/owlroyalty/${royalty.slug}/manage/dashboard`}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="inline-flex items-center p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition"
                          title="Xem chi tiết"
                        >
                          <Eye className="w-4 h-4" />
                        </a>
                        <button
                          onClick={() => handleToggleStatus(royalty)}
                          className={`p-2 rounded-lg transition ${
                            royalty.is_active
                              ? 'text-amber-500 hover:bg-amber-50'
                              : 'text-green-500 hover:bg-green-50'
                          }`}
                          title={royalty.is_active ? 'Tạm dừng' : 'Kích hoạt'}
                        >
                          {royalty.is_active ? <Clock className="w-4 h-4" /> : <CheckCircle className="w-4 h-4" />}
                        </button>
                        <button
                          onClick={() => handleDelete(royalty)}
                          className="p-2 text-red-500 hover:bg-red-50 rounded-lg transition"
                          title="Xóa"
                        >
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

      <Modal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        title="Tạo Royalty mới"
        size="md"
      >
        <CreateRoyaltyForm onSubmit={handleCreateRoyalty} onCancel={() => setShowCreateModal(false)} loading={creating} />
      </Modal>
    </div>
  );
}

function CreateRoyaltyForm({ onSubmit, onCancel, loading }: { onSubmit: (data: any) => void; onCancel: () => void; loading: boolean }) {
  const [formData, setFormData] = useState({ title: '', slug: '', description: '', subsite_id: '' });
  const [subsites, setSubsites] = useState<any[]>([]);

  useEffect(() => {
    apiRequest('/api/bookpress/api?owner_id=current').then((data: any) => {
      if (data?.items) {
        const allSubsites = data.items.flatMap((store: any) => store.subsites || []);
        setSubsites(allSubsites.filter((s: any) => s.is_active));
      }
    }).catch(() => {});
  }, []);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit(formData);
  };

  const generateSlug = (title: string) => {
    return title.toLowerCase()
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '');
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Tên hệ thống *</label>
        <input
          type="text"
          value={formData.title}
          onChange={(e) => {
            setFormData({ ...formData, title: e.target.value });
            if (!formData.slug) {
              setFormData({ ...formData, slug: generateSlug(e.target.value) });
            }
          }}
          placeholder="Ví dụ: Royalty Cheephub & Đối Tác"
          className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
          required
        />
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Slug *</label>
        <input
          type="text"
          value={formData.slug}
          onChange={(e) => setFormData({ ...formData, slug: e.target.value.toLowerCase() })}
          placeholder="royalty-cheephub-doi-tac"
          className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
          required
        />
        <p className="text-xs text-gray-500 mt-1">{`Dùng cho URL: /owlroyalty/{slug}`}</p>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
        <textarea
          value={formData.description}
          onChange={(e) => setFormData({ ...formData, description: e.target.value })}
          rows={3}
          placeholder="Mô tả ngắn về hệ thống tích điểm này..."
          className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
        />
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">BookPress chủ sở hữu (tự động liên kết) *</label>
        <select
          value={formData.subsite_id}
          onChange={(e) => setFormData({ ...formData, subsite_id: e.target.value })}
          className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
          required
        >
          <option value="">-- Chọn BookPress --</option>
          {subsites.map((s) => (
            <option key={s.subsite_id} value={s.subsite_id}>
              {s.title} ({s.subsite_id})
            </option>
          ))}
        </select>
        <p className="text-xs text-gray-500 mt-1">Hệ thống này sẽ tự động liên kết với BookPress được chọn</p>
      </div>

      <div className="flex justify-end gap-3 pt-4 border-t">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Hủy</button>
        <button type="submit" className="btn-primary" disabled={loading}>
          {loading ? <Loader2 className="w-4 h-4 animate-spin" /> : <>Tạo Royalty</>}
        </button>
      </div>
    </form>
  );
}