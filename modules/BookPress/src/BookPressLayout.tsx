import React, { useState } from 'react';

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
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
};

export function BookPressLayout({ siteState }: { siteState: any }) {
  const [activeTab, setActiveTab] = useState<'theme' | 'editor' | 'header' | 'footer'>('theme');

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Giao diện & Trình chỉnh sửa</h1>
          <p style={s.subtitle}>Tùy chỉnh theme, header, footer và trình chỉnh sửa trang.</p>
        </div>
      </div>

      <div style={s.row}>
        <button style={activeTab === 'theme' ? { ...s.button, ...s.buttonPrimary } : s.button} onClick={() => setActiveTab('theme')}>Theme & Cấu hình</button>
        <button style={activeTab === 'editor' ? { ...s.button, ...s.buttonPrimary } : s.button} onClick={() => setActiveTab('editor')}>Trình chỉnh sửa trang</button>
        <button style={activeTab === 'header' ? { ...s.button, ...s.buttonPrimary } : s.button} onClick={() => setActiveTab('header')}>Header</button>
        <button style={activeTab === 'footer' ? { ...s.button, ...s.buttonPrimary } : s.button} onClick={() => setActiveTab('footer')}>Footer</button>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>{activeTab === 'theme' ? 'Cài đặt Theme' : activeTab === 'editor' ? 'Trình chỉnh sửa trang' : activeTab === 'header' ? 'Cấu hình Header' : 'Cấu hình Footer'}</p>
        <p style={s.cardHint}>Chức năng đang được phát triển.</p>
        <div style={s.empty}>Nội dung cho tab {activeTab} sẽ hiển thị ở đây.</div>
      </div>
    </div>
  );
}