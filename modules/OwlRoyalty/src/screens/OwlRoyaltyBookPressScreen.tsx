import { useEffect, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Gift, Package, Users, ShoppingBag, Settings, Loader2, AlertCircle, ExternalLink } from 'lucide-react';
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

export function OwlRoyaltyBookPressScreen() {
  const [siteId, setSiteId] = useState<string>('');

  useEffect(() => {
    const bookpressSite = (window as any).__BOOKPRESS_SITE__;
    if (bookpressSite?.siteId) {
      setSiteId(bookpressSite.siteId);
    }
  }, []);

  const apiBase = (window as any).__OWLROYALTY_API_BASE__ || '/owlroyalty/api';

  const { data: royaltyData, isLoading, error } = useQuery<BookPressRoyaltyResponse>({
    queryKey: ['owlroyalty-bookpress', siteId],
    queryFn: () => apiRequest(`${apiBase}/dashboard/site/${siteId}`),
    enabled: !!siteId,
    staleTime: 30000,
    retry: 1,
  });

  const { data: giftsData } = useQuery<Gift[]>({
    queryKey: ['owlroyalty-bookpress-gifts', royaltyData?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/gifts?royalty_external_id=${royaltyData!.royalty.external_id}&active_only=true`),
    enabled: !!royaltyData?.royalty?.external_id,
    staleTime: 30000,
  });

  const { data: customersData } = useQuery<CustomerPoints[]>({
    queryKey: ['owlroyalty-bookpress-customers', royaltyData?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/customers?royalty_external_id=${royaltyData!.royalty.external_id}`),
    enabled: !!royaltyData?.royalty?.external_id,
    staleTime: 30000,
  });

  const { data: redemptionsData } = useQuery<any[]>({
    queryKey: ['owlroyalty-bookpress-redemptions', royaltyData?.royalty?.external_id],
    queryFn: () => apiRequest(`${apiBase}/redemptions?royalty_external_id=${royaltyData!.royalty.external_id}`),
    enabled: !!royaltyData?.royalty?.external_id,
    staleTime: 30000,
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

  if (isLoading) {
    return (
      <div className="owlroyalty-bookpress p-8 text-center">
        <Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" />
        <p className="mt-2 text-gray-500">Đang tải dữ liệu Royalty...</p>
      </div>
    );
  }

  if (error || !royaltyData) {
    return (
      <div className="owlroyalty-bookpress p-8 text-center">
        <AlertCircle className="w-12 h-12 text-red-500 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chưa cấu hình Royalty</h3>
        <p className="text-gray-500 mb-4">Sub-site này chưa được liên kết với hệ thống tích điểm nào.</p>
        <a
          href={`/dashboard?screen=owlroyalty-linked-sites`}
          target="_blank"
          rel="noopener noreferrer"
          className="btn-primary inline-flex items-center gap-2"
        >
          <Settings className="w-4 h-4" />
          Cấu hình liên kết tại Admin
          <ExternalLink className="w-4 h-4" />
        </a>
      </div>
    );
  }

  const royalty = royaltyData.royalty;
  const subsite = royaltyData.subsite;
  const store = royaltyData.store;

  const statCards = [
    { label: 'Quà tặng', value: royaltyData.gifts_count, icon: <Package className="w-6 h-6" />, color: 'purple' as const },
    { label: 'Khách hàng', value: royaltyData.customers_count, icon: <Users className="w-6 h-6" />, color: 'blue' as const },
    { label: 'Đổi quà chờ duyệt', value: royaltyData.pending_redemptions, icon: <ShoppingBag className="w-6 h-6" />, color: royaltyData.pending_redemptions > 0 ? 'red' as const : 'gray' as const },
    { label: 'Điểm đã phát', value: formatNumber(royaltyData.points_issued), icon: <Gift className="w-6 h-6" />, color: 'green' as const },
    { label: 'Điểm đã đổi', value: formatNumber(royaltyData.points_redeemed), icon: <ShoppingBag className="w-6 h-6" />, color: 'amber' as const },
    { label: 'Đơn vị', value: `${royalty.currency_symbol} ${royalty.currency_label}`, icon: <Settings className="w-6 h-6" />, color: 'gray' as const },
  ];

  const tabs = [
    { id: 'overview', label: 'Tổng quan', icon: <Gift className="w-4 h-4" /> },
    { id: 'gifts', label: 'Quà tặng', icon: <Package className="w-4 h-4" /> },
    { id: 'customers', label: 'Khách hàng', icon: <Users className="w-4 h-4" /> },
    { id: 'redemptions', label: 'Đổi quà', icon: <ShoppingBag className="w-4 h-4" /> },
  ];

  const [activeTab, setActiveTab] = useState('overview');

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
        </div>
      </div>

      <StatsGrid stats={statCards} columns={3} />

      <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div className="border-b border-gray-200">
          <nav className="flex gap-1 px-4" aria-label="Tabs">
            {tabs.map((tab) => (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id)}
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
            <OverviewTab royalty={royalty} subsite={subsite} store={store} stats={royaltyData} />
          )}
          {activeTab === 'gifts' && <GiftsTab gifts={giftsData || []} currencyLabel={royalty.currency_label} />}
          {activeTab === 'customers' && <CustomersTab customers={customersData || []} currencyLabel={royalty.currency_label} />}
          {activeTab === 'redemptions' && <RedemptionsTab redemptions={redemptionsData || []} currencyLabel={royalty.currency_label} />}
        </div>
      </div>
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
        <p className="text-gray-500">Tạo quà tặng từ Admin để khách hàng có thể đổi điểm</p>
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
    shipped: 'Đã giao hàng',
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