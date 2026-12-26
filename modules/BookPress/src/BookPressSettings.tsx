import React, { useState } from 'react';
import { bpApiBase, bpOrigin } from './urls';
import { BookPressImportSettings } from './BookPressImportSettings';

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
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%', minWidth: 200 } as React.CSSProperties,
  label: { fontSize: 12, fontWeight: 600, color: '#334155', display: 'block', marginBottom: 6 } as React.CSSProperties,
  field: { display: 'flex', flexDirection: 'column', gap: 6, minWidth: 200 },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
};

function normalizeDomainInput(value: string): string {
  return value
    .trim()
    .toLowerCase()
    .replace(/^[a-z][a-z0-9+.-]*:\/\//i, '')
    .split('/')[0]
    .split('?')[0]
    .split(':')[0]
    .replace(/^\.+|\.+$/g, '');
}

export function BookPressSettings({ siteState }: { siteState: any }) {
  const siteId: string =
    siteState?.siteId || (window as any).__BOOKPRESS_SITE__?.siteId || '';
  const apiBase: string = bpApiBase();

  const initialDomain: string =
    siteState?.subsite?.customDomain ||
    siteState?.subsite?.custom_domain ||
    siteState?.customDomain ||
    siteState?.custom_domain ||
    '';

  const [name, setName] = useState(siteState?.store?.name || '');
  const [theme, setTheme] = useState(
    siteState?.store?.theme || siteState?.subsite?.theme || 'amber',
  );
  const [customDomain, setCustomDomain] = useState(initialDomain);
  const [sslActive, setSslActive] = useState(
    (siteState?.subsite?.sslStatus || siteState?.subsite?.ssl_status || '') === 'active',
  );
  const [savedDomain, setSavedDomain] = useState(initialDomain);
  const [saved, setSaved] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const previewDomain = normalizeDomainInput(customDomain);
  const storefrontUrl = savedDomain
    ? `https://${savedDomain}`
    : siteState?.storefrontUrl || bpOrigin();

  const saveSettings = async (domainOverride?: string | null) => {
    setSaving(true);
    setError('');
    try {
      const domain =
        domainOverride === undefined
          ? normalizeDomainInput(customDomain) || null
          : domainOverride;
      const res = await fetch(`${apiBase}/site`, {
        method: 'PUT',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          store_name: name,
          theme,
          custom_domain: domain,
          ssl_active: sslActive,
        }),
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || json.success === false) {
        throw new Error(json.error || `Lưu cài đặt thất bại (HTTP ${res.status}).`);
      }
      const saved = json.data?.site || {};
      const nextDomain: string = saved.custom_domain || domain || '';
      setSavedDomain(nextDomain);
      setCustomDomain(nextDomain);
      setSslActive(Boolean(saved.domain?.ssl_active));
      setSaved(true);
      setTimeout(() => setSaved(false), 2500);
    } catch (e: any) {
      setError(e?.message || 'Lưu cài đặt thất bại.');
    } finally {
      setSaving(false);
    }
  };

  const handleSave = () => {
    void saveSettings();
  };

  const handleClearDomain = () => {
    setCustomDomain('');
    void saveSettings('');
  };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Cài đặt cửa hàng</h1>
          <p style={s.subtitle}>Cấu hình thông tin cơ bản, theme, tên miền riêng và tích hợp.</p>
        </div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Thông tin chung</p>
        <p style={s.cardHint}>Thông tin hiển thị trên storefront và dashboard.</p>
        <div style={s.row}>
          <div style={s.field}>
            <label style={s.label}>Tên cửa hàng</label>
            <input style={s.input} value={name} onChange={(e) => setName(e.target.value)} placeholder="Tên cửa hàng" />
          </div>
          <div style={s.field}>
            <label style={s.label}>Theme</label>
            <select style={s.input} value={theme} onChange={(e) => setTheme(e.target.value)}>
              <option value="amber">Amber (mặc định)</option>
              <option value="emerald">Emerald</option>
              <option value="blue">Blue</option>
              <option value="violet">Violet</option>
            </select>
          </div>
        </div>
        <div style={{ ...s.row, marginTop: 16 }}>
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={handleSave} disabled={saving}>
            {saving ? 'Đang lưu…' : saved ? 'Đã lưu!' : 'Lưu thay đổi'}
          </button>
        </div>
        {error && (
          <p style={{ color: palette.red, fontSize: 13, margin: '12px 0 0' }}>{error}</p>
        )}
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Tên miền riêng (Custom domain)</p>
        <p style={s.cardHint}>
          Khi gắn tên miền riêng, toàn bộ link storefront, dashboard và API dùng dạng sạch theo tên miền này
          {' '}(ví dụ <code>https://{previewDomain || 'sachcugiare.vn'}/cart</code>,{' '}
          <code>https://{previewDomain || 'sachcugiare.vn'}/dashboard</code>,{' '}
          <code>https://{previewDomain || 'sachcugiare.vn'}/api/nhanh/oauth-callback</code>).
          Đường dẫn <code>/bookpress/{siteId}/…</code> chỉ dùng nội bộ để định tuyến.
        </p>
        <div style={s.field}>
          <label style={s.label}>Tên miền cửa hàng</label>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <span style={{ color: palette.muted, fontSize: 14 }}>https://</span>
            <input
              style={{ ...s.input, maxWidth: 360 }}
              value={customDomain}
              onChange={(e) => setCustomDomain(e.target.value)}
              placeholder="sachcugiare.vn"
              inputMode="url"
              autoCapitalize="none"
              autoCorrect="off"
              spellCheck={false}
            />
          </div>
        </div>
        <label style={{ display: 'flex', gap: 8, alignItems: 'flex-start', marginTop: 14, fontSize: 13, color: palette.text }}>
          <input
            type="checkbox"
            checked={sslActive}
            onChange={(e) => setSslActive(e.target.checked)}
            style={{ marginTop: 2 }}
          />
          <span>
            Chứng chỉ SSL cho tên miền này đã sẵn sàng (nginx/Cloudflare đứng trước).
            <span style={{ color: palette.muted }}>
              {' '}Bật sẽ dùng <code>https://</code> và đánh dấu domain là đang hoạt động; tắt thì domain ở trạng thái chờ cấu hình SSL.
            </span>
          </span>
        </label>
        <div style={{ ...s.row, marginTop: 16 }}>
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={handleSave} disabled={saving || !siteId}>
            {saving ? 'Đang lưu…' : 'Lưu tên miền'}
          </button>
          {savedDomain && (
            <button style={s.button} onClick={handleClearDomain} disabled={saving}>
              Xóa tên miền
            </button>
          )}
        </div>
        <div style={{ background: palette.primaryBg, borderRadius: 8, padding: '12px 14px', marginTop: 16, fontSize: 13, lineHeight: 1.6 }}>
          <div>
            <strong>Storefront hiện tại:</strong>{' '}
            <a href={storefrontUrl} target="_blank" rel="noreferrer" style={{ color: palette.primary }}>
              {storefrontUrl}
            </a>
          </div>
          {previewDomain && (
            <div style={{ color: palette.slate, marginTop: 6 }}>
              Xem trước link sạch: {`https://${previewDomain}/`}, {`https://${previewDomain}/catalog`},{' '}
              {`https://${previewDomain}/cart`}, {`https://${previewDomain}/checkout`}
            </div>
          )}
          <div style={{ color: palette.slate, marginTop: 6 }}>
            Để tên miền hoạt động, phía máy chủ cần: (1) DNS của tên miền trỏ về server BookOwl
            {' '}(A/AAAA), (2) nginx map host → sub-site <code>{siteId}</code> và cấp SSL
            {' '}(tham khảo <code>deploy/nginx/live/conf.d/10-bookowl-domains.conf</code> — ví dụ sachcugiare.vn → cheephub).
            Lưu tên miền ở đây giúp dashboard sinh đúng link sạch và định tuyến theo Host ngay trong ứng dụng.
          </div>
        </div>
        {error && (
          <p style={{ color: palette.red, fontSize: 13, margin: '12px 0 0' }}>{error}</p>
        )}
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Tích hợp & API</p>
        <p style={s.cardHint}>Cấu hình API key, webhook và dịch vụ bên thứ ba.</p>
        <div style={s.empty}>Chức năng đang được phát triển.</div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>SEO & Meta</p>
        <p style={s.cardHint}>Cấu hình meta tags, sitemap, robots.txt.</p>
        <div style={s.empty}>Chức năng đang được phát triển.</div>
      </div>

      <BookPressImportSettings siteState={siteState} />
    </div>
  );
}