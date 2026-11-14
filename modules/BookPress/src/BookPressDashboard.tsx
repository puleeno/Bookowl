import React from 'react';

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
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 12 },
  stat: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: '12px 14px' },
  statValue: { fontSize: 22, fontWeight: 700, lineHeight: 1.1 },
  statLabel: { fontSize: 12, color: palette.muted, marginTop: 4 },
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
};

function StatCard({ label, value, hint }: { label: string; value: React.ReactNode; hint?: string }) {
  return (
    <div style={s.stat}>
      <div style={s.statValue}>{value}</div>
      <div style={s.statLabel}>{label}</div>
      {hint ? <div style={{ ...s.statLabel, marginTop: 2 }}>{hint}</div> : null}
    </div>
  );
}

export function BookPressDashboard({ siteState }: { siteState: any }) {
  const store = siteState?.store;
  const subsite = siteState?.subsite;

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Dashboard — {store?.name || subsite?.title || 'Cửa hàng'}</h1>
          <p style={s.subtitle}>Tổng quan cửa hàng BookPress. Quản lý sản phẩm, đơn hàng, khách hàng và cấu hình.</p>
        </div>
      </div>

      <div style={s.grid}>
        <StatCard label="Tên cửa hàng" value={store?.name || '—'} />
        <StatCard label="Sub-site ID" value={siteState?.siteId || '—'} />
        <StatCard label="Theme" value={store?.theme || subsite?.theme || 'amber'} />
        <StatCard label="Trạng thái" value={subsite?.isActive ? 'Hoạt động' : 'Chưa kích hoạt'} />
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Thao tác nhanh</p>
        <p style={s.cardHint}>Chuyển đến các màn hình quản lý chi tiết.</p>
        <div style={s.row}>
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={() => { window.location.hash = '#/bookpress-catalog'; }}>Quản lý sản phẩm</button>
          <button style={s.button} onClick={() => { window.location.hash = '#/bookpress-nhanh'; }}>Đồng bộ Nhanh.vn</button>
          <button style={s.button} onClick={() => { window.location.hash = '#/bookpress-layout'; }}>Giao diện & Trình chỉnh sửa</button>
          <button style={s.button} onClick={() => { window.location.hash = '#/bookpress-settings'; }}>Cài đặt</button>
        </div>
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Môi trường</p>
        <p style={s.cardHint}>Thông tin API endpoint và storefront.</p>
        <div style={{ fontFamily: 'monospace', fontSize: 13, color: palette.muted }}>
          <div>API: {siteState?.apiUrl}</div>
          <div>Storefront: {siteState?.storefrontUrl}</div>
        </div>
      </div>
    </div>
  );
}