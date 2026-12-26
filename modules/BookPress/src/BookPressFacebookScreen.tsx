import React, { useCallback, useEffect, useState } from 'react';
import { bpAbsoluteApiUrl, bpApiBase, bpApiUrl } from './urls';

const API = bpApiBase() + '/facebook';

type Connection = {
  id?: number;
  business_id: string;
  scope_type: string;
  scope_id: string;
  app_id: string;
  page_id: string;
  page_name: string;
  access_token: string;
  expires_at: number;
  scopes: string;
  status: string;
  last_test_at: number;
  last_test_ok: boolean;
  last_test_message: string;
  created_at: number;
  updated_at: number;
};

type PageItem = {
  id: string;
  name: string;
  category: string;
  access_token: string;
  tasks: string[];
};

type PostItem = {
  id: string;
  message: string;
  created_time: string;
  permalink_url: string;
  full_picture: string | null;
  comments: { summary: { total_count: number } };
  reactions: { summary: { total_count: number } };
};

type CommentItem = {
  id: string;
  message: string;
  created_time: string;
  from: { id: string; name: string };
  comment_count: number;
  like_count: number;
};

type Paging = {
  cursors?: { before: string; after: string };
  next?: string;
  previous?: string;
};

type PostsResponse = {
  data: PostItem[];
  paging?: Paging;
};

type CommentsResponse = {
  data: CommentItem[];
  paging?: Paging;
};

type ConnectionResponse = {
  connection: Connection | null;
};

type PageResponse = {
  pages: PageItem[];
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
  blue: '#0ea5e9',
  blueBg: '#f0f9ff',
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
  link: { color: palette.primary, textDecoration: 'none', fontSize: 13, cursor: 'pointer' },
  linkHover: { textDecoration: 'underline' },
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
    active: { bg: palette.greenBg, color: palette.green },
    connected: { bg: palette.greenBg, color: palette.green },
    error: { bg: palette.redBg, color: palette.red },
    disconnected: { bg: '#f1f5f9', color: palette.muted },
    idle: { bg: '#f1f5f9', color: palette.muted },
  };
  return { ...s.badge, ...(map[status] || { bg: '#f1f5f9', color: palette.muted }) };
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

function ConnectionCard({ connection, onSaved, onDisconnected, appId, setAppId }: {
  connection: Connection | null;
  onSaved: () => void;
  onDisconnected: () => void;
  appId: string;
  setAppId: (v: string) => void;
}) {
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [localBusy, setLocalBusy] = useState(false);
  const connected = connection !== null;
  const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
  const redirectUri = bpAbsoluteApiUrl('/facebook/oauth-callback');

  const save = async () => {
    if (!appId.trim()) { setMessage({ ok: false, text: 'Vui lòng nhập App ID.' }); return; }
    setLocalBusy(true); setMessage(null);
    try {
      await request('/connection', { method: 'POST', body: JSON.stringify({ app_id: appId.trim() }) });
      setMessage({ ok: true, text: 'Đã lưu App ID Facebook.' });
      onSaved();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setLocalBusy(false); }
  };

  const test = async () => {
    setLocalBusy(true); setMessage(null);
    try {
      const result: any = await request('/connection/test', { method: 'POST' });
      setMessage({ ok: result.ok, text: result.message });
      onSaved();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setBusy(false); }
  };

  const disconnect = async () => {
    if (!window.confirm('Ngắt kết nối Facebook cho tài khoản này?')) return;
    setLocalBusy(true); setMessage(null);
    try {
      await request('/connection', { method: 'DELETE' });
      setMessage({ ok: true, text: 'Đã ngắt kết nối Facebook.' });
      onDisconnected();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Lỗi không xác định' }); }
    finally { setLocalBusy(false); }
  };

  const oauth = () => {
    if (!appId.trim()) { setMessage({ ok: false, text: 'Vui lòng nhập App ID trước khi authorize.' }); return; }
    const state = Math.random().toString(36).substring(2);
    const params = new URLSearchParams({
      client_id: appId.trim(),
      redirect_uri: redirectUri,
      scope: 'pages_read_engagement,pages_manage_posts,pages_show_content,instagram_basic,instagram_content_publish,instagram_manage_comments',
      response_type: 'code',
      state,
    });
    window.location.href = `https://www.facebook.com/v18.0/dialog/oauth?${params.toString()}`;
  };

  const lastTestStatus = connection?.last_test_ok === true ? ' · OK' : connection?.last_test_message ? ' · ' + connection.last_test_message : '';

  return (
    <div style={s.card}>
      <p style={s.cardTitle}>Kết nối Facebook Graph API</p>
      <p style={s.cardHint}>Authorize quyền quản lý posts, comments, images cho trang Facebook. Sau khi kết nối, agents sẽ dùng token này để crawl data về hệ thống một cách chính thống qua Graph API.</p>

      {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}

      <div style={s.grid}>
        <div style={s.field}>
          <label style={s.label}>Facebook App ID</label>
          <input style={s.input} value={appId} placeholder="Ví dụ: 123456789012345" onChange={(e) => setAppId(e.target.value)} />
          <div style={{ fontSize: 11, color: palette.muted }}>Lấy từ Meta for Developers (developers.facebook.com).</div>
        </div>
        <div style={s.field} style={{ display: 'flex', alignItems: 'flex-end' }}>
          <label style={{ ...s.label, marginBottom: 0 }}>OAuth Redirect URI</label>
        </div>
        <div style={{ ...s.input, color: palette.muted, fontSize: 12, userSelect: 'text' as any, minHeight: 42, display: 'flex', alignItems: 'center' }}>{redirectUri}</div>
        <div style={{ fontSize: 11, color: palette.muted }}>Đăng ký URL này tại Facebook App → Settings → Basic → App Domains / Valid OAuth Redirect URIs.</div>
      </div>

      <div style={{ ...s.row, marginTop: 16 }}>
        {connected ? null : (
          <>
            <button style={{ ...s.button, ...s.buttonSecondary }} disabled={localBusy || !appId.trim()} onClick={save}>Lưu App ID</button>
            <button style={{ ...s.button, ...s.buttonPrimary }} disabled={localBusy || !appId.trim()} onClick={oauth}>
              {localBusy ? 'Đang xử lý…' : 'Authorize Facebook'}
            </button>
          </>
        )}
        {connected && (
          <>
            <button style={{ ...s.button, ...s.buttonSecondary }} disabled={localBusy} onClick={test}>Kiểm tra token</button>
            <button style={{ ...s.button, ...s.buttonDanger }} disabled={localBusy} onClick={disconnect}>Ngắt kết nối</button>
            <span style={{ ...statusStyle(connected ? 'connected' : 'disconnected'), padding: '4px 10px' }}>{connection?.page_name ? 'Đã kết nối: ' + connection.page_name : 'Đã kết nối (chưa chọn trang)'}</span>
          </>
        )}
      </div>

      {connection && (
        <div style={{ marginTop: 16 }}>
          <div style={{ ...s.cardTitle, fontSize: 13, marginBottom: 8 }}>Chi tiết kết nối</div>
          <div style={s.kv}>
            <div style={s.kvItem}><div style={s.label}>App ID</div><div style={{ fontSize: 13, ...s.mono }}>{connection.app_id}</div></div>
            <div style={s.kvItem}><div style={s.label}>Trang (Page)</div><div style={{ fontSize: 13 }}>{connection.page_name || '—'}</div></div>
            <div style={s.kvItem}><div style={s.label}>Page ID</div><div style={{ fontSize: 13, ...s.mono }}>{connection.page_id || '—'}</div></div>
            <div style={s.kvItem}><div style={s.label}>Trạng thái</div><div style={{ fontSize: 13 }}>{connection.status === 'active' ? 'Hoạt động' : connection.status}</div></div>
            <div style={s.kvItem}><div style={s.label}>Kiem tra cuoi</div><div style={{ fontSize: 13 }}>{fmtTime(String(connection.last_test_at)) + lastTestStatus}</div></div>
          </div>
        </div>
      )}
    </div>
  );
}

function PageSelectorCard({ connection, onPageSelected }: { connection: Connection | null; onPageSelected: (page: PageItem) => void }) {
  const [pages, setPages] = useState<PageItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const connected = connection !== null && connection.access_token !== '';

  const load = useCallback(async () => {
    if (!connected) { setPages([]); return; }
    setLoading(true); setMessage(null);
    try {
      const data: PageResponse = await request('/pages');
      setPages(Array.isArray(data?.pages) ? data.pages : []);
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Không tải được danh sách trang' }); }
    finally { setLoading(false); }
  }, [connected]);

  useEffect(() => { load(); }, [load]);

  const select = (page: PageItem) => {
    onPageSelected(page);
    setMessage({ ok: true, text: `Đã chọn trang: ${page.name}` });
  };

  return (
    <div style={s.card}>
      <p style={s.cardTitle}>Chọn trang (Page) Facebook</p>
      <p style={s.cardHint}>Chọn Page để agents crawl posts, comments, images. Token của Page sẽ được dùng cho các thao tác quản lý.</p>
      {!connected ? <div style={s.empty}>Hãy kết nối Facebook trước.</div> : (
        <>
          {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}
          {loading ? <div style={s.empty}>Đang tải danh sách trang…</div> : (
            pages.length === 0 ? <div style={s.empty}>Không tìm thấy trang Facebook nào. Hãy kiểm tra quyền pages_read_engagement.</div> : (
              <div style={s.chips}>
                {pages.map((page) => (
                  <button key={page.id} style={s.chip} onClick={() => select(page)} title={page.category || ''}>
                    {page.name}
                  </button>
                ))}
              </div>
            )
          )}
          {pages.length > 0 && (
            <div style={{ marginTop: 12 }}>
              <div style={s.tableWrap}>
                <table style={s.table}>
                  <thead><tr>
                    <th style={s.th}>Tên trang</th><th style={s.th}>Danh mục</th><th style={s.th}>Quyền</th><th style={s.th}></th>
                  </tr></thead>
                  <tbody>
                    {pages.map((page) => (
                      <tr key={page.id}>
                        <td style={s.td}>{page.name}</td>
                        <td style={s.td}>{page.category || '—'}</td>
                        <td style={{ ...s.td, ...s.mono, fontSize: 11 }}>{(page.tasks || []).join(', ') || '—'}</td>
                        <td style={s.td}><button style={{ ...s.button, ...s.small, ...s.buttonPrimary }} onClick={() => select(page)}>Chọn</button></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}

function PostsCard({ connection, selectedPage }: { connection: Connection | null; selectedPage: PageItem | null }) {
  const [posts, setPosts] = useState<PostItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [nextUrl, setNextUrl] = useState<string | null>(null);
  const connected = connection !== null && connection.access_token !== '' && selectedPage !== null;

  const load = useCallback(async (url?: string) => {
    if (!connected) { setPosts([]); return; }
    setLoading(true); setMessage(null);
    try {
      const pageToken = selectedPage.access_token || connection.access_token;
      const pageId = selectedPage.id;
      let data: PostsResponse;
      if (url) {
        // next URL already contains access_token
        const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        data = await res.json();
      } else {
        data = await request<PostsResponse>(`/posts?page_id=${encodeURIComponent(pageId)}&limit=25`);
      }
      setPosts(Array.isArray(data?.data) ? data.data : []);
      setNextUrl(data.paging?.next ?? null);
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Không tải được bài viết' }); }
    finally { setLoading(false); }
  }, [connected, selectedPage]);

  useEffect(() => { load(); }, [load]);

  const loadMore = async () => {
    if (!nextUrl || loading) return;
    await load(nextUrl);
  };

  return (
    <div style={s.card}>
      <div style={{ ...s.hero, marginBottom: 8 }}>
        <div>
          <p style={s.cardTitle}>Bài đăng trên trang Facebook</p>
          <p style={s.cardHint}>Crawl posts từ Page đã chọn. Agents sẽ dùng dữ liệu này để import sách vào hệ thống.</p>
        </div>
        <button style={{ ...s.button, ...s.small }} disabled={loading || !connected} onClick={() => load()}>{loading ? 'Đang tải…' : 'Làm mới'}</button>
      </div>
      {!connected ? <div style={s.empty}>Hãy kết nối Facebook và chọn trang trước.</div> : (
        <>
          {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}
          {posts.length === 0 && !loading ? <div style={s.empty}>Chưa có bài đăng nào trên trang này.</div> : (
            <>
              <div style={s.tableWrap}>
                <table style={s.table}>
                  <thead><tr>
                    <th style={s.th}>Nội dung</th><th style={s.th}>Ngày tạo</th><th style={s.th}>Bình luận</th><th style={s.th}>Reaction</th><th style={s.th}>Link</th>
                  </tr></thead>
                  <tbody>
                    {posts.map((post) => (
                      <tr key={post.id}>
                        <td style={s.td}><div style={{ fontWeight: 600, maxWidth: 300, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{post.message || '(không có nội dung)'}</div>{post.full_picture ? <img src={post.full_picture} alt="post" style={{ width: 48, height: 48, borderRadius: 6, objectFit: 'cover', marginTop: 6 }} /> : null}</td>
                        <td style={s.td}>{fmtTime(post.created_time)}</td>
                        <td style={{ ...s.td, ...s.mono }}>{post.comments.summary.total_count}</td>
                        <td style={{ ...s.td, ...s.mono }}>{post.reactions.summary.total_count}</td>
                        <td style={s.td}><a href={post.permalink_url} target="_blank" rel="noopener noreferrer" style={s.link}>Xem trên Facebook</a></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              {nextUrl && <button style={{ ...s.button, ...s.small }} disabled={loading} onClick={loadMore}>Tải thêm</button>}
            </>
          )}
        </>
      )}
    </div>
  );
}

function CommentsCard({ connection, selectedPage }: { connection: Connection | null; selectedPage: PageItem | null }) {
  const [postId, setPostId] = useState('');
  const [comments, setComments] = useState<CommentItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<{ ok: boolean; text: string } | null>(null);
  const [replyMessage, setReplyMessage] = useState('');
  const [replyToPostId, setReplyToPostId] = useState('');
  const connected = connection !== null && connection.access_token !== '' && selectedPage !== null;

  const load = useCallback(async () => {
    if (!connected || !postId) { setComments([]); return; }
    setLoading(true); setMessage(null);
    try {
      const data: CommentsResponse = await request(`/comments?post_id=${encodeURIComponent(postId)}&limit=25`);
      setComments(Array.isArray(data?.data) ? data.data : []);
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Không tải được bình luận' }); }
    finally { setLoading(false); }
  }, [connected, postId, selectedPage]);

  useEffect(() => { load(); }, [load]);

  const postComment = async (targetPostId: string, text: string) => {
    if (!text.trim()) return;
    setLoading(true);
    try {
      await request(`/posts/${encodeURIComponent(targetPostId)}/comment`, {
        method: 'POST',
        body: JSON.stringify({ message: text }),
      });
      setMessage({ ok: true, text: 'Đã đăng bình luận lên Facebook.' });
      setReplyMessage('');
      load();
    } catch (e: any) { setMessage({ ok: false, text: e?.message ?? 'Đăng bình luận thất bại' }); }
    finally { setLoading(false); }
  };

  return (
    <div style={s.card}>
      <div style={{ ...s.hero, marginBottom: 8 }}>
        <div>
          <p style={s.cardTitle}>Bình luận & quản lý post</p>
          <p style={s.cardHint}>Xem bình luận trên một post và đăng bình luận (ví dụ: "Đã bán", "Khóa bình luận"). Agents sẽ dùng thông tin này để cập nhật trạng thái bán hàng.</p>
        </div>
      </div>
      {!connected ? <div style={s.empty}>Hãy kết nối Facebook và chọn trang trước.</div> : (
        <>
          <div style={s.field} style={{ marginBottom: 12 }}>
            <label style={s.label}>Post ID</label>
            <input style={s.input} value={postId} placeholder="Ví dụ: 1234567890_1234567890" onChange={(e) => setPostId(e.target.value)} />
            <button style={{ ...s.button, ...s.buttonPrimary, ...s.small }} disabled={loading || !postId} onClick={load}>Xem bình luận</button>
          </div>
          {message && <div style={{ marginBottom: 12 }}><Alert ok={message.ok} text={message.text} /></div>}
          {loading ? <div style={s.empty}>Đang tải bình luận…</div> : (
            comments.length === 0 ? <div style={s.empty}>Chưa có bình luận nào trên post này.</div> : (
              <div style={s.tableWrap}>
                <table style={s.table}>
                  <thead><tr>
                    <th style={s.th}>Người bình luận</th><th style={s.th}>Nội dung</th><th style={s.th}>Ngày tạo</th><th style={s.th}>Replies/Likes</th>
                  </tr></thead>
                  <tbody>
                    {comments.map((c) => (
                      <tr key={c.id}>
                        <td style={s.td}>{c.from.name}</td>
                        <td style={s.td}>{c.message}</td>
                        <td style={s.td}>{fmtTime(c.created_time)}</td>
                        <td style={{ ...s.td, ...s.mono }}>{c.comment_count} replies · {c.like_count} likes</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )
          )}
          <div style={{ marginTop: 16 }}>
            <div style={s.cardTitle}>Đăng bình luận lên post</div>
            <div style={s.row} style={{ gap: 8, marginTop: 8 }}>
              <input style={{ ...s.input, flex: 1 }} value={replyMessage} placeholder="Nhập bình luận…" onChange={(e) => setReplyMessage(e.target.value)} />
              <input style={{ ...s.input, width: 220 }} value={replyToPostId} placeholder="Post ID" onChange={(e) => setReplyToPostId(e.target.value)} />
              <button style={{ ...s.button, ...s.buttonPrimary }} disabled={!replyMessage.trim() || !replyToPostId.trim()} onClick={() => postComment(replyToPostId, replyMessage)}>Đăng</button>
            </div>
          </div>
        </>
      )}
    </div>
  );
}

type TabKey = 'overview' | 'connect' | 'pages' | 'posts' | 'comments';

function BookPressFacebookScreen() {
  const [tab, setTab] = useState<TabKey>('overview');
  const [connection, setConnection] = useState<Connection | null>(null);
  const [stats, setStats] = useState<any>(undefined);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [appId, setAppId] = useState('');
  const [selectedPage, setSelectedPage] = useState<PageItem | null>(null);
  const [busy, setBusy] = useState(false);
  const [jobsRefresh, setJobsRefresh] = useState(0);

  const load = useCallback(async () => {
    setLoading(true); setError(null);
    try {
      const data: ConnectionResponse = await request('/connection');
      setConnection(data?.connection ?? null);
      if (data?.connection) {
        setAppId(data.connection.app_id ?? '');
        if (data.connection.page_id && !selectedPage) {
          // Try to load pages to find the selected one
          const pagesData: PageResponse = await request('/pages');
          const pages = Array.isArray(pagesData?.pages) ? pagesData.pages : [];
          const found = pages.find((p) => p.id === data.connection.page_id);
          if (found) setSelectedPage(found);
        }
      }
    } catch (e: any) { setError(e?.message ?? 'Không tải được kết nối Facebook'); setConnection(null); }
    finally { setLoading(false); }
  }, []);

  useEffect(() => { load(); }, [load]);
  const bump = () => setJobsRefresh((k) => k + 1);

  const connected = connection !== null && connection.access_token !== '';

  const tabs: { key: TabKey; label: string }[] = [
    { key: 'overview', label: 'Tổng quan' },
    { key: 'connect', label: 'Kết nối & Cấu hình' },
    { key: 'pages', label: 'Chọn trang' },
    { key: 'posts', label: 'Bài đăng' },
    { key: 'comments', label: 'Bình luận' },
  ];

  const saveConnection = () => { load(); bump(); };
  const disconnectConnection = () => { setConnection(null); setSelectedPage(null); load(); bump(); };

  return (
    <div style={s.page}>
      <div style={s.hero}>
        <div>
          <h1 style={s.title}>Facebook ↔ BookPress</h1>
          <p style={s.subtitle}>Authorize Facebook Graph API để quản lý posts, comments, images. Agents sẽ dùng token này để crawl data về hệ thống một cách chính thống.</p>
        </div>
        <div style={s.row}>
          <span style={statusStyle(connected ? 'connected' : 'disconnected')}>{connected ? 'Đã kết nối Facebook' : 'Chưa kết nối'}</span>
          <button style={s.button} onClick={load}>Làm mới</button>
        </div>
      </div>

      {error && <Alert ok={false} text={error} />}

      <div style={s.tabs}>
        {tabs.map((t) => (
          <button key={t.key} style={tab === t.key ? { ...s.tab, ...s.tabOn } : s.tab} onClick={() => setTab(t.key)}>{t.label}</button>
        ))}
      </div>

      {loading ? <div style={s.empty}>Đang tải…</div> : (
        <>
          {tab === 'overview' && (
            <>
              <div style={s.grid}>
                <StatCard label="Trạng thái kết nối" value={connected ? 'Đã kết nối' : 'Chưa kết nối'} hint={connection ? `App ID: ${connection.app_id || '—'}` : 'Vào tab Kết nối để authorize'} />
                <StatCard label="Trang đã chọn" value={selectedPage?.name || '—'} hint={selectedPage ? `Page ID: ${selectedPage.id}` : 'Vào tab Chọn trang để chọn'} />
                <StatCard label="Lần kiểm tra cuối" value={fmtTime(connection?.last_test_at?.toString())} hint={connection?.last_test_ok ? 'Token OK' : connection?.last_test_message || 'Chưa kiểm tra'} />
                <StatCard label="Cập nhật cuối" value={fmtTime(connection?.updated_at?.toString())} hint='Token được lưu để agents crawl' />
              </div>
              <div style={s.card}>
                <p style={s.cardTitle}>Quy trình kết nối Facebook</p>
                <div style={s.grid}>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>1. Cấu hình App ID</div><div style={s.statLabel}>Nhập Facebook App ID từ Meta for Developers. Redirect URI sẽ được hiển thị để đăng ký trên Facebook App.</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>2. Authorize</div><div style={s.statLabel}>Nhấn "Authorize Facebook" để đăng nhập và cấp quyền (pages_read_engagement, pages_manage_posts, …).</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>3. Chọn trang</div><div style={s.statLabel}>Chọn Facebook Page để quản lý. Token của Page sẽ được lưu để agents crawl.</div></div>
                  <div style={s.stat}><div style={{ fontWeight: 700, marginBottom: 4 }}>4. Crawl data</div><div style={s.statLabel}>Agents dùng token đã lưu để lấy posts, comments, images qua Graph API và import vào hệ thống.</div></div>
                </div>
              </div>
            </>
          )}

          {tab === 'connect' && (
            <ConnectionCard
              connection={connection}
              onSaved={saveConnection}
              onDisconnected={disconnectConnection}
              appId={appId}
              setAppId={setAppId}
            />
          )}

          {tab === 'pages' && (
            <PageSelectorCard connection={connection} onPageSelected={(page) => { setSelectedPage(page); bump(); }} />
          )}

          {tab === 'posts' && <PostsCard connection={connection} selectedPage={selectedPage} />}

          {tab === 'comments' && <CommentsCard connection={connection} selectedPage={selectedPage} />}
        </>
      )}
    </div>
  );
}

/* Register with the dashboard SPA's module-screen registry. */
const w = window as any;
w.__moduleScreens = w.__moduleScreens || {};
w.__moduleScreens['bookpress-facebook'] = BookPressFacebookScreen;

export default BookPressFacebookScreen;
export { BookPressFacebookScreen };
