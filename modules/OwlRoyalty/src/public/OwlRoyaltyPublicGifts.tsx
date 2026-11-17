import { useCallback, useEffect, useRef, useState } from 'react';
import { Gift, Package, Clock, Tag, LogIn } from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { getPublicState, getInitialData, loginUrl } from './publicState';
import { RedeemModal } from './RedeemModal';

interface Props {
  apiBase: string;
}

export function OwlRoyaltyPublicGifts({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';
  const fallbackRoyalty = state?.royalty || null;

  // Hybrid render: start from the shell's snapshot and skip the mount fetch.
  const initial = getInitialData();
  const [data, setData] = useState<any>(initial ?? null);
  const [loading, setLoading] = useState(initial ? false : true);
  const [error, setError] = useState<string | null>(null);
  const [filterType, setFilterType] = useState<string>('all');
  const [redeemGift, setRedeemGift] = useState<any>(null);
  const skipMountRef = useRef(initial !== null);

  const load = useCallback(() => {
    if (!slug) return;
    setLoading(true);
    setError(null);
    fetch(`${apiBase}/customer/gifts?royalty_external_id=${encodeURIComponent(slug)}`)
      .then(async r => (r.ok ? { ok: true, d: await r.json() } : { ok: false, d: null }))
      .then(({ ok, d }) => {
        if (ok && d && Array.isArray(d.gifts)) {
          setData(d);
        } else {
          setError('Không thể tải danh sách quà tặng.');
        }
        setLoading(false);
      })
      .catch(() => {
        setError('Không thể kết nối máy chủ.');
        setLoading(false);
      });
  }, [slug, apiBase]);

  useEffect(() => {
    if (skipMountRef.current) {
      skipMountRef.current = false;
      return;
    }
    load();
  }, [load]);

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <div className="w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" />
      </div>
    );
  }

  if (error || !data?.gifts) {
    return (
      <div className="text-center py-16">
        <Gift className="w-16 h-16 text-line mx-auto mb-4" />
        <h1 className="text-2xl font-semibold text-ink mb-2">
          {error || 'Không thể tải quà tặng'}
        </h1>
        <p className="text-muted mb-6">Vui lòng thử lại sau ít phút.</p>
        <button className="btn-primary" onClick={load}>
          Thử lại
        </button>
      </div>
    );
  }

  const royalty = data.royalty || fallbackRoyalty;
  const customerPoints = data.customer_points || null;
  const gifts: any[] = data.gifts;
  const currencySymbol = royalty?.currency_symbol || '🪙';
  const currencyLabel = royalty?.currency_label || 'xu';
  const balance = Number(customerPoints?.current_points) || 0;

  const typeFilters = ['all', 'physical', 'digital', 'voucher', 'experience'];
  const typeLabels: Record<string, string> = {
    all: 'Tất cả',
    physical: 'Vật lý',
    digital: 'Số',
    voucher: 'Voucher',
    experience: 'Trải nghiệm',
  };

  const filteredGifts = filterType === 'all' ? gifts : gifts.filter(g => g.type === filterType);

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6">
        <div>
          <p className="text-xs font-medium tracking-wide text-forest uppercase">
            Cửa hàng quà tặng · Thanh toán bằng điểm
          </p>
          <h1 className="text-3xl sm:text-4xl font-semibold text-ink mt-1">Danh sách quà tặng</h1>
          <p className="text-muted mt-2">
            {royalty?.title}
            {customerPoints ? (
              <>
                {' '}
                · Số dư của bạn:{' '}
                <span className="font-semibold text-forest tabular-nums">
                  {currencySymbol} {formatNumber(balance)} {currencyLabel}
                </span>
              </>
            ) : (
              <> · Đăng nhập để tích điểm và đổi quà</>
            )}
          </p>
        </div>
        {customerPoints && (
          <div className="px-4 py-2.5 bg-forest-soft rounded-xl shrink-0">
            <span className="text-sm font-semibold text-forest tabular-nums">
              {currencySymbol} {formatNumber(balance)} {currencyLabel}
            </span>
          </div>
        )}
      </div>

      <div className="flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit">
        {typeFilters.map(type => (
          <button
            key={type}
            onClick={() => setFilterType(type)}
            className={`px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${
              filterType === type
                ? 'bg-white text-ink shadow-xs'
                : 'text-muted hover:text-ink'
            }`}
          >
            {typeLabels[type]}
          </button>
        ))}
      </div>

      {!customerPoints && (
        <div className="flex flex-wrap items-center justify-between gap-3 p-4 bg-white border border-line rounded-xl">
          <p className="text-sm text-muted">
            Đăng nhập để tích điểm từ các đơn hàng BookPress và đổi quà ngay.
          </p>
          <a href={loginUrl()} className="btn-primary text-sm">
            <LogIn className="w-4 h-4 mr-2" /> Đăng nhập
          </a>
        </div>
      )}

      {filteredGifts.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-line">
          <Package className="w-16 h-16 text-line mx-auto mb-4" />
          <h3 className="text-lg font-medium text-ink mb-1">Không có quà tặng nào</h3>
          <p className="text-muted">Hiện tại không có quà tặng phù hợp với bộ lọc của bạn</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
          {filteredGifts.map((gift: any) => (
            <GiftCardDetail
              key={gift.external_id}
              gift={gift}
              currencySymbol={currencySymbol}
              currencyLabel={currencyLabel}
              balance={balance}
              loggedIn={!!customerPoints}
              onRedeem={() => setRedeemGift(gift)}
            />
          ))}
        </div>
      )}

      {redeemGift && (
        <RedeemModal
          gift={redeemGift}
          slug={slug}
          apiBase={apiBase}
          currencySymbol={currencySymbol}
          currencyLabel={currencyLabel}
          balance={balance}
          onClose={() => setRedeemGift(null)}
          onSuccess={load}
        />
      )}
    </div>
  );
}

function GiftCardDetail({
  gift,
  currencySymbol,
  currencyLabel,
  balance,
  loggedIn,
  onRedeem,
}: {
  gift: any;
  currencySymbol: string;
  currencyLabel: string;
  balance: number;
  loggedIn: boolean;
  onRedeem: () => void;
}) {
  const cost = Number(gift.points_cost) || 0;
  const canRedeem = loggedIn && balance >= cost && gift.is_active;
  const shortfall = Math.max(0, cost - balance);
  const stock = Number(gift.stock);
  const hasStock = Number.isFinite(stock) && stock >= 0;

  return (
    <div className="card group hover:shadow-md transition-shadow h-full flex flex-col">
      {gift.image && (
        <div className="relative h-48 overflow-hidden">
          <img
            src={gift.image}
            alt={gift.title}
            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
          <div className="absolute top-3 right-3">
            <span
              className={`px-2.5 py-1 rounded-full text-xs font-medium ${
                gift.is_active ? 'bg-forest/90 text-white' : 'bg-gray-900/80 text-gray-100'
              }`}
            >
              {gift.is_active ? 'Có sẵn' : 'Tạm ẩn'}
            </span>
          </div>
          <div className="absolute top-3 left-3">
            <span className="px-2.5 py-1 bg-white/90 rounded-full text-xs font-medium text-muted inline-flex items-center gap-1">
              {gift.type === 'physical' ? (
                <Package className="w-3 h-3" />
              ) : gift.type === 'digital' || gift.type === 'voucher' ? (
                <Tag className="w-3 h-3" />
              ) : (
                <Clock className="w-3 h-3" />
              )}
              {gift.type}
            </span>
          </div>
        </div>
      )}
      <div className="p-4 flex-1 flex flex-col">
        <h3 className="font-semibold text-ink line-clamp-2 mb-1">{gift.title}</h3>
        {gift.description && (
          <p className="text-sm text-muted line-clamp-2 mb-3 flex-1">{gift.description}</p>
        )}
        <div className="flex items-center justify-between mb-3">
          <span className="text-2xl font-bold text-forest tabular-nums">
            {currencySymbol} {formatNumber(cost)}
          </span>
          {hasStock && (
            <span
              className={`text-xs font-medium px-2 py-1 rounded ${
                stock <= 5 ? 'bg-red-50 text-red-700' : 'bg-cream text-muted'
              }`}
            >
              Còn {stock}
            </span>
          )}
        </div>
        {gift.max_per_customer > 1 && (
          <p className="text-xs text-muted mb-2">Giới hạn {gift.max_per_customer} lần/khách</p>
        )}
        {!loggedIn ? (
          <a href={loginUrl()} className="btn-secondary w-full text-sm justify-center">
            <LogIn className="w-4 h-4 mr-2" /> Đăng nhập để đổi
          </a>
        ) : !gift.is_active ? (
          <button className="btn-secondary w-full text-sm" disabled>
            Tạm không khả dụng
          </button>
        ) : !canRedeem ? (
          <button className="btn-secondary w-full text-sm" disabled>
            Cần thêm {formatNumber(shortfall)} {currencyLabel}
          </button>
        ) : (
          <button className="btn-primary w-full text-sm cursor-pointer" onClick={onRedeem}>
            Đổi ngay
          </button>
        )}
      </div>
    </div>
  );
}
