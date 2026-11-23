import React, { useCallback, useMemo, useState } from 'react';
import {
  Plus, Edit3, User, Package, DollarSign, Bookmark, Truck, Check, ArrowLeft,
  Mail, Phone, MapPin, Hash, CreditCard, Clock, RefreshCw,
} from 'lucide-react';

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
  purple: '#7e22ce',
  purpleBg: '#faf5ff',
  red: '#b91c1c',
  redBg: '#fee2e2',
  slate: '#334155',
};

const s: Record<string, React.CSSProperties> = {
  page: { padding: 24, display: 'flex', flexDirection: 'column', gap: 16, color: palette.text, fontFamily: 'Inter, system-ui, sans-serif', background: palette.bg, minHeight: '100vh' },
  bar: { display: 'flex', alignItems: 'center', gap: 12, marginBottom: 8 },
  button: { border: `1px solid ${palette.border}`, background: '#fff', color: palette.text, borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: `1px solid ${palette.primary}`, background: palette.primary, color: '#fff' },
  buttonDanger: { border: `1px solid #fecaca`, background: '#fff', color: palette.red },
  buttonGhost: { background: 'transparent', border: `1px solid ${palette.border}`, color: palette.muted },
  title: { fontSize: 20, fontWeight: 700, margin: 0 },
  subtitle: { color: palette.muted, fontSize: 13, margin: '4px 0 0' },
  card: { background: palette.card, border: `1px solid ${palette.border}`, borderRadius: 12, padding: 16, boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: '0 0 10px', display: 'flex', alignItems: 'center', gap: 8 },
  section: { marginBottom: 14 },
  sectionHead: { fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: 0.6, color: palette.muted, margin: '0 0 8px', display: 'flex', alignItems: 'center', gap: 6 },
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 10 },
  field: { display: 'flex', flexDirection: 'column', gap: 5 },
  label: { fontSize: 12, fontWeight: 600, color: '#334155' },
  input: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  select: { border: `1px solid #d1d5db`, borderRadius: 8, padding: '9px 12px', fontSize: 14, background: '#fff', color: palette.text, boxSizing: 'border-box', width: '100%' } as React.CSSProperties,
  row: { display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' },
  chip: { border: `1px solid ${palette.border}`, background: '#fff', borderRadius: 999, padding: '6px 12px', fontSize: 13, cursor: 'pointer' },
  chipOn: { border: `1px solid ${palette.primary}`, background: palette.primaryBg, color: palette.primary, fontWeight: 700 },
  badge: { display: 'inline-flex', alignItems: 'center', padding: '2px 10px', borderRadius: 999, fontSize: 11, fontWeight: 700 },
  alert: { padding: '10px 14px', borderRadius: 8, fontSize: 13, border: '1px solid transparent' },
  tableWrap: { overflowX: 'auto', border: `1px solid ${palette.border}`, borderRadius: 10 },
  table: { width: '100%', borderCollapse: 'collapse', fontSize: 13 },
  th: { textAlign: 'left', padding: '10px 10px', borderBottom: `1px solid ${palette.border}`, color: palette.muted, fontWeight: 700, fontSize: 12, whiteSpace: 'nowrap', background: '#f8fafc' } as React.CSSProperties,
  td: { padding: '10px 10px', borderBottom: '1px solid #f1f5f9', verticalAlign: 'top' },
  mono: { fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace' } as React.CSSProperties,
  kv: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 10 },
  kvItem: { background: '#f8fafc', border: `1px solid ${palette.border}`, borderRadius: 10, padding: 10 },
  empty: { color: '#94a3b8', fontSize: 14, textAlign: 'center', padding: 24 },
  actions: { display: 'flex', gap: 10, justifyContent: 'flex-end', marginTop: 8 },
  pill: { border: `1px solid ${palette.border}`, background: '#fff', borderRadius: 999, padding: '7px 14px', fontSize: 13, fontWeight: 600, cursor: 'pointer' },
  pillOn: { border: `1px solid ${palette.primary}`, background: palette.primaryBg, color: palette.primary },
};

type SnsChannel = 'bookhub' | 'bookpress' | 'facebook' | 'tiktok' | 'instagram' | 'zalo' | 'shopee';

interface ShopOrderBookItem {
  id: string;
  title: string;
  image: string;
  price: number;
  quantity: number;
}

const AVAILABLE_CATALOG_BOOKS: ShopOrderBookItem[] = [
  { id: 'cat-1', title: 'Đắc Nhân Tâm (Khổ Lớn Đặc Biệt)', image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300', price: 89000, quantity: 1 },
  { id: 'cat-2', title: 'Nhà Giả Kim (Bản Đặc Biệt Bìa Cứng)', image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300', price: 135000, quantity: 1 },
  { id: 'cat-3', title: 'Cây Cam Ngọt Của Tôi (Bản Tái Bản Minh Họa Màu)', image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300', price: 108000, quantity: 1 },
  { id: 'cat-4', title: 'Tư Duy Nhanh Và Chậm', image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300', price: 180000, quantity: 1 },
  { id: 'cat-5', title: 'Đại Dương Đen - Những Câu Chuyện Về Trầm Cảm', image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300', price: 125000, quantity: 1 },
  { id: 'cat-6', title: 'Dế Mèn Phiêu Lưu Ký (Ấn Bản Sưu Tầm)', image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300', price: 120000, quantity: 1 },
];

const CHANNELS: { key: SnsChannel; label: string }[] = [
  { key: 'bookhub', label: 'Sàn BookOwl (Native)' },
  { key: 'bookpress', label: 'BookPress Web (Sub-site)' },
  { key: 'facebook', label: 'Facebook Messenger' },
  { key: 'tiktok', label: 'TikTok Shop' },
  { key: 'instagram', label: 'Instagram Direct' },
  { key: 'zalo', label: 'Zalo OA' },
  { key: 'shopee', label: 'Shopee Mall' },
];

const HOLD_REASONS: { key: string; label: string }[] = [
  { key: 'chờ_gom_đơn', label: 'Chờ gom đơn (canh thêm sách livestream)' },
  { key: 'chờ_lương', label: 'Hẹn ngày nhận lương' },
  { key: 'hẹn_ngày_lấy', label: 'Khách hẹn ngày lấy/gửi sau' },
  { key: 'chờ_sách_mới_về', label: 'Chờ sách tập tiếp theo về gom ship' },
  { key: 'khác', label: 'Yêu cầu đặc biệt của khách' },
];

const HOLD_DAYS: number[] = [1, 2, 3, 5, 7, 10];

function fmtMoney(value: number): string {
  return value.toLocaleString('vi-VN') + 'đ';
}

export function BookPressOrderCreate({ siteState }: { siteState?: any }) {
  const siteId = siteState?.siteId ?? (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
  const base = window.location.pathname.split('/').slice(0, 4).join('/');

  const [composerMode, setComposerMode] = useState<'ship_now' | 'hold_order'>('ship_now');
  const [composeChannel, setComposeChannel] = useState<SnsChannel>('facebook');
  const [composeCustomerName, setComposeCustomerName] = useState('');
  const [composePhone, setComposePhone] = useState('');
  const [composeAddress, setComposeAddress] = useState('');
  const [composeSocialHandle, setComposeSocialHandle] = useState('');
  const [composeItems, setComposeItems] = useState<ShopOrderBookItem[]>([{ ...AVAILABLE_CATALOG_BOOKS[0], quantity: 1 }]);
  const [composeShippingFee, setComposeShippingFee] = useState<number>(20000);
  const [composeDiscount, setComposeDiscount] = useState<number>(0);
  const [composePaymentMethod, setComposePaymentMethod] = useState('COD - Thu tiền khi nhận');
  const [composeHoldReason, setComposeHoldReason] = useState('chờ_gom_đơn');
  const [composeHoldDays, setComposeHoldDays] = useState(3);
  const [composeHoldNotes, setComposeHoldNotes] = useState('Khách hẹn canh thêm sách live rồi gom ship chung.');
  const [busy, setBusy] = useState(false);
  const [toast, setToast] = useState<string | null>(null);

  const subtotal = useMemo(() => composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0), [composeItems]);
  const totalAmount = useMemo(() => Math.max(0, subtotal + Number(composeShippingFee) - Number(composeDiscount)), [subtotal, composeShippingFee, composeDiscount]);

  const goBack = useCallback(() => {
    window.history.pushState(null, '', `${base}/bookpress-orders`);
    window.dispatchEvent(new PopStateEvent('popstate'));
  }, [base]);

  const showToast = (msg: string) => {
    setToast(msg);
    window.setTimeout(() => setToast(null), 3000);
  };

  const addBook = (book: ShopOrderBookItem) => {
    const exist = composeItems.find((it) => it.title === book.title);
    if (exist) {
      setComposeItems((prev) => prev.map((it) => it.title === book.title ? { ...it, quantity: it.quantity + 1 } : it));
    } else {
      setComposeItems((prev) => [...prev, { ...book, quantity: 1 }]);
    }
    showToast(`Đã thêm "${book.title}" vào đơn`);
  };

  const changeQty = (idx: number, delta: number) => {
    setComposeItems((prev) => prev.map((it, i) => (i === idx ? { ...it, quantity: Math.max(1, it.quantity + delta) } : it)));
  };

  const removeItem = (idx: number) => {
    if (composeItems.length > 1) {
      setComposeItems((prev) => prev.filter((_, i) => i !== idx));
    } else {
      showToast('Đơn cần có ít nhất 1 cuốn sách');
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!composeCustomerName.trim() || !composePhone.trim() || composeItems.length === 0) {
      showToast('Vui lòng điền đầy đủ tên khách, số điện thoại và chọn ít nhất 1 cuốn sách!');
      return;
    }
    setBusy(true);
    const newOrder = {
      id: `ORD-${composeChannel.toUpperCase()}-${Math.floor(10000 + Math.random() * 90000)}`,
      source: composeChannel,
      customer: {
        name: composeCustomerName,
        phone: composePhone,
        address: composeAddress || 'Nhận tại quầy / Chưa có địa chỉ',
        socialHandle: composeSocialHandle || undefined,
        avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
      },
      items: composeItems,
      subtotal,
      shippingFee: Number(composeShippingFee),
      discount: Number(composeDiscount),
      totalAmount,
      status: composerMode === 'hold_order' ? 'on_hold' : 'confirmed',
      createdAt: 'Vừa xong',
      confirmedAt: composerMode === 'ship_now' ? 'Vừa xong' : undefined,
      paymentMethod: composePaymentMethod,
      isPaid: false,
      shippingCode: composerMode === 'ship_now' ? `SHIP-${Math.floor(100000 + Math.random() * 900000)}` : undefined,
      shippingCarrier: 'Giao Hàng Nhanh (GHN)',
      notes: composeHoldNotes,
      ...(composerMode === 'hold_order'
        ? {
            holdData: {
              holdUntil: (() => {
                const d = new Date();
                d.setDate(d.getDate() + composeHoldDays);
                return `${d.toLocaleDateString('vi-VN')} - 18:00`;
              })(),
              holdReason: composeHoldReason,
              holdReasonText: HOLD_REASONS.find((r) => r.key === composeHoldReason)?.label || composeHoldReason,
              holdNotes: composeHoldNotes,
              lockedStockCount: composeItems.reduce((acc, it) => acc + it.quantity, 0),
              daysRemaining: composeHoldDays,
            },
          }
        : {}),
    };
    try {
      sessionStorage.setItem('bookpress_created_order', JSON.stringify(newOrder));
    } catch { /* storage unavailable */ }
    setTimeout(() => {
      setBusy(false);
      showToast(composerMode === 'hold_order' ? `Đã soạn & lưu giữ đơn ${newOrder.id} (${composeHoldDays} ngày)` : `Đã soạn và chốt đơn ${newOrder.id} thành công!`);
      goBack();
    }, 600);
  };

  const channelMeta = (key: string) => {
    const map: Record<string, { badgeClass: string; dotClass: string }> = {
      bookhub: { badgeClass: 'bg-blue-600 text-white border-blue-700 shadow-2xs', dotClass: 'bg-white' },
      bookpress: { badgeClass: 'bg-emerald-600 text-white border-emerald-700 shadow-2xs', dotClass: 'bg-white' },
      facebook: { badgeClass: 'bg-blue-50 text-blue-700 border-blue-200', dotClass: 'bg-[#1877F2]' },
      tiktok: { badgeClass: 'bg-slate-900 text-white border-slate-700', dotClass: 'bg-[#00F2FE]' },
      instagram: { badgeClass: 'bg-pink-50 text-pink-700 border-pink-200', dotClass: 'bg-[#E1306C]' },
      zalo: { badgeClass: 'bg-sky-50 text-sky-700 border-sky-200', dotClass: 'bg-[#0068FF]' },
      shopee: { badgeClass: 'bg-orange-50 text-orange-700 border-orange-200', dotClass: 'bg-[#EE4D2D]' },
    };
    return map[key] ?? { badgeClass: 'bg-slate-100 text-slate-700 border-slate-200', dotClass: 'bg-slate-400' };
  };

  if (toast) {
    return (
      <div style={{ padding: 24, color: '#15803d', fontWeight: 600 }}>
        {toast}<br />
        <button style={{ ...s.button, ...s.buttonPrimary, marginTop: 10 }} onClick={goBack}>Về danh sách đơn hàng</button>
      </div>
    );
  }

  return (
    <div style={s.page}>
      <div style={s.bar}>
        <button style={{ ...s.button, ...s.buttonGhost }} onClick={goBack} title="Quay lại">
          <ArrowLeft style={{ width: 16, height: 16 }} />
          <span>Quay lại danh sách</span>
        </button>
      </div>

      <div>
        <h1 style={s.title}>Soạn Đơn Hàng Mới Cho Khách</h1>
        <p style={s.subtitle}>Chọn sách từ kho, nhập thông tin khách & chốt đơn hoặc giữ đơn chờ gom.</p>
      </div>

      {/* Mode switch */}
      <div style={{ ...s.card, ...s.section }}>
        <div style={{ ...s.row, marginBottom: 10 }}>
          <button
            style={composerMode === 'ship_now' ? { ...s.pill, ...s.pillOn } : { ...s.pill }}
            onClick={() => setComposerMode('ship_now')}
          >
            <Check className="w-3 h-3" style={{ marginRight: 6 }} /> Chốt & Giao Ngay
          </button>
          <button
            style={composerMode === 'hold_order' ? { ...s.pill, ...s.pillOn } : { ...s.pill }}
            onClick={() => setComposerMode('hold_order')}
          >
            <Bookmark className="w-3 h-3" style={{ marginRight: 6 }} /> Giữ Đơn Chờ Gom
          </button>
        </div>
      </div>

      {/* Step 1: Customer */}
      <div style={s.card}>
        <div style={s.sectionHead}>
          <User style={{ width: 16, height: 16 }} /> 1. Thông Tin Khách Hàng & Kênh Bán
        </div>
        <div style={s.grid}>
          <div style={s.field}>
            <div style={s.label}>Kênh phát sinh đơn</div>
            <select value={composeChannel} onChange={(e) => setComposeChannel(e.target.value as SnsChannel)} style={s.select}>
              {CHANNELS.map((c) => (
                <option key={c.key} value={c.key}>{c.label}</option>
              ))}
            </select>
          </div>
          <div style={s.field}>
            <div style={s.label}>Tên khách hàng</div>
            <input type="text" required value={composeCustomerName} onChange={(e) => setComposeCustomerName(e.target.value)} placeholder="Ví dụ: Hoàng Yến" style={s.input} />
          </div>
          <div style={s.field}>
            <div style={s.label}>Số điện thoại</div>
            <input type="text" required value={composePhone} onChange={(e) => setComposePhone(e.target.value)} placeholder="Ví dụ: 0918 888 222" style={{ ...s.input, fontFamily: palette.mono }} />
          </div>
          <div style={{ gridColumn: '1 / -1', ...s.field }}>
            <div style={s.label}>Địa chỉ giao hàng</div>
            <input type="text" value={composeAddress} onChange={(e) => setComposeAddress(e.target.value)} placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh thành..." style={s.input} />
          </div>
          <div style={s.field}>
            <div style={s.label}>Nick mạng xã hội (tùy chọn)</div>
            <input type="text" value={composeSocialHandle} onChange={(e) => setComposeSocialHandle(e.target.value)} placeholder="Ví dụ: @hoangyen.read" style={{ ...s.input, fontFamily: palette.mono, color: palette.primary }} />
          </div>
        </div>
      </div>

      {/* Step 2: Books */}
      <div style={s.card}>
        <div style={{ ...s.sectionHead, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <Package style={{ width: 16, height: 16 }} /> 2. Sách Chọn Trong Đơn ({composeItems.length} cuốn)
          <div style={{ ...s.row, gap: 4 }}>
            {CHANNELS.slice(0, 0)}
          </div>
        </div>
        <div style={{ ...s.row, marginBottom: 8, flexWrap: 'wrap', gap: 6 }}>
          <span style={{ fontSize: 11, color: palette.muted }}>Thêm nhanh:</span>
          {AVAILABLE_CATALOG_BOOKS.slice(0, 4).map((bk) => (
            <button
              key={bk.id}
              type="button"
              onClick={() => addBook(bk)}
              style={{ ...s.chip, ...(composeItems.some((it) => it.title === bk.title) ? s.chipOn : {}) }}
            >
              <Plus style={{ width: 14, height: 14, marginRight: 5 }} /> {bk.title.split(' ')[0]}
            </button>
          ))}
        </div>
        <div style={s.tableWrap}>
          <table style={s.table}>
            <thead>
              <tr>
                <th style={s.th}>Sách</th>
                <th style={s.th} style={{ textAlign: 'right' }}>Giá / cuốn</th>
                <th style={s.th} style={{ textAlign: 'center' }}>Số lượng</th>
                <th style={s.th} style={{ textAlign: 'right' }}>Thành tiền</th>
                <th style={s.th} style={{ width: 60 }} />
              </tr>
            </thead>
            <tbody>
              {composeItems.map((item, idx) => (
                <tr key={idx}>
                  <td style={s.td}>
                    <div style={{ display: 'flex', gap: 10, alignItems: 'center' }}>
                      <img src={item.image} alt={item.title} style={{ width: 44, height: 56, objectFit: 'cover', borderRadius: 6, border: `1px solid ${palette.border}` }} />
                      <div>
                        <div style={{ fontWeight: 700, color: palette.text }}>{item.title}</div>
                        <div style={{ fontSize: 11, color: palette.muted }}>{fmtMoney(item.price)}</div>
                      </div>
                    </div>
                  </td>
                  <td style={{ ...s.td, textAlign: 'right' }}>{fmtMoney(item.price)}</td>
                  <td style={{ ...s.td, textAlign: 'center' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 4, border: `1px solid #d1d5db`, background: '#fff', borderRadius: 6, overflow: 'hidden', width: 110 }}>
                      <button type="button" onClick={() => changeQty(idx, -1)} disabled={item.quantity <= 1} style={{ padding: '4px 8px', fontSize: 16, cursor: item.quantity <= 1 ? 'not-allowed' : 'pointer', color: item.quantity <= 1 ? '#94a3b8' : '#64748b' }}>-</button>
                      <span style={{ padding: '0 8px', fontWeight: 700 }}>{item.quantity}</span>
                      <button type="button" onClick={() => changeQty(idx, 1)} style={{ padding: '4px 8px', fontSize: 16, cursor: 'pointer', color: '#64748b' }}>+</button>
                    </div>
                  </td>
                  <td style={{ ...s.td, textAlign: 'right' }}>{fmtMoney(item.price * item.quantity)}</td>
                  <td style={{ ...s.td, textAlign: 'center' }}>
                    <button type="button" onClick={() => removeItem(idx)} style={{ padding: 4, cursor: 'pointer', color: '#94a3b8', background: 'transparent', border: 'none' }}>✕</button>
                  </td>
                </tr>
              ))}
              {composeItems.length === 0 && (
                <tr><td colSpan={5} style={{ ...s.td, textAlign: 'center', color: palette.muted }}>Chưa có sách nào trong đơn</td></tr>
              )}
            </tbody>
          </table>
        </div>
        <div style={{ ...s.row, marginTop: 8 }}>
          <select className="flex-1 p-2 border rounded-xl bg-slate-50" style={s.select} onChange={(e) => {
            const book = AVAILABLE_CATALOG_BOOKS.find((b) => b.id === e.target.value);
            if (book) addBook(book);
          }}>
            <option value="">-- Thêm tựa sách khác từ kho --</option>
            {AVAILABLE_CATALOG_BOOKS.map((b) => (
              <option key={b.id} value={b.id}>{b.title} - {fmtMoney(b.price)}</option>
            ))}
          </select>
        </div>
      </div>

      {/* Step 3: Hold settings */}
      {composerMode === 'hold_order' && (
        <div style={s.card}>
          <div style={s.sectionHead}>
            <Bookmark style={{ width: 16, height: 16 }} /> 3. Cài Đặt Giữ Đơn & Khóa Tồn Kho
          </div>
          <div style={s.grid}>
            <div style={s.field}>
              <div style={s.label}>Lý do giữ đơn</div>
              <select value={composeHoldReason} onChange={(e) => setComposeHoldReason(e.target.value as any)} style={s.select}>
                {HOLD_REASONS.map((r) => (
                  <option key={r.key} value={r.key}>{r.label}</option>
                ))}
              </select>
            </div>
            <div style={s.field}>
              <div style={s.label}>Thời hạn giữ sách</div>
              <select value={composeHoldDays} onChange={(e) => setComposeHoldDays(Number(e.target.value))} style={s.select}>
                {HOLD_DAYS.map((d) => (
                  <option key={d} value={d}>{d === 1 ? 'Giữ trong 24 giờ' : d === 3 ? `Giữ trong ${d} ngày (khuyên dùng)` : `Giữ trong ${d} ngày`}</option>
                ))}
              </select>
            </div>
            <div style={{ gridColumn: '1 / -1', ...s.field }}>
              <div style={s.label}>Ghi chú lưu giữ đơn</div>
              <input type="text" value={composeHoldNotes} onChange={(e) => setComposeHoldNotes(e.target.value)} placeholder="Ví dụ: Khách dặn giữ đơn để canh phiên live..." style={s.input} />
              <p style={{ fontSize: 11, color: palette.muted, marginTop: 4 }}>
                {composeItems.reduce((acc, it) => acc + it.quantity, 0)} cuốn sách trong đơn sẽ được tạm khóa trong kho.
              </p>
            </div>
          </div>
        </div>
      )}

      {/* Step 4: Pricing */}
      <div style={s.card}>
        <div style={s.sectionHead}>
          <DollarSign style={{ width: 16, height: 16 }} /> {composerMode === 'hold_order' ? '4. Thanh Toán & Chiết Khấu' : '3. Thanh Toán & Vận Chuyển'}
        </div>
        <div style={s.grid}>
          <div style={s.field}>
            <div style={s.label}>Phí vận chuyển (VNĐ)</div>
            <input type="number" value={composeShippingFee} onChange={(e) => setComposeShippingFee(Number(e.target.value || 0))} style={{ ...s.input, fontFamily: palette.mono }} />
          </div>
          <div style={s.field}>
            <div style={s.label}>Giảm giá / Voucher (VNĐ)</div>
            <input type="number" value={composeDiscount} onChange={(e) => setComposeDiscount(Number(e.target.value || 0))} style={{ ...s.input, fontFamily: palette.mono, color: palette.red }} />
          </div>
          <div style={s.field}>
            <div style={s.label}>Hình thức thanh toán</div>
            <select value={composePaymentMethod} onChange={(e) => setComposePaymentMethod(e.target.value)} style={s.select}>
              <option value="COD - Thu tiền khi nhận">COD - Thu tiền khi nhận</option>
              <option value="Chuyển khoản VietQR">Chuyển khoản VietQR</option>
              <option value="Ví MoMo">Ví MoMo</option>
              <option value="Thanh toán khi chốt gom đơn">Thanh toán khi chốt gom đơn</option>
            </select>
          </div>
        </div>
        <div style={{ ...s.kv, marginTop: 10 }}>
          <div style={s.kvItem}>
            <div style={{ fontSize: 11, color: palette.muted }}>Tạm tính tiền sách</div>
            <div style={{ fontWeight: 700 }}>{fmtMoney(subtotal)}</div>
          </div>
          <div style={s.kvItem}>
            <div style={{ fontSize: 11, color: palette.muted }}>Phí vận chuyển</div>
            <div style={{ fontWeight: 700 }}>{composeShippingFee === 0 ? 'Miễn phí' : fmtMoney(Number(composeShippingFee))}</div>
          </div>
          <div style={s.kvItem}>
            <div style={{ fontSize: 11, color: palette.muted }}>Giảm giá</div>
            <div style={{ fontWeight: 700, color: palette.red }}>{composeDiscount === 0 ? '0' : `-${fmtMoney(Number(composeDiscount))}`}</div>
          </div>
          <div style={s.kvItem}>
            <div style={{ fontSize: 11, color: palette.muted }}>Tổng thanh toán</div>
            <div style={{ fontWeight: 700, color: palette.red, fontSize: 16 }}>{fmtMoney(totalAmount)}</div>
          </div>
        </div>
      </div>

      {/* Submit */}
      <div style={s.actions}>
        <button type="button" style={{ ...s.button, ...s.buttonGhost }} onClick={goBack}>Hủy Bỏ</button>
        <button type="submit" style={{ ...s.button, ...s.buttonPrimary, padding: '10px 20px', fontWeight: 700 }} onClick={(e) => handleSubmit(e)}>
          {composerMode === 'hold_order'
            ? (<><Bookmark style={{ width: 16, height: 16, marginRight: 6 }} /> Lưu & Giữ Đơn Cho Khách ({composeHoldDays} ngày)</>)
            : (<><Check style={{ width: 16, height: 16, marginRight: 6 }} /> Hoàn Tất & Chốt Đơn Giao Ngay</>)}
        </button>
      </div>

      {busy && (
        <div style={{ ...s.alert, background: palette.primaryBg, color: palette.primary, borderColor: '#bfdbfe', marginTop: 10 }}>
          Đang tạo đơn hàng…
        </div>
      )}
    </div>
  );
}
