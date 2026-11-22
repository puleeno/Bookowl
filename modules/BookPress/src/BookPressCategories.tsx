import React, { useCallback, useEffect, useMemo, useState } from 'react';

const palette = {
  bg: '#f8fafc',
  card: '#ffffff',
  border: '#e2e8f0',
  text: '#0f172a',
  muted: '#64748b',
  primary: '#2563eb',
  primaryBg: '#eff6ff',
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
  buttonDanger: { border: `1px solid ${palette.red}`, background: palette.red, color: '#fff' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  select: { border: `1px solid ${palette.border}`, borderRadius: 8, padding: '8px 12px', fontSize: 13, background: '#fff', color: palette.text } as React.CSSProperties,
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '9px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'middle' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  toggle: { border: 'none', background: 'transparent', cursor: 'pointer', width: 22, height: 22, padding: 0, fontSize: 13, lineHeight: '22px', color: palette.muted, flexShrink: 0 },
  nameCell: { display: 'flex', alignItems: 'center', gap: 6 },
  childCount: { fontSize: 11, color: palette.muted, background: '#f1f5f9', borderRadius: 999, padding: '1px 8px', marginLeft: 4 },
  modal: { position: 'fixed' as const, top: 0, left: 0, right: 0, bottom: 0, background: 'rgba(0,0,0,0.4)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 },
  modalCard: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, padding: 24, width: 480, maxWidth: '90vw', boxShadow: '0 4px 16px rgba(0,0,0,0.1)' },
  modalTitle: { fontSize: 18, fontWeight: 700, margin: '0 0 16px' },
  formGroup: { marginBottom: 14 },
  label: { display: 'block', fontSize: 13, fontWeight: 600, marginBottom: 4, color: palette.text },
};

function activeStyle(active: boolean): React.CSSProperties {
  return { ...s.badge, ...(active ? { background: palette.greenBg, color: palette.green } : { background: '#f1f5f9', color: palette.muted }) };
}

interface Category {
  id: number;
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
  const [editing, setEditing] = useState<Category | null>(null);
  const [editName, setEditName] = useState('');
  const [editParent, setEditParent] = useState('');
  const [editSort, setEditSort] = useState(0);
  const [editActive, setEditActive] = useState(true);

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
  }, [load]);

  const toggle = (key: string) => {
    setCollapsed((prev) => {
      const next = new Set(prev);
      if (next.has(key)) next.delete(key); else next.add(key);
      return next;
    });
  };

  const allRows = useMemo(() => flattenTree(tree), [tree]);

  const nodeKey = (node: Category): string => String(node.id);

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

    const keep = new Set<string>();
    const markAncestors = (nodes: Category[]): boolean => {
      let anyMatch = false;
      for (const node of nodes) {
        const key = nodeKey(node);
        const children = Array.isArray(node.children) ? node.children : [];
        const selfMatch = node.name.toLowerCase().includes(kw);
        const childMatch = markAncestors(children);
        if (selfMatch || childMatch) {
          keep.add(key);
          anyMatch = true;
        }
      }
      return anyMatch;
    };
    markAncestors(tree);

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

  const openEdit = (cat: Category) => {
    setEditing(cat);
    setEditName(cat.name);
    setEditParent(cat.parent_id || '');
    setEditSort(cat.sort_order ?? 0);
    setEditActive(!!cat.is_active);
  };

  const saveEdit = async () => {
    if (!editing || !siteId) return;
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/categories/${editing.id}`, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          name: editName.trim(),
          parent_id: editParent || null,
          sort_order: editSort,
          is_active: editActive,
        }),
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      setEditing(null);
      await load();
    } catch (e: any) {
      setError(e?.message ?? 'Không lưu được thay đổi.');
    } finally {
      setLoading(false);
    }
  };

  const toggleActive = async (cat: Category) => {
    if (!siteId) return;
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/categories/${cat.id}`, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ is_active: !cat.is_active }),
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      await load();
    } catch (e: any) {
      setError(e?.message ?? 'Không cập nhật được trạng thái.');
    } finally {
      setLoading(false);
    }
  };

  const totalCount = allRows.length;
  const flatCategories = allRows.map(r => r.node);

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Danh mục & Thương hiệu</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${totalCount.toLocaleString('vi-VN')} danh mục (phân cấp)${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
        <div style={s.row}>
          <button
            style={s.button}
            onClick={() => setCollapsed(collapsed.size > 0 ? new Set() : new Set(allRows.filter(r => r.hasChildren).map(r => nodeKey(r.node))))}
            disabled={loading}
          >
            {collapsed.size > 0 ? 'Mở tất cả' : 'Thu gọn tất cả'}
          </button>
        </div>
      </div>

      <div style={s.card}>
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input
            style={{ ...s.input, flex: 1, minWidth: 200 }}
            placeholder="Tìm theo tên..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        {error && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={{ ...s.th, width: '50%' }}>Tên danh mục</th>
              <th style={s.th}>Danh mục cha</th><th style={s.th}>Thứ tự</th>
              <th style={s.th}>Trạng thái</th><th style={s.th}>Thao tác</th>
            </tr></thead>
            <tbody>
              {visibleRows.map(({ node, depth, hasChildren }) => {
                const key = nodeKey(node);
                const isCollapsed = collapsed.has(key);
                const parentName = node.parent_id ? flatCategories.find(c => String(c.id) === String(node.parent_id))?.name : null;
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
                    <td style={s.td}>{parentName || '—'}</td>
                    <td style={s.td}>{node.sort_order ?? 0}</td>
                    <td style={s.td}>
                      <button
                        style={{ ...activeStyle(!!node.is_active), border: 'none', cursor: 'pointer' }}
                        onClick={() => toggleActive(node)}
                        disabled={loading}
                        title={node.is_active ? 'Click để vô hiệu hóa' : 'Click để kích hoạt'}
                      >
                        {node.is_active ? 'active' : 'inactive'}
                      </button>
                    </td>
                    <td style={s.td}>
                      <button style={{ ...s.button, fontSize: 12, padding: '4px 10px' }} onClick={() => openEdit(node)} disabled={loading}>
                        Sửa
                      </button>
                    </td>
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

      {editing && (
        <div style={s.modal} onClick={() => setEditing(null)}>
          <div style={s.modalCard} onClick={(e) => e.stopPropagation()}>
            <h3 style={s.modalTitle}>Chỉnh sửa danh mục</h3>
            <div style={s.formGroup}>
              <label style={s.label}>Tên danh mục</label>
              <input
                style={s.input}
                value={editName}
                onChange={(e) => setEditName(e.target.value)}
                placeholder="Nhập tên danh mục"
              />
            </div>
            <div style={s.formGroup}>
              <label style={s.label}>Danh mục cha</label>
              <select
                style={{ ...s.select, width: '100%' }}
                value={editParent}
                onChange={(e) => setEditParent(e.target.value)}
              >
                <option value="">— Không có (danh mục gốc) —</option>
                {flatCategories.filter(c => c.id !== editing.id).map(c => (
                  <option key={c.id} value={String(c.id)}>{c.name}</option>
                ))}
              </select>
            </div>
            <div style={s.formGroup}>
              <label style={s.label}>Thứ tự</label>
              <input
                style={s.input}
                type="number"
                value={editSort}
                onChange={(e) => setEditSort(parseInt(e.target.value) || 0)}
              />
            </div>
            <div style={s.formGroup}>
              <label style={s.label}>
                <input
                  type="checkbox"
                  checked={editActive}
                  onChange={(e) => setEditActive(e.target.checked)}
                  style={{ marginRight: 8 }}
                />
                Kích hoạt
              </label>
            </div>
            <div style={{ ...s.row, justifyContent: 'flex-end', marginTop: 20 }}>
              <button style={s.button} onClick={() => setEditing(null)} disabled={loading}>
                Hủy
              </button>
              <button style={{ ...s.button, ...s.buttonPrimary }} onClick={saveEdit} disabled={loading}>
                {loading ? 'Đang lưu…' : 'Lưu'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}