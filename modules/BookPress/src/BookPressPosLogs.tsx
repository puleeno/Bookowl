import React, { useCallback, useEffect, useState } from 'react';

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
  blue: '#1d4ed8',
  blueBg: '#dbeafe',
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
  buttonDanger: { border: `1px solid ${palette.red}`, background: palette.red, color: '#fff' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minWidth: 180 } as React.CSSProperties,
  select: { border: `1px solid ${palette.border}`, borderRadius: 8, padding: '8px 12px', fontSize: 13, background: '#fff', color: palette.text } as React.CSSProperties,
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13, fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace' },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '8px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  pager: { display: 'flex', gap: 10, alignItems: 'center', marginTop: 12, fontSize: 13, color: palette.muted },
};

const LEVEL_MAP: Record<string, { bg: string; color: string }> = {
  info: { bg: palette.blueBg, color: palette.blue },
  warn: { bg: palette.amberBg, color: palette.amber },
  error: { bg: palette.redBg, color: palette.red },
};

function levelStyle(level: string): React.CSSProperties {
  return { ...s.badge, ...(LEVEL_MAP[level] ?? { bg: '#f1f5f9', color: palette.muted }) };
}

const CATEGORY_LABEL: Record<string, string> = {
  system: 'Hệ thống',
  batch: 'Batch',
  item: 'Item',
};

interface LogRow {
  id: string;
  level: string;
  category: string;
  platform: string;
  resource: string;
  message: string;
  created_at: number;
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

export function BookPressPosLogs({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [items, setItems] = useState<LogRow[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [perPage] = useState(50);
  const [level, setLevel] = useState('');
  const [category, setCategory] = useState('');
  const [resource, setResource] = useState('');
  const [search, setSearch] = useState('');
  const [keyword, setKeyword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [clearing, setClearing] = useState(false);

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
        level,
        category,
        resource,
      });
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/logs?${params.toString()}`, {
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
      setPage(Number(data.page ?? targetPage));
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được nhật ký.');
      setItems([]);
      setTotal(0);
    } finally {
      setLoading(false);
    }
  }, [siteId, perPage, level, category, resource]);

  useEffect(() => {
    load(1, '');
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [siteId, level, category, resource]);

  const onSearch = () => {
    const kw = search.trim();
    setKeyword(kw);
    load(1, kw);
  };

  const goPage = (target: number) => {
    if (target < 1) return;
    load(target, keyword);
  };

  const clearLogs = async () => {
    if (!siteId) return;
    if (!window.confirm('Xoá toàn bộ nhật ký đồng bộ? Thao tác này không thể hoàn tác.')) return;
    setClearing(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/logs`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      const deleted = Number(payload?.data?.deleted ?? 0);
      load(1, '');
    } catch (e: any) {
      setError(e?.message ?? 'Không xoá được nhật ký.');
    } finally {
      setClearing(false);
    }
  };

  const totalPages = Math.max(1, Math.ceil(total / perPage));

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Nhật ký đồng bộ</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${total.toLocaleString('vi-VN')} bản ghi nhật ký${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
        <button style={{ ...s.button, ...s.buttonDanger }} onClick={clearLogs} disabled={clearing}>
          {clearing ? 'Đang xoá…' : 'Xoá toàn bộ nhật ký'}
        </button>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Nhật ký hoạt động</p>
        <p style={s.cardHint}>Ghi lại mọi hoạt động đồng bộ: hệ thống (job), batch (trang), item (từng bản ghi). Dùng bộ lọc để thu hẹp.</p>
        {error && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={{ ...s.row, marginBottom: 12 }}>
          <select style={s.select} value={level} onChange={(e) => setLevel(e.target.value)}>
            <option value="">Tất cả mức</option>
            <option value="info">info</option>
            <option value="warn">warn</option>
            <option value="error">error</option>
          </select>
          <select style={s.select} value={category} onChange={(e) => setCategory(e.target.value)}>
            <option value="">Tất cả loại</option>
            <option value="system">Hệ thống</option>
            <option value="batch">Batch</option>
            <option value="item">Item</option>
          </select>
          <select style={s.select} value={resource} onChange={(e) => setResource(e.target.value)}>
            <option value="">Tất cả resource</option>
            <option value="products">products</option>
            <option value="orders">orders</option>
            <option value="categories">categories</option>
          </select>
          <input
            style={{ ...s.input, flex: 1 }}
            placeholder="Tìm trong nội dung..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => { if (e.key === 'Enter') onSearch(); }}
          />
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={onSearch} disabled={loading}>Tìm</button>
        </div>
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={{ ...s.th, width: 140 }}>Thời gian</th><th style={s.th}>Mức</th><th style={s.th}>Loại</th>
              <th style={s.th}>Resource</th><th style={s.th}>Nội dung</th>
            </tr></thead>
            <tbody>
              {items.map((row) => (
                <tr key={row.id}>
                  <td style={s.td}>{row.created_at ? new Date(row.created_at * 1000).toLocaleString('vi-VN') : '—'}</td>
                  <td style={s.td}><span style={levelStyle(row.level)}>{row.level}</span></td>
                  <td style={s.td}>{CATEGORY_LABEL[row.category] ?? row.category}</td>
                  <td style={s.td}>{row.resource || '—'}</td>
                  <td style={s.td}>{row.message}</td>
                </tr>
              ))}
              {!loading && items.length === 0 && (
                <tr><td colSpan={5} style={s.empty}>Chưa có nhật ký nào. Chạy đồng bộ: <code>php witals nhanh:import --user=1</code></td></tr>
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