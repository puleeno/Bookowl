import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  Link as LinkIcon, Plus, Search, Filter, Edit, Trash2, Eye, CheckCircle, XCircle,
  Loader2, UserCheck, UserX, AlertCircle, Send, Clock, RefreshCw
} from 'lucide-react';
import { formatDate, formatRelativeTime } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { Modal } from '../components/Modal';
import { ToastContainer, useToast } from '../components/Toast';

interface LinkedSite {
  id: number;
  royalty_external_id: string;
  bookpress_subsite_id: string;
  bookpress_store_id: string;
  role: string;
  status: string;
  invited_by: string | null;
  invited_at: number | null;
  accepted_at: number | null;
  subsite?: any;
  store?: any;
}

interface Props {
  apiBase: string;
}

export function OwlRoyaltyLinkedSites({ apiBase }: Props) {
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [search, setSearch] = useState('');
  const [filterStatus, setFilterStatus] = useState<'all' | 'pending' | 'active' | 'rejected'>('all');
  const [selectedSite, setSelectedSite] = useState<LinkedSite | null>(null);
  const [showModal, setShowModal] = useState(false);
  const [royaltyId, setRoyaltyId] = useState<string>('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('royalty');
    if (id) setRoyaltyId(id);
  }, []);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['owlroyalty-linked-sites', royaltyId, search, filterStatus],
    queryFn: () => apiRequest(`${apiBase}/linked-sites?royalty_external_id=${royaltyId}&filters=${encodeURIComponent(JSON.stringify({ keyword: search, status: filterStatus !== 'all' ? filterStatus : undefined }))}`),
    enabled: !!royaltyId,
    staleTime: 30000,
  });

  const inviteMutation = useMutation({
    mutationFn: (site: { bookpress_subsite_id: string; bookpress_store_id: string; role: string }) => apiRequest(`${apiBase}/linked-sites`, {
      method: 'POST',
      body: JSON.stringify({ ...site, royalty_external_id: royaltyId }),
    }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã gửi lời mời' });
      setShowModal(false);
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const acceptMutation = useMutation({
    mutationFn: (id: number) => apiRequest(`${apiBase}/linked-sites/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ status: 'active' }),
    }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã chấp nhận liên kết' });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const rejectMutation = useMutation({
    mutationFn: (id: number) => apiRequest(`${apiBase}/linked-sites/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ status: 'rejected' }),
    }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã từ chối' });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => apiRequest(`${apiBase}/linked-sites/${id}`, { method: 'DELETE' }),
    onSuccess: () => {
      toast({ type: 'success', message: 'Đã xóa liên kết' });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message }),
  });

  const handleInvite = () => {
    setSelectedSite(null);
    setShowModal(true);
  };

  const handleAccept = (site: LinkedSite) => acceptMutation.mutate(site.id);
  const handleReject = (site: LinkedSite) => rejectMutation.mutate(site.id);
  const handleDelete = (site: LinkedSite) => {
    if (!window.confirm(`Xóa liên kết với "${site.subsite?.title || site.bookpress_subsite_id}"?`)) return;
    deleteMutation.mutate(site.id);
  };

  const statusLabels: Record<string, { label: string; color: string; icon: any }> = {
    pending: { label: 'Chờ duyệt', color: 'bg-amber-100 text-amber-800', icon: Clock },
    active: { label: 'Đang liên kết', color: 'bg-green-100 text-green-800', icon: UserCheck },
    rejected: { label: 'Đã từ chối', color: 'bg-red-100 text-red-800', icon: UserX },
  };

  const roleLabels: Record<string, string> = {
    owner: 'Chủ sở hữu',
    partner: 'Đối tác',
    affiliate: 'Affiliate',
  };

  if (!royaltyId) {
    return (
      <div className="owlroyalty-linked-sites p-6 text-center">
        <LinkIcon className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3>
        <p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard để quản lý BookPress liên kết</p>
      </div>
    );
  }

  return (
    <div className="owlroyalty-linked-sites p-6 space-y-6">
      <ToastContainer />

      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">BookPress Liên Kết</h1>
          <p className="text-gray-500 mt-1">Quản lý các BookPress tham gia hệ thống tích điểm chung</p>
        </div>
        <button onClick={handleInvite} className="btn-primary flex items-center gap-2 px-4 py-2">
          <Plus className="w-4 h-4" />
          Mời BookPress tham gia
        </button>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-4">
          <div className="relative flex-1 max-w-md">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4" />
            <input type="text" placeholder="Tìm kiếm BookPress..." value={search} onChange={e => setSearch(e.target.value)} className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" />
          </div>
          <select value={filterStatus} onChange={e => setFilterStatus(e.target.value as any)} className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            <option value="all">Tất cả trạng thái</option>
            <option value="pending">Chờ duyệt</option>
            <option value="active">Đang liên kết</option>
            <option value="rejected">Đã từ chối</option>
          </select>
        </div>

        {isLoading ? (
          <div className="p-8 text-center"><Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" /><p className="mt-2 text-gray-500">Đang tải...</p></div>
        ) : error ? (
          <div className="p-8 text-center text-red-500"><AlertCircle className="w-8 h-8 mx-auto mb-2" /><p>Không thể tải dữ liệu</p><button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button></div>
        ) : data?.items.length === 0 ? (
          <div className="p-12 text-center"><LinkIcon className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có BookPress nào</h3><p className="text-gray-500 mb-4">Mời BookPress tham gia để mở rộng hệ thống tích điểm</p><button onClick={handleInvite} className="btn-primary"><Plus className="w-4 h-4 mr-2" />Mời BookPress</button></div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50"><tr>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">BookPress</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cửa hàng</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vai trò</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ngày mời / Chấp nhận</th>
                <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Thao tác</th>
              </tr></thead>
              <tbody className="divide-y divide-gray-200">
                {data?.items.map((site: LinkedSite) => {
                  const statusConfig = statusLabels[site.status] || { label: site.status, color: 'bg-gray-100 text-gray-800', icon: AlertCircle };
                  const StatusIcon = statusConfig.icon;
                  return (
                    <tr key={site.id} className="hover:bg-gray-50">
                      <td className="px-4 py-4">
                        <div>
                          <p className="font-medium text-gray-900">{site.subsite?.title || site.bookpress_subsite_id}</p>
                          <p className="text-sm text-gray-500">{site.subsite?.slug || site.bookpress_subsite_id}</p>
                          {site.subsite?.custom_domain && <p className="text-xs text-gray-400">{site.subsite.custom_domain}</p>}
                        </div>
                      </td>
                      <td className="px-4 py-4">
                        <p className="text-gray-900">{site.store?.store_name || site.bookpress_store_id}</p>
                        <p className="text-sm text-gray-500">{site.store?.slug || ''}</p>
                      </td>
                      <td className="px-4 py-4">
                        <span className="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                          {roleLabels[site.role] || site.role}
                        </span>
                      </td>
                      <td className="px-4 py-4">
                        <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${statusConfig.color}`}>
                          <StatusIcon className="w-3 h-3" /> {statusConfig.label}
                        </span>
                      </td>
                      <td className="px-4 py-4 text-sm text-gray-500">
                        <p>Mời: {site.invited_at ? formatDate(site.invited_at * 1000) : '-'}</p>
                        <p>Chấp nhận: {site.accepted_at ? formatDate(site.accepted_at * 1000) : '-'}</p>
                      </td>
                      <td className="px-4 py-4">
                        <div className="flex items-center justify-end gap-2">
                          {site.status === 'pending' && (
                            <>
                              <button onClick={() => handleAccept(site)} className="p-2 text-green-500 hover:bg-green-50 rounded-lg" title="Chấp nhận"><UserCheck className="w-4 h-4" /></button>
                              <button onClick={() => handleReject(site)} className="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Từ chối"><UserX className="w-4 h-4" /></button>
                            </>
                          )}
                          {site.status === 'active' && (
                            <button onClick={() => handleDelete(site)} className="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Ngừng liên kết"><LinkIcon className="w-4 h-4" /></button>
                          )}
                          {site.status === 'rejected' && (
                            <button onClick={() => handleDelete(site)} className="p-2 text-gray-500 hover:bg-gray-100 rounded-lg" title="Xóa"><Trash2 className="w-4 h-4" /></button>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <Modal isOpen={showModal} onClose={() => setShowModal(false)} title="Mời BookPress tham gia" size="md">
        <InviteSiteForm onSubmit={inviteMutation.mutate} onCancel={() => setShowModal(false)} loading={inviteMutation.isPending} />
      </Modal>
    </div>
  );
}

function InviteSiteForm({ onSubmit, onCancel, loading }: any) {
  const [formData, setFormData] = useState({ bookpress_subsite_id: '', bookpress_store_id: '', role: 'partner' });
  const [subsites, setSubsites] = useState<any[]>([]);

  useEffect(() => {
    apiRequest('/api/bookpress/api?owner_id=all').then((data: any) => {
      if (data?.items) {
        const all = data.items.flatMap((store: any) => (store.subsites || []).map((s: any) => ({ ...s, store_id: store.external_id, store_name: store.store_name })));
        setSubsites(all.filter((s: any) => s.is_active));
      }
    }).catch(() => {});
  }, []);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit(formData);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Chọn BookPress *</label>
        <select value={formData.bookpress_subsite_id} onChange={e => setFormData({ ...formData, bookpress_subsite_id: e.target.value, bookpress_store_id: subsites.find(s => s.subsite_id === e.target.value)?.store_id || '' })} required className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
          <option value="">-- Chọn BookPress --</option>
          {subsites.map(s => <option key={s.subsite_id} value={s.subsite_id}>{s.title} ({s.subsite_id}) - {s.store_name}</option>)}
        </select>
      </div>
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Vai trò</label>
        <select value={formData.role} onChange={e => setFormData({ ...formData, role: e.target.value })} className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
          <option value="partner">Đối tác</option>
          <option value="affiliate">Affiliate</option>
        </select>
      </div>
      <div className="flex justify-end gap-3 pt-4 border-t">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Hủy</button>
        <button type="submit" className="btn-primary" disabled={loading}>{loading ? <Loader2 className="w-4 h-4 animate-spin" /> : 'Gửi lời mời'}</button>
      </div>
    </form>
  );
}