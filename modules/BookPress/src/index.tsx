import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { BookPressAuditScreen } from './BookPressAuditScreen';

/**
 * BookPress screen: per-account Nhanh.vn connection + sync.
 *
 * Everything on this screen is scoped to the logged-in Bookowl account —
 * the backend derives the scope from the auth token (user_id), so each
 * seller sees and manages only their own Nhanh credentials, jobs and data.
 */

const API = '/bookpress/api/nhanh';

type Connection = {
  app_id: string;
  business_id: string;
  status?: string;
  last_test_at?: string | null;
  last_test_ok?: boolean | null;
  last_test_message?: string | null;
  last_sync_at?: string | null;
  created_at?: string | null;
};

type ResourceDef = {
  key: string;
  label: string;
  direction: string;
  spec?: string;
};

type Stats = {
  total_jobs?: number;
  jobs_24h?: number;
  running?: number;
  failed?: number;
  last_sync_at?: string | null;
  has_connection?: boolean;
};

type Job = {
  id: number;
  platform: string;
  direction: string;
  resource: string;
  status: string;
  progress?: number;
  processed?: number;
  total?: number;
  error?: string | null;
  created_at?: string | null;
  finished_at?: string | null;
};

type ConnectionResponse = {
  connection: Connection | null;
  stats?: Stats;
};

type JobsResponse = {
  items: Job[];
  total: number;
  page: number;
  per_page: number;
};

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
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px' },
  field: { display: 'flex', flexDirection: 'column', gap: '6px' },
  label: { fontSize: '13px', fontWeight: 500, color: '#374151' },
  input: {
    border: '1px solid #d1d5db',
    borderRadius: '8px',
    padding: '9px 12px',
    fontSize: '14px',
    outline: 'none',
    background: '#fff',
  } as React.CSSProperties,
  row: { display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' },
  button: {
    border: '1px solid #d1d5db',
    background: '#fff',
    color: '#111827',
    borderRadius: '8px',
    padding: '9px 16px',
    fontSize: '14px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonPrimary: {
    border: '1px solid #2563eb',
    background: '#2563eb',
    color: '#fff',
    borderRadius: '8px',
    padding: '9px 16px',
    fontSize: '14px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonDanger: {
    border: '1px solid #dc2626',
    background: '#fff',
    color: '#dc2626',
    borderRadius: '8px',
    padding: '9px 16px',
    fontSize: '14px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonSecondary: {
    border: '1px solid #d1d5db',
    background: '#fff',
    color: '#374151',
    borderRadius: '8px',
    padding: '9px 16px',
    fontSize: '14px',
    cursor: 'pointer',
    fontWeight: 500,
  },
  buttonSmall: { padding: '6px 12px', fontSize: '13px' },
  badge: {
    display: 'inline-block',
    padding: '2px 10px',
    borderRadius: '999px',
    fontSize: '12px',
    fontWeight: 600,
  },
  badgeOk: { background: '#dcfce7', color: '#166534' },
  badgeErr: { background: '#fee2e2', color: '#991b1b' },
  badgeNeutral: { background: '#f3f4f6', color: '#374151' },
  alert: { padding: '10px 14px', borderRadius: '8px', fontSize: '13px', marginBottom: '12px' },
  alertOk: { background: '#dcfce7', color: '#166534' },
  alertErr: { background: '#fee2e2', color: '#991b1b' },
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
  td: { padding: '8px 10px', borderBottom: '1px solid #f3f4f6' },
  previewTable: { width: '100%', borderCollapse: 'collapse', fontSize: '12px', marginTop: '8px' },
  previewRow: { borderBottom: '1px solid #f3f4f6' },
  previewCell: { padding: '6px 8px', verticalAlign: 'top' },
  statBox: { background: '#f9fafb', borderRadius: '8px', padding: '12px 14px' },
  statValue: { fontSize: '20px', fontWeight: 700 },
  statLabel: { fontSize: '12px', color: '#6b7280' },
  chips: { display: 'flex', flexWrap: 'wrap', gap: '8px' },
  chip: {
    border: '1px solid #d1d5db',
    background: '#fff',
    borderRadius: '999px',
    padding: '6px 14px',
    fontSize: '13px',
    cursor: 'pointer',
  },
  chipOn: { border: '1px solid #2563eb', background: '#eff6ff', color: '#1d4ed8', fontWeight: 600 },
  empty: { color: '#9ca3af', fontSize: '14px', textAlign: 'center', padding: '24px' },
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
    throw new Error(payload?.error || `HTTP ${res.status}`);
  }

  return (payload?.data ?? payload) as T;
}

function fmtTime(value?: string | null): string {
  if (!value) return '—';
  const d = new Date(value);
  return Number.isNaN(d.getTime()) ? value : d.toLocaleString('vi-VN');
}

function statusBadge(status: string): React.CSSProperties {
  if (status === 'completed') return { ...styles.badge, ...styles.badgeOk };
  if (status === 'failed' || status === 'canceled') return { ...styles.badge, ...styles.badgeErr };
  return { ...styles.badge, ...styles.badgeNeutral };
}

/* ------------------------------------------------------------------ */
/* Connection card                                                     */
/* ------------------------------------------------------------------ */

function ConnectionCard({
  connection,
  stats,
  onSaved,
  onDisconnected,
}: {
  connection: Connection | null;
  stats?: Stats;
  onSaved: () => void;
  onDisconnected: () => void;
}) {
  const [appId, setAppId] = useState(connection?.app_id ?? '');
  const [businessId, setBusinessId] = useState(connection?.business_id ?? '');
  const [accessCode, setAccessCode] = useState('');
  const [secretKey, setSecretKey] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);

  useEffect(() => {
    setAppId(connection?.app_id ?? '');
    setBusinessId(connection?.business_id ?? '');
    setAccessCode('');
    setSecretKey('');
  }, [connection]);

  const connected = connection !== null;

  const save = async () => {
    setBusy(true);
    setMessage(null);
    try {
      await request('/connection', {
        method: 'POST',
        body: JSON.stringify({ app_id: appId, business_id: businessId, access_code: accessCode, secret_key: secretKey }),
      });
      setMessage({ ok: true, text: 'Đã lưu thông tin kết nối Nhanh.vn.' });
      setAccessCode('');
      setSecretKey('');
      onSaved();
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' });
    } finally {
      setBusy(false);
    }
  };

  const test = async () => {
    setBusy(true);
    setMessage(null);
    try {
      const result: any = await request('/connection/test', { method: 'POST' });
      const ok = result?.ok ?? result?.success ?? true;
      setMessage({
        ok: !!ok,
        text: result?.message ?? (ok ? 'Kết nối thành công.' : 'Kết nối thất bại.'),
      });
      onSaved();
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' });
    } finally {
      setBusy(false);
    }
  };

  const disconnect = async () => {
    if (!window.confirm('Ngắt kết nối Nhanh.vn cho tài khoản này?')) return;
    setBusy(true);
    setMessage(null);
    try {
      await request('/connection', { method: 'DELETE' });
      setMessage({ ok: true, text: 'Đã ngắt kết nối.' });
      onDisconnected();
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' });
    } finally {
      setBusy(false);
    }
  };

  return (
    <div style={styles.card}>
      <p style={styles.cardTitle}>Kết nối Nhanh.vn</p>
      <p style={styles.cardHint}>
        Thông tin API áp dụng riêng cho tài khoản Bookowl này — dữ liệu Nhanh.vn sẽ được đồng bộ vào tài
        khoản của bạn, không dùng chung với tài khoản khác.
      </p>

      {message && (
        <div style={{ ...styles.alert, ...(message.ok ? styles.alertOk : styles.alertErr) }}>
          {message.text}
        </div>
      )}

      <div style={styles.grid}>
        <div style={styles.field}>
          <label style={styles.label}>App ID</label>
          <input
            style={styles.input}
            value={appId}
            placeholder="Ví dụ: 1234"
            onChange={(e) => setAppId(e.target.value)}
          />
        </div>
        <div style={styles.field}>
          <label style={styles.label}>Business ID</label>
          <input
            style={styles.input}
            value={businessId}
            placeholder="Mã business trên Nhanh.vn"
            onChange={(e) => setBusinessId(e.target.value)}
          />
        </div>
        <div style={styles.field}>
          <label style={styles.label}>Redirect URL</label>
          <div style={{ ...styles.input, color: '#6b7280', cursor: 'default', userSelect: 'text' }}>
            {window.location.origin}/bookpress/{(window as any).__BOOKPRESS_SITE__?.siteId ?? ''}/api/nhanh/oauth-callback
          </div>
          <p style={{ fontSize: '11px', color: '#9ca3af', marginTop: '4px' }}>
            Đăng ký URL này trên trang chi tiết app tại open.nhanh.vn (Redirect URL).
          </p>
        </div>
        <div style={styles.field}>
          <label style={styles.label}>Webhooks callback URL</label>
          <div style={{ ...styles.input, color: '#6b7280', cursor: 'default', userSelect: 'text' }}>
            {window.location.origin}/bookpress/{(window as any).__BOOKPRESS_SITE__?.siteId ?? ''}/api/nhanh/webhooks
          </div>
          <p style={{ fontSize: '11px', color: '#9ca3af', marginTop: '4px' }}>
            Webhook nhận sự kiện đơn hàng, tồn kho từ Nhanh.vn.
          </p>
        </div>
        <div style={styles.field}>
          <label style={styles.label}>Access code</label>
          <input
            style={styles.input}
            value={accessCode}
            placeholder="Mã access code từ Nhanh.vn (sau khi đăng nhập cấp quyền)"
            onChange={(e) => setAccessCode(e.target.value)}
          />
        </div>
        <div style={styles.field}>
          <label style={styles.label}>Secret key</label>
          <input
            style={styles.input}
            type="password"
            value={secretKey}
            placeholder="Secret key từ trang chi tiết app trên Nhanh.vn"
            onChange={(e) => setSecretKey(e.target.value)}
          />
        </div>
      </div>

      <div style={{ ...styles.row, marginTop: '16px' }}>
        {appId ? (
          <button
            style={styles.buttonSecondary}
            disabled={busy}
            onClick={() => {
              const returnLink =
                window.location.origin +
                '/bookpress/' +
                ((window as any).__BOOKPRESS_SITE__?.siteId ?? '') +
                '/api/nhanh/oauth-callback';
              const oauthUrl =
                'https://nhanh.vn/oauth?appId=' +
                encodeURIComponent(appId) +
                '&returnLink=' +
                encodeURIComponent(returnLink);
              window.location.href = oauthUrl;
            }}
          >
            Đăng nhập Nhanh.vn
          </button>
        ) : null}
        <button style={styles.buttonPrimary} disabled={busy} onClick={save}>
          {busy ? 'Đang xử lý…' : 'Lưu kết nối'}
        </button>
        <button style={styles.button} disabled={busy || !connected} onClick={test}>
          Kiểm tra kết nối
        </button>
        {connected && (
          <button style={{ ...styles.buttonDanger, ...styles.buttonSmall }} disabled={busy} onClick={disconnect}>
            Ngắt kết nối
          </button>
        )}
        <span
          style={{
            ...styles.badge,
            ...(connected ? styles.badgeOk : styles.badgeErr),
          }}
        >
          {connected ? 'Đã kết nối' : 'Chưa kết nối'}
        </span>
        {connection?.last_test_at && (
          <span style={{ fontSize: '12px', color: '#6b7280' }}>
            Kiểm tra lần cuối: {fmtTime(connection.last_test_at)}{' '}
            {connection.last_test_ok === true ? '✓' : connection.last_test_ok === false ? '✗' : ''}
          </span>
        )}
      </div>

      {stats && stats.total_jobs !== undefined && (
        <div style={{ ...styles.grid, marginTop: '16px' }}>
          <div style={styles.statBox}>
            <div style={styles.statValue}>{stats.total_jobs ?? 0}</div>
            <div style={styles.statLabel}>Tổng số job</div>
          </div>
          <div style={styles.statBox}>
            <div style={styles.statValue}>{stats.jobs_24h ?? 0}</div>
            <div style={styles.statLabel}>24 giờ qua</div>
          </div>
          <div style={styles.statBox}>
            <div style={styles.statValue}>{stats.running ?? 0}</div>
            <div style={styles.statLabel}>Đang chạy</div>
          </div>
          <div style={styles.statBox}>
            <div style={styles.statValue}>{stats.failed ?? 0}</div>
            <div style={styles.statLabel}>Thất bại</div>
          </div>
        </div>
      )}
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Sync card                                                           */
/* ------------------------------------------------------------------ */

function SyncCard({ connected, onStarted }: { connected: boolean; onStarted: () => void }) {
  const [resources, setResources] = useState<ResourceDef[]>([]);
  const [selected, setSelected] = useState<Set<string>>(new Set());
  const [direction, setDirection] = useState<'inbound' | 'outbound' | 'both'>('inbound');
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (!connected) {
      setResources([]);
      return;
    }
    let cancelled = false;
    request<{ resources: ResourceDef[] }>('/resources')
      .then((data) => {
        if (cancelled) return;
        setResources(Array.isArray(data?.resources) ? data.resources : []);
      })
      .catch((e) => !cancelled && setMessage({ ok: false, text: e?.message ?? 'Lỗi tải tài nguyên' }));
    return () => {
      cancelled = true;
    };
  }, [connected]);

  const toggle = (key: string) => {
    setSelected((prev) => {
      const next = new Set(prev);
      if (next.has(key)) next.delete(key);
      else next.add(key);
      return next;
    });
  };

  const start = async () => {
    setBusy(true);
    setMessage(null);
    try {
      const list = Array.from(selected);
      if (list.length === 0) {
        throw new Error('Chọn ít nhất một tài nguyên để đồng bộ.');
      }
      const result: any = await request('/sync', {
        method: 'POST',
        body: JSON.stringify({ resources: list, options: { direction } }),
      });
      const count = Array.isArray(result?.jobs) ? result.jobs.length : 0;
      setMessage({ ok: true, text: `Đã khởi tạo ${count} job đồng bộ.` });
      onStarted();
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' });
    } finally {
      setBusy(false);
    }
  };

  return (
    <div style={styles.card}>
      <p style={styles.cardTitle}>Đồng bộ dữ liệu</p>
      <p style={styles.cardHint}>
        Kéo dữ liệu Nhanh.vn (sản phẩm, đơn hàng, khách hàng, tồn kho…) vào tài khoản Bookowl này.
      </p>

      {message && (
        <div style={{ ...styles.alert, ...(message.ok ? styles.alertOk : styles.alertErr) }}>
          {message.text}
        </div>
      )}

      {!connected ? (
        <div style={styles.empty}>Hãy kết nối Nhanh.vn trước khi đồng bộ.</div>
      ) : (
        <>
          <div style={styles.chips}>
            {resources.length === 0 && <span style={{ color: '#9ca3af', fontSize: '13px' }}>Đang tải tài nguyên…</span>}
            {resources.map((r) => (
              <button
                key={r.key}
                style={selected.has(r.key) ? { ...styles.chip, ...styles.chipOn } : styles.chip}
                onClick={() => toggle(r.key)}
                title={r.spec ?? r.direction}
              >
                {r.label}
              </button>
            ))}
          </div>

          <div style={{ ...styles.row, marginTop: '16px' }}>
            <label style={styles.label}>Hướng:</label>
            {(['inbound', 'outbound', 'both'] as const).map((d) => (
              <label key={d} style={{ fontSize: '13px', display: 'flex', gap: '6px', alignItems: 'center' }}>
                <input
                  type="radio"
                  name="nhanh-direction"
                  checked={direction === d}
                  onChange={() => setDirection(d)}
                />
                {d === 'inbound' ? 'Vào (pull)' : d === 'outbound' ? 'Ra (push)' : 'Cả hai'}
              </label>
            ))}
            <button style={styles.buttonPrimary} disabled={busy} onClick={start}>
              {busy ? 'Đang khởi tạo…' : 'Bắt đầu đồng bộ'}
            </button>
          </div>
        </>
      )}
    </div>
  );
}

/* Preview card                                                          */
/* ------------------------------------------------------------------ */

function PreviewCard({ connected }: { connected: boolean }) {
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [result, setResult] = useState<any>(null);

  const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
  const previewUrl = `/bookpress/api/${siteId}/catalog/preview`;

  const runPreview = async () => {
    setBusy(true);
    setMessage(null);
    setResult(null);
    try {
      const res = await fetch(previewUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ options: { page_size: 50, max_pages: 5 } }),
      });
      let payload: any = null;
      try {
        payload = await res.json();
      } catch {
        /* ignore */
      }
      if (!res.ok) {
        throw new Error(payload?.error || `HTTP ${res.status}`);
      }
      const data = payload?.data ?? payload;
      setResult(data);
      setMessage({
        ok: true,
        text: `Xem trước ${data.total ?? 0} sản phẩm (${data.locked ?? 0} sẽ bị khóa nếu import).`,
      });
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' });
    } finally {
      setBusy(false);
    }
  };

  if (!connected) {
    return null;
  }

  return (
    <div style={styles.card}>
      <p style={styles.cardTitle}>Xem trước import sản phẩm</p>
      <p style={styles.cardHint}>
        Lấy mẫu từ Nhanh.vn và hiển thị dữ liệu sẽ được import — chưa ghi vào cơ sở dữ liệu.
      </p>

      {message && (
        <div style={{ ...styles.alert, ...(message.ok ? styles.alertOk : styles.alertErr) }}>
          {message.text}
        </div>
      )}

      <button
        style={styles.buttonPrimary}
        disabled={busy}
        onClick={runPreview}
      >
        {busy ? 'Đang xem trước…' : 'Xem trước dữ liệu'}
      </button>

      {result && result.items && result.items.length > 0 && (
        <div style={{ marginTop: '16px', overflowX: 'auto' }}>
          <table style={styles.previewTable}>
            <thead>
              <tr>
                <th>Mã Nhanh</th>
                <th>Tên sản phẩm</th>
                <th>SKU</th>
                <th>Giá</th>
                <th>Khuyến mãi</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
                <th>Lỗi validation</th>
              </tr>
            </thead>
            <tbody>
              {result.items.map((item: any, i: number) => (
                <tr key={i} style={styles.previewRow}>
                  <td style={styles.previewCell}>{item.external_ref}</td>
                  <td style={styles.previewCell}>{item.name}</td>
                  <td style={styles.previewCell}>{item.sku}</td>
                  <td style={styles.previewCell}>{item.price != null ? item.price.toLocaleString('vi-VN') + '₫' : '—'}</td>
                  <td style={styles.previewCell}>{item.sale_price != null ? item.sale_price.toLocaleString('vi-VN') + '₫' : '—'}</td>
                  <td style={styles.previewCell}>{item.stock}</td>
                  <td style={styles.previewCell}>
                    {item.would_be_locked ? (
                      <span style={{ color: '#dc2626', fontSize: '12px', fontWeight: 600 }}>Sẽ bị khóa</span>
                    ) : (
                      <span style={{ color: '#16a34a', fontSize: '12px', fontWeight: 600 }}>OK</span>
                    )}
                  </td>
                  <td style={styles.previewCell}>
                    {item.validation_errors && Object.keys(item.validation_errors).length > 0 ? (
                      Object.entries(item.validation_errors)
                        .map(([field, msgs]: [string, any]) => `${field}: ${msgs.join(', ')}`)
                        .join('; ')
                    ) : (
                      <span style={{ color: '#9ca3af', fontSize: '11px' }}>(không)</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          {result.items.length >= 50 && (
            <p style={{ fontSize: '12px', color: '#9ca3af', marginTop: '8px' }}>
              Hiển thị tối đa 50 sản phẩm đầu tiên. Import thực tế sẽ xử lý toàn bộ feed.
            </p>
          )}
        </div>
      )}
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Jobs card                                                           */
/* ------------------------------------------------------------------ */

function JobsCard({ refreshKey }: { refreshKey: number }) {
  const [jobs, setJobs] = useState<Job[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const perPage = 10;

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data: JobsResponse = await request(`/jobs?page=${page}&per_page=${perPage}`);
      setJobs(Array.isArray(data?.items) ? data.items : []);
      setTotal(data?.total ?? 0);
    } catch (e: any) {
      setError(e?.message ?? 'Lỗi tải danh sách job');
      setJobs([]);
    } finally {
      setLoading(false);
    }
  }, [page]);

  useEffect(() => {
    load();
  }, [load, refreshKey]);

  const cancel = async (id: number) => {
    if (!window.confirm(`Hủy job #${id}?`)) return;
    try {
      await request(`/jobs/${id}/cancel`, { method: 'POST' });
      load();
    } catch (e: any) {
      setError(e?.message ?? 'Lỗi hủy job');
    }
  };

  const pages = Math.max(1, Math.ceil(total / perPage));

  return (
    <div style={styles.card}>
      <div style={{ ...styles.row, justifyContent: 'space-between' }}>
        <div>
          <p style={styles.cardTitle}>Nhật ký đồng bộ</p>
          <p style={styles.cardHint}>Các job đồng bộ của riêng tài khoản này.</p>
        </div>
        <button style={{ ...styles.button, ...styles.buttonSmall }} onClick={load} disabled={loading}>
          {loading ? 'Đang tải…' : 'Làm mới'}
        </button>
      </div>

      {error && <div style={{ ...styles.alert, ...styles.alertErr }}>{error}</div>}

      {jobs.length === 0 && !loading ? (
        <div style={styles.empty}>Chưa có job đồng bộ nào.</div>
      ) : (
        <table style={styles.table}>
          <thead>
            <tr>
              <th style={styles.th}>#</th>
              <th style={styles.th}>Loại</th>
              <th style={styles.th}>Hướng</th>
              <th style={styles.th}>Tài nguyên</th>
              <th style={styles.th}>Trạng thái</th>
              <th style={styles.th}>Tiến độ</th>
              <th style={styles.th}>Tạo lúc</th>
              <th style={styles.th}></th>
            </tr>
          </thead>
          <tbody>
            {jobs.map((job) => (
              <tr key={job.id}>
                <td style={styles.td}>{job.id}</td>
                <td style={styles.td}>{job.platform}</td>
                <td style={styles.td}>{job.direction}</td>
                <td style={styles.td}>{job.resource}</td>
                <td style={styles.td}>
                  <span style={statusBadge(job.status)}>{job.status}</span>
                  {job.error && (
                    <div style={{ fontSize: '12px', color: '#b91c1c', marginTop: '4px' }}>{job.error}</div>
                  )}
                </td>
                <td style={styles.td}>
                  {job.progress ?? (job.total ? Math.round(((job.processed ?? 0) / job.total) * 100) : 0)}%
                </td>
                <td style={styles.td}>{fmtTime(job.created_at)}</td>
                <td style={styles.td}>
                  {(job.status === 'queued' || job.status === 'running') && (
                    <button
                      style={{ ...styles.buttonDanger, ...styles.buttonSmall }}
                      onClick={() => cancel(job.id)}
                    >
                      Hủy
                    </button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}

      {pages > 1 && (
        <div style={{ ...styles.row, marginTop: '12px', justifyContent: 'flex-end' }}>
          <button
            style={{ ...styles.button, ...styles.buttonSmall }}
            disabled={page <= 1 || loading}
            onClick={() => setPage((p) => Math.max(1, p - 1))}
          >
            Trước
          </button>
          <span style={{ fontSize: '13px' }}>
            {page}/{pages}
          </span>
          <button
            style={{ ...styles.button, ...styles.buttonSmall }}
            disabled={page >= pages || loading}
            onClick={() => setPage((p) => p + 1)}
          >
            Sau
          </button>
        </div>
      )}
    </div>
  );
}

/* ------------------------------------------------------------------ */
/* Screen                                                              */
/* ------------------------------------------------------------------ */

function BookPressNhanhScreen() {
  const [connection, setConnection] = useState<Connection | null>(null);
  const [stats, setStats] = useState<Stats | undefined>(undefined);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [jobsRefresh, setJobsRefresh] = useState(0);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data: ConnectionResponse = await request('/connection');
      setConnection(data?.connection ?? null);
      setStats(data?.stats);
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được kết nối Nhanh.vn');
      setConnection(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const bumpJobs = () => setJobsRefresh((k) => k + 1);

  return (
    <div style={styles.page}>
      <div>
        <h1 style={{ fontSize: '20px', fontWeight: 700, margin: 0 }}>Kết nối Nhanh.vn</h1>
        <p style={{ color: '#6b7280', fontSize: '13px', margin: '4px 0 0' }}>
          Đồng bộ dữ liệu Nhanh.vn vào tài khoản Bookowl của bạn.
        </p>
      </div>

      {error && <div style={{ ...styles.alert, ...styles.alertErr }}>{error}</div>}

      {loading ? (
        <div style={styles.empty}>Đang tải…</div>
      ) : (
        <>
          <ConnectionCard
            connection={connection}
            stats={stats}
            onSaved={() => {
              load();
              bumpJobs();
            }}
            onDisconnected={() => {
              load();
              bumpJobs();
            }}
          />
          <SyncCard
            connected={connection !== null}
            onStarted={() => {
              load();
              bumpJobs();
            }}
          />
          <PreviewCard connected={connection !== null} />
          <JobsCard refreshKey={jobsRefresh} />
        </>
      )}
    </div>
  );
}

/* Register with the dashboard SPA's module-screen registry. */
const w = window as any;
w.__moduleScreens = w.__moduleScreens || {};
w.__moduleScreens['bookpress-nhanh'] = BookPressNhanhScreen;
w.__moduleScreens['bookpress-audit'] = BookPressAuditScreen;

export default BookPressNhanhScreen;

export { BookPressNhanhScreen, BookPressAuditScreen };

/* Register BookRental screen if available (lazy-loaded so the bundle
 * builds even when BookRental is not yet present in this module). */
const w2 = window as any;
w2.__moduleScreens = w2.__moduleScreens || {};
try {
  // Lazy-load the BookRental page component so this bundle stays decoupled.
  import(/* webpackChunkName: "bookpress-rental" */ '../../BookRental/src/components/pages/BookRentalPage')
    .then((mod) => {
      const Page = (mod as { default?: React.ComponentType }).default ?? (mod as { BookRentalPage?: React.ComponentType }).BookRentalPage;
      if (Page) {
        w2.__moduleScreens['bookpress-rental'] = Page;
      }
    })
    .catch(() => {
      /* BookRental not bundled yet — rental screen unavailable in this build. */
    });
} catch (e) {
  /* ignore */
}
