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
  card: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, padding: 16, boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: '0 0 4px' },
  cardHint: { fontSize: 13, color: palette.muted, margin: '0 0 14px', lineHeight: 1.5 },
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600, transition: 'all 0.15s' },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  buttonDanger: { border: `1px solid ${palette.red}`, background: palette.red, color: '#fff' },
  buttonSmall: { padding: '5px 10px', fontSize: 12 },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  inputSmall: { padding: '6px 10px', fontSize: 13 } as React.CSSProperties,
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: `1px solid #f1f5f9`, verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  pager: { display: 'flex', gap: 10, alignItems: 'center', marginTop: 12, fontSize: 13, color: palette.muted },
  modal: { position: 'fixed' as const, top: 0, left: 0, right: 0, bottom: 0, background: 'rgba(0,0,0,0.45)', backdropFilter: 'blur(4px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000, padding: 20 },
  modalCard: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 16, width: 760, maxWidth: '95vw', maxHeight: '90vh', overflowY: 'auto', boxShadow: '0 8px 32px rgba(0,0,0,0.15)' },
  modalHeader: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '20px 24px', borderBottom: `1px solid ${palette.border}`, position: 'sticky' as const, top: 0, background: palette.card, zIndex: 1 },
  modalTitle: { fontSize: 18, fontWeight: 700, margin: 0 },
  modalBody: { padding: '20px 24px' },
  modalFooter: { display: 'flex', justifyContent: 'flex-end', gap: 10, padding: '16px 24px', borderTop: `1px solid ${palette.border}`, position: 'sticky' as const, bottom: 0, background: palette.card },
  closeBtn: { border: 'none', background: '#f1f5f9', borderRadius: 8, width: 32, height: 32, cursor: 'pointer', fontSize: 18, color: palette.muted, display: 'flex', alignItems: 'center', justifyContent: 'center' },
  formGrid: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 },
  formGroup: { display: 'flex', flexDirection: 'column', gap: 6 },
  formGroupFull: { gridColumn: '1 / -1' },
  label: { fontSize: 13, fontWeight: 600, color: palette.text },
  labelHint: { fontSize: 11, color: palette.muted, fontWeight: 400 },
  textarea: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minHeight: 80, resize: 'vertical' as const, fontFamily: 'inherit' },
  imagePreview: { width: 80, height: 80, objectFit: 'cover' as const, borderRadius: 8, border: `1px solid ${palette.border}` },
  imageUpload: { border: `1px dashed ${palette.border}`, borderRadius: 8, padding: 12, textAlign: 'center' as const, cursor: 'pointer', fontSize: 13, color: palette.muted },
  section: { marginBottom: 20 },
  sectionTitle: { fontSize: 14, fontWeight: 700, marginBottom: 12, paddingBottom: 8, borderBottom: `1px solid ${palette.border}` },
};

function statusStyle(status: string): React.CSSProperties {
  const map: Record<string, { bg: string; color: string }> = {
    active: { bg: palette.greenBg, color: palette.green },
    published: { bg: palette.greenBg, color: palette.green },
    draft: { bg: palette.amberBg, color: palette.amber },
    pending: { bg: palette.amberBg, color: palette.amber },
    locked: { bg: palette.redBg, color: palette.red },
    inactive: { bg: '#f1f5f9', color: palette.muted },
    archived: { bg: '#f1f5f9', color: palette.muted },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

interface CatalogProduct {
  id: number;
  external_id?: string | null;
  sku?: string;
  name: string;
  price?: number;
  sale_price?: number | null;
  stock?: number;
  image?: string;
  status?: string;
  source?: string;
  description?: string;
  category_refs?: string[];
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

export function BookPressCatalog({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [items, setItems] = useState<CatalogProduct[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [perPage] = useState(20);
  const [search, setSearch] = useState('');
  const [keyword, setKeyword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [editing, setEditing] = useState<CatalogProduct | null>(null);
  const [saving, setSaving] = useState(false);
  const [editForm, setEditForm] = useState({ name: '', sku: '', price: '', sale_price: '', stock: '', status: '', description: '', image: '' });

  const load = useCallback(async (targetPage: number, kw: string) => {
    if (!siteId) { setError('Không xác định được siteId.'); return; }
    setLoading(true);
    setError(null);
    try {
      const params = new URLSearchParams({ page: String(targetPage), per_page: String(perPage), keyword: kw });
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/products?${params.toString()}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      const data = payload?.data ?? payload ?? {};
      setItems(Array.isArray(data.items) ? data.items : []);
      setTotal(Number(data.total ?? 0));
      setPage(Number(data.page ?? targetPage));
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được danh sách sản phẩm.');
      setItems([]);
      setTotal(0);
    } finally { setLoading(false); }
  }, [siteId, perPage]);

  useEffect(() => { load(1, ''); }, [siteId]); // eslint-disable-line react-hooks/exhaustive-deps

  const onSearch = () => { const kw = search.trim(); setKeyword(kw); load(1, kw); };
  const goPage = (target: number) => { if (target < 1) return; load(target, keyword); };
  const totalPages = Math.max(1, Math.ceil(total / perPage));

  const openEdit = (p: CatalogProduct) => {
    setEditing(p);
    setEditForm({
      name: p.name || '',
      sku: p.sku || '',
      price: String(p.price ?? ''),
      sale_price: String(p.sale_price ?? ''),
      stock: String(p.stock ?? ''),
      status: p.status || 'active',
      description: p.description || '',
      image: p.image || '',
    });
  };

  const saveProduct = async () => {
    if (!editing || !siteId) return;
    setSaving(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/products/${editing.id}`, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          name: editForm.name.trim(),
          sku: editForm.sku.trim(),
          price: parseFloat(editForm.price) || 0,
          sale_price: editForm.sale_price ? parseFloat(editForm.sale_price) : null,
          stock: parseInt(editForm.stock) || 0,
          status: editForm.status,
          description: editForm.description,
          image: editForm.image,
        }),
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      setEditing(null);
      await load(page, keyword);
    } catch (e: any) {
      setError(e?.message ?? 'Không lưu được thay đổi.');
    } finally { setSaving(false); }
  };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Sản phẩm & Danh mục</h1>
          <p style={s.subtitle}>
            {loading ? 'Đang tải…' : `${total.toLocaleString('vi-VN')} sản phẩm trong danh mục${siteId ? ` · ${siteId}` : ''}.`}
          </p>
        </div>
      </div>

      <div style={s.card}>
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input
            style={{ ...s.input, flex: 1 }}
            placeholder="Tìm theo tên, SKU..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => { if (e.key === 'Enter') onSearch(); }}
          />
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={onSearch} disabled={loading}>Tìm</button>
        </div>
        {error && !editing && (
          <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 12, whiteSpace: 'normal' }}>
            {error}
          </div>
        )}
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={s.th}>ID</th><th style={s.th}>Ảnh</th><th style={s.th}>Tên sản phẩm</th><th style={s.th}>SKU</th>
              <th style={s.th}>Giá</th><th style={s.th}>Tồn kho</th><th style={s.th}>Nguồn</th><th style={s.th}>Trạng thái</th><th style={s.th}>Thao tác</th>
            </tr></thead>
            <tbody>
              {items.map((p) => (
                <tr key={p.id} style={{ cursor: 'pointer' }} onClick={() => openEdit(p)}>
                  <td style={s.td}>{p.id}</td>
                  <td style={s.td}>
                    {p.image ? (
                      <img src={p.image} alt="" style={{ width: 40, height: 40, objectFit: 'cover', borderRadius: 6, border: `1px solid ${palette.border}` }} />
                    ) : '—'}
                  </td>
                  <td style={s.td}><strong>{p.name}</strong></td>
                  <td style={s.td}><code>{p.sku || '—'}</code></td>
                  <td style={s.td}>{(Number(p.price ?? 0)).toLocaleString('vi-VN')} ₫</td>
                  <td style={s.td}>{p.stock ?? 0}</td>
                  <td style={s.td}>{p.source || '—'}</td>
                  <td style={s.td}><span style={statusStyle(p.status || '')}>{p.status || '—'}</span></td>
                  <td style={s.td}>
                    <button style={{ ...s.button, ...s.buttonSmall, marginRight: 6 }} onClick={() => {
                      const extId = p.external_id || p.id;
                      const seg = p.slug ? `${p.slug}-${extId}.html` : `${extId}.html`;
                      window.open(`/bookpress/${siteId}/product/${seg}`, '_blank');
                    }}>
                      Xem
                    </button>
                    <button style={{ ...s.button, ...s.buttonSmall }} onClick={() => openEdit(p)} disabled={loading}>
                      Sửa
                    </button>
                  </td>
                </tr>
              ))}
              {!loading && items.length === 0 && (
                <tr><td colSpan={9} style={s.empty}>Chưa có sản phẩm nào.</td></tr>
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

      {editing && (
        <div style={s.modal} onClick={() => !saving && setEditing(null)}>
          <div style={s.modalCard} onClick={(e) => e.stopPropagation()}>
            <div style={s.modalHeader}>
              <div>
                <h3 style={s.modalTitle}>Chỉnh sửa sản phẩm</h3>
                <span style={{ fontSize: 12, color: palette.muted }}>#{editing.id} · {editing.sku || 'Không có SKU'}</span>
              </div>
              <button style={s.closeBtn} onClick={() => !saving && setEditing(null)} disabled={saving}>✕</button>
            </div>

            <div style={s.modalBody}>
              {error && (
                <div style={{ ...s.badge, background: palette.redBg, color: palette.red, marginBottom: 16, whiteSpace: 'normal' }}>
                  {error}
                </div>
              )}

              {/* Section: Thông tin cơ bản */}
              <div style={s.section}>
                <div style={s.sectionTitle}>Thông tin cơ bản</div>
                <div style={s.formGrid}>
                  <div style={{ ...s.formGroup, ...s.formGroupFull }}>
                    <label style={s.label}>Tên sản phẩm <span style={{ color: palette.red }}>*</span></label>
                    <input
                      style={s.input}
                      value={editForm.name}
                      onChange={(e) => setEditForm({ ...editForm, name: e.target.value })}
                      placeholder="Nhập tên sản phẩm"
                      autoFocus
                    />
                  </div>
                  <div style={s.formGroup}>
                    <label style={s.label}>SKU</label>
                    <input
                      style={s.input}
                      value={editForm.sku}
                      onChange={(e) => setEditForm({ ...editForm, sku: e.target.value })}
                      placeholder="Mã SKU"
                    />
                  </div>
                  <div style={s.formGroup}>
                    <label style={s.label}>Trạng thái</label>
                    <select
                      style={{ ...s.input, cursor: 'pointer' }}
                      value={editForm.status}
                      onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}
                    >
                      <option value="active">Đang bán</option>
                      <option value="inactive">Ngừng bán</option>
                      <option value="draft">Nháp</option>
                      <option value="pending">Chờ duyệt</option>
                    </select>
                  </div>
                </div>
              </div>

              {/* Section: Giá & Tồn kho */}
              <div style={s.section}>
                <div style={s.sectionTitle}>Giá & Tồn kho</div>
                <div style={s.formGrid}>
                  <div style={s.formGroup}>
                    <label style={s.label}>Giá bán <span style={{ color: palette.red }}>*</span></label>
                    <div style={{ position: 'relative' }}>
                      <input
                        style={s.input}
                        type="number"
                        min="0"
                        step="1000"
                        value={editForm.price}
                        onChange={(e) => setEditForm({ ...editForm, price: e.target.value })}
                        placeholder="0"
                      />
                      <span style={{ position: 'absolute', right: 12, top: '50%', transform: 'translateY(-50%)', color: palette.muted, fontSize: 13 }}>₫</span>
                    </div>
                  </div>
                  <div style={s.formGroup}>
                    <label style={s.label}>Giá khuyến mãi</label>
                    <div style={{ position: 'relative' }}>
                      <input
                        style={s.input}
                        type="number"
                        min="0"
                        step="1000"
                        value={editForm.sale_price}
                        onChange={(e) => setEditForm({ ...editForm, sale_price: e.target.value })}
                        placeholder="0"
                      />
                      <span style={{ position: 'absolute', right: 12, top: '50%', transform: 'translateY(-50%)', color: palette.muted, fontSize: 13 }}>₫</span>
                    </div>
                  </div>
                  <div style={s.formGroup}>
                    <label style={s.label}>Tồn kho</label>
                    <input
                      style={s.input}
                      type="number"
                      min="0"
                      value={editForm.stock}
                      onChange={(e) => setEditForm({ ...editForm, stock: e.target.value })}
                      placeholder="0"
                    />
                  </div>
                </div>
              </div>

              {/* Section: Hình ảnh */}
              <div style={s.section}>
                <div style={s.sectionTitle}>Hình ảnh</div>
                <div style={{ display: 'flex', gap: 16, alignItems: 'flex-start' }}>
                  {editForm.image && (
                    <img src={editForm.image} alt="Preview" style={s.imagePreview} />
                  )}
                  <div style={{ ...s.formGroup, flex: 1 }}>
                    <label style={s.label}>URL hình ảnh</label>
                    <input
                      style={s.input}
                      value={editForm.image}
                      onChange={(e) => setEditForm({ ...editForm, image: e.target.value })}
                      placeholder="https://..."
                    />
                    <span style={{ fontSize: 11, color: palette.muted }}>Dán URL hình ảnh sản phẩm</span>
                  </div>
                </div>
              </div>

              {/* Section: Mô tả */}
              <div style={s.section}>
                <div style={s.sectionTitle}>Mô tả</div>
                <div style={s.formGroup}>
                  <textarea
                    style={s.textarea}
                    value={editForm.description}
                    onChange={(e) => setEditForm({ ...editForm, description: e.target.value })}
                    placeholder="Nhập mô tả sản phẩm..."
                    rows={4}
                  />
                </div>
              </div>
            </div>

            <div style={s.modalFooter}>
              <button style={s.button} onClick={() => !saving && setEditing(null)} disabled={saving}>
                Hủy
              </button>
              <button style={{ ...s.button, ...s.buttonPrimary }} onClick={saveProduct} disabled={saving}>
                {saving ? 'Đang lưu…' : 'Lưu thay đổi'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}