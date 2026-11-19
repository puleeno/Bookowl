import React, { useCallback, useEffect, useState } from 'react';

const AGENT_PANEL_URL = (window as any).__AGENT_PANEL_URL__ || 'http://localhost:8888';
const API = AGENT_PANEL_URL + '/api/facebook';

type CrawlJob = {
  id: number;
  business_id: string;
  profile_id: number | null;
  profile_url: string;
  crawl_method: string;
  headless: boolean;
  max_posts: number;
  status: string;
  posts_found: number;
  posts_saved: number;
  posts_skipped_sold: number;
  posts_skipped_no_image: number;
  posts_skipped_no_book: number;
  error_message: string | null;
  store_id: string | null;
  store_name: string | null;
  warehouse_id: number | null;
  started_at: number | null;
  finished_at: number | null;
  created_at: number | null;
  updated_at: number | null;
};

type CrawlJobResult = {
  id: number;
  job_id: number;
  business_id: string;
  post_id: string;
  post_url: string | null;
  post_text: string | null;
  timestamp: number;
  images: string[];
  comments: any[];
  is_sold: boolean;
  gemini_title: string | null;
  gemini_author: string | null;
  gemini_publisher: string | null;
  gemini_price: number | null;
  gemini_isbn: string | null;
  gemini_confidence: string | null;
  master_id: number | null;
  warehouse_id: number | null;
  linked: boolean;
  created_at: number;
};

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
  label: { fontSize: 12, fontWeight: 600, color: '#334155' },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  alert: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent' },
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: '1px solid #f1f5f9', verticalAlign: 'top' },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  mono: { fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' } as React.CSSProperties,
  kv: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 10 },
  kvItem: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: 10 },
};

function statusStyle(status: string): React.CSSProperties {
  const map: Record<string, { bg: string; color: string }> = {
    completed: { bg: palette.greenBg, color: palette.green },
    running: { bg: palette.primaryBg, color: palette.primary },
    pending: { bg: palette.amberBg, color: palette.amber },
    error: { bg: palette.redBg, color: palette.red },
    cancelled: { bg: '#f1f5f9', color: palette.muted },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
}

function fmtTime(value?: number | null): string {
  if (!value) return '—';
  const d = new Date(value * 1000);
  return Number.isNaN(d.getTime()) ? String(value) : d.toLocaleString('vi-VN');
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await fetch(API + path, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...init,
  });
  let payload: any = null;
  try { payload = await res.json(); } catch { payload = null; }
  if (!res.ok) {
    throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
  }
  return payload?.data ?? payload;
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

function CrawlStatusWidget() {
  const [jobs, setJobs] = useState<CrawlJob[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    setLoading(true); setError(null);
    try {
      const data: CrawlJob[] = await request('/crawl/jobs?business_id=default');
      setJobs(Array.isArray(data) ? data : []);
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được trạng thái crawl');
      setJobs([]);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { load(); }, [load]);
  useEffect(() => {
    const running = jobs.some((j) => j.status === 'pending' || j.status === 'running');
    if (!running) return;
    const t = window.setInterval(load, 5000);
    return () => window.clearInterval(t);
  }, [jobs, load]);

  const runningCount = jobs.filter((j) => j.status === 'pending' || j.status === 'running').length;
  const errorCount = jobs.filter((j) => j.status === 'error').length;
  const completedCount = jobs.filter((j) => j.status === 'completed').length;
  const totalSaved = jobs.reduce((s, j) => s + j.posts_saved, 0);

  return (
    <div style={s.card}>
      <div style={{ ...s.hero, marginBottom: 12 }}>
        <div>
          <p style={s.cardTitle}>Facebook Crawl (CDP)</p>
          <p style={s.cardHint}>Trạng thái crawl sách từ Facebook profile/Fanpage qua Chrome/CDP. Thực thi trên agents.</p>
        </div>
        <button style={s.button} onClick={() => { window.open(`${AGENT_PANEL_URL}/facebook-crawl`, '_blank'); }}>{error ? 'Thử lại' : 'Mở Agent Panel'}</button>
      </div>

      {error && <div style={{ marginBottom: 12 }}><Alert ok={false} text={error} /></div>}

      <div style={s.grid}>
        <StatCard label="Đang chạy / Chờ" value={runningCount} hint={runningCount > 0 ? 'Có job đang xử lý trên agents' : 'Không có job nào đang chạy'} />
        <StatCard label="Hoàn tất" value={completedCount} hint="Sách đã lưu vào master products" />
        <StatCard label="Lỗi" value={errorCount} hint={errorCount > 0 ? 'Có job thất bại' : 'Không có lỗi'} />
        <StatCard label="Tổng sách đã lưu" value={totalSaved} hint="Tất cả crawl jobs" />
      </div>

      {jobs.length === 0 && !loading ? (
        <div style={s.empty}>Chưa có crawl job nào. Tạo job tại Agent Panel → Facebook Crawl (CDP).</div>
      ) : (
        <div style={{ marginTop: 12 }}>
          <div style={s.cardTitle}>Những job gần đây</div>
          <div style={s.tableWrap}>
            <table style={s.table}>
              <thead><tr>
                <th style={s.th}>#</th><th style={s.th}>URL profile</th><th style={s.th}>Kho hàng</th><th style={s.th}>Trạng thái</th>
                <th style={s.th}>Bài tìm thấy</th><th style={s.th}>Đã lưu</th><th style={s.th}>Lỗi</th><th style={s.th}>Cập nhật</th>
              </tr></thead>
              <tbody>
                {jobs.slice(0, 8).map((job) => (
                  <tr key={job.id}>
                    <td style={{ ...s.td, ...s.mono }}>{job.id}</td>
                    <td style={{ ...s.td, ...s.mono, maxWidth: 220, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{job.profile_url}</td>
                    <td style={s.td}>{job.warehouse_id ?? '—'}</td>
                    <td style={s.td}><span style={statusStyle(job.status)}>{job.status}</span></td>
                    <td style={s.td}>{job.posts_found}</td>
                    <td style={s.td}>{job.posts_saved}</td>
                    <td style={{ ...s.td, color: job.error_message ? palette.red : palette.muted, fontSize: 12, maxWidth: 200, overflow: 'hidden', textOverflow: 'ellipsis' }}>{job.error_message || '—'}</td>
                    <td style={s.td}>{fmtTime(job.updated_at)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {jobs.length > 8 && <div style={{ fontSize: 12, color: palette.muted, marginTop: 6 }}>Hiển thị 8 job gần nhất. Xem tất cả tại Agent Panel.</div>}
        </div>
      )}
    </div>
  );
}

export function BookPressFacebookCrawlScreen() {
  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Facebook Crawl (CDP) — Theo dõi tiến độ</h1>
          <p style={s.subtitle}>BookPress chỉ hiển thị tiến độ crawl. Thực thi crawl qua Chrome/CDP + Gemini chạy trên agents. Quản lý chi tiết tại Agent Panel.</p>
        </div>
        <button style={s.button} onClick={() => { window.location.hash = '#/agent/facebook-crawl'; }}>{'Mở Agent Panel'}</button>
      </div>

      <div style={{ ...s.card, ...s.grid }}>
        <CrawlStatusWidget />
      </div>

      <div style={s.card}>
        <p style={s.cardTitle}>Quyền hạn trên BookPress</p>
        <p style={s.cardHint}>Màn hình này chỉ xem trạng thái (read-only). Để tạo crawl job mới, quản lý kho hàng, xem chi tiết kết quả từng post, vui lòng vào Agent Panel → Facebook Crawl (CDP).</p>
        <div style={s.row}>
          <button style={{ ...s.button, ...s.buttonPrimary }} onClick={() => { window.open(`${AGENT_PANEL_URL}/facebook-crawl`, '_blank'); }}>Mở Agent Panel</button>
        </div>
      </div>
    </div>
  );
}

/* Register with the dashboard SPA's module-screen registry. */
const w = window as any;
w.__moduleScreens = w.__moduleScreens || {};
w.__moduleScreens['bookpress-facebook-crawl'] = BookPressFacebookCrawlScreen;

export default BookPressFacebookCrawlScreen;
