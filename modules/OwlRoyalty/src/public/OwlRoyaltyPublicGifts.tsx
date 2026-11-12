import React, { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { Gift, Package, ChevronRight, Clock, ShoppingBag, Tag, ArrowRight } from 'lucide-react';
import { formatNumber, formatRelativeTime } from '../utils/formatters';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicGifts({ apiBase }: Props) {
  const { slug } = useParams<{ slug: string }>();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [filterType, setFilterType] = useState<string>('all');

  useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/gifts?royalty_external_id=${slug}`)
      .then(r => r.json())
      .then(d => { setData(d); setLoading(false); })
      .catch(() => setLoading(false));
  }, [slug, apiBase]);

  if (loading) {
    return <div className="flex items-center justify-center min-h-[400px]"><div className="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin" /></div>;
  }

  if (!data?.gifts) {
    return <div className="text-center py-16"><Gift className="w-16 h-16 text-gray-300 mx-auto mb-4" /><h1 className="text-2xl font-bold text-gray-900 mb-2">Cần đăng nhập</h1><p className="text-gray-500">Vui lòng đăng nhập để xem quà tặng</p></div>;
  }

  const { royalty, customer_points, gifts } = data;
  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';

  const typeFilters = ['all', 'physical', 'digital', 'voucher', 'experience'];
  const typeLabels: Record<string, string> = { all: 'Tất cả', physical: 'Vật lý', digital: 'Số', voucher: 'Voucher', experience: 'Trải nghiệm' };

  const filteredGifts = filterType === 'all' ? gifts : gifts.filter((g: any) => g.type === filterType);

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Cửa hàng quà tặng</h1>
          <p className="text-gray-500">Hệ thống: {royalty.title} | {currencySymbol} {formatNumber(customer_points?.current_points || 0)} {currencyLabel}</p>
        </div>
        {customer_points && (
          <div className="px-4 py-2 bg-purple-50 rounded-xl">
            <span className="text-sm text-purple-700 font-medium">{currencySymbol} {formatNumber(customer_points.current_points)} {currencyLabel}</span>
          </div>
        )}
      </div>

      <div className="flex flex-wrap gap-2 mb-6">
        {typeFilters.map(type => (
          <button
            key={type}
            onClick={() => setFilterType(type)}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
              filterType === type
                ? 'bg-purple-600 text-white'
                : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'
            }`}
          >
            {typeLabels[type]}
          </button>
        ))}
      </div>

      {filteredGifts.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-gray-200">
          <Package className="w-16 h-16 text-gray-300 mx-auto mb-4" />
          <h3 className="text-lg font-medium text-gray-900 mb-1">Không có quà tặng nào</h3>
          <p className="text-gray-500">Hiện tại không có quà tặng phù hợp với bộ lọc của bạn</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
          {filteredGifts.map((gift: any) => (
            <PublicGiftCardDetail key={gift.external_id} gift={gift} currencySymbol={currencySymbol} currencyLabel={currencyLabel} customerPoints={customer_points?.current_points || 0} slug={slug} />
          ))}
        </div>
      )}
    </div>
  );
}

function PublicGiftCardDetail({ gift, currencySymbol, currencyLabel, customerPoints, slug }: any) {
  const canRedeem = customerPoints >= gift.points_cost && gift.is_active;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);
  const typeIcons: Record<string, any> = { physical: Package, digital: Tag, voucher: Tag, experience: Clock };

  return (
    <div className="card group hover:shadow-lg transition-shadow h-full flex flex-col">
      {gift.image && (
        <div className="relative h-48 overflow-hidden rounded-t-xl">
          <img src={gift.image} alt={gift.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
          <div className="absolute top-3 right-3">
            <span className={`px-2 py-1 rounded-full text-xs font-medium ${gift.is_active ? 'bg-green-900/80 text-green-100' : 'bg-gray-900/80 text-gray-100'}`}>
              {gift.is_active ? 'Có sẵn' : 'Tạm ẩn'}
            </span>
          </div>
          <div className="absolute top-3 left-3">
            <span className="px-2 py-1 bg-white/90 rounded-full text-xs font-medium text-gray-700">
              {gift.type === 'physical' && <Package className="w-3 h-3 inline mr-1" />}
              {gift.type === 'digital' && <Tag className="w-3 h-3 inline mr-1" />}
              {gift.type === 'voucher' && <Tag className="w-3 h-3 inline mr-1" />}
              {gift.type === 'experience' && <Clock className="w-3 h-3 inline mr-1" />}
              {gift.type}
            </span>
          </div>
        </div>
      )}
      <div className="p-4 flex-1 flex flex-col">
        <h3 className="font-semibold text-gray-900 line-clamp-2 mb-2">{gift.title}</h3>
        {gift.description && <p className="text-sm text-gray-500 line-clamp-2 mb-3 flex-1">{gift.description}</p>}
        <div className="flex items-center justify-between mb-3">
          <span className="text-2xl font-bold text-purple-600">{currencySymbol} {formatNumber(gift.points_cost)}</span>
          {gift.stock !== -1 && <span className={`text-xs font-medium px-2 py-1 rounded ${gift.stock <= 5 ? 'bg-red-50 text-red-700' : 'bg-gray-50 text-gray-700'}`}>Còn {gift.stock}</span>}
        </div>
        {gift.max_per_customer > 1 && <p className="text-xs text-gray-500 mb-2">Giới hạn {gift.max_per_customer} lần/khách</p>}
        {customerPoints === 0 ? (
          <Link to={`/owlroyalty/${slug}/dashboard`} className="btn-secondary w-full text-sm">Đăng nhập để đổi</Link>
        ) : !gift.is_active ? (
          <button className="btn-secondary w-full text-sm" disabled>Tạm không khả dụng</button>
        ) : !canRedeem ? (
          <button className="btn-secondary w-full text-sm" disabled>Cần thêm {formatNumber(shortfall)} {currencyLabel}</button>
        ) : (
          <button className="btn-primary w-full text-sm" onClick={() => handleRedeem(gift.external_id)}>Đổi ngay</button>
        )}
      </div>
    </div>
  );
}

function handleRedeem(giftId: string) {
  // This would open a redemption modal
  console.log('Redeem gift:', giftId);
}

function formatNumber(num: number): string {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}