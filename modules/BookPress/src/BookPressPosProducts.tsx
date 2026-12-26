import React, { useCallback, useEffect, useState } from 'react';
import { bpApiUrl } from './urls';

const palette = {
  bg: '#f8fafc',
  card: '#ffffff',
  border: '#e2e8f0',
  text: '#0f172a',
  muted: '#64748b',
  primary: '#2563eb',
  green: '#15803d',
  greenBg: '#dcfce7',
  amber: '#b45309',
  amberBg: '#fef3c7',
  red: '#b91c1c',
  redBg: '#fee2e2',
};

const s: Record<string, React.CSSProperties> = {
  page: { padding: 24, display: 'flex', flexDirection: 'column', gap: 16, color: palette.text, fontFamily: 'Inter, system-ui, sans-serif', background: palette.bg, minHeight: '100%' },
  hero: { display: 'flex', justifyContent: 'space-between', gap: 16, alignItems: 'flex-start', flexWrap: 'wrap' },
  title: { fontSize: 22, fontWeight: 700, margin: 0 },
  subtitle: { color: palette.muted, fontSize: 13, margin: '6px 0 0', lineHeight: 1.5 },
  card: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, padding: 16, boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: '0 0 4px' },
  cardHint: { fontSize: 13, color: palette.muted, margin: '0 0 14px', lineHeight: 1.5 },
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minWidth: 200 } as React.CSSProperties,
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '9px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  pager: { display: 'flex', gap: 10, alignItems: 'center', marginTop: 12, fontSize: 13, color: palette.muted },
  stats: { display: 'flex', gap: 12, flexWrap: 'wrap', marginTop: 12 },
  stat: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: '8px 14px', fontSize: 13 },
};

function linkStyle(linked: boolean, conflict: boolean): React.CSSProperties {
  if (conflict) return { ...s.badge, background: palette.redBg, color: palette.red };
  if (linked) return { ...s.badge, background: palette.greenBg, color: palette.green };
  return { ...s.badge, background: palette.amberBg, color: palette.amber };
}

interface LinkRow {
  local_id: string;
  external_id: string;
  name: string;
  sku: string;
  linked: boolean;
  conflict: boolean;
  conflict_count: number;
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

export function BookPressPosProducts({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [items, setItems] = useState<LinkRow[]>([]);
  const [total, setTotal] = useState(0);
  const [conflicts, setConflicts] = useState(0);
  const [page, setPage] = useState(1);
  const [perPage] = useState(50);
  const [search, setSearch] = useState('');
  const [keyword, setKeyword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async (targetPage: number, kw: string) => {
    if (!siteId) {
      setError('Không xác định được siteId.');
      return;
    }
    setLoading(true);
    setError(null);
    try {
      const params = new URLSearchParams({
        page: String(targetPage),
        per_page: String(perPage),
        keyword: kw,
      });
      const res = await fetch(bpApiUrl(`/catalog/product-links?${params.toString()}`), {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      const data = payload?.data ?? payload ?? {};
      setItems(Array.isArray(data.items) ? data.items : []);
      setTotal(Number(data.total ?? 0));
      setConflicts(Number(data.conflicts ?? 0));
      setPage(Number(data.page ?? targetPage));
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được liên kết sản phẩm.');
      setItems([]);
      setTotal(0);
      setConflicts(0);
    } finally {
      setLoading(false);
    }
  }, [siteId, perPage]);

  useEffect(() => {
    load(1, '');
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [siteId]);

  const onSearch = () => {
    const kw = search.trim();
    setKeyword(kw);
    load(1, kw);
  };

  const goPage = (target: number) => {
    if (target < 1) return;
    load(target, keyword);
  };

  const totalPages = Math.max(1, Math.ceil(total / perPage));

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Liên kết Sản phẩm (BookOwl ↔ Nhanh.vn)</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${total.toLocaleString('vi-VN')} liên kết${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Bảng liên kết ID</p>
        <p style={s.cardHint}>
          Mỗi dòng là một sản phẩm BookOwl (UUID nội bộ) liên kết với một ID sản phẩm Nhanh.vn.
          Dùng để đồng bộ và phát hiện conflict trước khi đẩy dữ liệu.
        </p>
        {error && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input
            style={{ ...s.input, flex: 1 }}
            placeholder="Tìm theo tên, SKU, ID Nhanh..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => { if (e.key === 'Enter') onSearch(); }}
          />
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={onSearch} disabled={loading}>Tìm</button>
        </div>

        {conflicts > 0 && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            ⚠ Phát hiện {conflicts} ID Nhanh.vn bị trùng (nhiều sản phẩm BookOwl cùng trỏ về một ID) — cần xử lý trước khi đồng bộ.
          </div>
        )}

        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={s.th}>UUID BookOwl</th><th style={s.th}>ID Nhanh.vn</th><th style={s.th}>Tên sản phẩm</th>
              <th style={s.th}>SKU</th><th style={s.th}>Trạng thái liên kết</th>
            </tr></thead>
            <tbody>
              {items.map((row) => (
                <tr key={row.local_id}>
                  <td style={s.td}><code>{row.local_id || '—'}</code></td>
                  <td style={s.td}><code>{row.external_id || '—'}</code></td>
                  <td style={s.td}><strong>{row.name}</strong></td>
                  <td style={s.td}>{row.sku || '—'}</td>
                  <td style={s.td}>
                    <span style={linkStyle(row.linked, row.conflict)}>
                      {row.conflict ? `conflict ×${row.conflict_count}` : row.linked ? 'đã liên kết' : 'chưa liên kết'}
                    </span>
                  </td>
                </tr>
              ))}
              {!loading && items.length === 0 && (
                <tr><td colSpan={5} style={s.empty}>{search.trim() ? 'Không tìm thấy liên kết phù hợp.' : 'Chưa có sản phẩm nào.'}</td></tr>
              )}
            </tbody>
          </table>
        </div>
        {total > 0 && (
          <div style={s.pager}>
            <button style={s.button} onClick={() => goPage(page - 1)} disabled={loading || page <= 1}>‹ Trước</button>
            <span>Trang {page} / {totalPages}</span>
            <button style={s.button} onClick={() => goPage(page + 1)} disabled={loading || page >= totalPages}>Sau ›</button>
          </div>
        )}
      </div>
    </div>
  );
}