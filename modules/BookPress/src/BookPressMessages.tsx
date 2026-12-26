import React, { useState, useEffect } from 'react';
import { bpApiUrl } from './urls';

type SnsChannel = 'facebook' | 'instagram' | 'tiktok' | 'zalo' | 'shopee' | 'bookpress' | 'web' | 'bookhub' | 'all';

type OrderStatus = 'Chờ xử lý' | 'Giữ đơn' | 'Đang giao' | 'Đã hoàn thành' | 'Đã hủy';

interface ChatMessage {
  id: string;
  sender: 'customer' | 'seller' | 'system';
  text: string;
  timestamp: string;
  isOrderCard?: boolean;
  linkedOrderId?: string;
  orderActionType?: 'draft_created' | 'order_confirmed' | 'order_held';
}

interface OrderInfo {
  id: string;
  bookTitle: string;
  bookImage: string;
  price: number;
  quantity: number;
  shippingFee: number;
  status: OrderStatus;
  shippingCode: string;
  paymentMethod: string;
}

interface CustomerInfo {
  name: string;
  avatar: string;
  phone: string;
  email: string;
  address: string;
  socialHandle: string;
}

interface Conversation {
  id: string;
  external_id: string;
  channel: SnsChannel;
  customer: CustomerInfo;
  lastMessage: string;
  lastMessageTime: string;
  unreadCount: number;
  order: OrderInfo;
  tags: string[];
  messages: ChatMessage[];
}

const CHANNEL_CONFIG: Record<string, { label: string; badgeBg: string; dotBg: string; shortLabel: string; icon: string }> = {
  facebook: { label: 'Facebook Messenger', badgeBg: 'bg-blue-50 text-blue-700 border-blue-200', dotBg: 'bg-[#1877F2]', shortLabel: 'Facebook', icon: 'f' },
  instagram: { label: 'Instagram Direct', badgeBg: 'bg-pink-50 text-pink-700 border-pink-200', dotBg: 'bg-[#E1306C]', shortLabel: 'Instagram', icon: 'ig' },
  tiktok: { label: 'TikTok Shop', badgeBg: 'bg-slate-900 text-white border-slate-700', dotBg: 'bg-[#00F2FE]', shortLabel: 'TikTok', icon: 'tt' },
  zalo: { label: 'Zalo OA', badgeBg: 'bg-sky-50 text-sky-700 border-sky-200', dotBg: 'bg-[#0068FF]', shortLabel: 'Zalo', icon: 'z' },
  shopee: { label: 'Shopee Mall', badgeBg: 'bg-orange-50 text-orange-700 border-orange-200', dotBg: 'bg-[#EE4D2D]', shortLabel: 'Shopee', icon: 's' },
  bookpress: { label: 'BookPress Web', badgeBg: 'bg-emerald-50 text-emerald-700 border-emerald-200', dotBg: 'bg-[#10B981]', shortLabel: 'BookPress', icon: 'bp' },
  web: { label: 'BookPress Web', badgeBg: 'bg-emerald-50 text-emerald-700 border-emerald-200', dotBg: 'bg-[#10B981]', shortLabel: 'BookPress', icon: 'bp' },
  bookhub: { label: 'BookHub Sàn (Nội bộ)', badgeBg: 'bg-blue-50 text-blue-700 border-blue-200', dotBg: 'bg-blue-600', shortLabel: 'BookHub', icon: 'bh' },
};

const STATUS_COLORS: Record<string, string> = {
  'Chờ xử lý': 'bg-amber-100 text-amber-800 border-amber-200',
  'Giữ đơn': 'bg-purple-100 text-purple-800 border-purple-200',
  'Đang giao': 'bg-blue-100 text-blue-800 border-blue-200',
  'Đã hoàn thành': 'bg-emerald-100 text-emerald-800 border-emerald-200',
  'Đã hủy': 'bg-rose-100 text-rose-800 border-rose-200',
};

const QUICK_REPLIES = [
  'Dạ cuốn sách này kho đang có sẵn 100% bản quyền ạ!',
  'Shop gói kỹ 3 lớp màng co xốp khí chống sốc bạn nha.',
  'Đơn từ 200k áp dụng mã FREESHIP miễn phí giao hàng toàn quốc.',
  'Dạ bạn gửi shop xin Số điện thoại & Địa chỉ để lên đơn ngay nhé!',
  'Đơn hàng đã bàn giao shipper, dự kiến giao trong ngày mai ạ.',
];

function isBookPressOrder(conv: Conversation): boolean {
  return conv.channel === 'bookpress' || conv.channel === 'web' || conv.channel === 'bookhub';
}

function formatMoney(amount: number): string {
  return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
}

const s: Record<string, React.CSSProperties> = {
  page: { background: '#fff', borderRadius: 16, border: '1px solid #e2e8f0', boxShadow: '0 1px 3px rgba(0,0,0,0.05)', display: 'flex', flexDirection: 'column', overflow: 'hidden', position: 'relative', minHeight: 650 },
  topBar: { padding: '8px 12px', background: '#f8fafc', borderBottom: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8 },
  topBarLeft: { display: 'flex', alignItems: 'center', gap: 8, minWidth: 0 },
  topBarIcon: { width: 28, height: 28, borderRadius: 8, background: '#2563eb', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontWeight: 700, fontSize: 12, flexShrink: 0 },
  topBarTitle: { fontSize: 13, fontWeight: 700, color: '#0f172a', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' },
  topBarSubtitle: { fontSize: 10, color: '#64748b', marginTop: 2 },
  syncBtn: { padding: '6px 10px', background: '#fff', border: '1px solid #e2e8f0', borderRadius: 8, fontSize: 11, fontWeight: 700, color: '#334155', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: 4 },
  channelBar: { padding: '8px 12px', background: '#fff', borderBottom: '1px solid #e2e8f0', display: 'flex', gap: 6, overflowX: 'auto' },
  channelBtn: { padding: '4px 10px', borderRadius: 12, fontSize: 11, fontWeight: 700, whiteSpace: 'nowrap', cursor: 'pointer', border: 'none', display: 'flex', alignItems: 'center', gap: 4 },
  channelBtnActive: { background: '#2563eb', color: '#fff' },
  channelBtnInactive: { background: '#f1f5f9', color: '#64748b' },
  channelCount: { fontSize: 10, padding: '1px 5px', borderRadius: 8, fontWeight: 700 },
  mainLayout: { flex: 1, display: 'flex', overflow: 'hidden' },
  convList: { width: '100%', maxWidth: 360, minWidth: 280, borderRight: '1px solid #e2e8f0', background: '#fff', display: 'flex', flexDirection: 'column', flexShrink: 0 },
  sourceTabs: { padding: '10px 12px', borderBottom: '1px solid #e2e8f0', background: '#f8fafc' },
  sourceTabsGrid: { display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 4, background: '#e2e8f0', padding: 4, borderRadius: 10 },
  sourceTabBtn: { padding: '6px 4px', borderRadius: 8, fontSize: 11, fontWeight: 700, textAlign: 'center', cursor: 'pointer', border: 'none', transition: 'all 0.15s' },
  searchBox: { padding: '10px 12px', borderBottom: '1px solid #f1f5f9' },
  searchInput: { width: '100%', padding: '6px 12px 6px 32px', borderRadius: 12, border: '1px solid #e2e8f0', background: '#f8fafc', fontSize: 11, color: '#0f172a', outline: 'none', boxSizing: 'border-box' },
  convItem: { padding: 12, cursor: 'pointer', transition: 'background 0.15s', borderBottom: '1px solid #f1f5f9', display: 'flex', alignItems: 'flex-start', gap: 10, position: 'relative' },
  convItemActive: { background: '#eff6ff', borderLeft: '4px solid #2563eb' },
  convAvatar: { width: 44, height: 44, borderRadius: 12, objectFit: 'cover', border: '1px solid #e2e8f0', flexShrink: 0 },
  convInfo: { flex: 1, minWidth: 0 },
  convName: { fontSize: 12, fontWeight: 700, color: '#0f172a', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' },
  convTime: { fontSize: 10, color: '#94a3b8', whiteSpace: 'nowrap' },
  convBadge: { fontSize: 9, fontWeight: 700, padding: '1px 5px', borderRadius: 4, border: '1px solid', display: 'inline-block', marginTop: 2 },
  convPreview: { fontSize: 11, color: '#64748b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', marginTop: 4 },
  convOrder: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 4, marginTop: 6, paddingTop: 4, borderTop: '1px solid #f1f5f9', fontSize: 10 },
  unreadBadge: { width: 20, height: 20, borderRadius: '50%', background: '#ef4444', color: '#fff', fontSize: 10, fontWeight: 700, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0, border: '2px solid #fff' },
  chatPanel: { flex: 1, display: 'flex', flexDirection: 'column', background: '#f8fafc' },
  chatHeader: { padding: '10px 16px', background: '#fff', borderBottom: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8, boxShadow: '0 1px 2px rgba(0,0,0,0.02)' },
  chatHeaderLeft: { display: 'flex', alignItems: 'center', gap: 10 },
  chatAvatar: { width: 36, height: 36, borderRadius: 12, objectFit: 'cover', border: '1px solid #e2e8f0' },
  chatName: { fontSize: 13, fontWeight: 700, color: '#0f172a' },
  chatSub: { fontSize: 10, color: '#64748b' },
  chatActions: { display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap' },
  actionBtn: { padding: '6px 10px', borderRadius: 10, fontSize: 11, fontWeight: 700, cursor: 'pointer', border: '1px solid', display: 'flex', alignItems: 'center', gap: 4, transition: 'all 0.15s' },
  orderBanner: { padding: '8px 16px', background: 'linear-gradient(to right, #eff6ff, #e0e7ff)', borderBottom: '1px solid #bfdbfe', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8, fontSize: 11 },
  messagesArea: { flex: 1, overflowY: 'auto', padding: 16, display: 'flex', flexDirection: 'column', gap: 12 },
  msgRow: { display: 'flex', alignItems: 'flex-end', gap: 8 },
  msgRowRight: { justifyContent: 'flex-end' },
  msgBubble: { maxWidth: '75%', padding: 10, borderRadius: 16, fontSize: 12, lineHeight: 1.6, fontWeight: 500, boxShadow: '0 1px 2px rgba(0,0,0,0.05)' },
  msgBubbleSeller: { background: '#2563eb', color: '#fff', borderBottomRightRadius: 4 },
  msgBubbleCustomer: { background: '#fff', color: '#334155', border: '1px solid #e2e8f0', borderBottomLeftRadius: 4 },
  msgTime: { fontSize: 9, marginTop: 4, textAlign: 'right', opacity: 0.6 },
  systemMsg: { alignSelf: 'center', background: '#f1f5f9', color: '#64748b', fontSize: 10, fontWeight: 600, padding: '4px 12px', borderRadius: 12, maxWidth: 400, textAlign: 'center' },
  quickReplies: { padding: '6px 12px', background: '#fff', borderTop: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', gap: 6, overflowX: 'auto' },
  quickReplyBtn: { padding: '4px 10px', background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: 12, fontSize: 10, fontWeight: 600, color: '#334155', cursor: 'pointer', whiteSpace: 'nowrap', transition: 'all 0.15s' },
  inputArea: { padding: 10, background: '#fff', borderTop: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', gap: 8 },
  inputField: { flex: 1, padding: '8px 14px', borderRadius: 12, border: '1px solid #e2e8f0', background: '#f8fafc', fontSize: 12, color: '#0f172a', outline: 'none' },
  sendBtn: { padding: 8, borderRadius: 12, background: '#2563eb', color: '#fff', border: 'none', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' },
  crmPanel: { width: '100%', maxWidth: 320, minWidth: 260, borderLeft: '1px solid #e2e8f0', background: '#fff', display: 'flex', flexDirection: 'column', overflowY: 'auto', padding: 16, gap: 16 },
  crmProfile: { textAlign: 'center', paddingBottom: 16, borderBottom: '1px solid #f1f5f9' },
  crmAvatar: { width: 64, height: 64, borderRadius: 16, objectFit: 'cover', border: '2px solid #fff', boxShadow: '0 2px 4px rgba(0,0,0,0.1)', margin: '0 auto' },
  crmName: { fontSize: 14, fontWeight: 800, color: '#0f172a', marginTop: 8 },
  crmHandle: { fontSize: 11, color: '#64748b', fontFamily: 'monospace' },
  crmSection: { display: 'flex', flexDirection: 'column', gap: 8 },
  crmLabel: { fontSize: 10, fontWeight: 700, color: '#334155', textTransform: 'uppercase' as const, letterSpacing: 0.5 },
  crmInfo: { padding: 10, borderRadius: 12, background: '#f8fafc', border: '1px solid #e2e8f0', fontSize: 11, color: '#334155' },
  crmOrder: { padding: 12, borderRadius: 12, border: '1px solid #e2e8f0' },
  toast: { position: 'absolute' as const, top: 12, left: '50%', transform: 'translateX(-50%)', zIndex: 50, background: '#0f172a', color: '#fff', fontWeight: 700, fontSize: 11, padding: '8px 16px', borderRadius: 12, boxShadow: '0 4px 12px rgba(0,0,0,0.2)', display: 'flex', alignItems: 'center', gap: 8, border: '1px solid #334155' },
  modalOverlay: { position: 'fixed' as const, inset: 0, background: 'rgba(15,23,42,0.4)', backdropFilter: 'blur(2px)', zIndex: 100, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16 },
  modalBox: { background: '#fff', borderRadius: 16, width: '100%', maxWidth: 420, border: '1px solid #e2e8f0', boxShadow: '0 8px 24px rgba(0,0,0,0.15)', overflow: 'hidden' },
  modalHeader: { padding: '16px 24px', borderBottom: '1px solid #f1f5f9', display: 'flex', alignItems: 'center', justifyContent: 'space-between', background: '#f8fafc' },
  modalTitle: { fontSize: 13, fontWeight: 700, color: '#334155', display: 'flex', alignItems: 'center', gap: 6 },
  modalBody: { padding: 24, display: 'flex', flexDirection: 'column', gap: 16 },
  modalLabel: { fontSize: 11, fontWeight: 700, color: '#64748b', textTransform: 'uppercase' as const, letterSpacing: 0.5 },
  modalInput: { width: '100%', padding: '10px 16px', borderRadius: 10, border: '1px solid #e2e8f0', background: '#f8fafc', fontSize: 12, color: '#0f172a', outline: 'none', boxSizing: 'border-box' },
  modalFooter: { display: 'flex', alignItems: 'center', justifyContent: 'flex-end', gap: 8, paddingTop: 8, borderTop: '1px solid #f1f5f9' },
  modalBtn: { padding: '8px 16px', borderRadius: 8, fontSize: 12, fontWeight: 600, cursor: 'pointer', border: 'none' },
  modalBtnSecondary: { background: '#f1f5f9', color: '#334155' },
  modalBtnPrimary: { background: '#9333ea', color: '#fff' },
};

export function BookPressMessages() {
  const [conversations, setConversations] = useState<Conversation[]>([]);
  const [activeChatId, setActiveChatId] = useState<string>('');
  const [selectedChannel, setSelectedChannel] = useState<'all' | SnsChannel>('all');
  const [sourceTab, setSourceTab] = useState<'all' | 'internal' | 'bookpress'>('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [inputText, setInputText] = useState('');
  const [isSyncing, setIsSyncing] = useState(false);
  const [syncToast, setSyncToast] = useState<string | null>(null);
  const [showHoldModal, setShowHoldModal] = useState(false);
  const [holdDays, setHoldDays] = useState(3);
  const [holdReason, setHoldReason] = useState('Chờ gom đơn (canh thêm sách livestream)');
  const [mobileView, setMobileView] = useState<'list' | 'chat' | 'details'>('list');

  useEffect(() => {
    loadConversations();
  }, []);

  const loadConversations = async () => {
    try {
      const siteId = (window as any).__BOOKPRESS_SITE__?.siteId ?? '';
      const res = await fetch(bpApiUrl(`/messages/conversations`), {
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      });
      if (res.ok) {
        const data = await res.json();
        const convs = data?.data ?? data ?? [];
        setConversations(Array.isArray(convs) ? convs : []);
        if (convs.length > 0) setActiveChatId(convs[0].id);
      } else {
        const demo = getDemoConversations();
        setConversations(demo);
        setActiveChatId(demo[0]?.id ?? '');
      }
    } catch {
      const demo = getDemoConversations();
      setConversations(demo);
      setActiveChatId(demo[0]?.id ?? '');
    }
  };

  const activeChat = conversations.find(c => c.id === activeChatId) || conversations[0];

  const filteredConversations = conversations.filter((c) => {
    const matchesSource = sourceTab === 'all' || (sourceTab === 'internal' ? !isBookPressOrder(c) : isBookPressOrder(c));
    const matchesChannel = selectedChannel === 'all' || c.channel === selectedChannel;
    const matchesSearch = !searchQuery || c.customer.name.toLowerCase().includes(searchQuery.toLowerCase()) || c.lastMessage.toLowerCase().includes(searchQuery.toLowerCase()) || c.order.id.toLowerCase().includes(searchQuery.toLowerCase());
    return matchesSource && matchesChannel && matchesSearch;
  });

  const internalCount = conversations.filter(c => !isBookPressOrder(c)).length;
  const bookpressCount = conversations.filter(c => isBookPressOrder(c)).length;

  const triggerSync = () => {
    setIsSyncing(true);
    setTimeout(() => {
      setIsSyncing(false);
      setSyncToast('Đã đồng bộ tin nhắn mới nhất từ 6 kênh SNS!');
      setTimeout(() => setSyncToast(null), 3000);
    }, 900);
  };

  const handleSendMessage = (textToSend?: string) => {
    const text = textToSend || inputText;
    if (!text.trim() || !activeChat) return;

    const newMessage: ChatMessage = {
      id: `msg-${Date.now()}`,
      sender: 'seller',
      text: text.trim(),
      timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
    };

    setConversations(prev => prev.map(c => {
      if (c.id === activeChat.id) {
        return { ...c, messages: [...c.messages, newMessage], lastMessage: text.trim(), lastMessageTime: newMessage.timestamp };
      }
      return c;
    }));
    if (!textToSend) setInputText('');
  };

  const handleDraftOrder = () => {
    if (!activeChat) return;
    const draftId = activeChat.order.id.startsWith('#') ? activeChat.order.id : `#DRAFT-${Math.floor(10000 + Math.random() * 90000)}`;
    const systemDraftMsg: ChatMessage = {
      id: `msg-draft-${Date.now()}`,
      sender: 'system',
      text: `⚡ BookHub AI đã soạn draft đơn hàng ${draftId} từ cuộc trò chuyện:\n• Sản phẩm: ${activeChat.order.bookTitle} (x${activeChat.order.quantity})\n• Người nhận: ${activeChat.customer.name} - ${activeChat.customer.phone}\n• Địa chỉ: ${activeChat.customer.address}\n• Tổng tiền: ${formatMoney(activeChat.order.price * activeChat.order.quantity + activeChat.order.shippingFee)}\n\n👉 Vui lòng nhấn [Chủ Shop Xác Nhận (Chốt Đơn)] để liên kết đơn vào Quản Lý Đơn Hàng.`,
      timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
      isOrderCard: true,
      linkedOrderId: draftId,
      orderActionType: 'draft_created',
    };
    setConversations(prev => prev.map(c => c.id === activeChat.id ? { ...c, messages: [...c.messages, systemDraftMsg] } : c));
    setSyncToast(`⚡ BookHub đã soạn draft đơn hàng ${draftId} thành công!`);
    setTimeout(() => setSyncToast(null), 3000);
  };

  const handleQuickConfirmOrder = () => {
    if (!activeChat) return;
    const shippingCode = activeChat.order.shippingCode || `SHIP-${Math.floor(100000 + Math.random() * 900000)}`;
    const confirmMsg: ChatMessage = {
      id: `msg-confirm-${Date.now()}`,
      sender: 'seller',
      text: `✅ ĐÃ CHỐT ĐƠN: Đơn hàng ${activeChat.order.id} đã được chủ shop xác nhận thành công!\n• Mã vận đơn: #${shippingCode}\n• Trạng thái: Đang chuẩn bị bàn giao bưu tá`,
      timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
      isOrderCard: true,
      linkedOrderId: activeChat.order.id,
      orderActionType: 'order_confirmed',
    };
    setConversations(prev => prev.map(c => c.id === activeChat.id ? { ...c, order: { ...c.order, status: 'Đang giao', shippingCode }, messages: [...c.messages, confirmMsg] } : c));
    setSyncToast(`Đã chốt đơn ${activeChat.order.id}!`);
    setTimeout(() => setSyncToast(null), 3000);
  };

  const handleHoldOrderFromChat = () => {
    if (!activeChat) return;
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + holdDays);
    const holdDateStr = `${targetDate.toLocaleDateString('vi-VN')} - 18:00`;
    const holdMsg: ChatMessage = {
      id: `msg-hold-${Date.now()}`,
      sender: 'seller',
      text: `⏳ SHOP ĐÃ GIỮ ĐƠN CHO BẠN:\n• Đơn hàng: ${activeChat.order.id}\n• Thời hạn giữ: Đến ${holdDateStr}\n• Lý do: ${holdReason}`,
      timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
      isOrderCard: true,
      linkedOrderId: activeChat.order.id,
      orderActionType: 'order_held',
    };
    setConversations(prev => prev.map(c => c.id === activeChat.id ? { ...c, order: { ...c.order, status: 'Giữ đơn' }, messages: [...c.messages, holdMsg] } : c));
    setShowHoldModal(false);
    setSyncToast(`Đã giữ đơn ${activeChat.order.id} (${holdDays} ngày)!`);
    setTimeout(() => setSyncToast(null), 3000);
  };

  const getChannelBadge = (channel?: SnsChannel) => CHANNEL_CONFIG[channel || 'web'] || CHANNEL_CONFIG.web;

  return (
    <div style={s.page}>
      {syncToast && (
        <div style={s.toast}>
          <span>✅</span>
          <span>{syncToast}</span>
        </div>
      )}

      {/* Top bar */}
      <div style={s.topBar}>
        <div style={s.topBarLeft}>
          <div style={s.topBarIcon}>💬</div>
          <div style={{ minWidth: 0 }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
              <h2 style={s.topBarTitle}>Tin Nhắn & Đơn Đa Kênh SNS</h2>
              <span style={{ background: '#ecfdf5', color: '#047857', border: '1px solid #a7f3d0', fontSize: 10, fontWeight: 800, padding: '1px 6px', borderRadius: 8, whiteSpace: 'nowrap' }}>
                🟢 6 Kênh
              </span>
            </div>
            <p style={s.topBarSubtitle}>Facebook, Instagram, TikTok Shop, Zalo OA, Shopee, BookPress</p>
          </div>
        </div>
        <button onClick={triggerSync} disabled={isSyncing} style={{ ...s.syncBtn, opacity: isSyncing ? 0.5 : 1 }}>
          {isSyncing ? '⏳ Đang sync...' : '🔄 Đồng Bộ'}
        </button>
      </div>

      {/* Channel filter */}
      <div style={s.channelBar}>
        {[
          { id: 'all' as const, label: 'Tất Cả Kênh', count: conversations.length },
          { id: 'facebook' as const, label: 'Facebook', count: conversations.filter(c => c.channel === 'facebook').length },
          { id: 'instagram' as const, label: 'Instagram', count: conversations.filter(c => c.channel === 'instagram').length },
          { id: 'tiktok' as const, label: 'TikTok', count: conversations.filter(c => c.channel === 'tiktok').length },
          { id: 'zalo' as const, label: 'Zalo OA', count: conversations.filter(c => c.channel === 'zalo').length },
          { id: 'shopee' as const, label: 'Shopee', count: conversations.filter(c => c.channel === 'shopee').length },
          { id: 'bookpress' as const, label: 'BookPress', count: bookpressCount },
        ].map(tab => (
          <button key={tab.id} onClick={() => setSelectedChannel(tab.id)} style={{ ...s.channelBtn, ...(selectedChannel === tab.id ? s.channelBtnActive : s.channelBtnInactive) }}>
            <span>{tab.label}</span>
            <span style={{ ...s.channelCount, background: selectedChannel === tab.id ? 'rgba(255,255,255,0.2)' : '#fff', color: selectedChannel === tab.id ? '#fff' : '#334155' }}>{tab.count}</span>
          </button>
        ))}
      </div>

      {/* Main 3-panel */}
      <div style={s.mainLayout}>
        {/* Column 1: Conversations list */}
        <div style={{ ...s.convList, display: mobileView !== 'list' ? 'none' : 'flex' } as React.CSSProperties}>
          <div style={s.sourceTabs}>
            <div style={{ fontSize: 10, fontWeight: 700, color: '#64748b', marginBottom: 6, paddingLeft: 2, textTransform: 'uppercase' as const, letterSpacing: 0.5 }}>
              NGUỒN ĐƠN HÀNG
            </div>
            <div style={s.sourceTabsGrid}>
              <button onClick={() => setSourceTab('all')} style={{ ...s.sourceTabBtn, background: sourceTab === 'all' ? '#fff' : 'transparent', color: sourceTab === 'all' ? '#0f172a' : '#64748b', fontWeight: sourceTab === 'all' ? 900 : 700, boxShadow: sourceTab === 'all' ? '0 1px 2px rgba(0,0,0,0.05)' : 'none' }}>
                Tất cả <span style={{ fontSize: 9, padding: '1px 4px', borderRadius: 6, background: sourceTab === 'all' ? '#f1f5f9' : 'rgba(255,255,255,0.6)', marginLeft: 2 }}>{conversations.length}</span>
              </button>
              <button onClick={() => setSourceTab('internal')} style={{ ...s.sourceTabBtn, background: sourceTab === 'internal' ? '#2563eb' : 'transparent', color: sourceTab === 'internal' ? '#fff' : '#64748b', fontWeight: sourceTab === 'internal' ? 900 : 700 }}>
                Nội bộ <span style={{ fontSize: 9, padding: '1px 4px', borderRadius: 6, background: sourceTab === 'internal' ? 'rgba(255,255,255,0.2)' : '#eff6ff', color: sourceTab === 'internal' ? '#fff' : '#2563eb', marginLeft: 2 }}>{internalCount}</span>
              </button>
              <button onClick={() => setSourceTab('bookpress')} style={{ ...s.sourceTabBtn, background: sourceTab === 'bookpress' ? '#059669' : 'transparent', color: sourceTab === 'bookpress' ? '#fff' : '#64748b', fontWeight: sourceTab === 'bookpress' ? 900 : 700 }}>
                BookPress <span style={{ fontSize: 9, padding: '1px 4px', borderRadius: 6, background: sourceTab === 'bookpress' ? 'rgba(255,255,255,0.2)' : '#ecfdf5', color: sourceTab === 'bookpress' ? '#fff' : '#059669', marginLeft: 2 }}>{bookpressCount}</span>
              </button>
            </div>
          </div>

          <div style={s.searchBox}>
            <input type="text" value={searchQuery} onChange={e => setSearchQuery(e.target.value)} placeholder="Tìm khách hàng, nick SNS, mã đơn..." style={s.searchInput} />
          </div>

          <div style={{ flex: 1, overflowY: 'auto', overflowX: 'hidden' }}>
            {filteredConversations.length === 0 ? (
              <div style={{ padding: 24, textAlign: 'center', color: '#94a3b8', fontSize: 12 }}>Không có tin nhắn nào</div>
            ) : filteredConversations.map(item => {
              const isActive = item.id === activeChatId;
              const badge = getChannelBadge(item.channel);
              return (
                <div key={item.id} onClick={() => { setActiveChatId(item.id); setMobileView('chat'); }} style={{ ...s.convItem, ...(isActive ? s.convItemActive : {}) }}>
                  <div style={{ position: 'relative', flexShrink: 0 }}>
                    <img src={item.customer.avatar} alt={item.customer.name} style={s.convAvatar} />
                    <span style={{ position: 'absolute', bottom: -4, right: -4, width: 16, height: 16, borderRadius: '50%', border: '2px solid #fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 9, fontWeight: 900, color: '#fff', background: badge.dotBg.replace('bg-[', '').replace(']', '') }}>
                      {badge.icon}
                    </span>
                  </div>
                  <div style={s.convInfo}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 4 }}>
                      <h4 style={s.convName}>{item.customer.name}</h4>
                      <span style={s.convTime}>{item.lastMessageTime}</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 4, marginTop: 2 }}>
                      <span style={{ ...s.convBadge, ...({ background: badge.badgeBg.split(' ')[0], color: badge.badgeBg.split(' ')[1], borderColor: badge.badgeBg.split(' ')[2] } as React.CSSProperties) }}>{badge.label}</span>
                      {isBookPressOrder(item) ? (
                        <span style={{ fontSize: 9, fontWeight: 800, padding: '1px 4px', borderRadius: 4, background: '#ecfdf5', color: '#047857', border: '1px solid #a7f3d0' }}>BookPress</span>
                      ) : (
                        <span style={{ fontSize: 9, fontWeight: 800, padding: '1px 4px', borderRadius: 4, background: '#eff6ff', color: '#1d4ed8', border: '1px solid #bfdbfe' }}>Nội bộ</span>
                      )}
                    </div>
                    <p style={s.convPreview}>{item.lastMessage}</p>
                    {item.order.id && (
                      <div style={s.convOrder}>
                        <span style={{ color: '#64748b', fontFamily: 'monospace', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{item.order.id} · {item.order.bookTitle}</span>
                        <span style={{ padding: '1px 5px', borderRadius: 4, fontSize: 9, fontWeight: 700, flexShrink: 0, background: (STATUS_COLORS[item.order.status] || STATUS_COLORS['Chờ xử lý']).split(' ')[0], color: (STATUS_COLORS[item.order.status] || STATUS_COLORS['Chờ xử lý']).split(' ')[1] }}>{item.order.status}</span>
                      </div>
                    )}
                  </div>
                  {item.unreadCount > 0 && (
                    <span style={s.unreadBadge}>{item.unreadCount}</span>
                  )}
                </div>
              );
            })}
          </div>
        </div>

        {/* Column 2: Active chat */}
        {activeChat ? (
          <div style={{ ...s.chatPanel, display: mobileView === 'list' ? 'none' : 'flex' } as React.CSSProperties}>
            <div style={s.chatHeader}>
              <div style={s.chatHeaderLeft}>
                <img src={activeChat.customer.avatar} alt={activeChat.customer.name} style={s.chatAvatar} />
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                    <h3 style={s.chatName}>{activeChat.customer.name}</h3>
                    <span style={{ fontSize: 9, fontWeight: 700, padding: '1px 5px', borderRadius: 4, border: '1px solid', background: getChannelBadge(activeChat.channel).badgeBg.split(' ')[0], color: getChannelBadge(activeChat.channel).badgeBg.split(' ')[1], borderColor: getChannelBadge(activeChat.channel).badgeBg.split(' ')[2] }}>
                      {getChannelBadge(activeChat.channel).label}
                    </span>
                  </div>
                  <p style={s.chatSub}>
                    {activeChat.customer.socialHandle && <span style={{ fontFamily: 'monospace', color: '#2563eb' }}>{activeChat.customer.socialHandle} · </span>}
                    {activeChat.customer.phone}
                  </p>
                </div>
              </div>
              <div style={s.chatActions}>
                <button onClick={handleDraftOrder} style={{ ...s.actionBtn, background: '#fffbeb', color: '#92400e', borderColor: '#fcd34d' }} title="Soạn Draft Đơn">
                  ✨ <span className="hidden sm:inline">Soạn Draft Đơn</span>
                </button>
                <button onClick={() => setShowHoldModal(true)} style={{ ...s.actionBtn, background: '#faf5ff', color: '#6b21a8', borderColor: '#d8b4fe' }} title="Giữ Đơn">
                  📌 <span className="hidden sm:inline">Giữ Đơn</span>
                </button>
                <button onClick={handleQuickConfirmOrder} style={{ ...s.actionBtn, background: '#059669', color: '#fff', borderColor: '#059669' }} title="Chốt Đơn Nhanh">
                  ✅ <span className="hidden sm:inline">Chốt Đơn Nhanh</span>
                </button>
                <button onClick={() => setMobileView('details')} style={{ ...s.actionBtn, background: '#fff', color: '#64748b', borderColor: '#e2e8f0' }} title="Chi Tiết">
                  ℹ️ <span className="hidden lg:inline">Chi Tiết</span>
                </button>
              </div>
            </div>

            {activeChat.order.id && (
              <div style={s.orderBanner}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 10, minWidth: 0 }}>
                  <img src={activeChat.order.bookImage} alt={activeChat.order.bookTitle} style={{ width: 32, height: 44, objectFit: 'cover', borderRadius: 6, border: '1px solid #bfdbfe', flexShrink: 0 }} />
                  <div style={{ minWidth: 0 }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                      <span style={{ fontFamily: 'monospace', fontWeight: 700, color: '#1e40af' }}>{activeChat.order.id}</span>
                      <span style={{ fontSize: 10, background: '#fff', color: '#334155', fontWeight: 700, padding: '1px 5px', borderRadius: 4, border: '1px solid #bfdbfe' }}>{activeChat.order.status}</span>
                    </div>
                    <p style={{ fontSize: 11, fontWeight: 700, color: '#0f172a', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{activeChat.order.bookTitle}</p>
                  </div>
                </div>
                <div style={{ textAlign: 'right', flexShrink: 0 }}>
                  <span style={{ fontWeight: 800, color: '#e11d48', fontSize: 12 }}>{formatMoney(activeChat.order.price)}</span>
                  <span style={{ display: 'block', fontSize: 10, color: '#64748b' }}>SL: {activeChat.order.quantity}</span>
                </div>
              </div>
            )}

            <div style={s.messagesArea}>
              {activeChat.messages.map(msg => {
                if (msg.orderActionType === 'draft_created') {
                  return (
                    <div key={msg.id} style={{ display: 'flex', justifyContent: 'center', margin: '8px 0' }}>
                      <div style={{ background: 'linear-gradient(to right, #fffbeb, #fed7aa)', border: '2px solid #fcd34d', color: '#78350f', padding: 14, borderRadius: 16, maxWidth: 420, boxShadow: '0 1px 2px rgba(0,0,0,0.05)' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid #fde68a', paddingBottom: 6 }}>
                          <span style={{ fontWeight: 800, fontSize: 12, color: '#92400e', display: 'flex', alignItems: 'center', gap: 6 }}>✨ BookOwl AI: Đơn Nháp</span>
                          <span style={{ fontSize: 10, fontFamily: 'monospace', color: '#b45309', background: '#fef3c7', padding: '1px 5px', borderRadius: 4 }}>{msg.linkedOrderId}</span>
                        </div>
                        <p style={{ fontSize: 12, whiteSpace: 'pre-wrap', lineHeight: 1.6, fontWeight: 500, marginTop: 8 }}>{msg.text}</p>
                        <button onClick={handleQuickConfirmOrder} style={{ marginTop: 8, padding: '6px 12px', background: '#059669', color: '#fff', border: 'none', borderRadius: 10, fontSize: 11, fontWeight: 900, cursor: 'pointer' }}>
                          ✅ Chủ Shop Xác Nhận (Chốt Đơn)
                        </button>
                      </div>
                    </div>
                  );
                }
                if (msg.orderActionType === 'order_confirmed') {
                  return (
                    <div key={msg.id} style={{ display: 'flex', justifyContent: 'center', margin: '8px 0' }}>
                      <div style={{ background: 'linear-gradient(to right, #ecfdf5, #ccfbf1)', border: '2px solid #6ee7b7', color: '#064e3b', padding: 14, borderRadius: 16, maxWidth: 420 }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid #a7f3d0', paddingBottom: 6 }}>
                          <span style={{ fontWeight: 800, fontSize: 12, color: '#065f46', display: 'flex', alignItems: 'center', gap: 6 }}>✅ Đã Chốt Đơn</span>
                          <span style={{ fontSize: 10, fontFamily: 'monospace', color: '#047857', background: '#d1fae5', padding: '1px 5px', borderRadius: 4 }}>{msg.linkedOrderId}</span>
                        </div>
                        <p style={{ fontSize: 12, whiteSpace: 'pre-wrap', lineHeight: 1.6, fontWeight: 500, marginTop: 8 }}>{msg.text}</p>
                      </div>
                    </div>
                  );
                }
                if (msg.orderActionType === 'order_held') {
                  return (
                    <div key={msg.id} style={{ display: 'flex', justifyContent: 'center', margin: '8px 0' }}>
                      <div style={{ background: 'linear-gradient(to right, #faf5ff, #ede9fe)', border: '2px solid #c4b5fd', color: '#4c1d95', padding: 14, borderRadius: 16, maxWidth: 420 }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid #ddd6fe', paddingBottom: 6 }}>
                          <span style={{ fontWeight: 800, fontSize: 12, color: '#5b21b6', display: 'flex', alignItems: 'center', gap: 6 }}>📌 Đã Giữ Đơn</span>
                          <span style={{ fontSize: 10, fontFamily: 'monospace', color: '#6d28d9', background: '#ede9fe', padding: '1px 5px', borderRadius: 4 }}>{msg.linkedOrderId}</span>
                        </div>
                        <p style={{ fontSize: 12, whiteSpace: 'pre-wrap', lineHeight: 1.6, fontWeight: 500, marginTop: 8 }}>{msg.text}</p>
                      </div>
                    </div>
                  );
                }
                if (msg.sender === 'system') {
                  return (
                    <div key={msg.id} style={s.systemMsg}>
                      {msg.text}
                    </div>
                  );
                }
                const isSeller = msg.sender === 'seller';
                return (
                  <div key={msg.id} style={{ ...s.msgRow, ...(isSeller ? s.msgRowRight : {}) }}>
                    {!isSeller && <img src={activeChat.customer.avatar} alt="Customer" style={{ width: 28, height: 28, borderRadius: '50%', objectFit: 'cover', border: '1px solid #e2e8f0', flexShrink: 0 }} />}
                    <div style={{ ...s.msgBubble, ...(isSeller ? s.msgBubbleSeller : s.msgBubbleCustomer) }}>
                      <p style={{ whiteSpace: 'pre-wrap' }}>{msg.text}</p>
                      <span style={{ ...s.msgTime, color: isSeller ? '#bfdbfe' : '#94a3b8' }}>{msg.timestamp}</span>
                    </div>
                  </div>
                );
              })}
            </div>

            <div style={s.quickReplies}>
              <span style={{ fontSize: 10, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase' as const, letterSpacing: 0.5, flexShrink: 0 }}>Mẫu:</span>
              {QUICK_REPLIES.map((reply, idx) => (
                <button key={idx} onClick={() => handleSendMessage(reply)} style={s.quickReplyBtn}>{reply}</button>
              ))}
            </div>

            <div style={s.inputArea}>
              <button onClick={() => handleSendMessage(`Dạ gửi bạn link thanh toán và ưu đãi độc quyền BookPress: https://phuongnambooks.vn/order/${activeChat.order.id}`)} style={{ padding: 8, borderRadius: 12, color: '#64748b', background: 'transparent', border: 'none', cursor: 'pointer' }} title="Gửi link thanh toán">
                🏷️
              </button>
              <input type="text" value={inputText} onChange={e => setInputText(e.target.value)} onKeyDown={e => { if (e.key === 'Enter') handleSendMessage(); }} placeholder={`Nhắn tin trực tiếp qua ${getChannelBadge(activeChat.channel).label}...`} style={s.inputField} />
              <button onClick={() => handleSendMessage()} disabled={!inputText.trim()} style={{ ...s.sendBtn, opacity: inputText.trim() ? 1 : 0.4 }}>
                ➤
              </button>
            </div>
          </div>
        ) : (
          <div style={{ flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 32, color: '#94a3b8', fontSize: 12 }}>
            Chọn một cuộc hội thoại để bắt đầu
          </div>
        )}

        {/* Column 3: Customer CRM */}
        {activeChat && (
          <div style={{ ...s.crmPanel, display: mobileView === 'details' ? 'flex' : 'none' } as React.CSSProperties}>
            {mobileView === 'details' && (
              <button onClick={() => setMobileView('chat')} style={{ display: 'flex', alignItems: 'center', gap: 4, fontSize: 11, fontWeight: 700, color: '#2563eb', paddingBottom: 8, borderBottom: '1px solid #f1f5f9', background: 'none', border: 'none', cursor: 'pointer' }}>
                ← Quay lại
              </button>
            )}
            <div style={s.crmProfile}>
              <img src={activeChat.customer.avatar} alt={activeChat.customer.name} style={s.crmAvatar} />
              <h4 style={s.crmName}>{activeChat.customer.name}</h4>
              <p style={s.crmHandle}>{activeChat.customer.socialHandle || activeChat.customer.phone}</p>
              <div style={{ display: 'flex', flexWrap: 'wrap', justifyContent: 'center', gap: 4, paddingTop: 4 }}>
                {activeChat.tags.map((t, idx) => (
                  <span key={idx} style={{ fontSize: 9, fontWeight: 700, background: '#eff6ff', color: '#1d4ed8', padding: '1px 6px', borderRadius: 8, border: '1px solid #bfdbfe' }}>{t}</span>
                ))}
              </div>
            </div>
            <div style={s.crmSection}>
              <h5 style={s.crmLabel}>Liên Hệ</h5>
              <div style={s.crmInfo}>
                <p style={{ display: 'flex', alignItems: 'center', gap: 8 }}>📞 {activeChat.customer.phone}</p>
                <p style={{ display: 'flex', alignItems: 'flex-start', gap: 8, marginTop: 6 }}>📍 {activeChat.customer.address}</p>
                <p style={{ display: 'flex', alignItems: 'center', gap: 8, marginTop: 6 }}>✉️ {activeChat.customer.email}</p>
              </div>
            </div>
            {activeChat.order.id && (
              <div style={s.crmSection}>
                <h5 style={s.crmLabel}>Đơn Hàng {activeChat.order.id}</h5>
                <div style={s.crmOrder}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                    <img src={activeChat.order.bookImage} alt="" style={{ width: 40, height: 56, objectFit: 'cover', borderRadius: 6, flexShrink: 0 }} />
                    <div style={{ minWidth: 0, flex: 1 }}>
                      <p style={{ fontWeight: 700, fontSize: 12, color: '#0f172a', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{activeChat.order.bookTitle}</p>
                      <p style={{ fontSize: 11, color: '#64748b' }}>x{activeChat.order.quantity}</p>
                    </div>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingTop: 8, marginTop: 8, borderTop: '1px solid #f1f5f9' }}>
                    <span style={{ color: '#64748b', fontSize: 12 }}>Thành tiền</span>
                    <span style={{ fontWeight: 700, color: '#e11d48', fontSize: 12 }}>{formatMoney(activeChat.order.price * activeChat.order.quantity + activeChat.order.shippingFee)}</span>
                  </div>
                  <div style={{ fontSize: 10, color: '#64748b', marginTop: 4 }}>
                    <p>Phí ship: {activeChat.order.shippingFee > 0 ? formatMoney(activeChat.order.shippingFee) : 'Miễn phí'}</p>
                    <p>Thanh toán: {activeChat.order.paymentMethod}</p>
                    {activeChat.order.shippingCode && <p style={{ color: '#2563eb', fontWeight: 700 }}>Mã VĐ: {activeChat.order.shippingCode}</p>}
                  </div>
                </div>
              </div>
            )}
          </div>
        )}
      </div>

      {showHoldModal && (
        <div style={s.modalOverlay}>
          <div style={s.modalBox}>
            <div style={s.modalHeader}>
              <span style={s.modalTitle}>📌 Tạm Giữ Đơn</span>
              <button onClick={() => setShowHoldModal(false)} style={{ color: '#94a3b8', background: '#f1f5f9', border: 'none', borderRadius: 6, padding: 4, cursor: 'pointer' }}>✕</button>
            </div>
            <div style={s.modalBody}>
              <div>
                <label style={s.modalLabel}>Thời hạn giữ (ngày)</label>
                <input type="number" value={holdDays} onChange={e => setHoldDays(Number(e.target.value))} min={1} max={30} style={{ ...s.modalInput, marginTop: 4 }} />
              </div>
              <div>
                <label style={s.modalLabel}>Lý do</label>
                <textarea value={holdReason} onChange={e => setHoldReason(e.target.value)} rows={3} style={{ ...s.modalInput, marginTop: 4, resize: 'vertical' as const }} />
              </div>
              <div style={s.modalFooter}>
                <button onClick={() => setShowHoldModal(false)} style={{ ...s.modalBtn, ...s.modalBtnSecondary }}>Hủy</button>
                <button onClick={handleHoldOrderFromChat} style={{ ...s.modalBtn, ...s.modalBtnPrimary }}>Xác Nhận Giữ Đơn</button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

function getDemoConversations(): Conversation[] {
  return [
    {
      id: 'conv-1',
      external_id: 'ext-conv-1',
      channel: 'facebook',
      customer: { name: 'Nguyễn Văn An', avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150', phone: '0901234567', email: 'an.nguyen@email.com', address: '123 Đường ABC, Quận 1, TP.HCM', socialHandle: '@nguyenvanan' },
      lastMessage: 'Dạ shop còn cuốn "Atomic Habits" bản mới không ạ?',
      lastMessageTime: '10:45',
      unreadCount: 2,
      order: { id: '#DH-2026-001', bookTitle: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ', bookImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400', price: 189000, quantity: 1, shippingFee: 30000, status: 'Chờ xử lý', shippingCode: '', paymentMethod: 'COD' },
      tags: ['VIP', 'Khách quen'],
      messages: [
        { id: 'msg-1', sender: 'customer', text: 'Chào shop! Cho mình hỏi cuốn "Atomic Habits" này bên mình còn sẵn hàng và có tặng kèm bookmark kim loại không ạ?', timestamp: '10:30' },
        { id: 'msg-2', sender: 'seller', text: 'Dạ chào bạn! Shop còn sẵn hàng bản mới 100% nguyên màng co bạn nhé! Đơn đặt trực tiếp qua BookOwl hôm nay đều được tặng kèm bookmark kim loại mạ vàng khắc laser ạ ✨', timestamp: '10:31' },
        { id: 'msg-3', sender: 'customer', text: 'Dạ được, cho mình đặt 1 cuốn nhé. Địa chỉ: 123 Đường ABC, Quận 1, TP.HCM. SĐT: 0901234567', timestamp: '10:35' },
        { id: 'msg-4', sender: 'seller', text: 'Dạ shop đã ghi nhận đơn hàng #DH-2026-001 cho bạn. Tổng tiền: 219.000đ (189.000 sách + 30.000 ship COD). Shop sẽ xác nhận và bàn giao bưu tá trong hôm nay ạ.', timestamp: '10:40' },
      ],
    },
    {
      id: 'conv-2',
      external_id: 'ext-conv-2',
      channel: 'zalo',
      customer: { name: 'Trần Thị Bình', avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150', phone: '0912345678', email: 'binh.tran@email.com', address: '456 Đường XYZ, Quận 3, TP.HCM', socialHandle: 'binh.tran.zalo' },
      lastMessage: 'Cho em hỏi sách "Nhà Giả Kim" còn hàng không shop?',
      lastMessageTime: '09:20',
      unreadCount: 0,
      order: { id: '#DH-2026-002', bookTitle: 'Nhà Giả Kim', bookImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400', price: 135000, quantity: 2, shippingFee: 0, status: 'Đang giao', shippingCode: 'GHN123456789', paymentMethod: 'Chuyển khoản' },
      tags: ['Mới'],
      messages: [
        { id: 'msg-5', sender: 'customer', text: 'Cho em hỏi sách "Nhà Giả Kim" còn hàng không shop?', timestamp: '09:20' },
        { id: 'msg-6', sender: 'seller', text: 'Dạ còn hàng bạn nhé! Bạn muốn đặt mấy cuốn ạ?', timestamp: '09:21' },
      ],
    },
    {
      id: 'conv-3',
      external_id: 'ext-conv-3',
      channel: 'bookpress',
      customer: { name: 'Lê Hoàng Cường', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150', phone: '0923456789', email: 'cuong.le@email.com', address: '789 Đường DEF, Quận 7, TP.HCM', socialHandle: '' },
      lastMessage: 'Đã chuyển khoản 319.000đ cho đơn #DH-2026-003 ạ',
      lastMessageTime: 'Hôm qua',
      unreadCount: 1,
      order: { id: '#DH-2026-003', bookTitle: 'Đắc Nhân Tâm', bookImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400', price: 169000, quantity: 1, shippingFee: 30000, status: 'Chờ xử lý', shippingCode: '', paymentMethod: 'Chuyển khoản' },
      tags: ['BookPress', 'Chờ thanh toán'],
      messages: [
        { id: 'msg-7', sender: 'customer', text: 'Đã chuyển khoản 319.000đ cho đơn #DH-2026-003 ạ', timestamp: 'Hôm qua' },
      ],
    },
  ];
}

export default BookPressMessages;