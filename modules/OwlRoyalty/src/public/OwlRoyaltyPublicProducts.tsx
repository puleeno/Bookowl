import { useCallback, useEffect, useRef, useState } from 'react';
import { Package, Search, ExternalLink, Store } from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { getPublicState, getInitialData } from './publicState';

interface Props {
  apiBase: string;
}

const PAGE_SIZE = 12;

export function OwlRoyaltyPublicProducts({ apiBase }: Props) {
  const state = getPublicState();
  const slug = state?.slug || '';
  const fallbackRoyalty = state?.royalty || null;

  // Hybrid render: the shell injects the list it server-rendered, keyed by
  // the offset/keyword it was built for — start from it so hydration matches.
  const initial = getInitialData();
  const [products, setProducts] = useState<any[]>(initial?.products ?? []);
  const [total, setTotal] = useState(Number(initial?.total) || 0);
  const [sites, setSites] = useState(Number(initial?.sites) || 0);
  const [royalty, setRoyalty] = useState<any>(fallbackRoyalty);
  const [offset, setOffset] = useState(Number(initial?.offset) || 0);
  const [keyword, setKeyword] = useState(initial?.keyword ?? '');
  const [query, setQuery] = useState(initial?.keyword ?? '');
  const [loading, setLoading] = useState(initial ? false : true);
  const [error, setError] = useState<string | null>(null);

  // Skip the mount fetch only when the injected snapshot covers the current
  // offset/keyword; any mismatch (or a later user action) fetches normally.
  const skipKeyRef = useRef<string | null>(
    initial ? `${Number(initial.offset) || 0}|${initial.keyword ?? ''}` : null,
  );

  const load = useCallback(() => {
    if (!slug) return;
    setLoading(true);
    setError(null);
    const params = new URLSearchParams({
      royalty_external_id: slug,
      offset: String(offset),
      limit: String(PAGE_SIZE),
    });
    if (query) params.set('q', query);

    fetch(`${apiBase}/customer/products?${params.toString()}`)
      .then(async r => (r.ok ? { ok: true, d: await r.json() } : { ok: false, d: null }))
      .then(({ ok, d }) => {
        if (ok && d && Array.isArray(d.products)) {
          setProducts(d.products);
          setTotal(Number(d.total) || 0);
          setSites(Number(d.sites) || 0);
          if (d.royalty) setRoyalty(d.royalty);
        } else {
          setError('Không thể tải danh sách sản phẩm.');
        }
        setLoading(false);
      })
      .catch(() => {
        setError('Không thể kết nối máy chủ.');
        setLoading(false);
      });
  }, [slug, apiBase, offset, query]);

  useEffect(() => {
    const key = `${offset}|${query}`;
    if (skipKeyRef.current !== null) {
      const matches = skipKeyRef.current === key;
      skipKeyRef.current = null;
      if (matches) return; // server-rendered snapshot already covers this key
    }
    load();
  }, [load, offset, query]);

  const submitSearch = (e: React.FormEvent) => {
    e.preventDefault();
    setOffset(0);
    setQuery(keyword.trim());
  };

  const currencySymbol = royalty?.currency_symbol || '🪙';
  const currencyLabel = royalty?.currency_label || 'xu';
  const page = Math.floor(offset / PAGE_SIZE) + 1;
  const pageCount = Math.max(1, Math.ceil(total / PAGE_SIZE));

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6">
        <div>
          <p className="text-xs font-medium tracking-wide text-forest uppercase">
            BookPress liên kết · Mua để tích điểm
          </p>
          <h1 className="text-3xl sm:text-4xl font-semibold text-ink mt-1">Sản phẩm tích điểm</h1>
          <p className="text-muted mt-2">
            {total > 0
              ? `${formatNumber(total)} sản phẩm từ ${sites} cửa hàng BookPress liên kết`
              : 'Mua sắm tại các cửa hàng liên kết để tích điểm đổi quà'}
          </p>
        </div>

        <form onSubmit={submitSearch} className="flex items-center gap-2 shrink-0">
          <div className="relative">
            <Search className="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={keyword}
              onChange={e => setKeyword(e.target.value)}
              placeholder="Tìm sản phẩm…"
              className="pl-9 pr-3 py-2.5 w-56 bg-white border border-line rounded-lg text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest"
            />
          </div>
          <button type="submit" className="btn-primary text-sm cursor-pointer">
            Tìm
          </button>
        </form>
      </div>

      {loading ? (
        <div className="flex items-center justify-center min-h-[400px]">
          <div className="w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" />
        </div>
      ) : error ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-line">
          <Package className="w-16 h-16 text-line mx-auto mb-4" />
          <h1 className="text-2xl font-semibold text-ink mb-2">{error}</h1>
          <p className="text-muted mb-6">Vui lòng thử lại sau ít phút.</p>
          <button className="btn-primary" onClick={load}>
            Thử lại
          </button>
        </div>
      ) : products.length === 0 ? (
        <div className="text-center py-16 bg-white rounded-2xl border border-line">
          <Package className="w-16 h-16 text-line mx-auto mb-4" />
          <h3 className="text-lg font-medium text-ink mb-1">
            {query ? 'Không tìm thấy sản phẩm nào' : 'Chưa có sản phẩm nào'}
          </h3>
          <p className="text-muted">
            {query
              ? 'Thử từ khóa khác hoặc xem toàn bộ danh sách.'
              : 'Các cửa hàng BookPress liên kết sẽ hiển thị sản phẩm tại đây.'}
          </p>
          {query && (
            <button
              className="btn-secondary mt-4 cursor-pointer"
              onClick={() => {
                setKeyword('');
                setQuery('');
                setOffset(0);
              }}
            >
              Xóa bộ lọc
            </button>
          )}
        </div>
      ) : (
        <>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            {products.map(product => (
              <ProductCard
                key={product.external_id || product.url}
                product={product}
                currencySymbol={currencySymbol}
                currencyLabel={currencyLabel}
              />
            ))}
          </div>

          {pageCount > 1 && (
            <div className="flex items-center justify-center gap-3 pt-4">
              <button
                className="btn-secondary text-sm disabled:opacity-40"
                disabled={offset === 0}
                onClick={() => setOffset(Math.max(0, offset - PAGE_SIZE))}
              >
                Trang trước
              </button>
              <span className="text-sm text-muted tabular-nums">
                {page} / {pageCount}
              </span>
              <button
                className="btn-secondary text-sm disabled:opacity-40"
                disabled={offset + PAGE_SIZE >= total}
                onClick={() => setOffset(offset + PAGE_SIZE)}
              >
                Trang sau
              </button>
            </div>
          )}
        </>
      )}
    </div>
  );
}

/** Shared product card — also used by the home page's featured section. */
export function ProductCard({
  product,
  currencySymbol,
  currencyLabel,
}: {
  product: any;
  currencySymbol: string;
  currencyLabel: string;
}) {
  const price = Number(product.sale_price ?? product.price) || 0;
  const hasSale = product.sale_price != null && Number(product.sale_price) < Number(product.price);
  const originalPrice = Number(product.price) || 0;

  return (
    <a
      href={product.url}
      target="_blank"
      rel="noopener noreferrer"
      className="card group hover:shadow-md transition-shadow h-full flex flex-col"
    >
      <div className="relative h-44 overflow-hidden bg-sand">
        {product.image ? (
          <img
            src={product.image}
            alt={product.name}
            loading="lazy"
            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
        ) : (
          <div className="w-full h-full flex items-center justify-center">
            <Package className="w-12 h-12 text-line" />
          </div>
        )}
        <span className="absolute top-3 right-3 p-1.5 bg-white/90 rounded-full text-muted">
          <ExternalLink className="w-3.5 h-3.5" />
        </span>
      </div>
      <div className="p-4 flex-1 flex flex-col">
        <p className="text-xs text-muted inline-flex items-center gap-1 mb-1.5 truncate">
          <Store className="w-3 h-3 shrink-0" />
          {product.site_title}
        </p>
        <h3 className="font-semibold text-ink line-clamp-2 mb-2">{product.name}</h3>
        <div className="mt-auto pt-3 border-t border-line flex items-baseline gap-2">
          <span className="text-xl font-bold text-forest tabular-nums">
            {formatNumber(price)} <span className="text-sm font-medium">{product.currency || '₫'}</span>
          </span>
          {hasSale && (
            <span className="text-xs text-muted line-through tabular-nums">
              {formatNumber(originalPrice)}
            </span>
          )}
        </div>
        <p className="text-[11px] text-muted mt-1.5">
          Mua tại đây · Tích {currencySymbol} {currencyLabel}
        </p>
      </div>
    </a>
  );
}
