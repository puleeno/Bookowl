import React, { useCallback, useEffect, useRef, useState } from 'react';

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
  slate: '#334155',
  indigo: '#4338ca',
  indigoBg: '#eef2ff',
};

const s: Record<string, React.CSSProperties> = {
  page: { padding: 24, display: 'flex', flexDirection: 'column', gap: 16, color: palette.text, fontFamily: 'Inter, system-ui, sans-serif', background: palette.bg, minHeight: '100%' },
  hero: { display: 'flex', justifyContent: 'space-between', gap: 16, alignItems: 'flex-start', flexWrap: 'wrap' },
  title: { fontSize: 22, fontWeight: 700, margin: 0 },
  subtitle: { color: palette.muted, fontSize: 13, margin: '6px 0 0', lineHeight: 1.5 },
  tabs: { display: 'flex', gap: 8, flexWrap: 'wrap', borderBottom: `1px solid ${palette.border}`, paddingBottom: 10 },
  tab: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.slate, borderRadius: 999, padding: '7px 14px', fontSize: 13, fontWeight: 600, cursor: 'pointer' },
  tabOn: { border: `1px solid ${palette.primary}`, background: palette.primaryBg, color: palette.primary },
  card: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, padding: 16, boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: '0 0 4px' },
  cardHint: { fontSize: 13, color: palette.muted, margin: '0 0 14px', lineHeight: 1.5 },
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 12 },
  stat: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: '12px 14px' },
  statValue: { fontSize: 22, fontWeight: 700, lineHeight: 1.1 },
  statLabel: { fontSize: 12, color: palette.muted, marginTop: 4 },
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  field: { display: 'flex', flexDirection: 'column', gap: 6 },
  label: { fontSize: 12, fontWeight: 600, color: '#334155' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  select: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  textarea: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minHeight: 80 } as React.CSSProperties,
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  buttonDanger: { border: '1px solid #fecaca', background: '#fff', color: palette.red },
  buttonSecondary: { border: `1px solid ${palette.border}`, background: '#fff', color: '#334155' },
  buttonOutline: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 12px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonOutlineActive: { border: `1px solid ${palette.primary}`, background: palette.primaryBg, color: palette.primary },
  buttonIndigo: { border: `1px solid ${palette.indigo}`, background: palette.indigo, color: '#fff' },
  small: { padding: '6px 10px', fontSize: 12 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  alert: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent' },
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: '1px solid #f1f5f9', verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  mono: { fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' } as React.CSSProperties,
  treeNode: { display: 'flex', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, cursor: 'pointer', border: '1px solid transparent', transition: 'all 0.2s' },
  treeNodeHover: { background: '#f1f5f9', borderColor: '#cbd5e1' },
  treeNodeActive: { background: palette.primaryBg, borderColor: palette.primary, color: palette.primary },
  treeLeaf: { display: 'flex', alignItems: 'center', gap: 8, padding: '8px 12px', borderRadius: 8, cursor: 'pointer', border: '1px solid transparent' },
  treeLeafHover: { background: '#f1f5f9', borderColor: '#cbd5e1' },
  treeLeafActive: { background: '#f0fdf4', borderColor: '#86efac', color: palette.green },
  treeIndent: { width: 20 },
  treeConnector: { width: 1, height: '100%', background: '#e2e8f0', position: 'relative', marginLeft: 10 },
  stockRow: { display: 'flex', gap: 8, alignItems: 'center', padding: '8px 10px', borderBottom: '1px solid #f1f5f9' },
  stockLast: { borderBottom: 'none' },
};

function Alert({ ok, text }: { ok: boolean; text: string }) {
  return (
    <div style={{ ...s.alert, background: ok ? palette.greenBg : palette.redBg, color: ok ? palette.green : palette.red, borderColor: ok ? '#bbf7d0' : '#fecaca' }}>
      {text}
    </div>
  );
}

function statusStyle(status: string): React.CSSProperties {
  const map: Record<string, { bg: string; color: string }> = {
    active: { bg: palette.greenBg, color: palette.green },
    available: { bg: palette.greenBg, color: palette.green },
    inactive: { bg: '#f1f5f9', color: palette.muted },
    borrowed: { bg: palette.primaryBg, color: palette.primary },
    reserved: { bg: palette.amberBg, color: palette.amber },
    lost: { bg: palette.redBg, color: palette.red },
    out_of_stock: { bg: palette.redBg, color: palette.red },
    low_stock: { bg: palette.amberBg, color: palette.amber },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

async function request(path: string, init?: RequestInit): Promise<any> {
  const res = await fetch(path, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...init,
  });
  let payload: any = null;
  try { payload = await res.json(); } catch { payload = null; }
  if (!res.ok) {
    throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
  }
  return payload;
}

const API = '/api/admin/book-position';

function QueryTable<T extends Record<string, any>>({
  title,
  hint,
  columns,
  fetchItems,
  createItem,
  updateItem,
  deleteItem,
  itemId,
  rowActions,
}: {
  title: string;
  hint?: string;
  columns: { key: string; label: string; render?: (v: any, row: T) => React.ReactNode }[];
  fetchItems: (businessId: string) => Promise<T[]>;
  createItem: (businessId: string, data: any) => Promise<any>;
  updateItem: (businessId: string, id: string, data: any) => Promise<any>;
  deleteItem: (businessId: string, id: string) => Promise<boolean>;
  itemId: (row: T) => string;
  rowActions?: (row: T) => React.ReactNode;
}) {
  const [items, setItems] = useState<T[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState<T | null>(null);
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);
  const [formData, setFormData] = useState<Record<string, any>>({});

  const load = useCallback(async () => {
    const siteState = (window as any).__BOOKPRESS_SITE__ ?? {};
    const businessId = siteState?.siteId || 'default';
    setLoading(true); setError(null);
    try {
      const data = await fetchItems(businessId);
      setItems(Array.isArray(data) ? data : Array.isArray(data?.items) ? data.items : []);
    } catch (e: any) { setError(e?.message ?? 'Lỗi tải dữ liệu'); setItems([]); }
    finally { setLoading(false); }
  }, [fetchItems]);

  useEffect(() => { load(); }, [load]);

  const openForm = (row?: T) => {
    setEditing(row ?? null);
    setFormData(row ? { ...row } : {});
    setFormError(null);
    setFormOpen(true);
  };

  const save = async () => {
    const siteState = (window as any).__BOOKPRESS_SITE__ ?? {};
    const businessId = siteState?.siteId || 'default';
    setBusy(true); setFormError(null);
    try {
      if (editing) {
        await updateItem(businessId, itemId(editing), formData);
      } else {
        await createItem(businessId, formData);
      }
      setFormOpen(false);
      setEditing(null);
      load();
    } catch (e: any) { setFormError(e?.message ?? 'Lỗi lưu dữ liệu'); }
    finally { setBusy(false); }
  };

  const remove = async (row: T) => {
    if (!window.confirm(`Xóa "${itemId(row)}"?`)) return;
    const siteState = (window as any).__BOOKPRESS_SITE__ ?? {};
    const businessId = siteState?.siteId || 'default';
    setBusy(true);
    try {
      const ok = await deleteItem(businessId, itemId(row));
      if (ok) load();
    } catch (e: any) { setError(e?.message ?? 'Lỗi xóa dữ liệu'); }
    finally { setBusy(false); }
  };

  return (
    <div style={s.card}>
      <div style={{ ...s.hero, marginBottom: 12 }}>
        <div>
          <p style={s.cardTitle}>{title}</p>
          {hint && <p style={s.cardHint}>{hint}</p>}
        </div>
        <div style={s.row}>
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={() => openForm()}>+ Thêm mới</button>
          <button style={s.button} onClick={load}>{loading ? 'Đang tải…' : 'Làm mới'}</button>
        </div>
      </div>
      {error && <div style={{ marginBottom: 12 }}><Alert ok={false} text={error} /></div>}
      {items.length === 0 && !loading ? (
        <div style={s.empty}>Chưa có dữ liệu. Nhấn "Thêm mới" để bắt đầu.</div>
      ) : (
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              {columns.map((c) => <th key={c.key} style={s.th}>{c.label}</th>)}
              <th style={s.th}>Thao tác</th>
            </tr></thead>
            <tbody>
              {items.map((row) => (
                <tr key={itemId(row)}>
                  {columns.map((c) => (
                    <td key={c.key} style={s.td}>
                      {c.render ? c.render(c.key === 'id' ? row.id : row[c.key], row) : row[c.key]}
                    </td>
                  ))}
                  <td style={s.td}>
                    <div style={{ display: 'flex', gap: 6 }}>
                      <button style={{ ...s.button, ...s.small }} onClick={() => openForm(row)}>Sửa</button>
                      <button style={{ ...s.button, ...s.small, ...s.buttonDanger }} onClick={() => remove(row)}>Xóa</button>
                      {rowActions && rowActions(row)}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      {formOpen && (
        <div style={{ ...s.card, marginTop: 16 }}>
          <p style={s.cardTitle}>{editing ? 'Chỉnh sửa' : 'Thêm mới'} {title}</p>
          {formError && <div style={{ marginBottom: 8 }}><Alert ok={false} text={formError} /></div>}
          <form onSubmit={(e) => { e.preventDefault(); save(); }} style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
            {Object.entries(formData).map(([key, value]) => {
              const isId = key === 'id' || key === 'code' || key === 'copy_code' || key === 'title_id';
              return (
                <div key={key} style={s.field}>
                  <label style={s.label}>{key.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase())}</label>
                  {isId ? (
                    <input style={s.input} type="text" readOnly value={value ?? ''} />
                  ) : (
                    <input style={s.input} type="text" value={value ?? ''} onChange={(e) => setFormData({ ...formData, [key]: e.target.value })} />
                  )}
                </div>
              );
            })}
            <div style={s.row}>
              <button type="submit" style={{ ...s.button, ...s.buttonPrimary }} disabled={busy}>{busy ? 'Đang xử lý…' : editing ? 'Cập nhật' : 'Tạo mới'}</button>
              <button type="button" style={s.button} onClick={() => setFormOpen(false)}>Hủy</button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}

function ProductSearch({
  businessId,
  onSelect,
}: {
  businessId: string;
  onSelect: (product: any) => void;
}) {
  const [keyword, setKeyword] = useState('');
  const [status, setStatus] = useState('active');
  const [publisher, setPublisher] = useState('');
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(100);
  const [results, setResults] = useState<any[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const search = useCallback(async (pageNum = 1) => {
    if (!keyword.trim()) { setResults([]); setTotal(0); return; }
    setLoading(true); setError(null);
    try {
      const params = new URLSearchParams({ keyword, status, publisher, page: String(pageNum), per_page: String(perPage) });
      const data = await request(`${API}/titles/search-product?${params}`);
      setResults(Array.isArray(data?.items) ? data.items : []);
      setTotal((data?.total ?? 0));
      setPage(pageNum);
    } catch (e: any) { setError(e?.message ?? 'Lỗi tìm sách'); setResults([]); }
    finally { setLoading(false); }
  }, [keyword, status, publisher, perPage]);

  useEffect(() => {
    const t = setTimeout(() => search(1), 300);
    return () => clearTimeout(t);
  }, [keyword, status, publisher, perPage, search]);

  return (
    <div style={s.card}>
      <p style={s.cardTitle}>Tìm sách trong danh mục (sản phẩm BookPress)</p>
      <p style={s.cardHint}>Tìm sách theo tên, SKU, ISBN hoặc tác giả. Khi chọn sách, hệ thống sẽ liên kết với vị trí kho.</p>
      <div style={{ display: 'grid', gridTemplateColumns: '1fr 180px 180px auto', gap: 8, alignItems: 'end', marginBottom: 12 }}>
        <div style={s.field}>
          <label style={s.label}>Tên sách / SKU / ISBN / Tác giả</label>
          <input
            style={s.input}
            type="text"
            placeholder="Nhập tên sách…"
            value={keyword}
            onChange={(e) => setKeyword(e.target.value)}
          />
        </div>
        <div style={s.field}>
          <label style={s.label}>Trạng thái</label>
          <select style={s.select} value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="active">Còn bán</option>
            <option value="draft">Bản nháp</option>
            <option value="inactive">Ngừng bán</option>
          </select>
        </div>
        <div style={s.field}>
          <label style={s.label}>Nhà xuất bản</label>
          <input style={s.input} type="text" placeholder="NXB…" value={publisher} onChange={(e) => setPublisher(e.target.value)} />
        </div>
        <div style={s.field}>
          <label style={s.label}>Trang / kích thước</label>
          <div style={{ display: 'flex', gap: 6 }}>
            <input style={{ ...s.input, width: 90 }} type="number" min="1" value={page} onChange={(e) => setPage(Math.max(1, parseInt(e.target.value) || 1))} />
            <select style={{ ...s.select, width: 120 }} value={String(perPage)} onChange={(e) => { setPerPage(parseInt(e.target.value) || 100); setPage(1); }}>
              <option value="50">50</option>
              <option value="100">100</option>
              <option value="200">200</option>
              <option value="500">500</option>
              <option value="1000">1000</option>
            </select>
          </div>
        </div>
        <div style={s.row}>
          <button style={{ ...s.button, ...s.buttonPrimary }} disabled={loading} onClick={() => search(page)}>
            {loading ? 'Đang tìm…' : 'Tìm sách'}
          </button>
        </div>
      </div>
      {error && <div style={{ marginBottom: 8 }}><Alert ok={false} text={error} /></div>}
      {keyword.trim() && !loading && results.length === 0 && total === 0 ? (
        <div style={s.empty}>Không tìm thấy sách nào phù hợp.</div>
      ) : (
        <>
          <div style={{ marginBottom: 8, fontSize: 12, color: palette.muted }}>
            Tìm thấy <strong>{total}</strong> kết quả &nbsp;|&nbsp; Trang <strong>{page}</strong> / <strong>{Math.ceil(total / perPage)}</strong>
          </div>
          <div style={s.tableWrap}>
            <table style={s.table}>
              <thead><tr>
                <th style={s.th}>Tên sách</th>
                <th style={s.th}>Tác giả</th>
                <th style={s.th}>NXB</th>
                <th style={s.th}>Năm XB</th>
                <th style={s.th}>SKU / ISBN</th>
                <th style={s.th}>Trạng thái</th>
                <th style={s.th}>Chọn</th>
              </tr></thead>
              <tbody>
                {results.map((m) => (
                  <tr key={m.external_id}>
                    <td style={s.td}>{m.title}</td>
                    <td style={s.td}>{Array.isArray(m.authors) ? m.authors.join(', ') : m.authors}</td>
                    <td style={s.td}>{m.publisher}</td>
                    <td style={s.td}>{m.publication_year ?? '-'}</td>
                    <td style={s.td}><span style={s.mono}>{m.sku || m.isbn_13 || '-'}</span></td>
                    <td style={s.td}><span style={statusStyle(m.status)}>{m.status}</span></td>
                    <td style={s.td}>
                      <button style={{ ...s.button, ...s.buttonPrimary, padding: '4px 10px', fontSize: 12 }} onClick={() => onSelect(m)}>
                        Chọn sách này
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div style={{ ...s.row, marginTop: 8, justifyContent: 'space-between' }}>
            <div style={{ fontSize: 12, color: palette.muted }}>
              Hiển thị {results.length} / {total} sách
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <button
                style={{ ...s.button, ...s.buttonOutline }}
                disabled={page <= 1 || loading}
                onClick={() => search(page - 1)}
              >
                Trang trước
              </button>
              <button
                style={{ ...s.button, ...s.buttonPrimary }}
                disabled={page >= Math.ceil(total / perPage) || loading || results.length === 0}
                onClick={() => search(page + 1)}
              >
                Trang sau
              </button>
            </div>
          </div>
        </>
      )}
    </div>
  );
}

function TreeNode({ node, depth, activeId, onSelect }: { node: any; depth: number; activeId: string | null; onSelect: (node: any) => void }) {
  const isActive = node.id === activeId;
  const isWarehouse = node.type === 'warehouse';
  const isShelf = node.type === 'shelf';
  const isPosition = node.type === 'position';

  const hasChildren = Array.isArray(node.children) && node.children.length > 0;
  const [expanded, setExpanded] = useState(isWarehouse || isShelf);

  return (
    <div style={{ ...s.treeNode, ...(isActive ? s.treeNodeActive : {}), marginLeft: depth * 20 }}>
      <span style={s.treeIndent}></span>
      {hasChildren ? (
        <button
          style={{ border: 'none', background: 'none', cursor: 'pointer', padding: 0, fontSize: 12, color: palette.muted }}
          onClick={() => setExpanded(!expanded)}
        >
          {expanded ? '▾' : '▸'}
        </button>
      ) : (
        <span style={s.treeIndent}></span>
      )}
      <span style={s.treeConnector}></span>
      <span style={{ fontWeight: isActive ? 700 : 400, color: isWarehouse ? palette.indigo : isShelf ? palette.slate : palette.text }}>
        {isWarehouse ? '🏭 ' : isShelf ? '📦 ' : '📍 '}{node.code} - {node.name}
      </span>
      {isPosition && (
        <span style={{ marginLeft: 'auto', fontSize: 11, color: palette.muted }}>{node.capacity || 0} ô</span>
      )}
      <button
        style={{ ...s.button, ...s.small, marginLeft: 'auto' }}
        onClick={() => onSelect(node)}
      >
        {isPosition ? 'Xem tồn kho' : isShelf ? 'Xem kệ' : 'Xem kho'}
      </button>
      {hasChildren && expanded && (
        <div style={{ marginLeft: depth * 20 + 24 }}>
          {node.children.map((child: any) => (
            <TreeNode key={child.id} node={child} depth={depth + 1} activeId={activeId} onSelect={onSelect} />
          ))}
        </div>
      )}
    </div>
  );
}

export function BookPressViTriSachScreen({ siteState }: { siteState: any }) {
  const [tab, setTab] = useState<'search' | 'positions' | 'titles' | 'copies' | 'warehouses' | 'shelves' | 'tree' | 'stock'>('search');

  const siteId = siteState?.siteId || 'default';

  // Link sản phẩm BookPress đã chọn → tạo bp_titles + gán vị trí
  const [selectedProduct, setSelectedProduct] = useState<any | null>(null);
  const [positionCode, setPositionCode] = useState('');
  const [linkBusy, setLinkBusy] = useState(false);
  const [linkError, setLinkError] = useState<string | null>(null);
  const [linkOk, setLinkOk] = useState<string | null>(null);

  // Cây kho
  const [treeData, setTreeData] = useState<any[]>([]);
  const [treeLoading, setTreeLoading] = useState(false);
  const [activeNodeId, setActiveNodeId] = useState<string | null>(null);
  const [selectedNode, setSelectedNode] = useState<any | null>(null);

  // Xem tồn kho tại một ô
  const [stockPositionCode, setStockPositionCode] = useState<string | null>(null);
  const [stockItems, setStockItems] = useState<any[]>([]);
  const [stockLoading, setStockLoading] = useState(false);
  const [stockError, setStockError] = useState<string | null>(null);

  // Điều chỉnh tồn kho
  const [adjustCopyId, setAdjustCopyId] = useState<string | null>(null);
  const [adjustOperation, setAdjustOperation] = useState<'add' | 'subtract' | 'set'>('add');
  const [adjustQuantity, setAdjustQuantity] = useState(0);
  const [adjustReason, setAdjustReason] = useState('manual');
  const [adjustBusy, setAdjustBusy] = useState(false);
  const [adjustError, setAdjustError] = useState<string | null>(null);
  const [adjustOk, setAdjustOk] = useState<string | null>(null);

  const tabs = [
    { key: 'search' as const, label: 'Tìm sách & gán vị trí' },
    { key: 'warehouses' as const, label: 'Kho vật lý (warehouses)' },
    { key: 'shelves' as const, label: 'Kệ (shelves)' },
    { key: 'tree' as const, label: 'Cây kho (Composite)' },
    { key: 'positions' as const, label: 'Ô kệ (positions)' },
    { key: 'titles' as const, label: 'Đầu sách (titles)' },
    { key: 'copies' as const, label: 'Quyển sách (copies)' },
    { key: 'stock' as const, label: 'Tồn kho (Inventory)' },
  ];

  const loadTree = useCallback(async () => {
    setTreeLoading(true);
    try {
      const data = await request(`${API}/tree?business_id=${encodeURIComponent(siteId)}`);
      setTreeData(Array.isArray(data?.items) ? data.items : []);
    } catch (e: any) {
      setTreeData([]);
    } finally {
      setTreeLoading(false);
    }
  }, [siteId]);

  useEffect(() => {
    loadTree();
  }, [loadTree]);

  const handleLink = async () => {
    if (!selectedProduct) return;
    if (!positionCode.trim()) {
      setLinkError('Vui lòng nhập mã ô kệ.');
      return;
    }
    setLinkBusy(true); setLinkError(null); setLinkOk(null);
    try {
      const existing = await request(`${API}/titles?business_id=${encodeURIComponent(siteId)}`);
      const titles = Array.isArray(existing?.items) ? existing.items : [];
      const found = titles.find((t: any) => t.product_external_id === selectedProduct.external_id);

      if (found) {
        await request(`${API}/titles/${found.id}`, {
          method: 'PUT',
          body: JSON.stringify({
            title: selectedProduct.title,
            author: Array.isArray(selectedProduct.authors) ? selectedProduct.authors.join(', ') : selectedProduct.authors,
            publisher: selectedProduct.publisher,
            publication_year: selectedProduct.publication_year,
            position_code: positionCode.trim(),
            status: 'active',
            product_external_id: selectedProduct.external_id,
          }),
        });
      } else {
        await request(`${API}/titles`, {
          method: 'POST',
          body: JSON.stringify({
            title: selectedProduct.title,
            author: Array.isArray(selectedProduct.authors) ? selectedProduct.authors.join(', ') : selectedProduct.authors,
            publisher: selectedProduct.publisher,
            publication_year: selectedProduct.publication_year,
            position_code: positionCode.trim(),
            status: 'active',
            product_external_id: selectedProduct.external_id,
          }),
        });
      }
      setLinkOk('Đã liên kết sách với vị trí kho.');
      setSelectedProduct(null);
      setPositionCode('');
    } catch (e: any) {
      setLinkError(e?.message ?? 'Lỗi liên kết sách với vị trí.');
    } finally {
      setLinkBusy(false);
    }
  };

  const viewPositionStock = async (code: string) => {
    setStockPositionCode(code);
    setStockItems([]);
    setStockLoading(true);
    setStockError(null);
    try {
      const data = await request(`${API}/positions/${encodeURIComponent(code)}/stock`);
      setStockItems(Array.isArray(data?.items) ? data.items : []);
    } catch (e: any) {
      setStockError(e?.message ?? 'Lỗi lấy tồn kho');
    } finally {
      setStockLoading(false);
    }
  };

  const handleAdjustStock = async () => {
    if (!adjustCopyId) return;
    setAdjustBusy(true); setAdjustError(null); setAdjustOk(null);
    try {
      await request(`${API}/copies/${adjustCopyId}/adjust-stock`, {
        method: 'POST',
        body: JSON.stringify({
          operation: adjustOperation,
          quantity: adjustQuantity,
          reason: adjustReason,
        }),
      });
      setAdjustOk('Đã điều chỉnh tồn kho.');
      setAdjustCopyId(null);
      setAdjustQuantity(0);
    } catch (e: any) {
      setAdjustError(e?.message ?? 'Lỗi điều chỉnh tồn kho.');
    } finally {
      setAdjustBusy(false);
    }
  };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Quản lý vị trí sách trong kho</h1>
          <p style={s.subtitle}>Mô hình đa cấp: cửa hàng online → kho vật lý → kệ → ô. Tìm sách trong danh mục sản phẩm BookPress → gán vị trí → quản lý quyển sách và tồn kho.</p>
        </div>
        <div style={s.row}>
          <span style={statusStyle('active')}>Cửa hàng: {siteId}</span>
        </div>
      </div>

      <div style={s.tabs}>
        {tabs.map((t) => (
          <button key={t.key} style={tab === t.key ? { ...s.tab, ...s.tabOn } : s.tab} onClick={() => setTab(t.key)}>{t.label}</button>
        ))}
      </div>

      {/* Tab: Tìm sách & gán vị trí */}
      {tab === 'search' && (
        <>
          <ProductSearch businessId={siteId} onSelect={(m) => { setSelectedProduct(m); setTab('search'); }} />
          {selectedProduct && (
            <div style={{ ...s.card, marginTop: 16 }}>
              <p style={s.cardTitle}>Gán vị trí cho sách đã chọn</p>
              <p style={s.cardHint}>{selectedProduct.title}</p>
              <div style={s.field}>
                <label style={s.label}>Mã ô kệ (position_code)</label>
                <input style={s.input} type="text" placeholder="vd: A-01-05" value={positionCode} onChange={(e) => setPositionCode(e.target.value)} />
              </div>
              {linkError && <div style={{ marginBottom: 8 }}><Alert ok={false} text={linkError} /></div>}
              {linkOk && <div style={{ marginBottom: 8 }}><Alert ok={true} text={linkOk} /></div>}
              <div style={s.row}>
                <button style={{ ...s.button, ...s.buttonPrimary }} disabled={linkBusy || !positionCode.trim()} onClick={handleLink}>
                  {linkBusy ? 'Đang liên kết…' : 'Xác nhận gán vị trí'}
                </button>
                <button style={s.button} onClick={() => { setSelectedProduct(null); setPositionCode(''); setLinkError(null); setLinkOk(null); }}>Hủy</button>
              </div>
            </div>
          )}
        </>
      )}

      {/* Tab: Kho vật lý */}
      {tab === 'warehouses' && (
        <QueryTable
          title="Danh sách kho vật lý"
          hint="Kho vật lý là cấp cao nhất trong mô hình quản lý vị trí. Mỗi cửa hàng online có thể có nhiều kho."
          columns={[
            { key: 'code', label: 'Mã kho' },
            { key: 'name', label: 'Tên kho' },
            { key: 'type', label: 'Loại' },
            { key: 'is_active', label: 'Hoạt động', render: (v) => <span style={statusStyle(v === 1 || v === true ? 'active' : 'inactive')}>{v === 1 || v === true ? 'Có' : 'Không'}</span> },
            { key: 'is_default', label: 'Mặc định', render: (v) => <span style={statusStyle(v === 1 || v === true ? 'active' : 'inactive')}>{v === 1 || v === true ? 'Có' : 'Không'}</span> },
          ]}
          fetchItems={(businessId) => request(`${API}/warehouses?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/warehouses`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/warehouses/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request(`${API}/warehouses/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
        />
      )}

      {/* Tab: Kệ */}
      {tab === 'shelves' && (
        <QueryTable
          title="Danh sách kệ"
          hint="Kệ thuộc một kho vật lý, chứa các ô đặt sách."
          columns={[
            { key: 'code', label: 'Mã kệ' },
            { key: 'name', label: 'Tên kệ' },
            { key: 'warehouse_id', label: 'Mã kho' },
            { key: 'capacity', label: 'Sức chứa' },
            { key: 'is_active', label: 'Hoạt động', render: (v) => <span style={statusStyle(v === 1 || v === true ? 'active' : 'inactive')}>{v === 1 || v === true ? 'Có' : 'Không'}</span> },
          ]}
          fetchItems={(businessId) => request(`${API}/shelves?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/shelves`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/shelves/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request(`${API}/shelves/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
        />
      )}

      {/* Tab: Cây kho (Composite Pattern) */}
      {tab === 'tree' && (
        <div style={s.card}>
          <p style={s.cardTitle}>Cây kho đa cấp (Composite Pattern)</p>
          <p style={s.cardHint}>Cửa hàng → Kho vật lý → Kệ → Ô. Mỗi node có thể mở rộng để xem các node con.</p>
          {treeLoading ? (
            <div style={s.empty}>Đang tải cây kho…</div>
          ) : treeData.length === 0 ? (
            <div style={s.empty}>Chưa có dữ liệu kho. Hãy tạo kho và kệ trước.</div>
          ) : (
            <div style={{ ...s.tableWrap, border: 'none', padding: 0 }}>
              {treeData.map((warehouse: any) => (
                <TreeNode key={warehouse.id} node={warehouse} depth={0} activeId={activeNodeId} onSelect={(node) => {
                  setActiveNodeId(node.id);
                  setSelectedNode(node);
                  if (node.type === 'position') {
                    viewPositionStock(node.code);
                  }
                }} />
              ))}
            </div>
          )}
          {selectedNode && (
            <div style={{ marginTop: 16 }}>
              <p style={s.cardTitle}>Chi tiết: {selectedNode.code} - {selectedNode.name}</p>
              <p style={s.cardHint}>Loại: {selectedNode.type === 'warehouse' ? 'Kho vật lý' : selectedNode.type === 'shelf' ? 'Kệ' : 'Ô kệ'}</p>
              {selectedNode.type === 'position' && (
                <div style={s.field}>
                  <label style={s.label}>Mã ô</label>
                  <span style={s.mono}>{selectedNode.code}</span>
                </div>
              )}
              {selectedNode.inventory_location_id && (
                <div style={s.field}>
                  <label style={s.label}>Kho Inventory liên kết</label>
                  <span style={s.mono}>{selectedNode.inventory_location_id}</span>
                </div>
              )}
              <button style={s.button} onClick={() => { setSelectedNode(null); setActiveNodeId(null); }}>Đóng chi tiết</button>
            </div>
          )}
        </div>
      )}

      {/* Tab: Ô kệ */}
      {tab === 'positions' && (
        <QueryTable
          title="Danh sách ô kệ"
          hint="Mỗi ô gắn nhãn mã code (vd: A-01-05), thuộc kệ và kho vật lý."
          columns={[
            { key: 'code', label: 'Mã ô' },
            { key: 'shelf', label: 'Kệ (tên)' },
            { key: 'row', label: 'Hàng' },
            { key: 'column_', label: 'Cột' },
            { key: 'warehouse_id', label: 'Mã kho' },
            { key: 'shelf_id', label: 'Mã kệ' },
            { key: 'inventory_location_id', label: 'Mã kho Inventory', render: (v) => <span style={s.mono}>{v || 'Chưa liên kết kho'}</span> },
            { key: 'capacity', label: 'Sức chứa' },
            { key: 'status', label: 'Trạng thái', render: (v) => <span style={statusStyle(String(v))}>{v}</span> },
          ]}
          fetchItems={(businessId) => request(`${API}/positions?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/positions`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/positions/${encodeURIComponent(id)}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request(`${API}/positions/${encodeURIComponent(id)}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.code}
          rowActions={(row) => (
            <button style={{ ...s.button, ...s.small, ...s.buttonOutline }} onClick={() => viewPositionStock(row.code)}>
              Xem tồn kho
            </button>
          )}
        />
      )}

      {/* Tab: Đầu sách */}
      {tab === 'titles' && (
        <QueryTable
          title="Danh sách đầu sách"
          hint="Đầu sách nhóm theo tên sách + tác giả + nhà xuất bản + năm xuất bản. Mỗi đầu sách gán 1 ô kệ — các lô cùng đầu sách đặt cùng ô."
          columns={[
            { key: 'title', label: 'Tên sách' },
            { key: 'author', label: 'Tác giả' },
            { key: 'publisher', label: 'Nhà xuất bản' },
            { key: 'publication_year', label: 'Năm XB' },
            { key: 'title_code', label: 'Mã đầu sách' },
            { key: 'product_external_id', label: 'Mã sản phẩm', render: (v) => <span style={s.mono}>{v || 'Chưa liên kết sản phẩm'}</span> },
            { key: 'position_code', label: 'Mã ô', render: (v) => <span style={s.mono}>{v || 'Chưa gán ô'}</span> },
            { key: 'status', label: 'Trạng thái', render: (v) => <span style={statusStyle(String(v))}>{v}</span> },
          ]}
          fetchItems={(businessId) => request(`${API}/titles?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/titles`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/titles/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request(`${API}/titles/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
        />
      )}

      {/* Tab: Quyển sách */}
      {tab === 'copies' && (
        <QueryTable
          title="Danh sách quyển sách"
          hint="Mỗi quyển tham chiếu đến một đầu sách. Vị trí đặt được kế thừa từ đầu sách — cùng đầu sách = cùng ô."
          columns={[
            { key: 'copy_code', label: 'Mã quyển' },
            { key: 'title_id', label: 'Mã đầu sách' },
            { key: 'condition', label: 'Tình trạng' },
            { key: 'status', label: 'Trạng thái', render: (v) => <span style={statusStyle(String(v))}>{v}</span> },
          ]}
          fetchItems={(businessId) => request(`${API}/copies?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/copies`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/copies/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request(`${API}/copies/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
          rowActions={(row) => (
            <button style={{ ...s.button, ...s.small, ...s.buttonOutline }} onClick={() => {
              setAdjustCopyId(row.id);
              setAdjustOperation('add');
              setAdjustQuantity(0);
              setAdjustReason('manual');
              setAdjustError(null);
              setAdjustOk(null);
            }}>
              Điều chỉnh tồn kho
            </button>
          )}
        />
      )}

      {/* Tab: Xem tồn kho tại ô */}
      {tab === 'positions' && stockPositionCode && (
        <div style={{ ...s.card, marginTop: 16 }}>
          <div style={{ ...s.hero, marginBottom: 12 }}>
            <div>
              <p style={s.cardTitle}>Tồn kho tại ô: {stockPositionCode}</p>
              <p style={s.cardHint}>Danh sách hàng hoá đang lưu tại ô này (qua module Inventory).</p>
            </div>
            <button style={s.button} onClick={() => setStockPositionCode(null)}>Đóng</button>
          </div>
          {stockError && <div style={{ marginBottom: 8 }}><Alert ok={false} text={stockError} /></div>}
          {stockLoading ? (
            <div style={s.empty}>Đang tải tồn kho…</div>
          ) : stockItems.length === 0 ? (
            <div style={s.empty}>Không có tồn kho tại ô này.</div>
          ) : (
            <div style={s.tableWrap}>
              <table style={s.table}>
                <thead><tr>
                  <th style={s.th}>Mã kho</th>
                  <th style={s.th}>Mã biến thể</th>
                  <th style={s.th}>On hand</th>
                  <th style={s.th}>Reserved</th>
                  <th style={s.th}>Available</th>
                  <th style={s.th}>Trạng thái</th>
                </tr></thead>
                <tbody>
                  {stockItems.map((item) => (
                    <tr key={item.external_id} style={s.stockRow}>
                      <td style={s.td}>{item.location_code || item.location_id}</td>
                      <td style={s.td}><span style={s.mono}>{item.variant_option_external_id}</span></td>
                      <td style={s.td}>{item.quantity_on_hand ?? 0}</td>
                      <td style={s.td}>{item.quantity_reserved ?? 0}</td>
                      <td style={s.td}>{item.quantity_available ?? 0}</td>
                      <td style={s.td}><span style={statusStyle(item.status)}>{item.status}</span></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}

      {/* Tab: Tồn kho */}
      {tab === 'stock' && (
        <div style={s.card}>
          <p style={s.cardTitle}>Tìm tồn kho theo sách</p>
          <p style={s.cardHint}>Tìm sách trong danh mục sản phẩm BookPress, sau đó xem tồn kho tại các kho.</p>
          <div style={s.field}>
            <label style={s.label}>Tên sách / SKU / ISBN</label>
            <input style={s.input} type="text" placeholder="Nhập tên sách…" />
          </div>
          <div style={s.empty}>Chức năng tìm tồn kho theo sản phẩm BookPress đang được hoàn thiện. Sử dụng tab "Cây kho" hoặc "Ô kệ" để xem tồn kho tại từng vị trí.</div>
        </div>
      )}

      {/* Modal điều chỉnh tồn kho */}
      {adjustCopyId && (
        <div style={{ ...s.card, marginTop: 16, position: 'fixed', top: 24, right: 24, width: 400, zIndex: 1000 }}>
          <p style={s.cardTitle}>Điều chỉnh tồn kho</p>
          {adjustError && <div style={{ marginBottom: 8 }}><Alert ok={false} text={adjustError} /></div>}
          {adjustOk && <div style={{ marginBottom: 8 }}><Alert ok={true} text={adjustOk} /></div>}
          <div style={s.field}>
            <label style={s.label}>Phép toán</label>
            <select style={s.select} value={adjustOperation} onChange={(e) => setAdjustOperation(e.target.value as any)}>
              <option value="add">Cộng (add)</option>
              <option value="subtract">Trừ (subtract)</option>
              <option value="set">Đặt (set)</option>
            </select>
          </div>
          <div style={s.field}>
            <label style={s.label}>Số lượng</label>
            <input style={s.input} type="number" value={adjustQuantity} onChange={(e) => setAdjustQuantity(parseInt(e.target.value) || 0)} />
          </div>
          <div style={s.field}>
            <label style={s.label}>Lý do</label>
            <input style={s.input} type="text" value={adjustReason} onChange={(e) => setAdjustReason(e.target.value)} />
          </div>
          <div style={s.row}>
            <button style={{ ...s.button, ...s.buttonPrimary }} disabled={adjustBusy || adjustQuantity <= 0} onClick={handleAdjustStock}>
              {adjustBusy ? 'Đang xử lý…' : 'Xác nhận'}
            </button>
            <button style={s.button} onClick={() => { setAdjustCopyId(null); setAdjustError(null); setAdjustOk(null); }}>Hủy</button>
          </div>
        </div>
      )}
    </div>
  );
}
