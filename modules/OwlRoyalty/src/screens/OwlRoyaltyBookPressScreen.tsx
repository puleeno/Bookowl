import { useEffect, useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Gift, Package, Users, ShoppingBag, Settings, Loader2, AlertCircle, ExternalLink, Plus, Link2, Crown, Zap, ChevronRight } from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { apiRequest } from '../utils/api';
import { StatsGrid } from '../components/StatsGrid';

interface RoyaltyContext {
  royalty: {
    external_id: string;
    title: string;
    slug: string;
    description: string;
    currency_label: string;
    currency_symbol: string;
    points_per_currency: number;
    min_redemption_points: number;
    is_active: boolean;
  };
  subsite: {
    subsite_id: string;
    title: string;
    store_id: string;
  };
  store: {
    id: string;
    store_name: string;
    owner_id: string;
  };
}

interface BookPressRoyaltyResponse {
  royalty: RoyaltyContext['royalty'];
  subsite: RoyaltyContext['subsite'];
  store: RoyaltyContext['store'];
  gifts_count: number;
  customers_count: number;
  pending_redemptions: number;
  points_issued: number;
  points_redeemed: number;
}

interface Gift {
  external_id: string;
  title: string;
  description: string;
  points_cost: number;
  stock: number;
  max_per_customer: number;
  is_active: boolean;
  image_url?: string;
}

interface CustomerPoints {
  customer_external_id: string;
  customer_name?: string;
  customer_email?: string;
  current_points: number;
  total_points_earned: number;
  total_points_redeemed: number;
  tier?: string;
}

interface LinkedSite {
  id: string;
  royalty_external_id: string;
  bookpress_subsite_id: string;
  bookpress_store_id: string;
  role: string;
  status: string;
  invited_by: string;
  invited_at: number;
  accepted_at?: number;
  subsite?: {
    title: string;
    subsite_id: string;
    store_id: string;
  };
}

interface CreateRoyaltyData {
  title: string;
  description?: string;
  slug?: string;
  currency_label?: string;
  currency_symbol?: string;
  points_per_currency?: number;
  min_redemption_points?: number;
  subsite_id: string;
  store_id: string;
}

interface LinkSiteData {
  royalty_external_id: string;
  bookpress_subsite_id: string;
  bookpress_store_id: string;
  role?: string;
}

export function OwlRoyaltyBookPressScreen() {
  const [siteId, setSiteId] = useState<string>('');
  const [activeTab, setActiveTab] = useState<'overview' | 'linked' | 'gifts' | 'customers' | 'redemptions'>('overview');
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showLinkModal, setShowLinkModal] = useState(false);
  const [createForm, setCreateForm] = useState<CreateRoyaltyData>({
    title: '',
    description: '',
    slug: '',
    currency_label: 'xu',
    currency_symbol: '🪙',
    points_per_currency: 1000,
    min_redemption_points: 1000,
    subsite_id: '',
    store_id: '',
  });
  const [linkForm, setLinkForm] = useState<LinkSiteData>({
    royalty_external_id: '',
    bookpress_subsite_id: '',
    bookpress_store_id: '',
    role: 'partner',
  });

  const queryClient = useQueryClient();
  const apiBase = (window as any).__OWLROYALTY_API_BASE__ || '/owlroyalty/api';

  useEffect(() => {
    const bookpressSite = (window as any).__BOOKPRESS_SITE__;
    if (bookpressSite?.siteId) {
      setSiteId(bookpressSite.siteId);
      // Pre-fill forms
      setCreateForm(prev => ({
        ...prev,
        subsite_id: bookpressSite.siteId,
        store_id: bookpressSite.store?.id || '',
      }));
    }
  }, []);

  // Check if current subsite has linked royalty
  const { data: linkedRoyalty, isLoading: loadingLinked } = useQuery<BookPressRoyaltyResponse | null>({
    queryKey: ['owlroyalty-linked-check', siteId],
    queryFn: async () => {
      if (!siteId) return null;
      try {
        return await apiRequest(`${apiBase}/dashboard/site/${siteId}`);
      } catch (e: any) {
        if (e.response?.status === 404) return null;
        throw e;
      }
    },
    enabled: !!siteId,
    staleTime: 30000,
    retry: 1,
  });

  // Get all linked sites for this royalty
  const { data: linkedSitesData } = useQuery<{ items: LinkedSite[] }>({
    queryKey: ['owlroyalty-linked-sites', linkedRoyalty?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/linked-sites?royalty_external_id=${linkedRoyalty!.royalty.external_id}`),
    enabled: !!linkedRoyalty?.royalty?.external_id,
    staleTime: 30000,
  });

  // Get gifts (API returns { items, total })
  const { data: giftsData } = useQuery<{ items: Gift[] }>({
    queryKey: ['owlroyalty-bookpress-gifts', linkedRoyalty?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/gifts?royalty_external_id=${linkedRoyalty!.royalty.external_id}&active_only=true`),
    enabled: !!linkedRoyalty?.royalty?.external_id,
    staleTime: 30000,
  });

  // Get customers (API returns { items, total })
  const { data: customersData } = useQuery<{ items: CustomerPoints[] }>({
    queryKey: ['owlroyalty-bookpress-customers', linkedRoyalty?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/customers?royalty_external_id=${linkedRoyalty!.royalty.external_id}`),
    enabled: !!linkedRoyalty?.royalty?.external_id,
    staleTime: 30000,
  });

  // Get redemptions (API returns { items, total, pending_count })
  const { data: redemptionsData } = useQuery<{ items: any[] }>({
    queryKey: ['owlroyalty-bookpress-redemptions', linkedRoyalty?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/redemptions?royalty_external_id=${linkedRoyalty!.royalty.external_id}`),
    enabled: !!linkedRoyalty?.royalty?.external_id,
    staleTime: 30000,
  });

  // Create royalty mutation
  const createRoyaltyMutation = useMutation({
    mutationFn: async (data: CreateRoyaltyData) => {
      return apiRequest(`${apiBase}/royalties`, {
        method: 'POST',
        body: JSON.stringify(data),
        headers: { 'Content-Type': 'application/json' },
      });
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-check', siteId] });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites'] });
      setShowCreateModal(false);
      setCreateForm(prev => ({ ...prev, title: '', description: '', slug: '' }));
    },
  });

  // Link site mutation
  const linkSiteMutation = useMutation({
    mutationFn: async (data: LinkSiteData) => {
      return apiRequest(`${apiBase}/linked-sites`, {
        method: 'POST',
        body: JSON.stringify(data),
        headers: { 'Content-Type': 'application/json' },
      });
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-linked-sites', linkedRoyalty?.royalty?.external_id] });
      setShowLinkModal(false);
      setLinkForm(prev => ({ ...prev, bookpress_subsite_id: '', bookpress_store_id: '' }));
    },
  });

  if (!siteId) {
    return (
      <div className="owlroyalty-bookpress p-6 text-center">
        <AlertCircle className="w-12 h-12 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Không xác định được sub-site</h3>
        <p className="text-gray-500">Không thể tải dữ liệu Royalty cho sub-site này.</p>
      </div>
    );
  }

  if (loadingLinked) {
    return (
      <div className="owlroyalty-bookpress p-8 text-center">
        <Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" />
        <p className="mt-2 text-gray-500">Đang kiểm tra liên kết Royalty...</p>
      </div>
    );
  }

  // No royalty linked yet - show create form
  if (!linkedRoyalty) {
    return (
      <div className="owlroyalty-bookpress p-6 space-y-6">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div>
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center">
                <Gift className="w-6 h-6 text-white" />
              </div>
              <div>
                <h1 className="text-2xl font-bold text-gray-900">Quà tặng & Tích điểm</h1>
                <p className="text-gray-500 text-sm">Tạo và quản lý hệ thống tích điểm cho BookPress này</p>
              </div>
            </div>
          </div>
        </div>

        <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
          <div className="p-8 text-center">
            <div className="w-20 h-20 bg-purple-50 rounded-full flex items-center justify-center mx-auto mb-4">
              <Gift className="w-10 h-10 text-purple-600" />
            </div>
            <h2 className="text-xl font-semibold text-gray-900 mb-2">Chưa có hệ thống tích điểm</h2>
            <p className="text-gray-500 mb-6 max-w-md mx-auto">
              Tạo một Royalty mới để khách hàng có thể tích điểm và đổi quà khi mua hàng tại BookPress này.
              Bạn cũng có thể liên kết BookPress này vào Royalty hiện có của bạn.
            </p>
            <div className="flex flex-col sm:flex-row gap-3 justify-center">
              <button
                onClick={() => setShowCreateModal(true)}
                className="btn-primary inline-flex items-center gap-2"
              >
                <Plus className="w-4 h-4" />
                Tạo Royalty mới
              </button>
              <button
                onClick={() => setShowLinkModal(true)}
                disabled={!linkedRoyalty}
                className="btn-secondary inline-flex items-center gap-2"
              >
                <Link2 className="w-4 h-4" />
                Liên kết Royalty hiện có
              </button>
            </div>
          </div>

          <div className="border-t border-gray-200 bg-gray-50 p-6">
            <h3 className="font-medium text-gray-900 mb-4">Tính năng của Royalty</h3>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <FeatureCard icon={<Gift className="w-5 h-5" />} title="Tích điểm tự động" desc="Khách hàng tự động nhận điểm khi mua hàng (dựa trên giá gốc sản phẩm)" />
              <FeatureCard icon={<Package className="w-5 h-5" />} title="Quà tặng & Đổi quà" desc="Tạo quà tặng với giá điểm, quản lý kho, giới hạn đổi trên mỗi khách" />
              <FeatureCard icon={<Crown className="w-5 h-5" />} title="Hạng thành viên" desc="5 hạng (Đồng → Kim Cương) với quyền lợi riêng, tự động thăng cấp" />
              <FeatureCard icon={<Link2 className="w-5 h-5" />} title="Liên kết đa site" desc="Gộp nhiều BookPress vào 1 Royalty, điểm dùng chung, khách chung" />
              <FeatureCard icon={<Zap className="w-5 h-5" />} title="API Headless" desc="Tích điểm & đổi quà qua API cho app mobile, POS, Nhanh.vn" />
              <FeatureCard icon={<ShoppingBag className="w-5 h-5" />} title="Quản lý đơn đổi" desc="Duyệt, giao hàng, theo dõi trạng thái đơn đổi quà từ chờ duyệt đến đã nhận" />
            </div>
          </div>
        </div>

        {showCreateModal && <CreateRoyaltyModal form={createForm} onChange={setCreateForm} onClose={() => setShowCreateModal(false)} onSubmit={createRoyaltyMutation.mutate} loading={createRoyaltyMutation.isPending} />}
        {showLinkModal && <LinkRoyaltyModal form={linkForm} onChange={setLinkForm} onClose={() => setShowLinkModal(false)} onSubmit={linkSiteMutation.mutate} loading={linkSiteMutation.isPending} />}
      </div>
    );
  }

  // Has linked royalty - show management tabs
  const royalty = linkedRoyalty.royalty;
  const subsite = linkedRoyalty.subsite;
  const store = linkedRoyalty.store;
  const linkedSites = linkedSitesData?.items || [];

  const statCards = [
    { label: 'Quà tặng', value: linkedRoyalty.gifts_count, icon: <Package className="w-6 h-6" />, color: 'purple' as const },
    { label: 'Khách hàng', value: linkedRoyalty.customers_count, icon: <Users className="w-6 h-6" />, color: 'blue' as const },
    { label: 'Đổi quà chờ duyệt', value: linkedRoyalty.pending_redemptions, icon: <ShoppingBag className="w-6 h-6" />, color: linkedRoyalty.pending_redemptions > 0 ? 'red' as const : 'gray' as const },
    { label: 'Điểm đã phát', value: formatNumber(linkedRoyalty.points_issued), icon: <Gift className="w-6 h-6" />, color: 'green' as const },
    { label: 'Điểm đã đổi', value: formatNumber(linkedRoyalty.points_redeemed), icon: <ShoppingBag className="w-6 h-6" />, color: 'amber' as const },
    { label: 'Đơn vị', value: `${royalty.currency_symbol} ${royalty.currency_label}`, icon: <Settings className="w-6 h-6" />, color: 'gray' as const },
  ];

  const tabs = [
    { id: 'overview', label: 'Tổng quan', icon: <Gift className="w-4 h-4" /> },
    { id: 'linked', label: 'BookPress liên kết', icon: <Link2 className="w-4 h-4" /> },
    { id: 'gifts', label: 'Quà tặng', icon: <Package className="w-4 h-4" /> },
    { id: 'customers', label: 'Khách hàng', icon: <Users className="w-4 h-4" /> },
    { id: 'redemptions', label: 'Đổi quà', icon: <ShoppingBag className="w-4 h-4" /> },
  ];

  return (
    <div className="owlroyalty-bookpress p-6 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center">
              <Gift className="w-6 h-6 text-white" />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">{royalty.title}</h1>
              <p className="text-gray-500 text-sm">{subsite.title} &middot; Store: {store.store_name}</p>
            </div>
          </div>
          <p className="text-gray-500 mt-1 text-sm">{royalty.description || 'Hệ thống tích điểm & đổi quà cho BookPress'}</p>
        </div>
        <div className="flex items-center gap-2">
          <a
            href={`/owlroyalty/${royalty.slug}`}
            target="_blank"
            rel="noopener noreferrer"
            className="btn-secondary inline-flex items-center gap-2"
            title="Xem trang khách hàng"
          >
            <ExternalLink className="w-4 h-4" />
            Trang khách hàng
          </a>
          <a
            href={`/owlroyalty/${royalty.slug}/manage/dashboard`}
            target="_blank"
            rel="noopener noreferrer"
            className="btn-primary inline-flex items-center gap-2"
            title="Quản trị chi tiết"
          >
            <Settings className="w-4 h-4" />
            Dashboard chi tiết
          </a>
        </div>
      </div>

      <StatsGrid stats={statCards} columns={3} />

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="border-b border-gray-200">
          <nav className="flex gap-1 px-4" aria-label="Tabs">
            {tabs.map((tab) => (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id as typeof activeTab)}
                className={`flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors ${
                  activeTab === tab.id
                    ? 'border-purple-600 text-purple-600'
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                }`}
              >
                {tab.icon}
                {tab.label}
              </button>
            ))}
          </nav>
        </div>

        <div className="p-4">
          {activeTab === 'overview' && (
            <OverviewTab royalty={royalty} subsite={subsite} store={store} stats={linkedRoyalty} />
          )}
          {activeTab === 'linked' && (
            <LinkedSitesTab
              linkedSites={linkedSites}
              onOpenLinkModal={() => setShowLinkModal(true)}
            />
          )}
          {activeTab === 'gifts' && <GiftsTab gifts={giftsData?.items || []} currencyLabel={royalty.currency_label} />}
          {activeTab === 'customers' && <CustomersTab customers={customersData?.items || []} currencyLabel={royalty.currency_label} />}
          {activeTab === 'redemptions' && <RedemptionsTab redemptions={redemptionsData?.items || []} currencyLabel={royalty.currency_label} />}
        </div>
      </div>

      {showLinkModal && <LinkRoyaltyModal form={linkForm} onChange={setLinkForm} onClose={() => setShowLinkModal(false)} onSubmit={linkSiteMutation.mutate} loading={linkSiteMutation.isPending} royaltyExternalId={royalty.external_id} />}
    </div>
  );
}

function FeatureCard({ icon, title, desc }: { icon: React.ReactNode; title: string; desc: string }) {
  return (
    <div className="p-4 bg-white rounded-lg border border-gray-200 hover:border-purple-200 transition-colors">
      <div className="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center text-purple-600 mb-3">
        {icon}
      </div>
      <h4 className="font-medium text-gray-900 mb-1">{title}</h4>
      <p className="text-sm text-gray-500">{desc}</p>
    </div>
  );
}

function OverviewTab({ royalty, subsite, store, stats }: { royalty: any; subsite: any; store: any; stats: any }) {
  return (
    <div className="space-y-6">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div className="bg-gray-50 rounded-lg p-4">
          <h3 className="font-medium text-gray-900 mb-3">Thông tin Royalty</h3>
          <dl className="space-y-2 text-sm">
            <div className="flex justify-between">
              <dt className="text-gray-500">Slug</dt>
              <dd className="font-medium font-mono">{royalty.slug}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Đơn vị tiền tệ</dt>
              <dd className="font-medium">{royalty.currency_symbol} {royalty.currency_label}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Tỉ lệ chuyển đổi</dt>
              <dd className="font-medium">{royalty.points_per_currency.toLocaleString()} {royalty.currency_label} = 1 điểm</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Điểm tối thiểu đổi quà</dt>
              <dd className="font-medium">{royalty.min_redemption_points.toLocaleString()} {royalty.currency_label}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Trạng thái</dt>
              <dd className={`font-medium ${royalty.is_active ? 'text-green-600' : 'text-gray-500'}`}>
                {royalty.is_active ? 'Hoạt động' : 'Tạm dừng'}
              </dd>
            </div>
          </dl>
        </div>

        <div className="bg-gray-50 rounded-lg p-4">
          <h3 className="font-medium text-gray-900 mb-3">Thông tin BookPress</h3>
          <dl className="space-y-2 text-sm">
            <div className="flex justify-between">
              <dt className="text-gray-500">Sub-site</dt>
              <dd className="font-medium">{subsite.title} ({subsite.subsite_id})</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Store</dt>
              <dd className="font-medium">{store.store_name} ({store.id})</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-gray-500">Chủ sở hữu</dt>
              <dd className="font-medium font-mono text-xs">{store.owner_id}</dd>
            </div>
          </dl>
        </div>
      </div>

      <div className="bg-gray-50 rounded-lg p-4">
        <h3 className="font-medium text-gray-900 mb-3">Thống kê nhanh</h3>
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          <StatItem label="Quà tặng" value={stats.gifts_count} color="purple" />
          <StatItem label="Khách hàng" value={stats.customers_count} color="blue" />
          <StatItem label="Chờ duyệt" value={stats.pending_redemptions} color={stats.pending_redemptions > 0 ? 'red' : 'gray'} />
          <StatItem label="Điểm phát" value={formatNumber(stats.points_issued)} color="green" />
        </div>
      </div>

      <div className="bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg p-4 border border-purple-100">
        <h3 className="font-medium text-gray-900 mb-2 flex items-center gap-2">
          <Zap className="w-5 h-5 text-purple-600" />
          Cần quản lý chi tiết hơn?
        </h3>
        <p className="text-gray-600 mb-3 text-sm">
          Mở dashboard chi tiết để cấu hình: sản phẩm tích điểm, quà tặng, khách hàng, giao dịch, và nhiều hơn nữa.
        </p>
        <a
          href={`/owlroyalty/${royalty.slug}/manage/dashboard`}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-2 text-purple-600 font-medium hover:text-purple-700"
        >
          Mở dashboard Royalty <ChevronRight className="w-4 h-4" />
        </a>
      </div>
    </div>
  );
}

function LinkedSitesTab({ linkedSites, onOpenLinkModal }: { linkedSites: LinkedSite[]; onOpenLinkModal: () => void }) {
  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h3 className="font-medium text-gray-900">Danh sách BookPress đã liên kết</h3>
        <button
          onClick={onOpenLinkModal}
          className="btn-secondary inline-flex items-center gap-2 text-sm"
        >
          <Plus className="w-4 h-4" />
          Mời BookPress khác
        </button>
      </div>

      {linkedSites.length === 0 ? (
        <div className="p-8 text-center">
          <Link2 className="w-16 h-16 text-gray-300 mx-auto mb-4" />
          <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có BookPress nào được liên kết</h3>
          <p className="text-gray-500">Mời các BookPress khác tham gia Royalty này để chia sẻ điểm và khách hàng</p>
        </div>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead className="bg-gray-50">
              <tr>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">BookPress</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sub-site ID</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Store ID</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vai trò</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
                <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ngày mời</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-200">
              {linkedSites.map((site) => (
                <tr key={site.id} className="hover:bg-gray-50">
                  <td className="px-4 py-4">
                    <p className="font-medium text-gray-900">{site.subsite?.title || site.bookpress_subsite_id}</p>
                    {site.subsite?.store_id && <p className="text-sm text-gray-500">Store: {site.subsite.store_id}</p>}
                  </td>
                  <td className="px-4 py-4 font-mono text-sm text-gray-600">{site.bookpress_subsite_id}</td>
                  <td className="px-4 py-4 font-mono text-sm text-gray-600">{site.bookpress_store_id}</td>
                  <td className="px-4 py-4">
                    <span className="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700">
                      {site.role === 'owner' ? 'Chủ Royalty' : 'Đối tác'}
                    </span>
                  </td>
                  <td className="px-4 py-4">
                    <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${
                      site.status === 'active' ? 'bg-green-100 text-green-800' :
                      site.status === 'pending' ? 'bg-amber-100 text-amber-800' :
                      'bg-gray-100 text-gray-800'
                    }`}>
                      {site.status === 'active' ? 'Đang hoạt động' : site.status === 'pending' ? 'Chờ chấp nhận' : 'Đã từ chối'}
                    </span>
                  </td>
                  <td className="px-4 py-4 text-sm text-gray-500">
                    {site.invited_at ? new Date(site.invited_at * 1000).toLocaleDateString('vi-VN') : '—'}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

function StatItem({ label, value, color }: { label: string; value: number | string; color: string }) {
  const colors = {
    purple: 'bg-purple-100 text-purple-800',
    blue: 'bg-blue-100 text-blue-800',
    green: 'bg-green-100 text-green-800',
    amber: 'bg-amber-100 text-amber-800',
    red: 'bg-red-100 text-red-800',
    gray: 'bg-gray-100 text-gray-800',
  };
  return (
    <div className="text-center p-4 bg-white rounded-lg border">
      <p className={`text-2xl font-bold ${colors[color as keyof typeof colors] || colors.gray}`}>{value}</p>
      <p className="text-sm text-gray-500 mt-1">{label}</p>
    </div>
  );
}

function GiftsTab({ gifts, currencyLabel }: { gifts: Gift[]; currencyLabel: string }) {
  if (gifts.length === 0) {
    return (
      <div className="p-12 text-center">
        <Package className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có quà tặng nào</h3>
        <p className="text-gray-500">Tạo quà tặng từ <a href={`/owlroyalty/${window.location.pathname.split('/')[2]}/manage/dashboard/owlroyaltysite-gifts`} target="_blank" rel="noopener noreferrer" className="text-purple-600 hover:underline">dashboard chi tiết</a> để khách hàng có thể đổi điểm</p>
      </div>
    );
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full">
        <thead className="bg-gray-50">
          <tr>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quà tặng</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mô tả</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Giá điểm</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kho</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Giới hạn/KH</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-gray-200">
          {gifts.map((gift) => (
            <tr key={gift.external_id} className="hover:bg-gray-50">
              <td className="px-4 py-4">
                <p className="font-medium text-gray-900">{gift.title}</p>
                <p className="text-sm text-gray-500 font-mono">{gift.external_id}</p>
              </td>
              <td className="px-4 py-4">
                <p className="text-gray-600 line-clamp-2 max-w-xs">{gift.description || '—'}</p>
              </td>
              <td className="px-4 py-4">
                <span className="font-medium text-purple-600">{gift.points_cost.toLocaleString()} {currencyLabel}</span>
              </td>
              <td className="px-4 py-4">
                {gift.stock === -1 ? (
                  <span className="text-green-600 font-medium">Không giới hạn</span>
                ) : (
                  <span className={gift.stock > 0 ? 'text-gray-900' : 'text-red-600'}>
                    {gift.stock.toLocaleString()}
                  </span>
                )}
              </td>
              <td className="px-4 py-4">
                {gift.max_per_customer === 1 ? '1 lần' : `${gift.max_per_customer} lần`}
              </td>
              <td className="px-4 py-4">
                <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${
                  gift.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                }`}>
                  {gift.is_active ? 'Đang hoạt động' : 'Ẩn'}
                </span>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function CustomersTab({ customers, currencyLabel }: { customers: CustomerPoints[]; currencyLabel: string }) {
  if (customers.length === 0) {
    return (
      <div className="p-12 text-center">
        <Users className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có khách hàng</h3>
        <p className="text-gray-500">Khách hàng sẽ xuất hiện ở đây khi họ mua hàng hoặc được thêm điểm</p>
      </div>
    );
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full">
        <thead className="bg-gray-50">
          <tr>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Khách hàng</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Điểm hiện tại</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Đã kiếm được</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Đã đổi quà</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hạng</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-gray-200">
          {customers.map((customer) => (
            <tr key={customer.customer_external_id} className="hover:bg-gray-50">
              <td className="px-4 py-4">
                <p className="font-medium text-gray-900">{customer.customer_name || customer.customer_external_id}</p>
                {customer.customer_email && <p className="text-sm text-gray-500">{customer.customer_email}</p>}
                <p className="text-xs text-gray-400 font-mono">{customer.customer_external_id}</p>
              </td>
              <td className="px-4 py-4">
                <span className="font-bold text-purple-600">{formatNumber(customer.current_points)} {currencyLabel}</span>
              </td>
              <td className="px-4 py-4">
                <span className="text-gray-600">{formatNumber(customer.total_points_earned)} {currencyLabel}</span>
              </td>
              <td className="px-4 py-4">
                <span className="text-gray-600">{formatNumber(customer.total_points_redeemed)} {currencyLabel}</span>
              </td>
              <td className="px-4 py-4">
                {customer.tier && (
                  <span className="inline-flex items-center gap-1 px-2 py-1 bg-purple-50 text-purple-700 rounded-full text-xs">
                    {customer.tier}
                  </span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function RedemptionsTab({ redemptions, currencyLabel }: { redemptions: any[]; currencyLabel: string }) {
  const statusColors: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-800',
    confirmed: 'bg-blue-100 text-blue-800',
    shipped: 'bg-purple-100 text-purple-800',
    delivered: 'bg-green-100 text-green-800',
    cancelled: 'bg-gray-100 text-gray-800',
    rejected: 'bg-red-100 text-red-800',
  };

  const statusLabels: Record<string, string> = {
    pending: 'Chờ duyệt',
    confirmed: 'Đã xác nhận',
    shipped: 'Đang giao hàng',
    delivered: 'Đã nhận',
    cancelled: 'Đã hủy',
    rejected: 'Từ chối',
  };

  if (redemptions.length === 0) {
    return (
      <div className="p-12 text-center">
        <ShoppingBag className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa có đơn đổi quà</h3>
        <p className="text-gray-500">Đơn đổi quà sẽ xuất hiện ở đây khi khách hàng đổi điểm</p>
      </div>
    );
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full">
        <thead className="bg-gray-50">
          <tr>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mã đơn</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Khách hàng</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quà tặng</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Điểm đã dùng</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ngày tạo</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-gray-200">
          {redemptions.map((redemption) => (
            <tr key={redemption.id} className="hover:bg-gray-50">
              <td className="px-4 py-4 font-mono text-sm text-gray-600">{redemption.id}</td>
              <td className="px-4 py-4">
                <p className="font-medium text-gray-900">{redemption.customer_name || redemption.customer_external_id}</p>
                <p className="text-sm text-gray-500 font-mono">{redemption.customer_external_id}</p>
              </td>
              <td className="px-4 py-4">
                <p className="text-gray-900">{redemption.gift_title}</p>
                {redemption.quantity > 1 && <p className="text-sm text-gray-500">x{redemption.quantity}</p>}
              </td>
              <td className="px-4 py-4">
                <span className="font-medium text-purple-600">{formatNumber(redemption.points_spent)} {currencyLabel}</span>
              </td>
              <td className="px-4 py-4">
                <span className={`inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${statusColors[redemption.status] || 'bg-gray-100 text-gray-800'}`}>
                  {statusLabels[redemption.status] || redemption.status}
                </span>
              </td>
              <td className="px-4 py-4 text-sm text-gray-500">
                {redemption.created_at ? new Date(redemption.created_at * 1000).toLocaleDateString('vi-VN') : '—'}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function CreateRoyaltyModal({ form, onChange, onClose, onSubmit, loading }: { form: CreateRoyaltyData; onChange: React.Dispatch<React.SetStateAction<CreateRoyaltyData>>; onClose: () => void; onSubmit: (data: CreateRoyaltyData) => void; loading: boolean }) {
  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!form.title.trim()) return;
    onSubmit(form);
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
      <div className="bg-white rounded-xl shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div className="p-6 border-b border-gray-200 flex items-center justify-between">
          <h2 className="text-lg font-semibold text-gray-900">Tạo Royalty mới</h2>
          <button onClick={onClose} className="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form onSubmit={handleSubmit} className="p-6 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tên Royalty <span className="text-red-500">*</span></label>
            <input
              type="text"
              value={form.title}
              onChange={(e) => onChange(prev => ({ ...prev, title: e.target.value }))}
              placeholder="Ví dụ: Tích Điểm BookOwl"
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              required
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
            <textarea
              value={form.description}
              onChange={(e) => onChange(prev => ({ ...prev, description: e.target.value }))}
              placeholder="Mô tả ngắn gọn về hệ thống tích điểm..."
              rows={2}
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Slug (tự động từ tên)</label>
            <input
              type="text"
              value={form.slug}
              onChange={(e) => onChange(prev => ({ ...prev, slug: e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '') }))}
              placeholder="tich-diem-bookowl"
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Đơn vị</label>
              <input
                type="text"
                value={form.currency_label}
                onChange={(e) => onChange(prev => ({ ...prev, currency_label: e.target.value }))}
                className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Ký hiệu</label>
              <input
                type="text"
                value={form.currency_symbol}
                onChange={(e) => onChange(prev => ({ ...prev, currency_symbol: e.target.value }))}
                className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              />
            </div>
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Tỉ lệ (đơn vị/điểm)</label>
              <input
                type="number"
                value={form.points_per_currency}
                onChange={(e) => onChange(prev => ({ ...prev, points_per_currency: parseInt(e.target.value) || 1000 }))}
                min="1"
                className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Điểm tối thiểu đổi</label>
              <input
                type="number"
                value={form.min_redemption_points}
                onChange={(e) => onChange(prev => ({ ...prev, min_redemption_points: parseInt(e.target.value) || 1000 }))}
                min="1"
                className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              />
            </div>
          </div>
          <div className="flex justify-end gap-3 pt-4 border-t border-gray-200">
            <button type="button" onClick={onClose} disabled={loading} className="btn-secondary">Hủy</button>
            <button type="submit" disabled={loading || !form.title.trim()} className="btn-primary">
              {loading ? 'Đang tạo...' : 'Tạo Royalty'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

function LinkRoyaltyModal({ form, onChange, onClose, onSubmit, loading, royaltyExternalId }: { form: LinkSiteData; onChange: React.Dispatch<React.SetStateAction<LinkSiteData>>; onClose: () => void; onSubmit: (data: LinkSiteData) => void; loading: boolean; royaltyExternalId?: string }) {
  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!form.bookpress_subsite_id.trim()) return;
    onSubmit({ ...form, royalty_external_id: royaltyExternalId || form.royalty_external_id });
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
      <div className="bg-white rounded-xl shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div className="p-6 border-b border-gray-200 flex items-center justify-between">
          <h2 className="text-lg font-semibold text-gray-900">Mời BookPress khác</h2>
          <button onClick={onClose} className="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form onSubmit={handleSubmit} className="p-6 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Sub-site ID <span className="text-red-500">*</span></label>
            <input
              type="text"
              value={form.bookpress_subsite_id}
              onChange={(e) => onChange(prev => ({ ...prev, bookpress_subsite_id: e.target.value }))}
              placeholder="Ví dụ: cheephub"
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              required
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Store ID <span className="text-red-500">*</span></label>
            <input
              type="text"
              value={form.bookpress_store_id}
              onChange={(e) => onChange(prev => ({ ...prev, bookpress_store_id: e.target.value }))}
              placeholder="Ví dụ: store-1"
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
              required
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Vai trò</label>
            <select
              value={form.role}
              onChange={(e) => onChange(prev => ({ ...prev, role: e.target.value }))}
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
            >
              <option value="partner">Đối tác (xem & dùng điểm)</option>
              <option value="owner">Chủ Royalty (quản lý toàn quyền)</option>
            </select>
          </div>
          <div className="p-4 bg-gray-50 rounded-lg">
            <p className="text-sm text-gray-600">
              <strong>Lưu ý:</strong> BookPress được mời sẽ nhận được yêu cầu tham gia Royalty. Sau khi chấp nhận, khách hàng của họ có thể tích/đổi điểm chung với Royalty này.
            </p>
          </div>
          <div className="flex justify-end gap-3 pt-4 border-t border-gray-200">
            <button type="button" onClick={onClose} disabled={loading} className="btn-secondary">Hủy</button>
            <button type="submit" disabled={loading || !form.bookpress_subsite_id.trim() || !form.bookpress_store_id.trim()} className="btn-primary">
              {loading ? 'Đang mời...' : 'Gửi lời mời'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}