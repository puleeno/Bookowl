import React, { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { Gift, Package, Users, Target, ArrowRight, ChevronRight, Clock, TrendingUp } from 'lucide-react';
import { formatNumber, formatRelativeTime } from '../utils/formatters';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicPage({ apiBase }: Props) {
  const { slug } = useParams<{ slug: string }>();
  const [royalty, setRoyalty] = useState<any>(null);
  const [customer, setCustomer] = useState<any>(null);
  const [featuredGifts, setFeaturedGifts] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!slug) return;
    Promise.all([
      fetch(`${apiBase}/context/${slug}`).then(r => r.json()),
      fetch(`${apiBase}/customer/gifts?royalty_external_id=${slug}`).then(r => r.json()),
    ]).then(([royaltyData, giftsData]) => {
      if (royaltyData.royalty) setRoyalty(royaltyData.royalty);
      if (royaltyData.customer_points) setCustomer(royaltyData.customer_points);
      if (giftsData.gifts) setFeaturedGifts(giftsData.gifts.slice(0, 6));
      setLoading(false);
    }).catch(() => setLoading(false));
  }, [slug, apiBase]);

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <div className="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin" />
      </div>
    );
  }

  if (!royalty) {
    return (
      <div className="text-center py-16">
        <Gift className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h1 className="text-2xl font-bold text-gray-900 mb-2">Không tìm thấy hệ thống tích điểm</h1>
        <p className="text-gray-500">Hệ thống này có thể đã bị xóa hoặc không tồn tại</p>
      </div>
    );
  }

  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';

  return (
    <div className="space-y-8">
      {/* Hero Section */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-purple-600 via-purple-700 to-purple-900 text-white p-8 sm:p-12">
        <div className="absolute inset-0 bg-[url('data:image/svg+xml,%3Csvg width=%2260%22 height=%2260%22 viewBox=%220 0 60 60%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cg fill=%22none%22 fill-rule=%22evenodd%22%3E%3Cg fill=%22%23ffffff%22 fill-opacity=%220.05%22%3E%3Cpath d=%22M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z%22/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')] opacity-50" />
        <div className="relative max-w-3xl">
          <div className="flex items-center gap-3 mb-4">
            <span className="px-3 py-1 bg-white/20 rounded-full text-sm font-medium">
              {currencySymbol} Hệ thống tích điểm & đổi quà
            </span>
          </div>
          <h1 className="text-3xl sm:text-4xl font-bold mb-4">{royalty.title}</h1>
          <p className="text-lg text-white/90 mb-6 max-w-2xl">{royalty.description || 'Tích điểm mỗi khi mua sắm, đổi lấy những quà tặng hấp dẫn từ hệ thống BookPress liên kết.'}</p>
          <div className="flex flex-wrap gap-4">
            <Link to={`/owlroyalty/${slug}/gifts`} className="btn-primary bg-white text-purple-600 hover:bg-white/90 px-6 py-3 text-lg">
              <Package className="w-5 h-5 mr-2" />
              Xem quà tặng & đổi ngay
            </Link>
            {customer ? (
              <Link to={`/owlroyalty/${slug}/dashboard`} className="btn-secondary bg-transparent border-white text-white hover:bg-white/10 px-6 py-3 text-lg">
                <TrendingUp className="w-5 h-5 mr-2" />
                Xem điểm của tôi
              </Link>
            ) : (
              <button className="btn-secondary bg-transparent border-white text-white hover:bg-white/10 px-6 py-3 text-lg">
                <TrendingUp className="w-5 h-5 mr-2" />
                Đăng nhập để xem điểm
              </button>
            )}
          </div>
        </div>
        <div className="absolute bottom-0 right-0 w-1/2 h-full opacity-10">
          <Gift className="w-full h-full" />
        </div>
      </div>

      {/* Customer Points Summary */}
      {customer && (
        <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-bold text-gray-900">Điểm của bạn</h2>
            <Link to={`/owlroyalty/${slug}/dashboard`} className="text-purple-600 hover:text-purple-700 text-sm font-medium flex items-center gap-1">
              Xem chi tiết <ChevronRight className="w-4 h-4" />
            </Link>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div className="p-4 bg-purple-50 rounded-xl">
              <p className="text-sm text-gray-500">Điểm hiện tại</p>
              <p className="text-3xl font-bold text-purple-600 mt-1">{formatNumber(customer.current_points)} <span className="text-lg font-normal">{currencySymbol} {currencyLabel}</span></p>
            </div>
            <div className="p-4 bg-green-50 rounded-xl">
              <p className="text-sm text-gray-500">Tổng tích lũy</p>
              <p className="text-3xl font-bold text-green-600 mt-1">{formatNumber(customer.lifetime_earned)}</p>
            </div>
            <div className="p-4 bg-amber-50 rounded-xl">
              <p className="text-sm text-gray-500">Đã đổi quà</p>
              <p className="text-3xl font-bold text-amber-600 mt-1">{formatNumber(customer.lifetime_redeemed)}</p>
            </div>
            <div className="p-4 bg-gray-50 rounded-xl">
              <p className="text-sm text-gray-500">Cấp độ</p>
              <p className="text-3xl font-bold text-gray-600 mt-1">{getTierLabel(customer.tier)}</p>
            </div>
          </div>
        </div>
      )}

      {/* How it works */}
      <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
        <h2 className="text-xl font-bold text-gray-900 mb-6">Cách thức hoạt động</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Step number={1} icon={ShoppingBag} title="Mua sắm tại BookPress" desc="Mua hàng tại bất kỳ BookPress nào trong hệ thống liên kết" />
          <Step number={2} icon={TrendingUp} title="Tự động tích điểm" desc="Điểm được tính theo giá trần (giá gốc chủ shop) - công bằng, minh bạch" />
          <Step number={3} icon={Package} title="Đổi quà hấp dẫn" desc="Sử dụng điểm để đổi quà vật lý, voucher, trải nghiệm..." />
        </div>
      </div>

      {/* Featured Gifts */}
      {featuredGifts.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-bold text-gray-900">Quà tặng nổi bật</h2>
            <Link to={`/owlroyalty/${slug}/gifts`} className="text-purple-600 hover:text-purple-700 text-sm font-medium flex items-center gap-1">
              Xem tất cả <ChevronRight className="w-4 h-4" />
            </Link>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {featuredGifts.map((gift: any) => (
              <GiftCard key={gift.external_id} gift={gift} currencySymbol={currencySymbol} currencyLabel={currencyLabel} customerPoints={customer?.current_points || 0} slug={slug} />
            ))}
          </div>
        </div>
      )}

      {/* Linked Sites */}
      <div className="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
        <h2 className="text-xl font-bold text-gray-900 mb-4">BookPress tham gia hệ thống</h2>
        <p className="text-gray-500">Tích điểm chung tại các BookPress sau:</p>
        <div className="mt-4 flex flex-wrap gap-2">
          <span className="px-3 py-1 bg-purple-50 text-purple-700 rounded-full text-sm">Cheephub (Chủ sở hữu)</span>
          <span className="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">Đối tác 1</span>
          <span className="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">Đối tác 2</span>
        </div>
      </div>

      {/* Footer CTA */}
      <div className="text-center py-8">
        <p className="text-gray-500 mb-4">Đã có tài khoản? <Link to={`/owlroyalty/${slug}/dashboard`} className="text-purple-600 hover:underline font-medium">Đăng nhập để xem điểm</Link></p>
        <p className="text-gray-500">Chưa tham gia? Mua hàng tại bất kỳ BookPress nào trong hệ thống để bắt đầu tích điểm ngay hôm nay!</p>
      </div>
    </div>
  );
}

function Step({ number, icon: Icon, title, desc }: any) {
  return (
    <div className="relative pl-12">
      <div className="absolute left-0 top-0 w-8 h-8 rounded-full bg-purple-600 text-white flex items-center justify-center font-bold text-lg">{number}</div>
      <div className="flex gap-4">
        <div className="w-12 h-12 rounded-xl bg-purple-50 flex items-center justify-center flex-shrink-0"><Icon className="w-6 h-6 text-purple-600" /></div>
        <div>
          <h3 className="font-semibold text-gray-900">{title}</h3>
          <p className="text-sm text-gray-500 mt-1">{desc}</p>
        </div>
      </div>
    </div>
  );
}

function GiftCard({ gift, currencySymbol, currencyLabel, customerPoints, slug }: any) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);

  return (
    <Link to={`/owlroyalty/${slug}/gifts`} className="card group hover:shadow-md transition-shadow h-full flex flex-col">
      {gift.image && (
        <div className="relative h-40 overflow-hidden rounded-t-xl">
          <img src={gift.image} alt={gift.title} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
          <div className="absolute top-2 right-2">
            <span className={`px-2 py-1 rounded-full text-xs font-medium ${gift.is_active ? 'bg-green-900/80 text-green-100' : 'bg-gray-900/80 text-gray-100'}`}>
              {gift.is_active ? 'Còn hàng' : 'Hết hàng'}
            </span>
          </div>
        </div>
      )}
      <div className="p-4 flex-1 flex flex-col">
        <h3 className="font-semibold text-gray-900 line-clamp-2 mb-2">{gift.title}</h3>
        <p className="text-sm text-gray-500 line-clamp-2 mb-3 flex-1">{gift.description}</p>
        <div className="flex items-center justify-between pt-3 border-t border-gray-100">
          <span className="text-xl font-bold text-purple-600">{currencySymbol} {formatNumber(gift.points_cost)}</span>
          {gift.stock !== -1 && <span className="text-xs text-gray-500">Còn {gift.stock}</span>}
        </div>
        {!customerPoints && (
          <button className="mt-3 w-full btn-secondary text-sm" disabled>Đăng nhập để đổi</button>
        )}
        {customerPoints && !canRedeem && (
          <button className="mt-3 w-full btn-secondary text-sm" disabled>Cần thêm {formatNumber(shortfall)} {currencyLabel}</button>
        )}
        {customerPoints && canRedeem && (
          <button className="mt-3 w-full btn-primary text-sm">Đổi ngay</button>
        )}
      </div>
    </Link>
  );
}

function formatNumber(num: number): string {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}

function getTierLabel(tier: string): string {
  const labels: Record<string, string> = {
    bronze: '🥉 Đồng',
    silver: '🥈 Bạc',
    gold: '🥇 Vàng',
    platinum: '💎 Bạch Kim',
    diamond: '💠 Kim Cương',
  };
  return labels[tier] || '🥉 Đồng';
}