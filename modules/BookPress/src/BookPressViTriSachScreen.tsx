import React, { useCallback, useEffect, useState } from 'react';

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
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  buttonDanger: { border: '1px solid #fecaca', background: '#fff', color: palette.red },
  buttonSecondary: { border: `1px solid ${palette.border}`, background: '#fff', color: '#334155' },
  small: { padding: '6px 10px', fontSize: 12 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  alert: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent' },
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: '1px solid #f1f5f9', verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  mono: { fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' } as React.CSSProperties,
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
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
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
  return payload as T;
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
}: {
  title: string;
  hint?: string;
  columns: { key: string; label: string; render?: (v: any, row: T) => React.ReactNode }[];
  fetchItems: (businessId: string) => Promise<T[]>;
  createItem: (businessId: string, data: any) => Promise<any>;
  updateItem: (businessId: string, id: string, data: any) => Promise<any>;
  deleteItem: (businessId: string, id: string) => Promise<boolean>;
  itemId: (row: T) => string;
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

export function BookPressViTriSachScreen({ siteState }: { siteState: any }) {
  const [tab, setTab] = useState<'positions' | 'titles' | 'copies'>('positions');

  const tabs = [
    { key: 'positions' as const, label: 'Ô kệ (positions)' },
    { key: 'titles' as const, label: 'Đầu sách (titles)' },
    { key: 'copies' as const, label: 'Quyển sách (copies)' },
  ];

  const siteId = siteState?.siteId || 'default';

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Quản lý vị trí sách trong kho</h1>
          <p style={s.subtitle}>Quản lý ô trên kệ, đầu sách (tên + tác giả + NXB + năm xuất bản) và quyển sách. Các lô sách cùng đầu sách sẽ được đặt cùng ô.</p>
        </div>
        <div style={s.row}>
          <span style={statusStyle('active')}>Kho: {siteId}</span>
        </div>
      </div>

      <div style={s.tabs}>
        {tabs.map((t) => (
          <button key={t.key} style={tab === t.key ? { ...s.tab, ...s.tabOn } : s.tab} onClick={() => setTab(t.key)}>{t.label}</button>
        ))}
      </div>

      {tab === 'positions' && (
        <QueryTable
          title="Danh sách ô kệ"
          hint="Mỗi ô gắn nhãn mã code (vd: A-01-05), có thể ghi kệ/hàng/cột/kho và sức chứa."
          columns={[
            { key: 'code', label: 'Mã ô' },
            { key: 'shelf', label: 'Kệ' },
            { key: 'row', label: 'Hàng' },
            { key: 'column_', label: 'Cột' },
            { key: 'warehouse', label: 'Kho' },
            { key: 'capacity', label: 'Sức chứa' },
            { key: 'status', label: 'Trạng thái', render: (v) => <span style={statusStyle(String(v))}>{v}</span> },
          ]}
          fetchItems={(businessId) => request<{ items: any[]; total: number }>(`${API}/positions?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/positions`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/positions/${encodeURIComponent(id)}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request<boolean>(`${API}/positions/${encodeURIComponent(id)}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.code}
        />
      )}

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
            { key: 'position_code', label: 'Mã ô', render: (v, row) => <span style={s.mono}>{v || 'Chưa gán ô'}</span> },
            { key: 'status', label: 'Trạng thái', render: (v) => <span style={statusStyle(String(v))}>{v}</span> },
          ]}
          fetchItems={(businessId) => request<{ items: any[]; total: number }>(`${API}/titles?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/titles`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/titles/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request<boolean>(`${API}/titles/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
        />
      )}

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
          fetchItems={(businessId) => request<{ items: any[]; total: number }>(`${API}/copies?business_id=${encodeURIComponent(businessId)}`).then((r) => r.items ?? [])}
          createItem={(businessId, data) => request(`${API}/copies`, { method: 'POST', body: JSON.stringify(data) })}
          updateItem={(businessId, id, data) => request(`${API}/copies/${id}`, { method: 'PUT', body: JSON.stringify(data) })}
          deleteItem={(businessId, id) => request<boolean>(`${API}/copies/${id}`, { method: 'DELETE' }).then((r) => r.deleted === true)}
          itemId={(row) => row.id}
        />
      )}
    </div>
  );
}
