import React, { useCallback, useEffect, useState } from 'react';
import { bpApiBase } from './urls';

const API = bpApiBase();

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
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: 16 },
  card: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, overflow: 'hidden', display: 'flex', flexDirection: 'column', boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardActive: { background: palette.card, border: `1px solid ${palette.primary}`, borderRadius: 12, overflow: 'hidden', display: 'flex', flexDirection: 'column', boxShadow: '0 0 0 2px rgba(37, 99, 235, 0.1)' },
  preview: { background: '#f1f5f9', aspectRatio: '16/9', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', fontSize: 12 },
  previewImg: { width: '100%', height: '100%', objectFit: 'cover' },
  cardBody: { padding: 16, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: 0 },
  cardMeta: { fontSize: 12, color: palette.muted, margin: 0 },
  cardDesc: { fontSize: 13, color: palette.slate, margin: 0, lineHeight: 1.5, flex: 1 },
  cardFooter: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '12px 16px', borderTop: `1px solid ${palette.border}`, marginTop: 'auto' },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  badgeActive: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700, background: palette.greenBg, color: palette.green },
  badgeInactive: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700, background: '#f1f5f9', color: palette.muted },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  buttonSecondary: { border: `1px solid ${palette.border}`, background: '#fff', color: '#334155' },
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 48 },
  alert: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent' },
  alertSuccess: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent', background: palette.greenBg, color: palette.green },
  alertError: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent', background: palette.redBg, color: palette.red },
};

type Theme = {
  slug: string;
  name: string;
  uri?: string;
  author?: string;
  description?: string;
  version?: string;
  tags?: string;
  screenshot?: string | null;
  is_active?: boolean;
  installed?: boolean;
  source?: string;
};

export function BookPressThemes() {
  const [themes, setThemes] = useState<Theme[]>([]);
  const [loading, setLoading] = useState(true);
  const [activating, setActivating] = useState<string | null>(null);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);

  const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
  const base = `${API}/${encodeURIComponent(siteId)}/themes`;

  const load = useCallback(async () => {
    setLoading(true);
    setMessage(null);
    try {
      const res = await fetch(`${base}/installed`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      const data = payload?.data ?? payload;
      setThemes(Array.isArray(data?.themes) ? data.themes : []);
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi tải danh sách giao diện' });
    } finally {
      setLoading(false);
    }
  }, [base]);

  useEffect(() => { load(); }, [load]);

  const activate = async (slug: string) => {
    setActivating(slug);
    setMessage(null);
    try {
      const res = await fetch(`${base}/activate`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ theme: slug }),
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      const data = payload?.data ?? payload;
      setThemes(themes.map(t => ({ ...t, is_active: t.slug === slug })));
      setMessage({ ok: true, text: `Đã kích hoạt giao diện "${slug}" cho cửa hàng.` });
    } catch (e: any) {
      setMessage({ ok: false, text: e?.message ?? 'Lỗi kích hoạt giao diện' });
    } finally {
      setActivating(null);
    }
  };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Cài đặt giao diện</h1>
          <p style={s.subtitle}>Chọn giao diện cho cửa hàng của bạn. Giao diện đang sử dụng sẽ được đánh dấu.</p>
        </div>
        <div style={s.row}>
          <button style={{ ...s.button, ...s.buttonSecondary }} onClick={load} disabled={loading}>
            {loading ? 'Đang tải...' : 'Làm mới'}
          </button>
        </div>
      </div>

      {message && (
        <div style={message.ok ? s.alertSuccess : s.alertError}>
          {message.text}
        </div>
      )}

      {loading ? (
        <div style={s.empty}>Đang tải danh sách giao diện...</div>
      ) : themes.length === 0 ? (
        <div style={s.empty}>
          <p>Chưa có giao diện nào được cài đặt.</p>
          <p style={{ marginTop: 8, fontSize: 12, color: palette.muted }}>
            Thêm theme vào thư mục <code>content/themes/</code> để bắt đầu.
          </p>
        </div>
      ) : (
        <div style={s.grid}>
          {themes.map((theme) => (
            <div
              key={theme.slug}
              style={theme.is_active ? s.cardActive : s.card}
            >
              <div style={s.preview}>
                {theme.screenshot ? (
                  <img src={theme.screenshot} alt={`${theme.name} preview`} style={s.previewImg} />
                ) : (
                  <span>{theme.name}</span>
                )}
              </div>
              <div style={s.cardBody}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 8 }}>
                  <h3 style={s.cardTitle}>{theme.name}</h3>
                  {theme.version && (
                    <span style={{ ...s.badgeInactive, fontSize: 10, fontFamily: 'monospace' }}>
                      v{theme.version}
                    </span>
                  )}
                </div>
                {theme.author && (
                  <p style={s.cardMeta}>Bởi {theme.author}</p>
                )}
                {theme.description && (
                  <p style={s.cardDesc}>{theme.description}</p>
                )}
              </div>
              <div style={s.cardFooter}>
                <span style={theme.is_active ? s.badgeActive : s.badgeInactive}>
                  {theme.is_active ? 'Đang sử dụng' : 'Chưa kích hoạt'}
                </span>
                {!theme.is_active && (
                  <button
                    style={{ ...s.button, ...s.buttonPrimary }}
                    onClick={() => activate(theme.slug)}
                    disabled={activating === theme.slug}
                  >
                    {activating === theme.slug ? 'Đang kích hoạt...' : 'Kích hoạt'}
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}