import { useEffect, useState } from 'react';
import { Package, TrendingUp, ShoppingBag, ChevronRight, LogIn } from 'lucide-react';
import { formatNumber, formatRelativeTime } from '../utils/formatters';
import { getPublicState, getInitialData, loginUrl } from './publicState';
import { ProductCard } from './OwlRoyaltyPublicProducts';

interface Props {
  apiBase: string;
}

/** Home gifts: SSR ships the first chunk; the list caps at this client-side. */
const HOME_GIFTS_LIMIT = 12;

export function OwlRoyaltyPublicPage({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';
  const royalty = state?.royalty || null;
  const customer = state?.customerPoints || null;

  // Hybrid render (home only): the shell server-renders products + the first
  // chunk of the gifts list — start from that snapshot so hydration matches.
  // gifts_partial means more gifts exist than the injected chunk: the
  // remainder fetches after hydration and appends (no spinner, no flash).
  const initial = getInitialData();
  const [featuredGifts, setFeaturedGifts] = useState<any[]>(initial?.gifts ?? []);
  const [giftsLoaded, setGiftsLoaded] = useState(Array.isArray(initial?.gifts));
  const [featuredProducts, setFeaturedProducts] = useState<any[]>(initial?.products ?? []);
  const productsInjected = Array.isArray(initial?.products);
  const giftsPartial = Boolean(initial?.gifts_partial);

  // Fill the gaps after hydration: products only when NOT injected, the
  // gifts remainder only when the snapshot was partial (or absent → CSR).
  useEffect(() => {
    if (!slug) return;

    if (!productsInjected) {
      fetch(`${apiBase}/customer/products?royalty_external_id=${encodeURIComponent(slug)}&limit=8`)
        .then(r => (r.ok ? r.json() : null))
        .then(d => {
          if (d && Array.isArray(d.products)) setFeaturedProducts(d.products);
        })
        .catch(() => {});
    }

    if (initial !== null && !giftsPartial) return;

    fetch(`${apiBase}/customer/gifts?royalty_external_id=${encodeURIComponent(slug)}`)
      .then(r => (r.ok ? r.json() : null))
      .then(d => {
        if (d && Array.isArray(d.gifts)) setFeaturedGifts(d.gifts.slice(0, HOME_GIFTS_LIMIT));
        setGiftsLoaded(true);
      })
      .catch(() => setGiftsLoaded(true));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [slug, apiBase]);

  // Posts of this royalty site (linked bow_posts): always fetched after
  // mount, never server-rendered — the section renders only once content
  // exists, so it's absent from the SSR HTML (no hydration mismatch).
  const [posts, setPosts] = useState<any[]>([]);
  const [postsLoaded, setPostsLoaded] = useState(false);

  useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/posts?royalty_external_id=${encodeURIComponent(slug)}`)
      .then(r => (r.ok ? r.json() : null))
      .then(d => {
        if (d && Array.isArray(d.posts)) setPosts(d.posts);
        setPostsLoaded(true);
      })
      .catch(() => setPostsLoaded(true));
  }, [slug, apiBase]);

  if (!royalty) {
    return (
      <div className="text-center py-20">
        <h1 className="text-2xl font-semibold text-ink mb-2">Không tìm thấy hệ thống tích điểm</h1>
        <p className="text-muted">Hệ thống này có thể đã bị xóa hoặc không tồn tại</p>
      </div>
    );
  }

  const currencySymbol = royalty.currency_symbol || '🪙';
  const currencyLabel = royalty.currency_label || 'xu';

  return (
    <div className="space-y-10">
      {/* Hero */}
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-forest via-[#1D5C40] to-[#0D2F20] text-white p-8 sm:p-12 shadow-lg">
        <div
          className="absolute inset-0 opacity-[0.07]"
          style={{
            backgroundImage:
              'url("data:image/svg+xml,%3Csvg width=%2260%22 height=%2260%22 viewBox=%220 0 60 60%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cg fill=%22none%22 fill-rule=%22evenodd%22%3E%3Cg fill=%22%23ffffff%22%3E%3Cpath d=%22M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z%22/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")',
          }}
        />
        <div className="relative max-w-3xl">
          <span className="inline-flex items-center gap-2 px-3.5 py-1.5 bg-white/15 border border-white/20 rounded-full text-sm font-medium backdrop-blur-sm">
            {currencySymbol} Hệ thống tích điểm &amp; đổi quà
          </span>
          <h1 className="text-3xl sm:text-5xl font-semibold mt-5 mb-4 leading-tight">{royalty.title}</h1>
          <p className="text-lg text-white/85 mb-8 max-w-2xl leading-relaxed">
            {royalty.description ||
              'Tích điểm mỗi khi mua sắm, đổi lấy những quà tặng hấp dẫn từ hệ thống BookPress liên kết.'}
          </p>
          <div className="flex flex-wrap gap-4">
            <a
              href={`/owlroyalty/${slug}/gifts`}
              className="inline-flex items-center justify-center px-6 py-3 bg-white text-forest font-semibold rounded-lg hover:bg-cream transition-colors"
            >
              <Package className="w-5 h-5 mr-2" />
              Xem quà tặng &amp; đổi ngay
            </a>
            {customer ? (
              <a
                href={`/owlroyalty/${slug}/dashboard`}
                className="inline-flex items-center justify-center px-6 py-3 border border-white/60 text-white font-medium rounded-lg hover:bg-white/10 transition-colors"
              >
                <TrendingUp className="w-5 h-5 mr-2" />
                Xem điểm của tôi
              </a>
            ) : (
              <a
                href={loginUrl()}
                className="inline-flex items-center justify-center px-6 py-3 border border-white/60 text-white font-medium rounded-lg hover:bg-white/10 transition-colors"
              >
                <LogIn className="w-5 h-5 mr-2" />
                Đăng nhập để xem điểm
              </a>
            )}
          </div>
        </div>
      </div>

      {/* Customer points summary */}
      {customer && (
        <div className="bg-white rounded-2xl border border-line p-6 shadow-sm">
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-semibold text-ink">Điểm của bạn</h2>
            <a
              href={`/owlroyalty/${slug}/dashboard`}
              className="text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1"
            >
              Xem chi tiết <ChevronRight className="w-4 h-4" />
            </a>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="p-5 bg-forest-soft rounded-xl">
              <p className="text-sm text-muted">Điểm hiện tại</p>
              <p className="text-3xl font-bold text-forest mt-1 tabular-nums">
                {formatNumber(customer.current_points)}{' '}
                <span className="text-base font-medium">
                  {currencySymbol} {currencyLabel}
                </span>
              </p>
            </div>
            <div className="p-5 bg-green-50 rounded-xl">
              <p className="text-sm text-muted">Tổng tích lũy</p>
              <p className="text-3xl font-bold text-green-700 mt-1 tabular-nums">
                {formatNumber(customer.lifetime_earned)}
              </p>
            </div>
            <div className="p-5 bg-amber-50 rounded-xl">
              <p className="text-sm text-muted">Đã đổi quà</p>
              <p className="text-3xl font-bold text-amber-700 mt-1 tabular-nums">
                {formatNumber(customer.lifetime_redeemed)}
              </p>
            </div>
            <div className="p-5 bg-sand rounded-xl">
              <p className="text-sm text-muted">Cấp độ</p>
              <p className="text-3xl font-bold text-ink mt-1">{customer.tier_label || 'Đồng'}</p>
            </div>
          </div>
        </div>
      )}

      {/* How it works */}
      <div className="bg-white rounded-2xl border border-line p-6 shadow-sm">
        <h2 className="text-xl font-semibold text-ink mb-6">Cách thức hoạt động</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Step
            number={1}
            icon={ShoppingBag}
            title="Mua sắm tại BookPress"
            desc="Mua hàng tại bất kỳ BookPress nào trong hệ thống liên kết"
          />
          <Step
            number={2}
            icon={TrendingUp}
            title="Tự động tích điểm"
            desc="Điểm được tính theo giá trần (giá gốc chủ shop) — công bằng, minh bạch"
          />
          <Step
            number={3}
            icon={Package}
            title="Đổi quà hấp dẫn"
            desc="Sử dụng điểm để đổi quà vật lý, voucher, trải nghiệm…"
          />
        </div>
      </div>

      {/* Featured gifts */}
      {giftsLoaded && featuredGifts.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-semibold text-ink">Quà tặng nổi bật</h2>
            <a
              href={`/owlroyalty/${slug}/gifts`}
              className="text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1"
            >
              Xem tất cả <ChevronRight className="w-4 h-4" />
            </a>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {featuredGifts.map((gift: any) => (
              <GiftCard
                key={gift.external_id}
                gift={gift}
                currencySymbol={currencySymbol}
                currencyLabel={currencyLabel}
                customerPoints={customer?.current_points || 0}
                isLoggedIn={!!customer}
                slug={slug}
              />
            ))}
          </div>
        </div>
      )}

      {/* Featured products (linked BookPress sites) */}
      {featuredProducts.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-semibold text-ink">Sản phẩm tích điểm</h2>
            <a
              href={`/owlroyalty/${slug}/products`}
              className="text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1"
            >
              Xem tất cả <ChevronRight className="w-4 h-4" />
            </a>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {featuredProducts.map(product => (
              <ProductCard
                key={product.external_id || product.url}
                product={product}
                currencySymbol={currencySymbol}
                currencyLabel={currencyLabel}
              />
            ))}
          </div>
        </div>
      )}

      {/* Posts of this royalty site — client-rendered after hydration */}
      {postsLoaded && posts.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-xl font-semibold text-ink">Bài viết</h2>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {posts.map(post => (
              <a
                key={post.id}
                href={post.url}
                className="card group hover:shadow-md transition-shadow h-full flex flex-col"
              >
                <div className="p-4 flex-1 flex flex-col">
                  <h3 className="font-semibold text-ink line-clamp-2 mb-2 group-hover:text-forest transition-colors">
                    {post.title}
                  </h3>
                  {post.excerpt && (
                    <p className="text-sm text-muted line-clamp-3 mb-3 flex-1">{post.excerpt}</p>
                  )}
                  <div className="pt-3 border-t border-line text-xs text-muted tabular-nums">
                    {post.published_at ? formatRelativeTime(post.published_at * 1000) : ''}
                  </div>
                </div>
              </a>
            ))}
          </div>
        </div>
      )}

      {/* Footer CTA */}
      <div className="text-center py-6 border-t border-line">
        <p className="text-muted mb-2">
          Đã có tài khoản?{' '}
          <a href={`/owlroyalty/${slug}/dashboard`} className="text-forest hover:underline font-medium">
            Đăng nhập để xem điểm
          </a>
        </p>
        <p className="text-sm text-muted">
          Chưa tham gia? Mua hàng tại bất kỳ BookPress nào trong hệ thống để bắt đầu tích điểm ngay hôm nay!
        </p>
      </div>
    </div>
  );
}

function Step({ number, icon: Icon, title, desc }: any) {
  return (
    <div className="relative pl-12">
      <div className="absolute left-0 top-0 w-8 h-8 rounded-full bg-forest text-white flex items-center justify-center font-bold text-lg">
        {number}
      </div>
      <div className="flex gap-4">
        <div className="w-12 h-12 rounded-xl bg-forest-soft flex items-center justify-center shrink-0">
          <Icon className="w-6 h-6 text-forest" />
        </div>
        <div>
          <h3 className="font-semibold text-ink">{title}</h3>
          <p className="text-sm text-muted mt-1">{desc}</p>
        </div>
      </div>
    </div>
  );
}

function GiftCard({ gift, currencySymbol, currencyLabel, customerPoints, isLoggedIn, slug }: any) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);

  return (
    <a href={`/owlroyalty/${slug}/gifts`} className="card group hover:shadow-md transition-shadow h-full flex flex-col">
      {gift.image && (
        <div className="relative h-40 overflow-hidden">
          <img
            src={gift.image}
            alt={gift.title}
            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
        </div>
      )}
      <div className="p-4 flex-1 flex flex-col">
        <h3 className="font-semibold text-ink line-clamp-2 mb-2">{gift.title}</h3>
        <p className="text-sm text-muted line-clamp-2 mb-3 flex-1">{gift.description}</p>
        <div className="flex items-center justify-between pt-3 border-t border-line">
          <span className="text-xl font-bold text-forest tabular-nums">
            {currencySymbol} {formatNumber(gift.points_cost)}
          </span>
          {gift.stock > 0 && <span className="text-xs text-muted">Còn {gift.stock}</span>}
        </div>
        {/* Logged-in ≠ has points: a customer with 0 xu must see the
            shortfall, not the guest login CTA. */}
        {!isLoggedIn ? (
          <span className="mt-3 w-full btn-secondary text-sm justify-center">Đăng nhập để đổi</span>
        ) : !canRedeem ? (
          <span className="mt-3 w-full btn-secondary text-sm justify-center">
            Cần thêm {formatNumber(shortfall)} {currencyLabel}
          </span>
        ) : (
          <span className="mt-3 w-full btn-primary text-sm justify-center">Đổi ngay</span>
        )}
      </div>
    </a>
  );
}
