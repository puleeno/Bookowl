import React, { useState } from 'react';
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

export function BookPressSettings({ siteState }: { siteState: any }) {
  const [name, setName] = useState(siteState?.store?.name || '');
  const [theme, setTheme] = useState(siteState?.store?.theme || 'amber');
  const [saved, setSaved] = useState(false);

  const handleSave = () => {
    setSaved(true);
    setTimeout(() => setSaved(false), 2000);
  };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Cài đặt cửa hàng</h1>
          <p style={s.subtitle}>Cấu hình thông tin cơ bản, theme, SEO và tích hợp.</p>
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
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={handleSave}>{saved ? 'Đã lưu!' : 'Lưu thay đổi'}</button>
        </div>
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