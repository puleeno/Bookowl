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
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: '1px solid #f1f5f9', verticalAlign: 'top' },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
};

function statusStyle(status: string): React.CSSProperties {
  const map: Record<string, { bg: string; color: string }> = {
    published: { bg: palette.greenBg, color: palette.green },
    draft: { bg: palette.amberBg, color: palette.amber },
    pending: { bg: palette.primaryBg, color: palette.primary },
    scheduled: { bg: palette.amberBg, color: palette.amber },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

const mockPosts = [
  { id: 1, title: 'Bài viết mẫu 1', author: 'Admin', category: 'Tin tức', status: 'published', date: '2024-01-15' },
  { id: 2, title: 'Bài viết mẫu 2', author: 'Admin', category: 'Hướng dẫn', status: 'draft', date: '2024-01-10' },
  { id: 3, title: 'Bài viết mẫu 3', author: 'Editor', category: 'Tin tức', status: 'scheduled', date: '2024-01-20' },
];

export function BookPressPosts({ siteState }: { siteState: any }) {
  const [search, setSearch] = useState('');

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Bài viết</h1>
          <p style={s.subtitle}>Quản lý bài viết blog, tin tức và nội dung marketing.</p>
        </div>
        <button style={{ ...s.button, ...s.buttonPrimary }}>Thêm bài viết</button>
      </div>

      <div style={s.card}>
        <div style={{ ...s.row, marginBottom: 12 }}>
          <input style={s.input} placeholder="Tìm bài viết..." value={search} onChange={(e) => setSearch(e.target.value)} />
        </div>
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead><tr>
              <th style={s.th}>ID</th><th style={s.th}>Tiêu đề</th><th style={s.th}>Tác giả</th>
              <th style={s.th}>Danh mục</th><th style={s.th}>Trạng thái</th><th style={s.th}>Ngày</th><th style={s.th}></th>
            </tr></thead>
            <tbody>
              {mockPosts.filter(p => p.title.toLowerCase().includes(search.toLowerCase())).map((p) => (
                <tr key={p.id}>
                  <td style={s.td}>{p.id}</td>
                  <td style={s.td}><strong>{p.title}</strong></td>
                  <td style={s.td}>{p.author}</td>
                  <td style={s.td}>{p.category}</td>
                  <td style={s.td}><span style={statusStyle(p.status)}>{p.status}</span></td>
                  <td style={s.td}>{p.date}</td>
                  <td style={s.td}><button style={{ ...s.button, fontSize: 12, padding: '4px 10px' }}>Sửa</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}