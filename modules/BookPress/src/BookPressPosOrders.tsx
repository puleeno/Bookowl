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
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minWidth: 200 } as React.CSSProperties,
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '9px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  pager: { display: 'flex', gap: 10, alignItems: 'center', marginTop: 12, fontSize: 13, color: palette.muted },
  stat: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: '8px 14px', fontSize: 13 },
};

const STATUS_MAP: Record<string, { bg: string; color: string; label: string }> = {
  draft: { bg: '#f1f5f9', color: palette.muted, label: 'Nháp' },
  pending: { bg: palette.amberBg, color: palette.amber, label: 'Chờ xử lý' },
  confirmed: { bg: palette.blueBg, color: palette.blue, label: 'Đã xác nhận' },
  processing: { bg: palette.blueBg, color: palette.blue, label: 'Đang xử lý' },
  shipped: { bg: palette.greenBg, color: palette.green, label: 'Đã giao' },
  delivered: { bg: palette.greenBg, color: palette.green, label: 'Đã nhận' },
  cancelled: { bg: palette.redBg, color: palette.red, label: 'Đã hủy' },
  returned: { bg: palette.redBg, color: palette.red, label: 'Trả hàng' },
  refunded: { bg: palette.redBg, color: palette.red, label: 'Hoàn tiền' },
};

function statusStyle(status: string): React.CSSProperties {
  const s2 = STATUS_MAP[status] ?? { bg: '#f1f5f9', color: palette.muted, label: status || '—' };
  return { ...s.badge, background: s2.bg, color: s2.color };
}

function statusLabel(status: string): string {
  return STATUS_MAP[status]?.label ?? status ?? '—';
}

interface Order {
  id: string;
  external_id: string;
  code: string;
  status: string;
  source: string;
  customer_name: string;
  customer_mobile: string;
  total_amount: number;
  item_count: number;
  created_at: number;
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

export function BookPressPosOrders({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [items, setItems] = useState<Order[]>([]);
  const [total, setTotal] = useState(0);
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
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/orders?${params.toString()}`, {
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
      setError(e?.message ?? 'Không tải được danh sách đơn hàng.');
      setItems([]);
      setTotal(0);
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
          <h1 style={s.title}>Đơn hàng (Nhanh.vn → BookOwl)</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${total.toLocaleString('vi-VN')} đơn hàng${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Danh sách đơn hàng</p>
        <p style={s.cardHint}>Đơn hàng đồng bộ từ Nhanh.vn. Đồng bộ mới: <code>php witals nhanh:import --user=1 --resources=orders</code>.</p>
        {error && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input
            style={{ ...s.input, flex: 1 }}
            placeholder="Tìm theo mã đơn, tên khách..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => { if (e.key === 'Enter') onSearch(); }}
          />
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={onSearch} disabled={loading}>Tìm</button>
        </div>
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={s.th}>Mã đơn</th><th style={s.th}>ID Nhanh</th><th style={s.th}>Khách hàng</th>
              <th style={s.th}>SĐT</th><th style={s.th}>Tổng tiền</th><th style={s.th}>SP</th>
              <th style={s.th}>Trạng thái</th><th style={s.th}>Ngày tạo</th>
            </tr></thead>
            <tbody>
              {items.map((o) => (
                <tr key={o.id}>
                  <td style={s.td}><strong>{o.code || '—'}</strong></td>
                  <td style={s.td}><code>{o.external_id || '—'}</code></td>
                  <td style={s.td}>{o.customer_name || '—'}</td>
                  <td style={s.td}>{o.customer_mobile || '—'}</td>
                  <td style={s.td}>{(o.total_amount ?? 0).toLocaleString('vi-VN')} ₫</td>
                  <td style={s.td}>{o.item_count}</td>
                  <td style={s.td}><span style={statusStyle(o.status)}>{statusLabel(o.status)}</span></td>
                  <td style={s.td}>{o.created_at ? new Date(o.created_at * 1000).toLocaleDateString('vi-VN') : '—'}</td>
                </tr>
              ))}
              {!loading && items.length === 0 && (
                <tr><td colSpan={8} style={s.empty}>
                  {search.trim() ? 'Không tìm thấy đơn hàng phù hợp.' : 'Chưa có đơn hàng nào được đồng bộ. Chạy: php witals nhanh:import --user=1 --resources=orders'}
                </td></tr>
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