import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { BookPressAuditScreen } from './BookPressAuditScreen';
import { BookPressDashboard } from './BookPressDashboard';
import { BookPressOverview } from './BookPressOverview';
import { BookPressProductEdit } from './BookPressProductEdit';
import { BookPressCategories } from './BookPressCategories';
import { BookPressPosProducts } from './BookPressPosProducts';
import { BookPressPosOrders } from './BookPressPosOrders';
import { BookPressPosLogs } from './BookPressPosLogs';
import { BookPressPosCustomers } from './BookPressPosCustomers';
import { BookPressOrders } from './BookPressOrders';
import { BookPressOrderDetail } from './BookPressOrderDetail';
import { BookPressOrderCreate } from './BookPressOrderCreate';
import { BookPressLayout } from './BookPressLayout';
import { BookPressSettings } from './BookPressSettings';
import { BookPressPosts } from './BookPressPosts';
import { BookPressPages } from './BookPressPages';
import { BookPressFacebookScreen } from './BookPressFacebookScreen';
import { BookPressFacebookCrawlScreen } from './BookPressFacebookCrawlScreen';
import { BookPressThemes } from './BookPressThemes';
import { BookPressMessages } from './BookPressMessages';
import { BookPressViTriSachScreen } from './BookPressViTriSachScreen';
import { bpAbsoluteApiUrl, bpApiBase, bpApiUrl } from './urls';

const API = bpApiBase() + '/nhanh';

type Connection = {
  app_id: string;
  business_id: string;
  access_token_set?: boolean;
  secret_key_set?: boolean;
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

type TabKey = 'overview' | 'sync' | 'preview' | 'jobs' | 'settings';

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
  chips: { display: 'flex', flexWrap: 'wrap', gap: 8 },
  chip: { border: `1px solid ${palette.border}`, background: '#fff', borderRadius: 999, padding: '6px 12px', fontSize: 13, cursor: 'pointer' },
  chipOn: { border: `1px solid ${palette.primary}`, background: palette.primaryBg, color: palette.primary, fontWeight: 700 },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  mono: { fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' } as React.CSSProperties,
  kv: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 10 },
  kvItem: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: 10 },
};

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await fetch(API + path, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...init,
  });
  let payload: any = null;
  try { payload = await res.json(); } catch { payload = null; }
  if (!res.ok || payload?.success === false) {
    throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
  }
  return (payload?.data ?? payload) as T;
}

function fmtTime(value?: string | null): string {
  if (!value) return '—';
  const d = new Date(value);
  return Number.isNaN(d.getTime()) ? String(value) : d.toLocaleString('vi-VN');
}

function statusStyle(status: string): React.CSSProperties {
  const map: Record<string, { bg: string; color: string }> = {
    completed: { bg: palette.greenBg, color: palette.green },
    success: { bg: palette.greenBg, color: palette.green },
    running: { bg: palette.primaryBg, color: palette.primary },
    queued: { bg: palette.amberBg, color: palette.amber },
    pending: { bg: palette.amberBg, color: palette.amber },
    failed: { bg: palette.redBg, color: palette.red },
    canceled: { bg: '#f1f5f9', color: palette.muted },
    cancelled: { bg: '#f1f5f9', color: palette.muted },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

function directionLabel(d: string): string {
  if (d === 'inbound') return 'Nhanh.vn → Bookowl';
  if (d === 'outbound') return 'Bookowl → Nhanh.vn';
  if (d === 'both') return '2 chiều';
  return d || '—';
}

function Alert({ ok, text }: { ok: boolean; text: string }) {
  return (
    <div style={{ ...s.alert, background: ok ? palette.greenBg : palette.redBg, color: ok ? palette.green : palette.red, borderColor: ok ? '#bbf7d0' : '#fecaca' }}>
      {text}
    </div>
  );
}

function StatCard({ label, value, hint }: { label: string; value: React.ReactNode; hint?: string }) {
  return (
    <div style={s.stat}>
      <div style={s.statValue}>{value}</div>
      <div style={s.statLabel}>{label}</div>
      {hint ? <div style={{ ...s.statLabel, marginTop: 2 }}>{hint}</div> : null}
    </div>
  );
}

function oauthCallbackMessage(): { ok: boolean; text: string } | null {
  const params = new URLSearchParams(window.location.search);
  const code = params.get('nhanh_oauth');
  if (!code) return null;
  if (code === 'ok') return { ok: true, text: 'Đã kết nối Nhanh.vn thành công.' };
  const errorCode = params.get('error_code');
  const hint = errorCode
    ? ` (${errorCode}: kiểm tra App ID, service, Redirect URL đã đăng ký trên open.nhanh.vn và verifyCode)`
    : '';
  const text: Record<string, string> = {
    oauth_denied: 'Nhanh.vn từ chối yêu cầu OAuth.' + hint,
    invalid_state: 'Phiên OAuth không khớp hoặc đã hết hạn. Vui lòng bấm "Đăng nhập Nhanh.vn" lại.',
    missing_credentials: 'Chưa lưu App ID / Secret key cho tài khoản này.',
    exchange_failed: 'Đổi accessCode lấy accessToken thất bại. Kiểm tra Secret key và verifyCode.',
    business_mismatch: 'Business ID trả về không khớp với kết nối đã lưu.',
    unauthorized: 'Vui lòng đăng nhập lại trước khi kết nối Nhanh.vn.',
  };
  return { ok: false, text: text[code] ?? 'Kết nối Nhanh.vn thất bại.' + hint };
}

function ConnectionCard({ connection, stats, onSaved, onDisconnected }: { connection: Connection | null; stats?: Stats; onSaved: () => void; onDisconnected: () => void; }) {
  const [appId, setAppId] = useState(connection?.app_id ?? '');
  const [businessId, setBusinessId] = useState(connection?.business_id ?? '');
  const [secretKey, setSecretKey] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(() => oauthCallbackMessage());
  const [activeSection, setActiveSection] = useState<'api' | 'oauth' | 'webhook'>('api');

  const connected = connection !== null && connection?.access_token_set === true;
  const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
  const redirectUrl = bpAbsoluteApiUrl('/nhanh/oauth-callback');
  const webhookUrl = bpAbsoluteApiUrl('/nhanh/webhooks');

  const save = async () => {
    setBusy(true); setMessage(null);
    try {
      await request('/connection', { method: 'POST', body: JSON.stringify({ app_id: appId, business_id: businessId, secret_key: secretKey }) });
      setMessage({ ok: true, text: 'Đã lưu kết nối Nhanh.vn. Secret key được mã hóa.' });
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  const test = async () => {
    setBusy(true); setMessage(null);
    try {
      const result: any = await request('/connection/test', { method: 'POST' });
      const ok = result?.ok ?? result?.success ?? true;
      setMessage({ ok: !!ok, text: result?.message ?? (ok ? 'Kết nối thành công.' : 'Kết nối thất bại.') });
      onSaved();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  const disconnect = async () => {
    if (!window.confirm('Ngắt kết nối Nhanh.vn cho tài khoản này?')) return;
    setBusy(true); setMessage(null);
    try {
      await request('/connection', { method: 'DELETE' });
      setMessage({ ok: true, text: 'Đã ngắt kết nối.' });
      onDisconnected();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  const oauthAuthorize = async () => {
    if (!appId.trim()) { setMessage({ ok: false, text: 'Vui lòng nhập App ID trước.' }); return; }
    setBusy(true); setMessage(null);
    try {
      // Save connection first so OAuth callback can find it
      await request('/connection', { method: 'POST', body: JSON.stringify({ app_id: appId, business_id: businessId, secret_key: secretKey }) });
      const prep: any = await request('/connection/oauth-prepare', { method: 'POST' });
      onSaved();
      setBusy(false);
      const vc = prep?.verify_code;
      if (!vc) throw new Error('Không tạo được phiên OAuth an toàn.');
      // Nhanh.vn OAuth only accepts appId/service/returnLink/verifyCode and
      // re-serializes them on /signin (unknown params such as state are dropped).
      const url = `https://nhanh.vn/oauth?appId=${encodeURIComponent(appId.trim())}&service=pos&returnLink=${encodeURIComponent(redirectUrl)}&verifyCode=${encodeURIComponent(vc)}`;
      window.location.href = url;
      return;
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi lưu kết nối' });
      setBusy(false);
      return;
    }
  };

  const copyToClipboard = (text: string) => {
    navigator.clipboard?.writeText(text);
    setMessage({ ok: true, text: 'Đã sao chép vào clipboard.' });
  };

  return (
    <div style={s.card}>
      {/* Header */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 16, flexWrap: 'wrap', gap: 12 }}>
        <div>
          <p style={s.cardTitle}>Cấu hình API — Nhanh.vn Open API</p>
          <p style={s.cardHint}>Kết nối và đồng bộ dữ liệu 2 chiều giữa Nhanh.vn và BookPress. Thông tin áp dụng riêng cho tài khoản này.</p>
        </div>
        <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
          <span style={statusStyle(connected ? 'completed' : 'failed')}>{connected ? 'Kết nối OK' : 'Chưa kết nối'}</span>
          {connected && connection?.last_test_at && (
            <span style={{ fontSize: 11, color: palette.muted }}>
              Kiểm tra: {fmtTime(connection.last_test_at)}
            </span>
          )}
        </div>
      </div>

      {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}

      {/* Tab navigation */}
      <div style={{ ...s.tabs, marginBottom: 16 }}>
        {([
          { key: 'api' as const, label: 'Thông tin API', icon: '🔑' },
          { key: 'oauth' as const, label: 'OAuth & Token', icon: '🔗' },
          { key: 'webhook' as const, label: 'Webhook', icon: '📡' },
        ]).map((t) => (
          <button key={t.key} style={activeSection === t.key ? { ...s.tab, ...s.tabOn } : s.tab} onClick={() => setActiveSection(t.key)}>
            {t.icon} {t.label}
          </button>
        ))}
      </div>

      {/* Section: API Info */}
      {activeSection === 'api' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
          <div style={s.grid}>
            <div style={s.field}>
              <label style={s.label}>App ID <span style={{ color: palette.red }}>*</span></label>
              <input style={s.input} value={appId} placeholder="Ví dụ: 1234" onChange={(e) => setAppId(e.target.value)} />
              <div style={{ fontSize: 11, color: palette.muted }}>Mã ứng dụng từ open.nhanh.vn</div>
            </div>
            <div style={s.field}>
              <label style={s.label}>Business ID <span style={{ color: palette.red }}>*</span></label>
              <input style={s.input} value={businessId} placeholder="Mã doanh nghiệp trên Nhanh.vn" onChange={(e) => setBusinessId(e.target.value)} />
              <div style={{ fontSize: 11, color: palette.muted }}>ID doanh nghiệp được cấp sau khi kết nối</div>
            </div>
            <div style={s.field}>
              <label style={s.label}>
                Secret key
                {connection?.secret_key_set && <span style={{ color: palette.green, fontWeight: 500, marginLeft: 4 }}>(đã lưu, mã hóa)</span>}
              </label>
              <input style={s.input} type="password" value={secretKey} placeholder={connection?.secret_key_set ? 'Để trống nếu giữ nguyên' : 'Secret key từ app Nhanh.vn'} onChange={(e) => setSecretKey(e.target.value)} />
              <div style={{ fontSize: 11, color: palette.muted }}>Được mã hóa bằng SecretVault khi lưu</div>
            </div>
            <div style={s.field}>
              <label style={s.label}>
                Access Token
                {connected && <span style={{ color: palette.green, fontWeight: 500, marginLeft: 4 }}>(đã kết nối)</span>}
              </label>
              <div style={{ ...s.input, background: '#f8fafc', color: palette.muted, fontFamily: 'monospace', fontSize: 12, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                  {connected ? '••••••••••••••••••••••••••••••••••' : 'Chưa có Access Token'}
                </span>
                {connected && <button style={{ ...s.button, ...s.small, padding: '2px 8px', marginLeft: 8 }} onClick={() => copyToClipboard('[Token đã ẩn — dùng OAuth để lấy token mới]')}>Copy</button>}
              </div>
              <div style={{ fontSize: 11, color: palette.muted }}>Token được đổi từ Access Code qua OAuth</div>
            </div>
          </div>

          {/* OAuth callback URL */}
          <div style={{ ...s.field, background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 8, padding: 12 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <div>
                <label style={{ ...s.label, fontSize: 11, textTransform: 'uppercase', letterSpacing: 0.5 }}>Redirect URL (OAuth Callback)</label>
                <div style={{ ...s.mono, fontSize: 12, color: palette.primary, marginTop: 4, userSelect: 'all' }}>{redirectUrl}</div>
              </div>
              <button style={{ ...s.button, ...s.small }} onClick={() => copyToClipboard(redirectUrl)}>Copy</button>
            </div>
            <div style={{ fontSize: 11, color: palette.muted, marginTop: 4 }}>Đăng ký URL này tại open.nhanh.vn → Cài đặt ứng dụng → Redirect URL</div>
          </div>
        </div>
      )}

      {/* Section: OAuth */}
      {activeSection === 'oauth' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
          <div style={{ background: '#eff6ff', border: '1px solid #bfdbfe', borderRadius: 8, padding: 12 }}>
            <div style={{ fontWeight: 700, fontSize: 13, marginBottom: 4, color: palette.primary }}>Quy trình OAuth 1.0a</div>
            <div style={{ fontSize: 12, color: palette.slate, lineHeight: 1.6 }}>
              1. Nhập <strong>App ID</strong> và <strong>Secret key</strong> ở tab "Thông tin API"<br />
              2. Nhấn <strong>"Đăng nhập Nhanh.vn"</strong> → chuyển hướng đến Nhanh.vn để cấp quyền<br />
              3. Sau khi cấp quyền, Nhanh.vn redirect về <code>Redirect URL</code> kèm <code>accessCode</code><br />
              4. Nhập <code>Access code</code> + <code>Secret key</code> bên dưới → nhấn <strong>"Lưu kết nối"</strong> để đổi lấy Access Token
            </div>
          </div>

          <div style={{ ...s.row, padding: '12px 0' }}>
            {appId ? (
              <button style={{ ...s.button, ...s.buttonPrimary }} disabled={busy} onClick={oauthAuthorize}>
                🔗 Đăng nhập Nhanh.vn
              </button>
            ) : (
              <button style={{ ...s.button, ...s.buttonPrimary }} disabled>🔗 Đăng nhập Nhanh.vn (nhập App ID trước)</button>
            )}
            <span style={{ fontSize: 12, color: palette.muted }}>
              Hệ thống sẽ tự động nhận Access Code và đổi lấy Token
            </span>
          </div>

          <div style={{ fontSize: 11, color: palette.muted, background: '#fffbeb', border: '1px solid #fde68a', borderRadius: 6, padding: '8px 10px' }}>
            <strong>Lưu ý:</strong> Access Token có thời hạn. Khi hết hạn, cần lấy Access Code mới qua OAuth và lưu lại. Secret key không thay đổi.
          </div>
        </div>
      )}

      {/* Section: Webhook */}
      {activeSection === 'webhook' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
          <div style={{ ...s.field, background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 8, padding: 12 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <div>
                <label style={{ ...s.label, fontSize: 11, textTransform: 'uppercase', letterSpacing: 0.5 }}>Webhook Callback URL</label>
                <div style={{ ...s.mono, fontSize: 12, color: palette.primary, marginTop: 4, userSelect: 'all' }}>{webhookUrl}</div>
              </div>
              <button style={{ ...s.button, ...s.small }} onClick={() => copyToClipboard(webhookUrl)}>Copy</button>
            </div>
            <div style={{ fontSize: 11, color: palette.muted, marginTop: 4 }}>Đăng ký URL này tại open.nhanh.vn → Cài đặt ứng dụng → Webhook URL để nhận sự kiện đơn hàng/tồn kho</div>
          </div>

          <div style={{ background: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: 8, padding: 12 }}>
            <div style={{ fontWeight: 700, fontSize: 13, marginBottom: 6, color: palette.green }}>Sự kiện Webhook hỗ trợ</div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 8, fontSize: 12 }}>
              <div>📦 <strong>Đơn hàng mới</strong> — Tạo đơn từ Nhanh.vn</div>
              <div>📦 <strong>Cập nhật đơn</strong> — Đồng bộ trạng thái đơn</div>
              <div>📦 <strong>Hủy đơn</strong> — Xử lý đơn bị hủy</div>
              <div>📊 <strong>Thay đổi tồn kho</strong> — Cập nhật stock realtime</div>
            </div>
          </div>

          <div style={{ fontSize: 11, color: palette.muted }}>
            Webhook cho phép Nhanh.vn đẩy sự kiện tức thì về BookPress thay vì phải poll định kỳ. Cần cấu hình trên open.nhanh.vn để kích hoạt.
          </div>
        </div>
      )}

      {/* Action buttons */}
      <div style={{ ...s.row, marginTop: 20, paddingTop: 16, borderTop: `1px solid ${palette.border}` }}>
        <button style={{ ...s.button, ...s.buttonPrimary }} disabled={busy} onClick={save}>{busy ? 'Đang xử lý…' : '💾 Lưu kết nối'}</button>
        <button style={{ ...s.button, ...s.buttonSecondary }} disabled={busy || !connected} onClick={test}>🔍 Kiểm tra kết nối</button>
        {connected && (
          <button style={{ ...s.button, ...s.buttonDanger }} disabled={busy} onClick={disconnect}>🗑️ Ngắt kết nối</button>
        )}
        <span style={{ marginLeft: 'auto' }}>
          <span style={statusStyle(connected ? 'completed' : 'failed')}>{connected ? 'Đã kết nối' : 'Chưa kết nối'}</span>
        </span>
      </div>

      {/* Connection status */}
      {(connection || stats) && (
        <div style={{ marginTop: 16, background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 8, padding: 12 }}>
          <div style={{ ...s.cardTitle, fontSize: 12, textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 8, color: palette.muted }}>Trạng thái kết nối & đồng bộ</div>
          <div style={s.kv}>
            <div style={s.kvItem}>
              <div style={s.label}>Lần kiểm tra cuối</div>
              <div style={{ fontSize: 13 }}>{fmtTime(connection?.last_test_at)} {connection?.last_test_ok === true ? '· OK' : connection?.last_test_ok === false ? '· Lỗi' : ''}</div>
              {connection?.last_test_message ? <div style={{ fontSize: 12, color: palette.muted, marginTop: 2 }}>{connection.last_test_message}</div> : null}
            </div>
            <div style={s.kvItem}>
              <div style={s.label}>Lần đồng bộ cuối</div>
              <div style={{ fontSize: 13 }}>{fmtTime(connection?.last_sync_at || stats?.last_sync_at)}</div>
            </div>
            <div style={s.kvItem}>
              <div style={s.label}>Jobs 24h / Tổng</div>
              <div style={{ fontSize: 13 }}>{stats?.jobs_24h ?? 0} / {stats?.total_jobs ?? 0}</div>
            </div>
            <div style={s.kvItem}>
              <div style={s.label}>Đang chạy / Thất bại</div>
              <div style={{ fontSize: 13 }}>{stats?.running ?? 0} đang chạy · {stats?.failed ?? 0} thất bại</div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

function SyncCard({ connected, onStarted }: { connected: boolean; onStarted: () => void }) {
  const [resources, setResources] = useState<ResourceDef[]>([]);
  const [selected, setSelected] = useState<Set<string>>(new Set());
  const [direction, setDirection] = useState<'inbound' | 'outbound' | 'both'>('inbound');
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (!connected) { setResources([]); return; }
    let cancelled = false;
    request<{ resources: ResourceDef[] }>('/resources')
      .then((data) => { if (!cancelled) setResources(Array.isArray(data?.resources) ? data.resources : []); })
      .catch((e) => !cancelled && setMessage({ ok: false, text: e?.message ?? 'Lỗi tải tài nguyên' }));
    return () => { cancelled = true; };
  }, [connected]);

  const toggle = (key: string) => setSelected((prev) => { const n = new Set(prev); n.has(key) ? n.delete(key) : n.add(key); return n; });
  const selectAll = () => setSelected(new Set(resources.map((r) => r.key)));
  const clearAll = () => setSelected(new Set());

  const start = async () => {
    setBusy(true); setMessage(null);
    try {
      const list = Array.from(selected);
      if (list.length === 0) throw new Error('Chọn ít nhất một tài nguyên để đồng bộ.');
      const result: any = await request('/sync', { method: 'POST', body: JSON.stringify({ resources: list, options: { direction } }) });
      const count = Array.isArray(result?.jobs) ? result.jobs.length : 0;
      setMessage({ ok: true, text: `Đã khởi tạo ${count} job đồng bộ (${directionLabel(direction)}).` });
      onStarted();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  return (
    <div style={s.card}>
      <p style={s.cardTitle}>Đồng bộ dữ liệu (Pull/Push)</p>
      <p style={s.cardHint}>Chọn tài nguyên và chiều đồng bộ để tạo job. Hệ thống xử lý theo scope tài khoản Bookowl hiện tại (sản phẩm, đơn hàng, khách hàng, tồn kho, danh mục… tùy connector).</p>
      {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}
      {!connected ? <div style={s.empty}>Hãy kết nối Nhanh.vn trước khi đồng bộ.</div> : (
        <>
          <div style={{ ...s.row, marginBottom: 10 }}>
            <button style={{ ...s.button, ...s.small }} onClick={selectAll} disabled={!resources.length}>Chọn tất cả</button>
            <button style={{ ...s.button, ...s.small }} onClick={clearAll} disabled={!selected.size}>Bỏ chọn</button>
            <span style={{ fontSize: 12, color: palette.muted }}>Đã chọn: {selected.size}/{resources.length}</span>
          </div>
          <div style={s.chips}>
            {resources.length === 0 && <span style={{ color: '#94a3b8', fontSize: 13 }}>Đang tải tài nguyên…</span>}
            {resources.map((r) => (
              <button key={r.key} style={selected.has(r.key) ? { ...s.chip, ...s.chipOn } : s.chip} onClick={() => toggle(r.key)} title={`${r.spec ?? ''} ${r.direction ?? ''}`.trim()}>
                {r.label || r.key}
              </button>
            ))}
          </div>
          <div style={{ ...s.row, marginTop: 16 }}>
            <span style={s.label}>Hướng:</span>
            {(['inbound', 'outbound', 'both'] as const).map((d) => (
              <label key={d} style={{ fontSize: 13, display: 'flex', gap: 6, alignItems: 'center' }}>
                <input type="radio" name="nhanh-direction" checked={direction === d} onChange={() => setDirection(d)} />
                {d === 'inbound' ? 'Vào (Pull từ Nhanh)' : d === 'outbound' ? 'Ra (Push lên Nhanh)' : 'Cả hai'}
              </label>
            ))}
            <button style={{ ...s.button, ...s.buttonPrimary }} disabled={busy} onClick={start}>{busy ? 'Đang khởi tạo…' : 'Bắt đầu đồng bộ'}</button>
          </div>
        </>
      )}
    </div>
  );
}

function PreviewCard({ connected }: { connected: boolean }) {
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [result, setResult] = useState<any>(null);
  const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';

  const runPreview = async () => {
    setBusy(true); setMessage(null); setResult(null);
    try {
      const res = await fetch(bpApiUrl(`/catalog/preview`), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ options: { page_size: 50, max_pages: 5 } }),
      });
      let payload: any = null; try { payload = await res.json(); } catch {}
      if (!res.ok) throw new Error(payload?.error || `HTTP ${res.status}`);
      const data = payload?.data ?? payload;
      setResult(data);
      setMessage({ ok: true, text: `Xem trước ${data.total ?? 0} sản phẩm (${data.locked ?? 0} sẽ bị khóa nếu import, ${data.soft_deleted ?? 0} sẽ bị ẩn soft-delete do ngoài phạm vi danh mục).` });
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  if (!connected) return null;
  const items = Array.isArray(result?.items) ? result.items : [];

  return (
    <div style={s.card}>
      <p style={s.cardTitle}>Xem trước Import sản phẩm (Nhanh.vn → BookPress)</p>
      <p style={s.cardHint}>Lấy mẫu dữ liệu từ Nhanh.vn, normalize & validate để xem trước trước khi import. Không ghi vào cơ sở dữ liệu.</p>
      {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}
      <div style={s.row}>
        <button style={{ ...s.button, ...s.buttonPrimary }} disabled={busy} onClick={runPreview}>{busy ? 'Đang xem trước…' : 'Xem trước dữ liệu'}</button>
        {result ? <span style={{ fontSize: 12, color: palette.muted }}>Tổng: {result.total ?? 0} · Tạo mới: {result.created ?? 0} · Cập nhật: {result.updated ?? 0} · Bị khóa: {result.locked ?? 0} · Soft-delete: {result.soft_deleted ?? 0}</span> : null}
      </div>
      {items.length > 0 && (
        <div style={{ marginTop: 14 }}>
          <div style={s.tableWrap}>
            <table style={s.table}>
              <thead><tr>
                <th style={s.th}>Mã Nhanh</th><th style={s.th}>Tên sản phẩm</th><th style={s.th}>SKU</th>
                <th style={s.th}>Giá</th><th style={s.th}>Khuyến mãi</th><th style={s.th}>Tồn kho</th>
                <th style={s.th}>Trạng thái</th><th style={s.th}>Lỗi validation</th>
              </tr></thead>
              <tbody>
                {items.map((item: any, i: number) => (
                  <tr key={i}>
                    <td style={{ ...s.td, ...s.mono }}>{item.external_ref || '—'}</td>
                    <td style={s.td}>{item.name || '—'}</td>
                    <td style={{ ...s.td, ...s.mono }}>{item.sku || '—'}</td>
                    <td style={s.td}>{item.price != null ? Number(item.price).toLocaleString('vi-VN') + ' ₫' : '—'}</td>
                    <td style={s.td}>{item.sale_price != null ? Number(item.sale_price).toLocaleString('vi-VN') + ' ₫' : '—'}</td>
                    <td style={s.td}>{item.stock ?? '—'}</td>
                    <td style={s.td}><span style={statusStyle(item.is_deleted ? 'failed' : item.would_be_locked ? 'failed' : 'completed')}>{item.is_deleted ? 'Sẽ soft-delete' : item.would_be_locked ? 'Sẽ bị khóa' : 'OK'}</span></td>
                    <td style={{ ...s.td, fontSize: 12, color: item.validation_errors && Object.keys(item.validation_errors).length ? palette.red : palette.muted }}>
                      {item.validation_errors && Object.keys(item.validation_errors).length
                        ? Object.entries(item.validation_errors).map(([f, msgs]: any) => `${f}: ${(msgs || []).join(', ')}`).join('; ')
                        : '(không)'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {items.length >= 50 && <p style={{ fontSize: 12, color: palette.muted, marginTop: 8 }}>Hiển thị tối đa 50 sản phẩm đầu tiên trong preview.</p>}
        </div>
      )}
    </div>
  );
}

function JobsCard({ refreshKey }: { refreshKey: number }) {
  const [jobs, setJobs] = useState<Job[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [filter, setFilter] = useState({ status: '', resource: '' });
  const perPage = 15;

  const load = useCallback(async () => {
    setLoading(true); setError(null);
    try {
      const qs = new URLSearchParams({ page: String(page), per_page: String(perPage) });
      if (filter.status) qs.set('status', filter.status);
      if (filter.resource) qs.set('resource', filter.resource);
      const data: JobsResponse = await request(`/jobs?${qs.toString()}`);
      setJobs(Array.isArray(data?.items) ? data.items : []);
      setTotal(data?.total ?? 0);
    } catch (e: any) { setError(e?.message ?? 'Lỗi tải danh sách job'); setJobs([]); }
    finally { setLoading(false); }
  }, [page, filter.status, filter.resource]);

  useEffect(() => { load(); }, [load, refreshKey]);
  useEffect(() => {
    if (!jobs.some((j) => j.status === 'running' || j.status === 'queued')) return;
    const t = window.setInterval(load, 4000);
    return () => window.clearInterval(t);
  }, [jobs, load]);

  const cancel = async (id: number) => {
    if (!window.confirm(`Hủy job #${id}?`)) return;
    try { await request(`/jobs/${id}/cancel`, { method: 'POST' }); load(); }
    catch (e: any) { setError(e?.message ?? 'Lỗi hủy job'); }
  };

  const pages = Math.max(1, Math.ceil(total / perPage));

  return (
    <div style={s.card}>
      <div style={{ ...s.hero, marginBottom: 8 }}>
        <div>
          <p style={s.cardTitle}>Nhật ký đồng bộ (Jobs)</p>
          <p style={s.cardHint}>Theo dõi các job đồng bộ của tài khoản này, trạng thái, tiến độ và lỗi. Tự làm mới khi có job đang chạy.</p>
        </div>
        <button style={{ ...s.button, ...s.small }} onClick={load} disabled={loading}>{loading ? 'Đang tải…' : 'Làm mới'}</button>
      </div>
      {error && <div style={{ marginBottom: 12 }}><Alert ok={false} text={error} /></div>}
      <div style={{ ...s.row, marginBottom: 12 }}>
        <select style={{ ...s.input, width: 'auto' }} value={filter.status} onChange={(e) => { setPage(1); setFilter({ ...filter, status: e.target.value }); }}>
          <option value="">Mọi trạng thái</option>
          <option value="queued">Đang chờ</option>
          <option value="running">Đang chạy</option>
          <option value="completed">Hoàn tất</option>
          <option value="failed">Lỗi</option>
          <option value="canceled">Đã huỷ</option>
        </select>
        <input style={{ ...s.input, width: 180 }} placeholder="Lọc tài nguyên" value={filter.resource} onChange={(e) => { setPage(1); setFilter({ ...filter, resource: e.target.value }); }} />
        <span style={{ fontSize: 12, color: palette.muted, marginLeft: 'auto' }}>{total} job</span>
      </div>
      {jobs.length === 0 && !loading ? <div style={s.empty}>Chưa có job đồng bộ nào.</div> : (
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={s.th}>#</th><th style={s.th}>Tài nguyên</th><th style={s.th}>Hướng</th><th style={s.th}>Trạng thái</th>
              <th style={s.th}>Tiến độ</th><th style={s.th}>Tạo lúc</th><th style={s.th}>Hoàn tất</th><th style={s.th}></th>
            </tr></thead>
            <tbody>
              {jobs.map((job) => {
                const progress = job.progress ?? (job.total ? Math.round(((job.processed ?? 0) / job.total) * 100) : 0);
                return (
                  <tr key={job.id}>
                    <td style={s.td}>{job.id}</td>
                    <td style={s.td}><div style={{ fontWeight: 600 }}>{job.resource}</div><div style={{ fontSize: 11, color: palette.muted }}>{job.platform}</div></td>
                    <td style={s.td}>{directionLabel(job.direction)}</td>
                    <td style={s.td}>
                      <span style={statusStyle(job.status)}>{job.status}</span>
                      {job.error && <div style={{ fontSize: 12, color: palette.red, marginTop: 4, maxWidth: 260 }}>{job.error}</div>}
                    </td>
                    <td style={s.td}>{progress}%{job.total ? <span style={{ color: palette.muted }}> ({job.processed ?? 0}/{job.total})</span> : null}</td>
                    <td style={s.td}>{fmtTime(job.created_at)}</td>
                    <td style={s.td}>{fmtTime(job.finished_at)}</td>
                    <td style={s.td}>{(job.status === 'queued' || job.status === 'running') && <button style={{ ...s.button, ...s.buttonDanger, ...s.small }} onClick={() => cancel(job.id)}>Hủy</button>}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}
      {pages > 1 && (
        <div style={{ ...s.row, marginTop: 12, justifyContent: 'flex-end' }}>
          <button style={{ ...s.button, ...s.small }} disabled={page <= 1 || loading} onClick={() => setPage((p) => Math.max(1, p - 1))}>Trước</button>
          <span style={{ fontSize: 13 }}>{page}/{pages}</span>
          <button style={{ ...s.button, ...s.small }} disabled={page >= pages || loading} onClick={() => setPage((p) => p + 1)}>Sau</button>
        </div>
      )}
    </div>
  );
}

function BookPressNhanhScreen({ onlySettings = false }: { onlySettings?: boolean } = {}) {
  const [tab, setTab] = useState<TabKey>('overview');
  const [connection, setConnection] = useState<Connection | null>(null);
  const [stats, setStats] = useState<Stats | undefined>(undefined);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [jobsRefresh, setJobsRefresh] = useState(0);

  const load = useCallback(async () => {
    setLoading(true); setError(null);
    try {
      const data: ConnectionResponse = await request('/connection');
      setConnection(data?.connection ?? null);
      setStats(data?.stats);
    } catch (e: any) { setError(e?.message ?? 'Không tải được kết nối Nhanh.vn'); setConnection(null); }
    finally { setLoading(false); }
  }, []);

  useEffect(() => { load(); }, [load]);
  const bumpJobs = () => setJobsRefresh((k) => k + 1);
  const connected = connection !== null && connection?.access_token_set === true;

  const tabs: { key: TabKey; label: string }[] = [
    { key: 'overview', label: 'Tổng quan' },
    { key: 'sync', label: 'Đồng bộ' },
    { key: 'preview', label: 'Xem trước import' },
    { key: 'jobs', label: 'Nhật ký' },
    { key: 'settings', label: 'Kết nối & Cấu hình' },
  ];

  // POS config screen: show only the connection/settings tab, no tab bar.
  if (onlySettings) {
    return (
      <div style={s.page}>
        <div style={s.hero}>
          <div>
            <h1 style={s.title}>Kết nối & Cấu hình</h1>
            <p style={s.subtitle}>Kết nối Nhanh.vn Open API cho tài khoản này. Thông tin áp dụng riêng cho site hiện tại.</p>
          </div>
          <div style={s.row}>
            <span style={statusStyle(connected ? 'completed' : 'failed')}>{connected ? 'Đã kết nối Nhanh.vn' : 'Chưa kết nối'}</span>
            <button style={s.button} onClick={load}>Làm mới</button>
          </div>
        </div>
        {error && <Alert ok={false} text={error} />}
        {loading ? <div style={s.empty}>Đang tải…</div> : (
          <ConnectionCard
            connection={connection}
            stats={stats}
            onSaved={() => { load(); bumpJobs(); }}
            onDisconnected={() => { load(); bumpJobs(); }}
          />
        )}
      </div>
    );
  }

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Nhanh.vn ↔ BookPress</h1>
          <p style={s.subtitle}>Đồng bộ dữ liệu 2 chiều theo tài khoản: kết nối Nhanh.vn Open API, đồng bộ sản phẩm/đơn hàng/tồn kho, xem trước import, theo dõi job và tra soát trạng thái kết nối.</p>
        </div>
        <div style={s.row}>
          <span style={statusStyle(connected ? 'completed' : 'failed')}>{connected ? 'Đã kết nối Nhanh.vn' : 'Chưa kết nối'}</span>
          <button style={s.button} onClick={load}>Làm mới</button>
        </div>
      </div>

      <div style={s.tabs}>
        {tabs.map((t) => (
          <button key={t.key} style={tab === t.key ? { ...s.tab, ...s.tabOn } : s.tab} onClick={() => setTab(t.key)}>{t.label}</button>
        ))}
      </div>

      {error && <Alert ok={false} text={error} />}
      {loading ? <div style={s.empty}>Đang tải…</div> : (
        <>
          {tab === 'overview' && (
            <>
              <div style={s.grid}>
                <StatCard label="Trạng thái kết nối" value={connected ? 'Đã kết nối' : 'Chưa kết nối'} hint={connection ? `Business: ${connection.business_id || '—'}` : 'Vào tab Cấu hình để kết nối'} />
                <StatCard label="Tổng job" value={stats?.total_jobs ?? 0} hint={`${stats?.jobs_24h ?? 0} job trong 24h`} />
                <StatCard label="Đang chạy" value={stats?.running ?? 0} hint={stats?.failed ? `${stats.failed} job thất bại` : 'Không có job lỗi gần đây'} />
                <StatCard label="Lần đồng bộ cuối" value={fmtTime(connection?.last_sync_at || stats?.last_sync_at)} hint={`Kiểm tra kết nối: ${fmtTime(connection?.last_test_at)}`} />
              </div>
              <div style={s.card}>
                <p style={s.cardTitle}>Tổng quan & quy trình đồng bộ</p>
                <div style={s.grid}>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>1. Kết nối API</div><div style={s.statLabel}>Cấu hình App ID, Business ID, Access code/Secret key hoặc OAuth. Secret key được lưu mã hóa để đổi token khi cần. Kiểm tra kết nối trước khi sync.</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>2. Đồng bộ dữ liệu</div><div style={s.statLabel}>Chọn tài nguyên (sản phẩm, đơn hàng, khách hàng, tồn kho…) và hướng pull/push để tạo job.</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>3. Xem trước & kiểm duyệt</div><div style={s.statLabel}>Preview import để phát hiện dữ liệu sẽ bị khóa/thiếu. Theo dõi audit và mapping qua các màn hình BookPress liên quan.</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>4. Theo dõi nhật ký</div><div style={s.statLabel}>Giám sát tiến độ, lỗi job, huỷ job đang chạy và tra soát lịch sử đồng bộ theo tài khoản.</div></div>
                </div>
              </div>
              <div style={s.card}>
                <p style={s.cardTitle}>Thao tác nhanh</p>
                <div style={s.row}>
                  <button style={{ ...s.button, ...s.buttonPrimary }} onClick={() => setTab(connected ? 'sync' : 'settings')}>{connected ? 'Mở đồng bộ' : 'Cấu hình kết nối'}</button>
                  <button style={s.button} onClick={() => setTab('preview')} disabled={!connected}>Xem trước import</button>
                  <button style={s.button} onClick={() => setTab('jobs')}>Xem nhật ký job</button>
                </div>
              </div>
            </>
          )}

          {tab === 'settings' && (
            <ConnectionCard
              connection={connection}
              stats={stats}
              onSaved={() => { load(); bumpJobs(); }}
              onDisconnected={() => { load(); bumpJobs(); }}
            />
          )}

          {tab === 'sync' && <SyncCard connected={connected} onStarted={() => { load(); bumpJobs(); }} />}
          {tab === 'preview' && <PreviewCard connected={connected} />}
          {tab === 'jobs' && <JobsCard refreshKey={jobsRefresh} />}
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
w.__moduleScreens['bookpress-site-dashboard'] = BookPressOverview;
w.__moduleScreens['bookpress-product-edit'] = BookPressProductEdit;
w.__moduleScreens['bookpress-categories'] = BookPressCategories;
w.__moduleScreens['bookpress-orders'] = BookPressOrders;
w.__moduleScreens['bookpress-order-create'] = BookPressOrderCreate;
w.__moduleScreens['bookpress-order-detail'] = BookPressOrderDetail;
w.__moduleScreens['bookpress-layout'] = BookPressLayout;
w.__moduleScreens['bookpress-settings'] = BookPressSettings;
w.__moduleScreens['bookpress-posts'] = BookPressPosts;
w.__moduleScreens['bookpress-pages'] = BookPressPages;
w.__moduleScreens['bookpress-facebook'] = BookPressFacebookScreen;
w.__moduleScreens['bookpress-facebook-crawl'] = BookPressFacebookCrawlScreen;
w.__moduleScreens['bookpress-themes'] = BookPressThemes;
w.__moduleScreens['bookpress-messages'] = BookPressMessages;
w.__moduleScreens['bookpress-vi-tri-sach'] = BookPressViTriSachScreen;
// POS sub-screens — all route to BookPressNhanhScreen (tabs handle the view)
w.__moduleScreens['bookpress-pos-overview'] = BookPressNhanhScreen;
w.__moduleScreens['bookpress-pos-products'] = BookPressPosProducts;
w.__moduleScreens['bookpress-pos-categories'] = BookPressCategories;
w.__moduleScreens['bookpress-pos-orders'] = BookPressPosOrders;
w.__moduleScreens['bookpress-pos-logs'] = BookPressPosLogs;
w.__moduleScreens['bookpress-pos-customers'] = BookPressPosCustomers;
w.__moduleScreens['bookpress-pos-config'] = () => <BookPressNhanhScreen onlySettings />;

export default BookPressNhanhScreen;

export { BookPressNhanhScreen, BookPressAuditScreen, BookPressDashboard, BookPressOverview, BookPressCatalog, BookPressProductEdit, BookPressCategories, BookPressPosProducts, BookPressPosOrders, BookPressPosLogs, BookPressPosCustomers, BookPressOrders, BookPressOrderCreate, BookPressOrderDetail, BookPressLayout, BookPressSettings, BookPressPosts, BookPressPages, BookPressFacebookScreen, BookPressFacebookCrawlScreen, BookPressThemes, BookPressMessages };

const w2 = window as any;
w2.__moduleScreens = w2.__moduleScreens || {};
try {
  import(/* webpackChunkName: "bookpress-rental" */ '../../BookRental/src/components/pages/BookRentalPage')
    .then((mod) => {
      const Page = (mod as { default?: React.ComponentType }).default ?? (mod as { BookRentalPage?: React.ComponentType }).BookRentalPage;
      if (Page) { w2.__moduleScreens['bookpress-rental'] = Page; }
    })
    .catch(() => { /* BookRental not bundled yet */ });
} catch (e) { /* ignore */ }
