import React, { useCallback, useEffect, useState } from 'react';
import { bpApiUrl } from './urls';

/**
 * BookPress screen: product audit queue (Seller Center).
 *
 * Lists the products that need attention — locked by import validation
 * (status='locked' + validation_errors) or pending audit (ai_audit=false
 * AND manual_audit=false) — and lets the store owner mark a row as
 * manually audited, which unlocks it for publishing/selling.
 *
 * Endpoints (account-scoped, ownership resolved server-side from
 * stores.owner_id):
 *   GET  /bookpress/api/audit/products?state=locked|pending|all&page=
 *   POST /bookpress/api/audit/products/{id}/unlock  {force?, activate?}
 *
 * Unlock re-validates the current data: rows that still fail get a 409
 * with the remaining errors (fix first), unless the user explicitly
 * forces it ("human says it's fine").
 */

const API = bpApiUrl('/audit/products');

type ValidationErrors = Record<string, string[]> | null;

type AuditProduct = {
  id: number;
  external_id: string;
  name: string;
  sku?: string | null;
  price: number;
  sale_price?: number | null;
  stock: number;
  status: string;
  is_active: boolean;
  ai_audit: boolean;
  manual_audit: boolean;
  validation_errors: ValidationErrors;
  error_count: number;
  subsite_id?: string | null;
  source?: string;
  updated_at: number;
};

type StateKey = 'locked' | 'pending' | 'all';

const STATE_TABS: { key: StateKey; label: string; hint: string }[] = [
  {
    key: 'locked',
    label: 'Đang khóa',
    hint: 'Lỗi validation khi import — đang bị khóa, không hiển thị và không bán được cho đến khi được kiểm duyệt.',
  },
  {
    key: 'pending',
    label: 'Chờ audit',
    hint: 'Chưa được xác nhận (ai_audit = false và manual_audit = false).',
  },
  { key: 'all', label: 'Tất cả', hint: 'Đang khóa + Chờ audit.' },
];

const FIELD_LABELS: Record<string, string> = {
  name: 'Tên sản phẩm',
  sku: 'Mã SKU',
  price: 'Giá bán lẻ',
  sale_price: 'Giá khuyến mãi',
  stock: 'Tồn kho',
};

const PER_PAGE = 20;

const styles: Record<string, React.CSSProperties> = {
  page: { padding: '24px', display: 'flex', flexDirection: 'column', gap: '20px', maxWidth: '1100px' },
  card: {
    background: '#fff',
    border: '1px solid #e5e7eb',
    borderRadius: '12px',
    padding: '20px',
    boxShadow: '0 1px 2px rgba(0,0,0,0.04)',
  },
  cardTitle: { fontSize: '16px', fontWeight: 600, margin: '0 0 4px' },
  cardHint: { fontSize: '13px', color: '#6b7280', margin: '0 0 16px' },
  row: { display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' },
  button: {
    border: '1px solid #d1d5db',
    background: '#fff',
    color: '#111827',
    borderRadius: '8px',
    padding: '7px 14px',
    fontSize: '13px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonPrimary: {
    border: '1px solid #2563eb',
    background: '#2563eb',
    color: '#fff',
    borderRadius: '8px',
    padding: '7px 14px',
    fontSize: '13px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonWarn: {
    border: '1px solid #d97706',
    background: '#fffbeb',
    color: '#b45309',
    borderRadius: '8px',
    padding: '7px 14px',
    fontSize: '13px',
    cursor: 'pointer',
    fontWeight: 600,
  },
  buttonSmall: { padding: '5px 10px', fontSize: '12px' },
  buttonDisabled: { opacity: 0.55, cursor: 'not-allowed' },
  badge: {
    display: 'inline-block',
    padding: '2px 10px',
    borderRadius: '999px',
    fontSize: '12px',
    fontWeight: 600,
    whiteSpace: 'nowrap',
  },
  badgeErr: { background: '#fee2e2', color: '#991b1b' },
  badgeWarn: { background: '#fef3c7', color: '#92400e' },
  badgeOk: { background: '#dcfce7', color: '#166534' },
  badgeNeutral: { background: '#f3f4f6', color: '#374151' },
  alert: { padding: '10px 14px', borderRadius: '8px', fontSize: '13px' },
  alertOk: { background: '#dcfce7', color: '#166534' },
  alertErr: { background: '#fee2e2', color: '#991b1b' },
  tabs: { display: 'flex', flexWrap: 'wrap', gap: '8px' },
  tab: {
    border: '1px solid #d1d5db',
    background: '#fff',
    borderRadius: '999px',
    padding: '6px 14px',
    fontSize: '13px',
    cursor: 'pointer',
  },
  tabOn: { border: '1px solid #2563eb', background: '#eff6ff', color: '#1d4ed8', fontWeight: 600 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: '13px' },
  th: {
    textAlign: 'left',
    padding: '8px 10px',
    borderBottom: '1px solid #e5e7eb',
    color: '#6b7280',
    fontWeight: 600,
    fontSize: '12px',
    textTransform: 'uppercase',
  } as React.CSSProperties,
  td: { padding: '10px', borderBottom: '1px solid #f3f4f6', verticalAlign: 'top' },
  errorLine: { fontSize: '12px', color: '#b91c1c', margin: '2px 0 0' },
  conflict: {
    background: '#fffbeb',
    border: '1px solid #fcd34d',
    borderRadius: '8px',
    padding: '10px 12px',
    fontSize: '13px',
    marginTop: '8px',
  },
  empty: { color: '#9ca3af', fontSize: '14px', textAlign: 'center', padding: '24px' },
  muted: { color: '#6b7280', fontSize: '12px' },
};

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await fetch(API + path, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...init,
  });

  let payload: any = null;
  try {
    payload = await res.json();
  } catch {
    payload = null;
  }

  if (!res.ok || payload?.success === false) {
    const err: any = new Error(payload?.error || `HTTP ${res.status}`);
    err.status = res.status;
    err.validation_errors = payload?.validation_errors ?? null;
    throw err;
  }

  return (payload?.data ?? payload) as T;
}

function fmtPrice(value: number): string {
  return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
}

function fmtTime(unix: number): string {
  if (!unix) return '—';
  const d = new Date(unix * 1000);
  return Number.isNaN(d.getTime()) ? '—' : d.toLocaleString('vi-VN');
}

function statusBadges(p: AuditProduct): React.CSSProperties[] {
  const badges: React.CSSProperties[] = [];
  if (p.status === 'locked') badges.push({ ...styles.badge, ...styles.badgeErr });
  else if (!p.ai_audit && !p.manual_audit) badges.push({ ...styles.badge, ...styles.badgeWarn });
  else badges.push({ ...styles.badge, ...styles.badgeOk });
  return badges;
}

function statusLabels(p: AuditProduct): string[] {
  if (p.status === 'locked') return ['Đang khóa'];
  if (!p.ai_audit && !p.manual_audit) return ['Chờ audit'];
  return [p.manual_audit ? 'Đã kiểm duyệt (tay)' : 'Đã audit'];
}

function errorLines(errors: ValidationErrors): { field: string; messages: string[] }[] {
  if (!errors) return [];
  return Object.entries(errors).map(([field, messages]) => ({
    field: FIELD_LABELS[field] ?? field,
    messages: Array.isArray(messages) ? messages : [String(messages)],
  }));
}

type Conflict = { id: number; errors: ValidationErrors };

export function BookPressAuditScreen() {
  const [state, setState] = useState<StateKey>('pending');
  const [page, setPage] = useState(1);
  const [items, setItems] = useState<AuditProduct[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [conflict, setConflict] = useState<Conflict | null>(null);

  const flash = useCallback((message: string) => {
    setNotice(message);
    window.setTimeout(() => setNotice((current) => (current === message ? null : current)), 4000);
  }, []);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await request<{ items: AuditProduct[]; total: number; page: number }>(
        `?state=${state}&page=${page}&per_page=${PER_PAGE}`,
      );
      setItems(data?.items ?? []);
      setTotal(data?.total ?? 0);
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được danh sách kiểm duyệt');
      setItems([]);
      setTotal(0);
    } finally {
      setLoading(false);
    }
  }, [state, page]);

  useEffect(() => {
    void load();
  }, [load]);

  const selectTab = (next: StateKey) => {
    setState(next);
    setPage(1);
    setConflict(null);
  };

  const unlock = async (product: AuditProduct, force = false) => {
    setBusyId(product.id);
    setConflict(null);
    setError(null);
    try {
      const data = await request<{ product: AuditProduct }>(`/${product.id}/unlock`, {
        method: 'POST',
        body: JSON.stringify({ force }),
      });
      flash(`Đã kiểm duyệt và mở khóa “${data.product.name}”`);
      await load();
    } catch (e: any) {
      if (e?.status === 409 && e?.validation_errors) {
        // Still invalid — show what is wrong and offer the force override.
        setConflict({ id: product.id, errors: e.validation_errors });
      } else {
        setError(e?.message ?? 'Không mở khóa được sản phẩm');
      }
    } finally {
      setBusyId(null);
    }
  };

  const pages = Math.max(1, Math.ceil(total / PER_PAGE));
  const activeTab = STATE_TABS.find((tab) => tab.key === state) ?? STATE_TABS[0];

  return (
    <div style={styles.page}>
      <div>
        <h1 style={{ fontSize: '20px', fontWeight: 700, margin: 0 }}>Kiểm duyệt sản phẩm</h1>
        <p style={{ color: '#6b7280', fontSize: '13px', margin: '4px 0 0' }}>
          Sản phẩm lỗi dữ liệu bị khóa tự động — sửa hoặc xác nhận tại đây để mở khóa cho bán.
        </p>
      </div>

      {error && <div style={{ ...styles.alert, ...styles.alertErr }}>{error}</div>}
      {notice && <div style={{ ...styles.alert, ...styles.alertOk }}>{notice}</div>}

      <div style={styles.card}>
        <div style={styles.tabs}>
          {STATE_TABS.map((tab) => (
            <button
              key={tab.key}
              type="button"
              style={tab.key === state ? { ...styles.tab, ...styles.tabOn } : styles.tab}
              onClick={() => selectTab(tab.key)}
            >
              {tab.label}
            </button>
          ))}
        </div>
        <p style={{ ...styles.muted, margin: '10px 0 0' }}>{activeTab.hint}</p>

        <div style={{ ...styles.row, justifyContent: 'space-between', margin: '14px 0 6px' }}>
          <span style={styles.muted}>
            {loading ? 'Đang tải…' : `${total} sản phẩm`}
          </span>
          <button type="button" style={{ ...styles.button, ...styles.buttonSmall }} onClick={() => void load()} disabled={loading}>
            Tải lại
          </button>
        </div>

        {loading && items.length === 0 ? (
          <div style={styles.empty}>Đang tải…</div>
        ) : items.length === 0 ? (
          <div style={styles.empty}>Không có sản phẩm nào trong hàng đợi. 🎉</div>
        ) : (
          <table style={styles.table}>
            <thead>
              <tr>
                <th style={styles.th}>Sản phẩm</th>
                <th style={styles.th}>Giá / Tồn</th>
                <th style={styles.th}>Lỗi dữ liệu</th>
                <th style={styles.th}>Trạng thái</th>
                <th style={styles.th}>Cập nhật</th>
                <th style={styles.th}>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {items.map((product) => {
                const errors = errorLines(product.validation_errors);
                const busy = busyId === product.id;
                const conflicted = conflict?.id === product.id;

                return (
                  <React.Fragment key={product.id}>
                    <tr>
                      <td style={styles.td}>
                        <div style={{ fontWeight: 600 }}>{product.name}</div>
                        <div style={styles.muted}>
                          {product.sku ? `SKU ${product.sku}` : 'Không có SKU'} · {product.external_id}
                        </div>
                      </td>
                      <td style={styles.td}>
                        <div>{fmtPrice(product.price)}</div>
                        <div style={styles.muted}>
                          Tồn {product.stock}
                          {product.sale_price != null && product.sale_price > 0
                            ? ` · sale ${fmtPrice(product.sale_price)}`
                            : ''}
                        </div>
                      </td>
                      <td style={styles.td}>
                        {errors.length === 0 ? (
                          <span style={styles.muted}>—</span>
                        ) : (
                          errors.map((line) => (
                            <div key={line.field}>
                              <div style={styles.errorLine}>
                                <strong>{line.field}:</strong>
                              </div>
                              {line.messages.map((message) => (
                                <div key={message} style={styles.errorLine}>
                                  {message}
                                </div>
                              ))}
                            </div>
                          ))
                        )}
                      </td>
                      <td style={styles.td}>
                        <span style={statusBadges(product)[0]}>{statusLabels(product)[0]}</span>
                        {!product.is_active && product.status !== 'locked' && (
                          <div style={{ ...styles.muted, marginTop: '4px' }}>Đang tắt</div>
                        )}
                      </td>
                      <td style={styles.td}>
                        <span style={styles.muted}>{fmtTime(product.updated_at)}</span>
                      </td>
                      <td style={styles.td}>
                        <button
                          type="button"
                          style={
                            busy
                              ? { ...styles.buttonPrimary, ...styles.buttonSmall, ...styles.buttonDisabled }
                              : { ...styles.buttonPrimary, ...styles.buttonSmall }
                          }
                          disabled={busy}
                          onClick={() => void unlock(product)}
                        >
                          {busy ? 'Đang xử lý…' : 'Đánh dấu đã sửa'}
                        </button>
                      </td>
                    </tr>
                    {conflicted && (
                      <tr>
                        <td colSpan={6} style={{ ...styles.td, padding: '0 10px 12px' }}>
                          <div style={styles.conflict}>
                            <div style={{ fontWeight: 600, marginBottom: '4px' }}>
                              Dữ liệu vẫn còn lỗi — hãy sửa sản phẩm trước khi mở khóa:
                            </div>
                            {errorLines(conflict.errors).map((line) => (
                              <div key={line.field} style={{ margin: '2px 0' }}>
                                <strong>{line.field}:</strong> {line.messages.join('; ')}
                              </div>
                            ))}
                            <div style={{ ...styles.row, marginTop: '10px' }}>
                              <button
                                type="button"
                                style={busy ? { ...styles.buttonWarn, ...styles.buttonDisabled } : styles.buttonWarn}
                                disabled={busy}
                                onClick={() => void unlock(product, true)}
                              >
                                {busy ? 'Đang xử lý…' : 'Vẫn mở khóa (bỏ qua lỗi)'}
                              </button>
                              <button
                                type="button"
                                style={{ ...styles.button, ...styles.buttonSmall }}
                                onClick={() => setConflict(null)}
                              >
                                Đóng
                              </button>
                            </div>
                          </div>
                        </td>
                      </tr>
                    )}
                  </React.Fragment>
                );
              })}
            </tbody>
          </table>
        )}

        {pages > 1 && (
          <div style={{ ...styles.row, justifyContent: 'flex-end', marginTop: '14px' }}>
            <button
              type="button"
              style={{ ...styles.button, ...styles.buttonSmall }}
              disabled={page <= 1 || loading}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              ← Trước
            </button>
            <span style={styles.muted}>
              {page} / {pages}
            </span>
            <button
              type="button"
              style={{ ...styles.button, ...styles.buttonSmall }}
              disabled={page >= pages || loading}
              onClick={() => setPage((p) => p + 1)}
            >
              Sau →
            </button>
          </div>
        )}
      </div>
    </div>
  );
}

export default BookPressAuditScreen;
