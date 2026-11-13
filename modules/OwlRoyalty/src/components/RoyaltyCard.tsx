import { Gift, ArrowRight } from 'lucide-react';

interface RoyaltyData {
  id: string;
  title: string;
  slug: string;
  description?: string;
  currency_label: string;
  currency_symbol: string;
  points_per_currency: number;
  min_redemption_points: number;
  is_active: boolean;
  stats?: {
    total_customers: number;
    total_points_issued: number;
    total_redemptions: number;
    active_gifts: number;
  };
}

interface RoyaltyCardProps {
  royalty: RoyaltyData;
  onClick?: () => void;
  className?: string;
}

export function RoyaltyCard({ royalty, onClick, className = '' }: RoyaltyCardProps) {
  const stats = royalty.stats || {
    total_customers: 0,
    total_points_issued: 0,
    total_redemptions: 0,
    active_gifts: 0,
  };

  return (
    <div 
      className={`bg-white rounded-xl border border-gray-200 p-6 transition-all hover:shadow-lg cursor-pointer ${onClick ? 'cursor-pointer' : ''} ${className}`}
      onClick={onClick}
    >
      <div className="flex items-start justify-between">
        <div className="flex items-center gap-4">
          <div className="p-3 bg-purple-100 rounded-xl">
            <Gift className="w-6 h-6 text-purple-600" />
          </div>
          <div>
            <h3 className="text-lg font-semibold text-gray-900">{royalty.title}</h3>
            <p className="text-sm text-gray-500 mt-1">Slug: {royalty.slug}</p>
            {royalty.description && (
              <p className="text-sm text-gray-500 mt-2 line-clamp-2">{royalty.description}</p>
            )}
          </div>
        </div>
        <div className="flex items-center gap-2">
          <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${royalty.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}`}>
            {royalty.is_active ? 'Đang hoạt động' : 'Tạm dừng'}
          </span>
          {onClick && <ArrowRight className="w-5 h-5 text-gray-400" />}
        </div>
      </div>

      <div className="mt-6 pt-6 border-t border-gray-100">
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div className="text-center">
            <p className="text-2xl font-bold text-gray-900">{formatNumber(stats.total_customers)}</p>
            <p className="text-xs text-gray-500">Khách hàng</p>
          </div>
          <div className="text-center">
            <p className="text-2xl font-bold text-purple-600">{formatNumber(stats.total_points_issued)}</p>
            <p className="text-xs text-gray-500">Điểm đã cấp</p>
          </div>
          <div className="text-center">
            <p className="text-2xl font-bold text-green-600">{formatNumber(stats.total_redemptions)}</p>
            <p className="text-xs text-gray-500">Lượt đổi quà</p>
          </div>
          <div className="text-center">
            <p className="text-2xl font-bold text-amber-600">{formatNumber(stats.active_gifts)}</p>
            <p className="text-xs text-gray-500">Quà tặng</p>
          </div>
        </div>
      </div>

      <div className="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
        <span className="flex items-center gap-1">
          <span>{royalty.currency_symbol}</span>
          <span>{royalty.points_per_currency.toLocaleString('vi-VN')}</span>
          <span>điểm / {royalty.currency_label}</span>
        </span>
        <span>Tối thiểu đổi: {royalty.min_redemption_points.toLocaleString('vi-VN')} điểm</span>
      </div>
    </div>
  );
}

function formatNumber(num: number): string {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}