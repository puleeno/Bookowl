import React, { useCallback, useEffect, useMemo, useState } from 'react';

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
  td: { padding: '9px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'middle' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  toggle: { border: 'none', background: 'transparent', cursor: 'pointer', width: 22, height: 22, padding: 0, fontSize: 13, lineHeight: '22px', color: palette.muted, flexShrink: 0 },
  nameCell: { display: 'flex', alignItems: 'center', gap: 6 },
  childCount: { fontSize: 11, color: palette.muted, background: '#f1f5f9', borderRadius: 999, padding: '1px 8px', marginLeft: 4 },
};

function activeStyle(active: boolean): React.CSSProperties {
  return { ...s.badge, ...(active ? { background: palette.greenBg, color: palette.green } : { background: '#f1f5f9', color: palette.muted }) };
}

interface Category {
  id: number;
  external_id?: string | null;
  name: string;
  slug?: string;
  parent_id?: string | null;
  sort_order?: number;
  is_active?: boolean | number;
  image?: string;
  children?: Category[];
}

interface FlatRow {
  node: Category;
  depth: number;
  hasChildren: boolean;
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

function flattenTree(nodes: Category[], depth = 0): FlatRow[] {
  const rows: FlatRow[] = [];
  for (const node of nodes) {
    const children = Array.isArray(node.children) ? node.children : [];
    rows.push({ node, depth, hasChildren: children.length > 0 });
    if (children.length > 0) {
      rows.push(...flattenTree(children, depth + 1));
    }
  }
  return rows;
}

export function BookPressCategories({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [tree, setTree] = useState<Category[]>([]);
  const [search, setSearch] = useState('');
  const [collapsed, setCollapsed] = useState<Set<string>>(new Set());
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!siteId) {
      setError('Không xác định được siteId.');
      return;
    }
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/categories/tree`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      const data = payload?.data ?? payload ?? {};
      setTree(Array.isArray(data.items) ? data.items : []);
      setCollapsed(new Set());
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được danh sách danh mục.');
      setTree([]);
    } finally {
      setLoading(false);
    }
  }, [siteId]);

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [siteId]);

  const toggle = (key: string) => {
    setCollapsed((prev) => {
      const next = new Set(prev);
      if (next.has(key)) next.delete(key); else next.add(key);
      return next;
    });
  };

  const allRows = useMemo(() => flattenTree(tree), [tree]);

  const nodeKey = (node: Category): string => String(node.external_id ?? node.id);

  // Filter: when searching, show matching nodes (and their ancestors so the
  // tree context is preserved); otherwise respect the collapsed set.
  const visibleRows = useMemo(() => {
    const kw = search.trim().toLowerCase();
    if (kw === '') {
      const rows: FlatRow[] = [];
      const walk = (nodes: Category[], depth: number) => {
        for (const node of nodes) {
          const children = Array.isArray(node.children) ? node.children : [];
          const key = nodeKey(node);
          rows.push({ node, depth, hasChildren: children.length > 0 });
          if (children.length > 0 && !collapsed.has(key)) {
            walk(children, depth + 1);
          }
        }
      };
      walk(tree, 0);
      return rows;
    }

    // Search: collect matching keys + ancestor keys.
    const keep = new Set<string>();
    const markAncestors = (nodes: Category[], ancestors: string[]): boolean => {
      let anyMatch = false;
      for (const node of nodes) {
        const key = nodeKey(node);
        const children = Array.isArray(node.children) ? node.children : [];
        const selfMatch = node.name.toLowerCase().includes(kw)
          || String(node.external_id ?? '').toLowerCase().includes(kw);
        const childMatch = markAncestors(children, [...ancestors, key]);
        if (selfMatch || childMatch) {
          keep.add(key);
          anyMatch = true;
        }
      }
      return anyMatch;
    };
    markAncestors(tree, []);

    const rows: FlatRow[] = [];
    const walk = (nodes: Category[], depth: number) => {
      for (const node of nodes) {
        const key = nodeKey(node);
        if (!keep.has(key)) continue;
        const children = Array.isArray(node.children) ? node.children : [];
        rows.push({ node, depth, hasChildren: children.length > 0 });
        walk(children, depth + 1);
      }
    };
    walk(tree, 0);
    return rows;
  }, [tree, collapsed, search]);

  const totalCount = allRows.length;

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Danh mục & Thương hiệu</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${totalCount.toLocaleString('vi-VN')} danh mục (phân cấp)${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Danh sách danh mục</p>
        <p style={s.cardHint}>Cây danh mục đồng bộ từ Nhanh.vn (sản phẩm & danh mục nội bộ).</p>
        {error && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input
            style={{ ...s.input, flex: 1 }}
            placeholder="Tìm theo tên hoặc mã Nhanh..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <button
            style={s.button}
            onClick={() => setCollapsed(collapsed.size > 0 ? new Set() : new Set(allRows.filter(r => r.hasChildren).map(r => nodeKey(r.node))))}
            disabled={loading}
          >
            {collapsed.size > 0 ? 'Mở tất cả' : 'Thu gọn tất cả'}
          </button>
        </div>
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={{ ...s.th, width: '45%' }}>Tên danh mục</th><th style={s.th}>Mã Nhanh</th>
              <th style={s.th}>Danh mục cha</th><th style={s.th}>Thứ tự</th><th style={s.th}>Trạng thái</th>
            </tr></thead>
            <tbody>
              {visibleRows.map(({ node, depth, hasChildren }) => {
                const key = nodeKey(node);
                const isCollapsed = collapsed.has(key);
                return (
                  <tr key={key}>
                    <td style={s.td}>
                      <div style={{ ...s.nameCell, paddingLeft: depth * 22 }}>
                        {hasChildren ? (
                          <button style={s.toggle} onClick={() => toggle(key)} aria-label={isCollapsed ? 'Mở' : 'Thu gọn'}>
                            {isCollapsed ? '▸' : '▾'}
                          </button>
                        ) : (
                          <span style={{ ...s.toggle, cursor: 'default' }}> </span>
                        )}
                        {node.image && (
                          <img src={node.image} alt="" style={{ width: 30, height: 30, objectFit: 'cover', borderRadius: 6, border: `1px solid ${palette.border}` }} />
                        )}
                        <strong style={{ fontWeight: depth === 0 ? 700 : 500 }}>{node.name}</strong>
                        {hasChildren && <span style={s.childCount}>{node.children!.length}</span>}
                      </div>
                    </td>
                    <td style={s.td}><code>{node.external_id || '—'}</code></td>
                    <td style={s.td}>{node.parent_id || '—'}</td>
                    <td style={s.td}>{node.sort_order ?? 0}</td>
                    <td style={s.td}><span style={activeStyle(!!node.is_active)}>{node.is_active ? 'active' : 'inactive'}</span></td>
                  </tr>
                );
              })}
              {!loading && visibleRows.length === 0 && (
                <tr><td colSpan={5} style={s.empty}>{search.trim() ? 'Không tìm thấy danh mục phù hợp.' : 'Chưa có danh mục nào.'}</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}