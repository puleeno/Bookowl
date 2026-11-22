import React, { useState, useMemo } from 'react';
import { ShoppingBag, Search, Filter, CheckCircle2, Clock, Truck, MessageSquare, Sparkles, ExternalLink, Printer, Copy, Plus, RefreshCw, AlertCircle, Eye, Edit3, Check, DollarSign, Package, User, Bookmark, Layers, Send, Globe, LayoutList, Grid } from 'lucide-react';
import { type ShopOrder, type ShopOrderStatus, type SnsChannel, type OrderChatConversation, type ShopOrderBookItem, type HoldOrderData } from '../../types';
import { INITIAL_SHOP_ORDERS } from '../../data/ordersData';
import { INITIAL_CHAT_CONVERSATIONS } from '../../data/chatData';

interface ShopOrdersManagerProps {
  orders: ShopOrder[];
  onUpdateOrder: (updatedOrder: ShopOrder) => void;
  onAddOrder: (newOrder: ShopOrder) => void;
  onNavigateToChat: (conversationId: string) => void;
  chatConversations: OrderChatConversation[];
  onConfirmDraftOrder: (order: ShopOrder) => void;
}

const AVAILABLE_CATALOG_BOOKS: ShopOrderBookItem[] = [
  {
    id: 'cat-1',
    title: 'Đắc Nhân Tâm (Khổ Lớn Đặc Biệt)',
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    price: 89000,
    quantity: 1,
  },
  {
    id: 'cat-2',
    title: 'Nhà Giả Kim (Bản Đặc Biệt Bìa Cứng)',
    image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300',
    price: 135000,
    quantity: 1,
  },
  {
    id: 'cat-3',
    title: 'Cây Cam Ngọt Của Tôi (Bản Tái Bản Minh Họa Màu)',
    image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
    price: 108000,
    quantity: 1,
  },
  {
    id: 'cat-4',
    title: 'Tư Duy Nhanh Và Chậm',
    image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300',
    price: 180000,
    quantity: 1,
  },
  {
    id: 'cat-5',
    title: 'Đại Dương Đen - Những Câu Chuyện Về Trầm Cảm',
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    price: 125000,
    quantity: 1,
  },
  {
    id: 'cat-6',
    title: 'Dế Mèn Phiêu Lưu Ký (Ấn Bản Sưu Tầm)',
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    price: 120000,
    quantity: 1,
  },
];

export const ShopOrdersManager: React.FC<ShopOrdersManagerProps> = ({
  orders,
  onUpdateOrder,
  onAddOrder,
  onNavigateToChat,
  chatConversations,
  onConfirmDraftOrder,
}) => {
  const [searchQuery, setSearchQuery] = useState('');
  const [statusFilter, setStatusFilter] = useState<'all' | ShopOrderStatus>('all');
  const [channelFilter, setChannelFilter] = useState<'all' | SnsChannel>('all');
  const [viewMode, setViewMode] = useState<'table' | 'card'>(() => {
    if (typeof window !== 'undefined' && window.innerWidth < 768) {
      return 'card';
    }
    return 'table';
  });
  const [selectedOrderForDetail, setSelectedOrderForDetail] = useState<ShopOrder | null>(null);
  const [showPrintModal, setShowPrintModal] = useState<ShopOrder | null>(null);
  const [feedbackToast, setFeedbackToast] = useState<string | null>(null);

  const orderDetailUrl = (orderId: string) => {
    const path = typeof window !== 'undefined' ? window.location.pathname : '';
    if (path.startsWith('/bookpress/')) {
      const base = path.split('/').slice(0, 4).join('/');
      return `${base}/bookpress-order-detail?order=${encodeURIComponent(orderId)}`;
    }
    return `/dashboard/order-detail?order=${encodeURIComponent(orderId)}`;
  };

  // --- SOẠN ĐƠN (ORDER COMPOSER) STATE ---
  const [showComposeModal, setShowComposeModal] = useState(false);
  const [composerMode, setComposerMode] = useState<'ship_now' | 'hold_order'>('ship_now');
  const [composeChannel, setComposeChannel] = useState<SnsChannel>('facebook');
  const [composeCustomerName, setComposeCustomerName] = useState('');
  const [composePhone, setComposePhone] = useState('');
  const [composeAddress, setComposeAddress] = useState('');
  const [composeSocialHandle, setComposeSocialHandle] = useState('');
  const [composeSelectedConvId, setComposeSelectedConvId] = useState<string>('');
  const [composeItems, setComposeItems] = useState<ShopOrderBookItem[]>([
    { ...AVAILABLE_CATALOG_BOOKS[0], quantity: 1 },
  ]);
  const [composeShippingFee, setComposeShippingFee] = useState<number>(20000);
  const [composeDiscount, setComposeDiscount] = useState<number>(0);
  const [composePaymentMethod, setComposePaymentMethod] = useState('COD - Thu tiền khi nhận');
  const [composeNotes] = useState('');
  // Hold options during compose
  const [composeHoldReason, setComposeHoldReason] = useState<
    'chờ_gom_đơn' | 'chờ_lương' | 'hẹn_ngày_lấy' | 'chờ_sách_mới_về' | 'khác'
  >('chờ_gom_đơn');
  const [composeHoldDays, setComposeHoldDays] = useState<number>(3);
  const [composeHoldNotes, setComposeHoldNotes] = useState('Khách hẹn canh thêm sách live rồi gom ship chung.');

  // --- GIỮ ĐƠN & GỘP ĐƠN ACTIONS MODAL STATE ---
  const [orderToHold, setOrderToHold] = useState<ShopOrder | null>(null);
  const [holdModalReason, setHoldModalReason] = useState<
    'chờ_gom_đơn' | 'chờ_lương' | 'hẹn_ngày_lấy' | 'chờ_sách_mới_về' | 'khác'
  >('chờ_gom_đơn');
  const [holdModalDays, setHoldModalDays] = useState<number>(3);
  const [holdModalNotes, setHoldModalNotes] = useState('');

  // Merge Order Modal
  const [orderToMerge, setOrderToMerge] = useState<ShopOrder | null>(null);
  const [selectedBookToMerge, setSelectedBookToMerge] = useState<ShopOrderBookItem>(
    AVAILABLE_CATALOG_BOOKS[1]
  );
  const [mergeQuantity, setMergeQuantity] = useState<number>(1);

  const showToast = (msg: string) => {
    setFeedbackToast(msg);
    setTimeout(() => setFeedbackToast(null), 3500);
  };

  const copyToClipboard = (text: string, label: string) => {
    navigator.clipboard.writeText(text);
    showToast(`Đã sao chép ${label}: ${text}`);
  };

  // Helper for Order Channel & Platform brand styling
  const getChannelMeta = (channel: string) => {
    switch (channel) {
      case 'bookhub':
        return {
          name: 'Sàn BookOwl (Native)',
          short: 'BookOwl Native',
          badgeClass: 'bg-blue-600 text-white border-blue-700 shadow-2xs',
          dotClass: 'bg-white',
          tag: 'Sàn Hệ Thống',
        };
      case 'bookpress':
      case 'web':
        return {
          name: 'BookPress Web',
          short: 'BookPress Web',
          badgeClass: 'bg-emerald-600 text-white border-emerald-700 shadow-2xs',
          dotClass: 'bg-white',
          tag: 'Web Riêng',
        };
      case 'facebook':
        return {
          name: 'Facebook Messenger',
          short: 'Facebook',
          badgeClass: 'bg-blue-50 text-blue-700 border-blue-200',
          dotClass: 'bg-[#1877F2]',
          tag: 'Messenger',
        };
      case 'instagram':
        return {
          name: 'Instagram Direct',
          short: 'Instagram',
          badgeClass: 'bg-pink-50 text-pink-700 border-pink-200',
          dotClass: 'bg-[#E1306C]',
          tag: 'Direct DM',
        };
      case 'tiktok':
        return {
          name: 'TikTok Shop',
          short: 'TikTok',
          badgeClass: 'bg-slate-900 text-white border-slate-700',
          dotClass: 'bg-[#00F2FE]',
          tag: 'Live & Shop',
        };
      case 'zalo':
        return {
          name: 'Zalo OA',
          short: 'Zalo',
          badgeClass: 'bg-sky-50 text-sky-700 border-sky-200',
          dotClass: 'bg-[#0068FF]',
          tag: 'Official Account',
        };
      case 'shopee':
        return {
          name: 'Shopee Mall',
          short: 'Shopee',
          badgeClass: 'bg-orange-50 text-orange-700 border-orange-200',
          dotClass: 'bg-[#EE4D2D]',
          tag: 'Shopee Chat',
        };
      default:
        return {
          name: 'Kênh Khác',
          short: 'Khác',
          badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
          dotClass: 'bg-slate-400',
          tag: 'Hệ Thống',
        };
    }
  };

  const getStatusMeta = (status: ShopOrderStatus) => {
    switch (status) {
      case 'draft':
        return {
          label: 'Nháp',
          badgeClass: 'bg-amber-50 text-amber-800 border-amber-300 ring-1 ring-amber-400/30',
          icon: Sparkles,
          iconColor: 'text-amber-600',
        };
      case 'on_hold':
        return {
          label: 'Giữ đơn',
          badgeClass: 'bg-purple-50 text-purple-900 border-purple-300 ring-1 ring-purple-400/30 font-bold',
          icon: Bookmark,
          iconColor: 'text-purple-600',
        };
      case 'pending':
        return {
          label: 'Chờ xử lý',
          badgeClass: 'bg-yellow-50 text-yellow-800 border-yellow-200',
          icon: Clock,
          iconColor: 'text-yellow-600',
        };
      case 'confirmed':
        return {
          label: 'Đã chốt',
          badgeClass: 'bg-blue-50 text-blue-800 border-blue-200',
          icon: CheckCircle2,
          iconColor: 'text-blue-600',
        };
      case 'shipping':
        return {
          label: 'Đang giao',
          badgeClass: 'bg-indigo-50 text-indigo-800 border-indigo-200',
          icon: Truck,
          iconColor: 'text-indigo-600',
        };
      case 'delivered':
        return {
          label: 'Đã giao',
          badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200',
          icon: CheckCircle2,
          iconColor: 'text-emerald-600',
        };
      case 'cancelled':
        return {
          label: 'Đã hủy',
          badgeClass: 'bg-rose-50 text-rose-800 border-rose-200',
          icon: AlertCircle,
          iconColor: 'text-rose-600',
        };
      case 'processing':
        return {
          label: 'Đang xử lý',
          badgeClass: 'bg-blue-50 text-blue-800 border-blue-200',
          icon: Clock,
          iconColor: 'text-blue-600',
        };
      case 'returned':
        return {
          label: 'Trả hàng',
          badgeClass: 'bg-rose-50 text-rose-800 border-rose-200',
          icon: AlertCircle,
          iconColor: 'text-rose-600',
        };
      case 'refunded':
        return {
          label: 'Hoàn tiền',
          badgeClass: 'bg-rose-50 text-rose-800 border-rose-200',
          icon: AlertCircle,
          iconColor: 'text-rose-600',
        };
      default:
        return {
          label: status || 'Không rõ',
          badgeClass: 'bg-slate-50 text-slate-800 border-slate-200',
          icon: Clock,
          iconColor: 'text-slate-600',
        };
    }
  };

  // KPIs
  const totalOrders = orders.length;
  const draftOrders = orders.filter((o) => o.status === 'draft');
  const onHoldOrders = orders.filter((o) => o.status === 'on_hold');
  const confirmedOrders = orders.filter((o) => o.status === 'confirmed');
  const shippingOrders = orders.filter((o) => o.status === 'shipping');
  const deliveredOrders = orders.filter((o) => o.status === 'delivered');
  const lockedBooksTotal = onHoldOrders.reduce((sum, o) => {
    return sum + (o.holdData?.lockedStockCount || o.items.reduce((s, it) => s + it.quantity, 0));
  }, 0);
  const totalRevenue = orders
    .filter((o) => o.status !== 'cancelled' && o.status !== 'draft')
    .reduce((sum, o) => sum + o.totalAmount, 0);

  // Filtered orders list
  const filteredOrders = useMemo(() => {
    return orders.filter((order) => {
      const q = searchQuery.toLowerCase().trim();
      const matchesSearch =
        !q ||
        order.id.toLowerCase().includes(q) ||
        order.customer.name.toLowerCase().includes(q) ||
        order.customer.phone.includes(q) ||
        order.items.some((item) => item.title.toLowerCase().includes(q)) ||
        (order.customer.socialHandle && order.customer.socialHandle.toLowerCase().includes(q)) ||
        (order.shippingCode && order.shippingCode.toLowerCase().includes(q)) ||
        (order.holdData?.holdReasonText && order.holdData.holdReasonText.toLowerCase().includes(q));

      const matchesStatus = statusFilter === 'all' || order.status === statusFilter;
      const matchesChannel =
        channelFilter === 'all' ||
        order.source === channelFilter ||
        (channelFilter === 'bookpress' && (order.source as any) === 'web');

      return matchesSearch && matchesStatus && matchesChannel;
    });
  }, [orders, searchQuery, statusFilter, channelFilter]);

  // Handle Shop Owner Confirming Draft Order
  const handleConfirm = (order: ShopOrder) => {
    onConfirmDraftOrder(order);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail({
        ...order,
        status: 'confirmed',
        confirmedAt: 'Vừa xong',
        shippingCode: `SHIP-${Math.floor(100000 + Math.random() * 900000)}`,
        shippingCarrier: 'Giao Hàng Nhanh (GHN)',
      });
    }
    showToast(`Đã xác nhận chốt đơn ${order.id}! Đã tạo link liên kết với cuộc hội thoại.`);
  };

  // Handle Mark Shipping
  const handleShipOrder = (order: ShopOrder) => {
    const updated: ShopOrder = {
      ...order,
      status: 'shipping',
      shippingCode: order.shippingCode || `VNPOST-${Math.floor(100000 + Math.random() * 900000)}`,
      shippingCarrier: order.shippingCarrier || 'Viettel Post Chuyển Phát Nhanh',
    };
    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`Đơn hàng ${order.id} đã chuyển sang trạng thái đang giao hàng!`);
  };

  // --- ACTIONS CHO TÍNH NĂNG "GIỮ ĐƠN" ---
  // 1. Chuyển đơn sang Giữ Đơn
  const handleApplyHoldOrder = () => {
    if (!orderToHold) return;
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + holdModalDays);
    const holdDateStr = `${targetDate.toLocaleDateString('vi-VN')} - 18:00`;

    const reasonMap: Record<string, string> = {
      chờ_gom_đơn: 'Chờ gom đơn (canh thêm sách)',
      chờ_lương: 'Hẹn ngày nhận lương',
      hẹn_ngày_lấy: 'Khách hẹn ngày lấy/gửi sau',
      chờ_sách_mới_về: 'Chờ sách tập tiếp theo về',
      khác: 'Giữ hàng theo yêu cầu',
    };

    const holdData: HoldOrderData = {
      holdUntil: holdDateStr,
      holdReason: holdModalReason,
      holdReasonText: reasonMap[holdModalReason],
      holdNotes: holdModalNotes || `Tạm khóa tồn kho sách đến ngày ${holdDateStr}.`,
      lockedStockCount: orderToHold.items.reduce((acc, it) => acc + it.quantity, 0),
      daysRemaining: holdModalDays,
    };

    const updated: ShopOrder = {
      ...orderToHold,
      status: 'on_hold',
      holdData,
      notes: `${orderToHold.notes ? orderToHold.notes + ' | ' : ''}Đang giữ đơn đến ${holdDateStr} (${reasonMap[holdModalReason]})`,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === updated.id) {
      setSelectedOrderForDetail(updated);
    }
    setOrderToHold(null);
    showToast(`Đã chuyển đơn ${updated.id} sang trạng thái GIỮ ĐƠN (${holdModalDays} ngày)! Tồn kho đã được tạm khóa.`);
  };

  // 2. Gia hạn thời gian giữ đơn
  const handleExtendHold = (order: ShopOrder, additionalDays: number) => {
    const curDays = order.holdData?.daysRemaining || 2;
    const newDays = curDays + additionalDays;
    const newDate = new Date();
    newDate.setDate(newDate.getDate() + newDays);
    const newHoldUntil = `${newDate.toLocaleDateString('vi-VN')} - 18:00`;

    const updated: ShopOrder = {
      ...order,
      holdData: {
        ...(order.holdData || {
          holdReason: 'chờ_gom_đơn',
          holdReasonText: 'Chờ gom đơn',
        }),
        holdUntil: newHoldUntil,
        daysRemaining: newDays,
        holdNotes: `${order.holdData?.holdNotes || ''} (Gia hạn thêm +${additionalDays} ngày)`.trim(),
      },
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`Đã gia hạn đơn ${order.id} thêm +${additionalDays} ngày (Đến: ${newHoldUntil})!`);
  };

  // 4. Chốt giao đơn đang giữ (Chuyển sang Confirmed / Shipping)
  const handleConfirmHeldOrderToShip = (order: ShopOrder) => {
    const shippingCode = `SHIP-${Math.floor(100000 + Math.random() * 900000)}`;
    const updated: ShopOrder = {
      ...order,
      status: 'confirmed',
      confirmedAt: 'Vừa xong',
      shippingCode,
      shippingCarrier: 'Giao Hàng Nhanh (GHN)',
      notes: `${order.notes || ''} [Khách đã chốt gom xong đơn giữ, chuyển xuất kho giao hàng]`,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`Đã chốt đơn giữ ${order.id} thành công! Mã vận đơn #${shippingCode}. Sẵn sàng xuất kho.`);
  };

  // 5. Gộp đơn (Merge items into held order)
  const handleMergeBookIntoHoldOrder = () => {
    if (!orderToMerge) return;
    const existingItemIndex = orderToMerge.items.findIndex((it) => it.title === selectedBookToMerge.title);
    let newItems = [...orderToMerge.items];

    if (existingItemIndex >= 0) {
      newItems[existingItemIndex] = {
        ...newItems[existingItemIndex],
        quantity: newItems[existingItemIndex].quantity + mergeQuantity,
      };
    } else {
      newItems.push({
        ...selectedBookToMerge,
        quantity: mergeQuantity,
      });
    }

    const newSubtotal = newItems.reduce((acc, it) => acc + it.price * it.quantity, 0);
    const newTotal = newSubtotal + orderToMerge.shippingFee - (orderToMerge.discount || 0);

    const updated: ShopOrder = {
      ...orderToMerge,
      items: newItems,
      subtotal: newSubtotal,
      totalAmount: newTotal,
      isMerged: true,
      notes: `${orderToMerge.notes || ''} | [Đã gộp thêm ${mergeQuantity} cuốn "${selectedBookToMerge.title}"]`,
      holdData: orderToMerge.holdData
        ? {
            ...orderToMerge.holdData,
            lockedStockCount: (orderToMerge.holdData.lockedStockCount || 0) + mergeQuantity,
          }
        : undefined,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === updated.id) {
      setSelectedOrderForDetail(updated);
    }
    setOrderToMerge(null);
    showToast(`Đã gộp thành công cuốn "${selectedBookToMerge.title}" vào đơn ${updated.id}! Tổng đơn mới: ${newTotal.toLocaleString('vi-VN')}đ.`);
  };

  // 6. Gửi tin nhắn nhắc hạn giữ sách cho khách
  const handleSendHoldReminderMessage = (order: ShopOrder) => {
    if (!order.sourceConversationId) {
      showToast('Đơn này không có liên kết hội thoại tin nhắn.');
      return;
    }
    onNavigateToChat(order.sourceConversationId);
    showToast(`Đang mở cuộc trò chuyện với ${order.customer.name} để gửi tin nhắn nhắc đơn giữ.`);
  };

  // --- SUBMIT SOẠN ĐƠN (ORDER COMPOSER SUBMIT) ---
  const handleSubmitComposeOrder = (e: React.FormEvent) => {
    e.preventDefault();
    if (!composeCustomerName.trim() || !composePhone.trim() || composeItems.length === 0) {
      showToast('Vui lòng điền đầy đủ tên khách, số điện thoại và chọn ít nhất 1 cuốn sách!');
      return;
    }

    const subtotal = composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0);
    const totalAmount = Math.max(0, subtotal + Number(composeShippingFee) - Number(composeDiscount));
    const newOrderId = `ORD-${composeChannel.toUpperCase()}-${Math.floor(10000 + Math.random() * 90000)}`;

    let newOrder: ShopOrder;

    if (composerMode === 'hold_order') {
      const targetDate = new Date();
      targetDate.setDate(targetDate.getDate() + composeHoldDays);
      const holdUntilStr = `${targetDate.toLocaleDateString('vi-VN')} - 18:00`;
      const reasonMap: Record<string, string> = {
        chờ_gom_đơn: 'Chờ gom đơn (canh thêm sách)',
        chờ_lương: 'Hẹn ngày nhận lương',
        hẹn_ngày_lấy: 'Khách hẹn ngày lấy/gửi sau',
        chờ_sách_mới_về: 'Chờ sách tập tiếp theo về',
        khác: 'Giữ hàng theo yêu cầu',
      };

      newOrder = {
        id: newOrderId,
        source: composeChannel,
        sourceConversationId: composeSelectedConvId || undefined,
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
        status: 'on_hold',
        createdAt: 'Vừa xong',
        paymentMethod: composePaymentMethod,
        isPaid: false,
        notes: composeNotes || composeHoldNotes,
        holdData: {
          holdUntil: holdUntilStr,
          holdReason: composeHoldReason,
          holdReasonText: reasonMap[composeHoldReason],
          holdNotes: composeHoldNotes,
          lockedStockCount: composeItems.reduce((acc, it) => acc + it.quantity, 0),
          daysRemaining: composeHoldDays,
        },
      };

      showToast(`Đã soạn & LƯU GIỮ ĐƠN ${newOrderId} cho khách (${composeHoldDays} ngày)! Tồn kho đã được tạm khóa.`);
    } else {
      newOrder = {
        id: newOrderId,
        source: composeChannel,
        sourceConversationId: composeSelectedConvId || undefined,
        customer: {
          name: composeCustomerName,
          phone: composePhone,
          address: composeAddress || 'Địa chỉ tiêu chuẩn',
          socialHandle: composeSocialHandle || undefined,
          avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
        },
        items: composeItems,
        subtotal,
        shippingFee: Number(composeShippingFee),
        discount: Number(composeDiscount),
        totalAmount,
        status: 'confirmed',
        createdAt: 'Vừa xong',
        confirmedAt: 'Vừa xong',
        paymentMethod: composePaymentMethod,
        isPaid: false,
        shippingCode: `SHIP-${Math.floor(100000 + Math.random() * 900000)}`,
        shippingCarrier: 'Giao Hàng Nhanh (GHN)',
        notes: composeNotes,
      };

      showToast(`Đã soạn và CHỐT ĐƠN ${newOrderId} thành công!`);
    }

    onAddOrder(newOrder);
    setShowComposeModal(false);
  };

  return (
    <div className="space-y-4 max-w-7xl mx-auto pb-12">
      {/* Toast Feedback */}
      {feedbackToast && (
        <div className="fixed top-4 left-1/2 -translate-x-1/2 z-50 bg-slate-900 text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 animate-in slide-in-from-top-3">
          <CheckCircle2 className="w-4 h-4 text-emerald-400" />
          <span>{feedbackToast}</span>
        </div>
      )}

      {/* TOP HEADER */}
      <div className="bg-white p-4 sm:p-5 rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div className="flex items-start sm:items-center space-x-3">
          <div className="w-10 h-10 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center shadow-xs flex-shrink-0">
            <ShoppingBag className="w-5 h-5" />
          </div>
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <h2 className="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                Quản Lý Đơn Hàng & Soạn / Giữ Đơn Cho Khách
              </h2>
              {onHoldOrders.length > 0 && (
                <span className="bg-purple-100 text-purple-900 text-xs font-bold px-2.5 py-0.5 rounded-full border border-purple-200 flex items-center gap-1">
                  <Bookmark className="w-3.5 h-3.5 text-purple-600" />
                  {onHoldOrders.length} đơn giữ ({lockedBooksTotal} cuốn)
                </span>
              )}
            </div>
            <p className="text-xs text-slate-500 mt-0.5">
              Hệ thống soạn đơn linh hoạt, giữ đơn chờ gom & liên kết hai chiều với hộp thư SNS.
            </p>
          </div>
        </div>

        {/* Top Actions: Soạn Đơn & Lọc Giữ Đơn */}
        <div className="flex items-center gap-2 flex-wrap sm:flex-nowrap">
          <button
            onClick={() => setStatusFilter('on_hold')}
            className={`px-3 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs ${
              statusFilter === 'on_hold'
                ? 'bg-purple-700 text-white ring-2 ring-purple-400'
                : 'bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200'
            }`}
          >
            <Bookmark className="w-4 h-4 text-purple-600" />
            <span>Đơn giữ ({onHoldOrders.length})</span>
          </button>

          <button
            onClick={() => {
              setComposerMode('ship_now');
              setShowComposeModal(true);
            }}
            className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
          >
            <Plus className="w-4 h-4" />
            <span>Soạn Đơn Mới</span>
          </button>

          <button
            onClick={() => {
              setComposerMode('hold_order');
              setShowComposeModal(true);
            }}
            className="px-3 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
            title="Soạn đơn và tạm giữ hàng trong kho cho khách chờ gom thêm sách"
          >
            <Bookmark className="w-3.5 h-3.5" />
            <span>Soạn & Giữ Đơn</span>
          </button>
        </div>
      </div>

      {/* KPI METRIC CARDS */}
      <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
        {/* Card 1: Total Orders */}
        <div className="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-[11px] font-bold">Tổng Đơn Hàng</span>
            <div className="p-1.5 bg-blue-50 text-blue-600 rounded-lg">
              <ShoppingBag className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-extrabold text-slate-900 tabular-nums">{totalOrders}</p>
          <p className="text-[10px] text-slate-500">Đơn từ tin nhắn, SNS & Web</p>
        </div>

        {/* Card 2: ON-HOLD ORDERS (HIGHLIGHTED FEATURE) */}
        <div
          onClick={() => setStatusFilter('on_hold')}
          className={`p-3.5 rounded-2xl border shadow-2xs space-y-1 cursor-pointer transition-all hover:scale-[1.01] ${
            statusFilter === 'on_hold'
              ? 'bg-purple-100/90 border-purple-400 ring-2 ring-purple-300'
              : 'bg-purple-50/80 border-purple-200 hover:border-purple-300'
          }`}
        >
          <div className="flex items-center justify-between text-purple-900">
            <span className="text-[11px] font-extrabold flex items-center gap-1">
              <Bookmark className="w-3.5 h-3.5 text-purple-600" />
              Đơn Giữ
            </span>
            <span className="text-[10px] font-black bg-purple-200 text-purple-900 px-1.5 py-0.2 rounded-md">
              {lockedBooksTotal} cuốn
            </span>
          </div>
          <p className="text-xl font-black text-purple-950 tabular-nums">{onHoldOrders.length} đơn</p>
          <p className="text-[10px] text-purple-800 font-semibold">Tạm khóa tồn kho</p>
        </div>

        {/* Card 3: BookHub Drafts */}
        <div
          onClick={() => setStatusFilter('draft')}
          className={`p-3.5 rounded-2xl border shadow-2xs space-y-1 cursor-pointer transition-all hover:scale-[1.01] ${
            statusFilter === 'draft'
              ? 'bg-amber-100/80 border-amber-400 ring-2 ring-amber-300'
              : 'bg-amber-50/80 border-amber-200 hover:border-amber-300'
          }`}
        >
          <div className="flex items-center justify-between text-amber-800">
            <span className="text-[11px] font-extrabold flex items-center gap-1">
              <Sparkles className="w-3.5 h-3.5 text-amber-600" />
              Đơn Nháp
            </span>
            <span className="p-1 bg-amber-200 text-amber-900 rounded font-black text-[9px]">AI</span>
          </div>
          <p className="text-xl font-black text-amber-900 tabular-nums">{draftOrders.length}</p>
          <p className="text-[10px] text-amber-700 font-semibold">Tự soạn từ chat</p>
        </div>

        {/* Card 4: Shipping Orders */}
        <div className="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-[11px] font-bold">Đang Giao</span>
            <div className="p-1.5 bg-indigo-50 text-indigo-600 rounded-lg">
              <Truck className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-extrabold text-slate-900 tabular-nums">{shippingOrders.length}</p>
          <p className="text-[10px] text-slate-500">Có mã vận đơn</p>
        </div>

        {/* Card 5: Total Revenue */}
        <div className="p-3.5 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-xs space-y-1 col-span-2 lg:col-span-1">
          <div className="flex items-center justify-between text-emerald-100">
            <span className="text-[11px] font-bold">Doanh Thu Đơn Chốt</span>
            <div className="p-1.5 bg-white/20 rounded-lg text-white">
              <DollarSign className="w-4 h-4" />
            </div>
          </div>
          <p className="text-lg font-black tabular-nums">{totalRevenue.toLocaleString('vi-VN')}đ</p>
          <p className="text-[10px] text-emerald-100">Đã trừ voucher & ship</p>
        </div>
      </div>

      {/* FILTER & SEARCH TOOLBAR */}
      <div className="bg-white p-3 sm:p-4 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
        {/* Search bar and channel filters */}
        <div className="flex flex-col sm:flex-row items-center gap-2.5">
          <div className="relative flex-1 w-full">
            <Search className="w-4 h-4 absolute left-3 top-2.5 text-slate-400" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Tìm theo mã đơn, tên khách, số điện thoại, lý do giữ đơn, tên sách..."
              className="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
            />
            {searchQuery && (
              <button
                onClick={() => setSearchQuery('')}
                className="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold"
              >
                ✕
              </button>
            )}
          </div>

          <button
            onClick={() => {
              setSearchQuery('');
              setStatusFilter('all');
              setChannelFilter('all');
              showToast('Đã đặt lại tất cả bộ lọc');
            }}
            className="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer whitespace-nowrap self-stretch sm:self-auto justify-center"
          >
            <RefreshCw className="w-3.5 h-3.5" />
            <span>Đặt Lại</span>
          </button>
        </div>

        {/* Status Tab Chips */}
        <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 border-t border-slate-100">
          {[
            { id: 'all', label: 'Tất cả', count: orders.length },
            {
              id: 'on_hold',
              label: 'Giữ đơn',
              count: onHoldOrders.length,
              colorScheme: 'purple',
            },
            {
              id: 'draft',
              label: 'Nháp',
              count: draftOrders.length,
              colorScheme: 'amber',
            },
            { id: 'confirmed', label: 'Đã chốt', count: confirmedOrders.length },
            { id: 'shipping', label: 'Đang giao', count: shippingOrders.length },
            { id: 'delivered', label: 'Đã giao', count: deliveredOrders.length },
            {
              id: 'cancelled',
              label: 'Đã hủy',
              count: orders.filter((o) => o.status === 'cancelled').length,
            },
          ].map((tab) => {
            const isSelected = statusFilter === tab.id;
            return (
              <button
                key={tab.id}
                onClick={() => setStatusFilter(tab.id as any)}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer flex-shrink-0 ${
                  isSelected
                    ? tab.colorScheme === 'purple'
                      ? 'bg-purple-700 text-white shadow-xs'
                      : tab.colorScheme === 'amber'
                      ? 'bg-amber-600 text-white shadow-xs'
                      : 'bg-blue-600 text-white shadow-xs'
                    : tab.colorScheme === 'purple'
                    ? 'bg-purple-50 text-purple-900 border border-purple-200 hover:bg-purple-100'
                    : tab.colorScheme === 'amber'
                    ? 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100'
                    : 'bg-slate-100 text-slate-600 hover:text-slate-900 hover:bg-slate-200/80'
                }`}
              >
                <span>{tab.label}</span>
                <span
                  className={`text-[10px] px-1.5 py-0.2 rounded-full font-bold tabular-nums ${
                    isSelected ? 'bg-white/20 text-white' : 'bg-white text-slate-700'
                  }`}
                >
                  {tab.count}
                </span>
              </button>
            );
          })}
        </div>

        {/* Order Sources (Sàn BookHub, BookPress, SNS) */}
        <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 border-t border-slate-100">
          <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex-shrink-0 flex items-center gap-1 mr-1">
            <Filter className="w-3 h-3 text-slate-400" /> Nguồn đơn:
          </span>
          {[
            { id: 'all', label: 'Tất cả nguồn' },
            { id: 'bookhub', label: 'Sàn BookOwl (Native)' },
            { id: 'bookpress', label: 'BookPress Web' },
            { id: 'facebook', label: 'Facebook' },
            { id: 'tiktok', label: 'TikTok Shop' },
            { id: 'instagram', label: 'Instagram' },
            { id: 'zalo', label: 'Zalo OA' },
            { id: 'shopee', label: 'Shopee Mall' },
          ].map((ch) => {
            const isSelected = channelFilter === ch.id;
            const channelMeta = ch.id !== 'all' ? getChannelMeta(ch.id) : null;
            return (
              <button
                key={ch.id}
                onClick={() => setChannelFilter(ch.id as any)}
                className={`px-2.5 py-1 rounded-xl text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer flex-shrink-0 ${
                  isSelected
                    ? ch.id === 'bookhub'
                      ? 'bg-blue-600 text-white font-bold shadow-xs'
                      : ch.id === 'bookpress'
                      ? 'bg-emerald-600 text-white font-bold shadow-xs'
                      : 'bg-slate-900 text-white font-bold shadow-xs'
                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                }`}
              >
                {channelMeta && (
                  <span className={`w-2 h-2 rounded-full ${channelMeta.dotClass}`} />
                )}
                <span>{ch.label}</span>
              </button>
            );
          })}
        </div>
      </div>

      {/* ORDERS LIST HEADER & VIEW TOGGLE */}
      <div className="flex items-center justify-between gap-3 px-1">
        <div className="flex items-center gap-2">
          <h3 className="font-extrabold text-sm text-slate-900">
            Danh Sách Đơn Hàng
          </h3>
          <span className="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full font-bold tabular-nums">
            {filteredOrders.length} đơn
          </span>
        </div>

        {/* View Mode Switcher */}
        <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs">
          <button
            onClick={() => setViewMode('table')}
            className={`px-2.5 py-1 rounded-lg font-bold flex items-center gap-1.5 transition-all cursor-pointer ${
              viewMode === 'table'
                ? 'bg-white text-slate-900 shadow-2xs'
                : 'text-slate-500 hover:text-slate-800'
            }`}
            title="Xem danh sách dạng bảng phân cột gọn gàng chuẩn sàn TMĐT"
          >
            <LayoutList className="w-3.5 h-3.5" />
            <span className="hidden sm:inline">Dạng Bảng</span>
          </button>
          <button
            onClick={() => setViewMode('card')}
            className={`px-2.5 py-1 rounded-lg font-bold flex items-center gap-1.5 transition-all cursor-pointer ${
              viewMode === 'card'
                ? 'bg-white text-slate-900 shadow-2xs'
                : 'text-slate-500 hover:text-slate-800'
            }`}
            title="Xem danh sách dạng thẻ chi tiết"
          >
            <Grid className="w-3.5 h-3.5" />
            <span className="hidden sm:inline">Dạng Thẻ</span>
          </button>
        </div>
      </div>

      {/* ORDERS LIST CONTAINER */}
      {filteredOrders.length === 0 ? (
        <div className="bg-white rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs p-12 text-center space-y-3">
          <div className="w-14 h-14 bg-slate-100 text-slate-400 rounded-3xl flex items-center justify-center mx-auto">
            <ShoppingBag className="w-7 h-7" />
          </div>
          <p className="text-slate-800 font-bold text-sm">Không tìm thấy đơn hàng nào</p>
          <p className="text-slate-400 text-xs max-w-md mx-auto">
            Không có đơn hàng nào khớp với bộ lọc hoặc từ khóa tìm kiếm.
          </p>
        </div>
      ) : viewMode === 'table' ? (
        /* ======================================================== */
        /* VIEW 1: DẠNG BẢNG (STRUCTURED SELLER CENTER TABLE)        */
        /* ======================================================== */
        <div className="bg-white rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-xs">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                  <th className="py-3 px-4 min-w-[170px]">Mã Đơn & Nguồn</th>
                  <th className="py-3 px-4 min-w-[190px]">Khách Hàng</th>
                  <th className="py-3 px-4 min-w-[280px]">Sản Phẩm Sách</th>
                  <th className="py-3 px-4 min-w-[130px] text-right">Tổng Tiền</th>
                  <th className="py-3 px-4 min-w-[120px] text-center">Trạng Thái</th>
                  <th className="py-3 px-4 min-w-[170px] text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {filteredOrders.map((order) => {
                  const channelMeta = getChannelMeta(order.source);
                  const statusMeta = getStatusMeta(order.status);
                  const StatusIcon = statusMeta.icon;
                  const isDraft = order.status === 'draft';
                  const isOnHold = order.status === 'on_hold';

                  return (
                    <tr
                      key={order.id}
                      onClick={(e) => {
                        if ((e.target as HTMLElement).closest('button, a')) return;
                        window.history.pushState(null, '', orderDetailUrl(order.id));
                        window.dispatchEvent(new PopStateEvent('popstate'));
                      }}
                      className={`transition-colors hover:bg-slate-50/80 cursor-pointer ${
                        isOnHold ? 'bg-purple-50/30' : isDraft ? 'bg-amber-50/20' : ''
                      }`}
                    >
                      {/* Cột 1: Mã đơn & Nguồn */}
                      <td className="py-3.5 px-4 align-top">
                        <div className="space-y-1">
                          <div className="flex items-center gap-1.5">
                            <button
                              onClick={() => {
                                window.history.pushState(null, '', orderDetailUrl(order.id));
                                window.dispatchEvent(new PopStateEvent('popstate'));
                              }}
                              className="font-mono font-bold text-slate-900 text-xs hover:text-blue-600 hover:underline cursor-pointer text-left"
                              title="Xem chi tiết đơn hàng"
                            >
                              {order.id}
                            </button>
                            <button
                              onClick={() => copyToClipboard(order.id, 'Mã đơn')}
                              className="text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer"
                              title="Sao chép mã đơn"
                            >
                              <Copy className="w-3 h-3" />
                            </button>
                          </div>

                          <div className="flex items-center gap-1">
                            {order.source === 'bookhub' ? (
                              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-600 text-white shadow-2xs">
                                <ShoppingBag className="w-3 h-3" /> Sàn BookOwl
                              </span>
                            ) : order.source === 'bookpress' || order.source === 'web' ? (
                              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-600 text-white shadow-2xs">
                                <Globe className="w-3 h-3" /> BookPress Web
                              </span>
                            ) : (
                              <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold border ${channelMeta.badgeClass}`}>
                                <span className={`w-1.5 h-1.5 rounded-full ${channelMeta.dotClass}`} />
                                {channelMeta.short}
                              </span>
                            )}
                          </div>

                          <span className="text-[11px] text-slate-400 block tabular-nums">
                            {order.createdAt}
                          </span>
                        </div>
                      </td>

                      {/* Cột 2: Khách Hàng */}
                      <td className="py-3.5 px-4 align-top">
                        <div className="space-y-0.5">
                          <p className="font-bold text-slate-900 text-xs truncate max-w-[170px]" title={order.customer.name}>
                            {order.customer.name}
                          </p>
                          <p className="text-[11px] text-slate-500 font-mono">
                            {order.customer.phone}
                          </p>

                          {order.sourceConversationId ? (
                            <button
                              onClick={() => onNavigateToChat(order.sourceConversationId!)}
                              className="inline-flex items-center gap-1 text-[10px] text-blue-600 hover:text-blue-800 font-semibold hover:underline mt-0.5 cursor-pointer"
                              title="Mở cuộc trò chuyện trên kênh SNS"
                            >
                              <MessageSquare className="w-3 h-3" />
                              <span>Mở chat ({channelMeta.short})</span>
                            </button>
                          ) : order.source === 'bookhub' ? (
                            <span className="text-[10px] text-blue-600 font-medium block">
                              Độc giả sàn BookOwl
                            </span>
                          ) : order.source === 'bookpress' || order.source === 'web' ? (
                            <span className="text-[10px] text-emerald-600 font-medium block">
                              Khách sub-site riêng
                            </span>
                          ) : null}
                        </div>
                      </td>

                      {/* Cột 3: Sản Phẩm Sách */}
                      <td className="py-3.5 px-4 align-top">
                        <div className="space-y-1.5">
                          <div className="flex items-start gap-2.5">
                            <img
                              src={order.items[0]?.image || 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200'}
                              alt={order.items[0]?.title}
                              className="w-8 h-11 object-cover rounded-md border border-slate-200 shadow-2xs flex-shrink-0"
                            />
                            <div className="min-w-0 flex-1">
                              <p className="font-semibold text-slate-800 text-xs truncate max-w-[240px]" title={order.items[0]?.title}>
                                {order.items[0]?.title}
                              </p>
                              <div className="flex items-center gap-1.5 text-[11px] text-slate-500 mt-0.5">
                                <span>SL: <strong className="text-slate-700">{order.items[0]?.quantity}</strong></span>
                                {order.items.length > 1 && (
                                  <span className="text-[10px] bg-slate-100 text-slate-700 font-bold px-1.5 py-0.2 rounded">
                                    +{order.items.length - 1} cuốn
                                  </span>
                                )}
                                {order.isMerged && (
                                  <span className="text-[9px] bg-blue-50 text-blue-700 font-bold px-1.5 py-0.2 rounded border border-blue-200 flex items-center gap-0.5">
                                    <Layers className="w-2.5 h-2.5" /> Gộp đơn
                                  </span>
                                )}
                              </div>
                            </div>
                          </div>

                          {isOnHold && order.holdData && (
                            <div className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-50 text-purple-900 border border-purple-200 text-[10px] font-semibold">
                              <Bookmark className="w-3 h-3 text-purple-600 flex-shrink-0" />
                              <span>Giữ đến: {order.holdData.holdUntil} (Còn {order.holdData.daysRemaining || 2} ngày)</span>
                            </div>
                          )}
                        </div>
                      </td>

                      {/* Cột 4: Tổng Tiền */}
                      <td className="py-3.5 px-4 align-top text-right">
                        <div className="space-y-0.5">
                          <p className="font-extrabold text-sm text-rose-600 tabular-nums">
                            {order.totalAmount.toLocaleString('vi-VN')}đ
                          </p>
                          <p className="text-[10px] text-slate-500 truncate max-w-[120px] ml-auto" title={order.paymentMethod}>
                            {order.paymentMethod}
                          </p>
                          <p className="text-[10px]">
                            {order.shippingFee === 0 ? (
                              <span className="text-emerald-600 font-bold">Freeship</span>
                            ) : (
                              <span className="text-slate-400 font-mono">Ship: {order.shippingFee.toLocaleString('vi-VN')}đ</span>
                            )}
                          </p>
                        </div>
                      </td>

                      {/* Cột 5: Trạng Thái */}
                      <td className="py-3.5 px-4 align-top text-center">
                        <div className="inline-flex flex-col items-center gap-1">
                          <span className={`text-[10px] font-bold px-2.5 py-0.5 rounded-md border flex items-center gap-1 ${statusMeta.badgeClass}`}>
                            <StatusIcon className={`w-3 h-3 ${statusMeta.iconColor}`} />
                            {statusMeta.label}
                          </span>
                          {order.isPaid && (
                            <span className="text-[9px] text-emerald-600 font-semibold">
                              ✓ Đã thanh toán
                            </span>
                          )}
                          {order.shippingCode && (
                            <span className="text-[9px] text-blue-600 font-mono" title={order.shippingCarrier}>
                              #{order.shippingCode}
                            </span>
                          )}
                        </div>
                      </td>

                      {/* Cột 6: Thao Tác */}
                      <td className="py-3.5 px-4 align-top text-right">
                        <div className="flex items-center justify-end gap-1.5 flex-wrap">
                          {isOnHold ? (
                            <>
                              <button
                                onClick={() => handleConfirmHeldOrderToShip(order)}
                                className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                title="Khách gom xong -> chuyển xuất kho giao hàng ngay"
                              >
                                <Check className="w-3.5 h-3.5" />
                                <span>Chốt giao</span>
                              </button>
                              <button
                                onClick={() => handleExtendHold(order, 3)}
                                className="p-1.5 bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 rounded-lg text-xs font-bold cursor-pointer"
                                title="Gia hạn thêm +3 ngày giữ"
                              >
                                +3N
                              </button>
                            </>
                          ) : isDraft ? (
                            <>
                              <button
                                onClick={() => handleConfirm(order)}
                                className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                title="Xác nhận chốt đơn nháp"
                              >
                                <Check className="w-3.5 h-3.5" />
                                <span>Chốt đơn</span>
                              </button>
                              <button
                                onClick={() => {
                                  setOrderToHold(order);
                                  setHoldModalDays(3);
                                  setHoldModalNotes('Khách xin giữ đơn để xem thêm.');
                                }}
                                className="p-1.5 bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 rounded-lg text-xs font-bold cursor-pointer"
                                title="Chuyển sang Giữ Đơn"
                              >
                                <Bookmark className="w-3.5 h-3.5 text-purple-600" />
                              </button>
                            </>
                          ) : order.status === 'confirmed' ? (
                            <button
                              onClick={() => handleShipOrder(order)}
                              className="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer"
                              title="Bàn giao đơn cho bưu tá vận chuyển"
                            >
                              <Truck className="w-3.5 h-3.5" />
                              <span>Giao hàng</span>
                            </button>
                          ) : (
                            <button
                              onClick={() => setShowPrintModal(order)}
                              className="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors cursor-pointer"
                              title="In phiếu gửi / Mã vận đơn"
                            >
                              <Printer className="w-3.5 h-3.5" />
                            </button>
                          )}

                          <button
                            onClick={() => {
                              window.history.pushState(null, '', orderDetailUrl(order.id));
                              window.dispatchEvent(new PopStateEvent('popstate'));
                            }}
                            className="p-1.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-lg transition-colors cursor-pointer"
                            title="Xem chi tiết đơn hàng"
                          >
                            <Eye className="w-3.5 h-3.5 text-slate-500" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </div>
      ) : (
        /* ======================================================== */
        /* VIEW 2: DẠNG THẺ (CLEAN SEGMENTED CARD VIEW)              */
        /* ======================================================== */
        <div className="grid grid-cols-1 md:grid-cols-2 gap-3.5">
          {filteredOrders.map((order) => {
            const channelMeta = getChannelMeta(order.source);
            const statusMeta = getStatusMeta(order.status);
            const StatusIcon = statusMeta.icon;
            const isDraft = order.status === 'draft';
            const isOnHold = order.status === 'on_hold';

            return (
              <div
                key={order.id}
                className={`bg-white rounded-2xl border p-4 shadow-xs transition-all hover:shadow-md flex flex-col justify-between space-y-3 ${
                  isOnHold
                    ? 'border-purple-300 ring-1 ring-purple-100'
                    : isDraft
                    ? 'border-amber-300 ring-1 ring-amber-100'
                    : 'border-slate-200'
                }`}
              >
                {/* Card Top: Code + Channel + Status */}
                <div className="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                  <div className="flex items-center gap-1.5">
                    <span className="font-mono font-bold text-slate-900 text-xs">
                      {order.id}
                    </span>
                    {order.source === 'bookhub' ? (
                      <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-600 text-white">
                        <ShoppingBag className="w-2.5 h-2.5" /> BookOwl
                      </span>
                    ) : order.source === 'bookpress' || order.source === 'web' ? (
                      <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-600 text-white">
                        <Globe className="w-2.5 h-2.5" /> BookPress
                      </span>
                    ) : (
                      <span className={`inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold border ${channelMeta.badgeClass}`}>
                        {channelMeta.short}
                      </span>
                    )}
                  </div>

                  <span className={`text-[10px] font-bold px-2 py-0.5 rounded-md border flex items-center gap-1 ${statusMeta.badgeClass}`}>
                    <StatusIcon className={`w-3 h-3 ${statusMeta.iconColor}`} />
                    {statusMeta.label}
                  </span>
                </div>

                {/* Card Middle: Customer + Book */}
                <div className="space-y-2 text-xs">
                  <div className="flex items-center justify-between text-slate-600">
                    <span className="font-bold text-slate-900 truncate">
                      {order.customer.name}
                    </span>
                    <span className="font-mono text-slate-500 text-[11px]">
                      {order.customer.phone}
                    </span>
                  </div>

                  <div className="flex items-center gap-2.5 bg-slate-50 p-2 rounded-xl border border-slate-100">
                    <img
                      src={order.items[0]?.image || 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200'}
                      alt={order.items[0]?.title}
                      className="w-9 h-12 object-cover rounded-md border border-slate-200 flex-shrink-0"
                    />
                    <div className="min-w-0 flex-1">
                      <p className="font-semibold text-slate-800 text-xs truncate">
                        {order.items[0]?.title}
                      </p>
                      <p className="text-[11px] text-slate-500 mt-0.5">
                        SL: {order.items[0]?.quantity}
                        {order.items.length > 1 && ` (+${order.items.length - 1} cuốn khác)`}
                      </p>
                    </div>
                  </div>

                  {isOnHold && order.holdData && (
                    <div className="p-1.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-900 text-[11px] flex items-center justify-between">
                      <span className="font-semibold flex items-center gap-1">
                        <Bookmark className="w-3 h-3 text-purple-600" />
                        Còn {order.holdData.daysRemaining || 2} ngày giữ
                      </span>
                      <button
                        onClick={() => handleExtendHold(order, 3)}
                        className="text-[10px] font-bold text-purple-700 bg-white border border-purple-300 px-1.5 py-0.5 rounded cursor-pointer"
                      >
                        +3 Ngày
                      </button>
                    </div>
                  )}
                </div>

                {/* Card Bottom: Total + Actions */}
                <div className="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                  <div>
                    <span className="text-[10px] text-slate-400 block">Tổng thanh toán:</span>
                    <span className="text-sm font-black text-rose-600 tabular-nums">
                      {order.totalAmount.toLocaleString('vi-VN')}đ
                    </span>
                  </div>

                  <div className="flex items-center gap-1.5">
                    {isOnHold ? (
                      <button
                        onClick={() => handleConfirmHeldOrderToShip(order)}
                        className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Chốt giao
                      </button>
                    ) : isDraft ? (
                      <button
                        onClick={() => handleConfirm(order)}
                        className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Chốt đơn
                      </button>
                    ) : order.status === 'confirmed' ? (
                      <button
                        onClick={() => handleShipOrder(order)}
                        className="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Giao hàng
                      </button>
                    ) : (
                      <button
                        onClick={() => setShowPrintModal(order)}
                        className="p-1.5 bg-slate-100 text-slate-700 rounded-xl cursor-pointer"
                      >
                        <Printer className="w-3.5 h-3.5" />
                      </button>
                    )}

                    <button
                      onClick={() => {
                        window.history.pushState(null, '', orderDetailUrl(order.id));
                        window.dispatchEvent(new PopStateEvent('popstate'));
                      }}
                      className="px-2 py-1.5 border border-slate-200 bg-white text-slate-700 text-xs font-bold rounded-xl cursor-pointer"
                    >
                      Chi tiết
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 1: BỘ SOẠN ĐƠN HÀNG TOÀN DIỆN (ORDER COMPOSER POS) */}
      {/* ======================================================== */}
      {showComposeModal && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in duration-150">
          <div className="bg-white w-full max-w-3xl rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh] border border-slate-200 animate-in zoom-in-95 duration-200">
            {/* Header */}
            <div className="px-5 py-4 bg-slate-50 border-b flex items-center justify-between">
              <div className="flex items-center space-x-2.5">
                <div className="w-9 h-9 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                  <Edit3 className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-extrabold text-slate-900 text-sm sm:text-base">
                    {composerMode === 'hold_order' ? 'Soạn Đơn & Tạm Giữ Hàng Cho Khách' : 'Soạn Đơn Hàng Mới Cho Khách'}
                  </h3>
                  <p className="text-[11px] text-slate-500">
                    Chọn sách từ kho, nhập thông tin khách từ hội thoại SNS & tùy chọn giữ đơn chờ gom
                  </p>
                </div>
              </div>

              {/* Mode switch pills */}
              <div className="flex items-center gap-1 bg-slate-200/80 p-1 rounded-xl">
                <button
                  type="button"
                  onClick={() => setComposerMode('ship_now')}
                  className={`px-3 py-1 text-xs font-bold rounded-lg transition-all cursor-pointer ${
                    composerMode === 'ship_now' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'
                  }`}
                >
                  Chốt & Giao Ngay
                </button>
                <button
                  type="button"
                  onClick={() => setComposerMode('hold_order')}
                  className={`px-3 py-1 text-xs font-bold rounded-lg transition-all cursor-pointer flex items-center gap-1 ${
                    composerMode === 'hold_order' ? 'bg-purple-600 text-white shadow-2xs' : 'text-purple-800'
                  }`}
                >
                  <Bookmark className="w-3 h-3" />
                  <span>Giữ Đơn Chờ Gom</span>
                </button>
              </div>

              <button
                onClick={() => setShowComposeModal(false)}
                className="w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center font-bold text-sm cursor-pointer"
              >
                ✕
              </button>
            </div>

            {/* Form Body */}
            <form onSubmit={handleSubmitComposeOrder} className="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
              {/* Quick autofill from recent chat */}
              {chatConversations.length > 0 && (
                <div className="p-3 rounded-2xl bg-blue-50/70 border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <Sparkles className="w-4 h-4 text-blue-600 flex-shrink-0" />
                    <div>
                      <p className="font-bold text-blue-900">Điền nhanh từ tin nhắn mạng xã hội đang chat:</p>
                      <p className="text-[11px] text-blue-700">Chọn khách hàng từ 6 kênh SNS để tự động lấy tên, số điện thoại & địa chỉ</p>
                    </div>
                  </div>
                  <select
                    className="p-1.5 rounded-xl border border-blue-300 bg-white text-xs font-semibold text-slate-800 focus:outline-hidden"
                    onChange={(e) => {
                      const chat = chatConversations.find((c) => c.id === e.target.value);
                      if (chat) {
                        setComposeCustomerName(chat.customer.name);
                        setComposePhone(chat.customer.phone);
                        setComposeAddress(chat.customer.address);
                        setComposeSocialHandle(chat.customer.socialHandle || '');
                        setComposeChannel(chat.channel || 'facebook');
                        setComposeSelectedConvId(chat.id);
                        showToast(`Đã lấy thông tin của khách: ${chat.customer.name}`);
                      }
                    }}
                  >
                    <option value="">-- Chọn khách từ Chat SNS --</option>
                    {chatConversations.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.customer.name} ({getChannelMeta(c.channel || 'facebook').short} - {c.customer.phone})
                      </option>
                    ))}
                  </select>
                </div>
              )}

              {/* Step 1: Customer Details */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <User className="w-3.5 h-3.5 text-blue-600" />
                  1. Thông Tin Khách Hàng & Kênh Bán
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Kênh phát sinh đơn:</label>
                    <select
                      value={composeChannel}
                      onChange={(e) => setComposeChannel(e.target.value as any)}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-semibold"
                    >
                      <option value="bookhub">Sàn BookOwl (Native)</option>
                      <option value="bookpress">BookPress Web (Sub-site)</option>
                      <option value="facebook">Facebook Messenger</option>
                      <option value="tiktok">TikTok Shop</option>
                      <option value="instagram">Instagram Direct</option>
                      <option value="zalo">Zalo OA</option>
                      <option value="shopee">Shopee Mall</option>
                    </select>
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Tên khách hàng:</label>
                    <input
                      type="text"
                      required
                      value={composeCustomerName}
                      onChange={(e) => setComposeCustomerName(e.target.value)}
                      placeholder="Ví dụ: Hoàng Yến"
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Số điện thoại:</label>
                    <input
                      type="text"
                      required
                      value={composePhone}
                      onChange={(e) => setComposePhone(e.target.value)}
                      placeholder="Ví dụ: 0918 888 222"
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white font-mono"
                    />
                  </div>
                  <div className="sm:col-span-2">
                    <label className="block text-slate-600 font-bold mb-1">Địa chỉ giao hàng:</label>
                    <input
                      type="text"
                      value={composeAddress}
                      onChange={(e) => setComposeAddress(e.target.value)}
                      placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh thành..."
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Nick mạng xã hội (tùy chọn):</label>
                    <input
                      type="text"
                      value={composeSocialHandle}
                      onChange={(e) => setComposeSocialHandle(e.target.value)}
                      placeholder="Ví dụ: @hoangyen.read"
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white font-mono text-blue-600"
                    />
                  </div>
                </div>
              </div>

              {/* Step 2: Book Catalog Selection */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <div className="flex items-center justify-between">
                  <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                    <Package className="w-3.5 h-3.5 text-blue-600" />
                    2. Sách Chọn Trong Đơn ({composeItems.length} cuốn)
                  </h4>
                  <div className="flex items-center gap-1 text-[11px] text-slate-500">
                    <span>Thêm nhanh:</span>
                    {AVAILABLE_CATALOG_BOOKS.slice(0, 3).map((bk) => (
                      <button
                        key={bk.id}
                        type="button"
                        onClick={() => {
                          const exist = composeItems.find((it) => it.title === bk.title);
                          if (exist) {
                            setComposeItems((prev) =>
                              prev.map((it) =>
                                it.title === bk.title ? { ...it, quantity: it.quantity + 1 } : it
                              )
                            );
                          } else {
                            setComposeItems((prev) => [...prev, { ...bk, quantity: 1 }]);
                          }
                          showToast(`Đã thêm "${bk.title}" vào đơn`);
                        }}
                        className="px-2 py-0.5 bg-slate-100 hover:bg-blue-50 hover:text-blue-700 rounded-md font-semibold cursor-pointer"
                      >
                        + {bk.title.split(' ')[0]}
                      </button>
                    ))}
                  </div>
                </div>

                {/* Items in composer list */}
                <div className="space-y-2">
                  {composeItems.map((item, idx) => (
                    <div
                      key={idx}
                      className="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200 gap-3"
                    >
                      <div className="flex items-center gap-2.5 min-w-0 flex-1">
                        <img
                          src={item.image}
                          alt={item.title}
                          className="w-10 h-14 object-cover rounded-md border border-slate-200 flex-shrink-0"
                        />
                        <div className="min-w-0 flex-1">
                          <p className="font-bold text-slate-900 truncate">{item.title}</p>
                          <p className="text-[11px] text-rose-600 font-extrabold tabular-nums">
                            {item.price.toLocaleString('vi-VN')}đ / cuốn
                          </p>
                        </div>
                      </div>

                      {/* Quantity Controls */}
                      <div className="flex items-center gap-2 flex-shrink-0">
                        <div className="flex items-center border border-slate-200 bg-white rounded-lg overflow-hidden">
                          <button
                            type="button"
                            onClick={() => {
                              if (item.quantity > 1) {
                                setComposeItems((prev) =>
                                  prev.map((it, i) => (i === idx ? { ...it, quantity: it.quantity - 1 } : it))
                                );
                              }
                            }}
                            className="px-2 py-1 hover:bg-slate-100 text-slate-600 font-bold"
                          >
                            -
                          </button>
                          <span className="px-2 font-bold tabular-nums">{item.quantity}</span>
                          <button
                            type="button"
                            onClick={() => {
                              setComposeItems((prev) =>
                                prev.map((it, i) => (i === idx ? { ...it, quantity: it.quantity + 1 } : it))
                              );
                            }}
                            className="px-2 py-1 hover:bg-slate-100 text-slate-600 font-bold"
                          >
                            +
                          </button>
                        </div>

                        <span className="font-bold text-slate-900 tabular-nums w-20 text-right">
                          {(item.price * item.quantity).toLocaleString('vi-VN')}đ
                        </span>

                        <button
                          type="button"
                          onClick={() => {
                            if (composeItems.length > 1) {
                              setComposeItems((prev) => prev.filter((_, i) => i !== idx));
                            } else {
                              showToast('Đơn cần có ít nhất 1 cuốn sách');
                            }
                          }}
                          className="p-1 text-slate-400 hover:text-rose-600"
                        >
                          ✕
                        </button>
                      </div>
                    </div>
                  ))}
                </div>

                {/* Add Catalog Book Dropdown */}
                <div className="pt-2 flex items-center gap-2">
                  <select
                    className="flex-1 p-2 border rounded-xl bg-slate-50"
                    onChange={(e) => {
                      const book = AVAILABLE_CATALOG_BOOKS.find((b) => b.id === e.target.value);
                      if (book) {
                        const exist = composeItems.find((it) => it.title === book.title);
                        if (exist) {
                          setComposeItems((prev) =>
                            prev.map((it) =>
                              it.title === book.title ? { ...it, quantity: it.quantity + 1 } : it
                            )
                          );
                        } else {
                          setComposeItems((prev) => [...prev, { ...book, quantity: 1 }]);
                        }
                        showToast(`Đã thêm "${book.title}"`);
                      }
                    }}
                  >
                    <option value="">-- Thêm tựa sách khác từ kho --</option>
                    {AVAILABLE_CATALOG_BOOKS.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.title} - {b.price.toLocaleString('vi-VN')}đ
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {/* Step 3: Hold Order Settings (If in Hold Mode) */}
              {composerMode === 'hold_order' && (
                <div className="p-4 rounded-2xl bg-purple-50/80 border-2 border-purple-300 space-y-3 animate-in fade-in duration-150">
                  <h4 className="font-black text-purple-950 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                    <Bookmark className="w-4 h-4 text-purple-600" />
                    3. Cài Đặt Giữ Đơn & Khóa Tồn Kho Cho Khách
                  </h4>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-slate-800">
                    <div>
                      <label className="block text-purple-950 font-bold mb-1">Lý do giữ đơn:</label>
                      <select
                        value={composeHoldReason}
                        onChange={(e) => setComposeHoldReason(e.target.value as any)}
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white font-semibold"
                      >
                        <option value="chờ_gom_đơn">Chờ gom đơn (canh thêm sách livestream)</option>
                        <option value="chờ_lương">Hẹn ngày nhận lương</option>
                        <option value="hẹn_ngày_lấy">Khách hẹn ngày lấy/gửi sau</option>
                        <option value="chờ_sách_mới_về">Chờ sách tập tiếp theo về gom ship</option>
                        <option value="khác">Yêu cầu đặc biệt của khách</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-purple-950 font-bold mb-1">Thời hạn giữ sách:</label>
                      <select
                        value={composeHoldDays}
                        onChange={(e) => setComposeHoldDays(Number(e.target.value))}
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white font-semibold"
                      >
                        <option value={1}>Giữ trong 24 giờ</option>
                        <option value={2}>Giữ trong 48 giờ</option>
                        <option value={3}>Giữ trong 3 ngày (khuyên dùng)</option>
                        <option value={5}>Giữ trong 5 ngày</option>
                        <option value={7}>Giữ 1 tuần (7 ngày - Hẹn lương)</option>
                        <option value={10}>Giữ 10 ngày (Khách thân thiết)</option>
                      </select>
                    </div>

                    <div className="sm:col-span-2">
                      <label className="block text-purple-950 font-bold mb-1">Ghi chú lưu giữ đơn:</label>
                      <input
                        type="text"
                        value={composeHoldNotes}
                        onChange={(e) => setComposeHoldNotes(e.target.value)}
                        placeholder="Ví dụ: Khách dặn giữ đơn để canh phiên live thứ 6 gom thêm sách văn học..."
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white"
                      />
                      <p className="text-[10px] text-purple-700 mt-1">
                        ℹ️ Số lượng {composeItems.reduce((acc, it) => acc + it.quantity, 0)} cuốn sách trong đơn sẽ được tạm khóa trong kho để tránh tình trạng bán trùng (oversell).
                      </p>
                    </div>
                  </div>
                </div>
              )}

              {/* Step 4: Pricing & Payment */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <DollarSign className="w-3.5 h-3.5 text-blue-600" />
                  {composerMode === 'hold_order' ? '4. Thanh Toán & Chiết Khấu' : '3. Thanh Toán & Vận Chuyển'}
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Phí vận chuyển (VNĐ):</label>
                    <input
                      type="number"
                      value={composeShippingFee}
                      onChange={(e) => setComposeShippingFee(Number(e.target.value))}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-mono"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Giảm giá / Voucher (VNĐ):</label>
                    <input
                      type="number"
                      value={composeDiscount}
                      onChange={(e) => setComposeDiscount(Number(e.target.value))}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-mono text-rose-600"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Hình thức thanh toán:</label>
                    <select
                      value={composePaymentMethod}
                      onChange={(e) => setComposePaymentMethod(e.target.value)}
                      className="w-full p-2 border rounded-xl bg-slate-50"
                    >
                      <option value="COD - Thu tiền khi nhận">COD - Thu tiền khi nhận</option>
                      <option value="Chuyển khoản VietQR">Chuyển khoản VietQR</option>
                      <option value="Ví MoMo">Ví MoMo</option>
                      <option value="Thanh toán khi chốt gom đơn">Thanh toán khi chốt gom đơn</option>
                    </select>
                  </div>
                </div>

                {/* Total Summary */}
                <div className="pt-2 border-t flex items-center justify-between text-xs">
                  <div>
                    <span className="text-slate-500">Tạm tính tiền sách: </span>
                    <strong className="font-bold text-slate-800">
                      {composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0).toLocaleString('vi-VN')}đ
                    </strong>
                  </div>
                  <div className="text-right">
                    <span className="text-slate-500 mr-2">Tổng cộng:</span>
                    <span className="text-base font-black text-rose-600 tabular-nums">
                      {Math.max(
                        0,
                        composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0) +
                          Number(composeShippingFee) -
                          Number(composeDiscount)
                      ).toLocaleString('vi-VN')}đ
                    </span>
                  </div>
                </div>
              </div>

              {/* Submit Buttons */}
              <div className="pt-3 border-t flex items-center justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => setShowComposeModal(false)}
                  className="px-4 py-2 border rounded-xl font-bold text-slate-600 hover:bg-slate-50 cursor-pointer"
                >
                  Hủy Bỏ
                </button>

                {composerMode === 'hold_order' ? (
                  <button
                    type="submit"
                    className="px-5 py-2.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-extrabold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
                  >
                    <Bookmark className="w-4 h-4" />
                    <span>Lưu & Giữ Đơn Cho Khách ({composeHoldDays} ngày)</span>
                  </button>
                ) : (
                  <button
                    type="submit"
                    className="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
                  >
                    <Check className="w-4 h-4" />
                    <span>Hoàn Tất & Chốt Đơn Giao Ngay</span>
                  </button>
                )}
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 2: GỘP THÊM SÁCH VÀO ĐƠN ĐANG GIỮ (MERGE ORDER)    */}
      {/* ======================================================== */}
      {orderToMerge && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
          <div className="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-200 animate-in zoom-in-95">
            <div className="p-4 bg-purple-900 text-white flex items-center justify-between">
              <h3 className="font-bold text-sm flex items-center gap-2">
                <Layers className="w-4 h-4 text-purple-300" />
                Gộp Thêm Sách Vào Đơn Đang Giữ #{orderToMerge.id}
              </h3>
              <button onClick={() => setOrderToMerge(null)} className="text-slate-400 hover:text-white">✕</button>
            </div>

            <div className="p-5 space-y-4 text-xs">
              <div className="p-3 bg-purple-50 rounded-2xl border border-purple-200">
                <p className="font-bold text-purple-950">Khách hàng: {orderToMerge.customer.name}</p>
                <p className="text-[11px] text-purple-800">
                  Đơn đang giữ hiện có: {orderToMerge.items.length} cuốn · Tạm tính: {orderToMerge.totalAmount.toLocaleString('vi-VN')}đ
                </p>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Chọn cuốn sách muốn gộp thêm vào đơn:</label>
                <select
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                  onChange={(e) => {
                    const book = AVAILABLE_CATALOG_BOOKS.find((b) => b.id === e.target.value);
                    if (book) setSelectedBookToMerge(book);
                  }}
                >
                  {AVAILABLE_CATALOG_BOOKS.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.title} - {b.price.toLocaleString('vi-VN')}đ
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex items-center justify-between">
                <span className="font-bold text-slate-700">Số lượng gộp thêm:</span>
                <div className="flex items-center border border-slate-200 bg-white rounded-lg">
                  <button
                    type="button"
                    onClick={() => setMergeQuantity((q) => Math.max(1, q - 1))}
                    className="px-3 py-1 font-bold"
                  >
                    -
                  </button>
                  <span className="px-3 font-bold">{mergeQuantity}</span>
                  <button
                    type="button"
                    onClick={() => setMergeQuantity((q) => q + 1)}
                    className="px-3 py-1 font-bold"
                  >
                    +
                  </button>
                </div>
              </div>

              <div className="p-3 bg-slate-50 rounded-xl space-y-1">
                <div className="flex justify-between text-slate-600">
                  <span>Tiền sách gộp thêm:</span>
                  <span className="font-bold text-slate-900">
                    {(selectedBookToMerge.price * mergeQuantity).toLocaleString('vi-VN')}đ
                  </span>
                </div>
                <div className="flex justify-between font-black text-rose-600 text-sm pt-1 border-t">
                  <span>Tổng tiền đơn sau khi gộp:</span>
                  <span>
                    {(orderToMerge.totalAmount + selectedBookToMerge.price * mergeQuantity).toLocaleString('vi-VN')}đ
                  </span>
                </div>
              </div>

              <div className="pt-2 flex justify-end gap-2">
                <button
                  type="button"
                  onClick={() => setOrderToMerge(null)}
                  className="px-4 py-2 border rounded-xl"
                >
                  Hủy
                </button>
                <button
                  type="button"
                  onClick={handleMergeBookIntoHoldOrder}
                  className="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl shadow-xs"
                >
                  Xác Nhận Gộp Sách Vào Đơn
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 3: CHUYỂN ĐƠN SANG CHẾ ĐỘ GIỮ ĐƠN (HOLD ORDER)    */}
      {/* ======================================================== */}
      {orderToHold && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
          <div className="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-200 animate-in zoom-in-95">
            <div className="p-4 bg-purple-900 text-white flex items-center justify-between">
              <h3 className="font-bold text-sm flex items-center gap-2">
                <Bookmark className="w-4 h-4 text-purple-300" />
                Chuyển Đơn #{orderToHold.id} Sang Giữ Đơn
              </h3>
              <button onClick={() => setOrderToHold(null)} className="text-slate-400 hover:text-white">✕</button>
            </div>

            <div className="p-5 space-y-3.5 text-xs">
              <p className="text-slate-600">
                Tạm khóa sách trong kho và lưu đơn chờ khách gom thêm hoặc hẹn ngày lấy.
              </p>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Lý do giữ đơn:</label>
                <select
                  value={holdModalReason}
                  onChange={(e) => setHoldModalReason(e.target.value as any)}
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                >
                  <option value="chờ_gom_đơn">Chờ gom đơn (canh thêm sách livestream)</option>
                  <option value="chờ_lương">Hẹn ngày nhận lương</option>
                  <option value="hẹn_ngày_lấy">Khách hẹn ngày lấy/gửi sau</option>
                  <option value="chờ_sách_mới_về">Chờ sách tập tiếp theo về gom ship</option>
                  <option value="khác">Yêu cầu đặc biệt của khách</option>
                </select>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Số ngày giữ đơn:</label>
                <select
                  value={holdModalDays}
                  onChange={(e) => setHoldModalDays(Number(e.target.value))}
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                >
                  <option value={1}>1 ngày (24 giờ)</option>
                  <option value={2}>2 ngày (48 giờ)</option>
                  <option value={3}>3 ngày (tiêu chuẩn)</option>
                  <option value={5}>5 ngày</option>
                  <option value={7}>7 ngày (1 tuần)</option>
                </select>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Ghi chú giữ hàng:</label>
                <input
                  type="text"
                  value={holdModalNotes}
                  onChange={(e) => setHoldModalNotes(e.target.value)}
                  placeholder="Ghi chú hẹn giờ hoặc dặn kho..."
                  className="w-full p-2 border rounded-xl bg-slate-50"
                />
              </div>

              <div className="pt-2 flex justify-end gap-2">
                <button
                  type="button"
                  onClick={() => setOrderToHold(null)}
                  className="px-4 py-2 border rounded-xl"
                >
                  Hủy
                </button>
                <button
                  type="button"
                  onClick={handleApplyHoldOrder}
                  className="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl shadow-xs"
                >
                  Xác Nhận Giữ Đơn
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 4: ORDER DETAIL DRAWER                             */}
      {/* ======================================================== */}
      {selectedOrderForDetail && (
        <div className="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in duration-150">
          <div className="bg-white w-full max-w-2xl rounded-2xl md:rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] border border-slate-200 animate-in zoom-in-95 duration-200">
            {/* Modal Header */}
            <div className="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
              <div className="flex items-center space-x-2.5">
                <div className="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-xs">
                  <ShoppingBag className="w-4 h-4" />
                </div>
                <div>
                  <div className="flex items-center gap-2">
                    <h3 className="font-extrabold text-slate-900 text-sm sm:text-base">
                      Chi Tiết Đơn Hàng {selectedOrderForDetail.id}
                    </h3>
                    <span
                      className={`text-[10px] font-bold px-2 py-0.5 rounded-md border ${
                        getChannelMeta(selectedOrderForDetail.source).badgeClass
                      }`}
                    >
                      {getChannelMeta(selectedOrderForDetail.source).name}
                    </span>
                  </div>
                  <p className="text-[11px] text-slate-500">
                    Khởi tạo lúc: {selectedOrderForDetail.createdAt}
                  </p>
                </div>
              </div>

              <button
                onClick={() => setSelectedOrderForDetail(null)}
                className="w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center font-bold text-sm cursor-pointer transition-colors"
              >
                ✕
              </button>
            </div>

            {/* Modal Body */}
            <div className="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
              {/* TWO-WAY MESSAGE LINK BANNER */}
              {selectedOrderForDetail.sourceConversationId && (
                <div className="p-3.5 rounded-2xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 flex items-center justify-between gap-3 shadow-2xs">
                  <div className="space-y-0.5 min-w-0">
                    <p className="font-bold text-blue-900 flex items-center gap-1.5 text-xs">
                      <MessageSquare className="w-4 h-4 text-blue-600" />
                      Liên Kết Tin Nhắn Trò Chuyện {getChannelMeta(selectedOrderForDetail.source).name}
                    </p>
                    <p className="text-[11px] text-blue-700 truncate">
                      Trích đoạn: "{selectedOrderForDetail.sourceMessageSnippet || 'Trao đổi chốt đơn qua SNS'}"
                    </p>
                  </div>
                  <button
                    onClick={() => {
                      const cid = selectedOrderForDetail.sourceConversationId!;
                      setSelectedOrderForDetail(null);
                      onNavigateToChat(cid);
                    }}
                    className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition-all shadow-xs flex items-center gap-1 flex-shrink-0 cursor-pointer"
                  >
                    <span>Mở Chat Ngay</span>
                    <ExternalLink className="w-3.5 h-3.5" />
                  </button>
                </div>
              )}

              {/* Status & Hold Banner */}
              <div className="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                  <span className="text-slate-500 text-[11px] block">Trạng thái đơn:</span>
                  <span className="font-bold text-slate-900 text-sm">
                    {getStatusMeta(selectedOrderForDetail.status).label}
                  </span>
                </div>

                <div className="flex items-center gap-2">
                  {selectedOrderForDetail.status === 'on_hold' ? (
                    <>
                      <button
                        onClick={() => handleConfirmHeldOrderToShip(selectedOrderForDetail)}
                        className="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95"
                      >
                        <Check className="w-4 h-4" />
                        <span>Chốt Xuất Kho Giao Ngay</span>
                      </button>
                      <button
                        onClick={() => handleSendHoldReminderMessage(selectedOrderForDetail)}
                        className="px-3 py-2 bg-purple-100 hover:bg-purple-200 text-purple-900 font-bold rounded-xl flex items-center gap-1 cursor-pointer"
                      >
                        <Send className="w-3.5 h-3.5" />
                        <span>Nhắn Nhắc Hạn Giữ</span>
                      </button>
                    </>
                  ) : selectedOrderForDetail.status === 'draft' ? (
                    <button
                      onClick={() => handleConfirm(selectedOrderForDetail)}
                      className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95"
                    >
                      <Check className="w-4 h-4" />
                      <span>Chủ Shop Xác Nhận (Chốt Đơn)</span>
                    </button>
                  ) : (
                    <span className="text-emerald-700 font-bold bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-200 flex items-center gap-1">
                      <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                      Đã xác nhận & đồng bộ
                    </span>
                  )}
                </div>
              </div>

              {/* Hold Data Details (If On-Hold) */}
              {selectedOrderForDetail.status === 'on_hold' && selectedOrderForDetail.holdData && (
                <div className="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 text-purple-950 space-y-1.5">
                  <p className="font-extrabold text-xs text-purple-900 flex items-center gap-1.5">
                    <Bookmark className="w-4 h-4 text-purple-700" />
                    Thông Tin Giữ Đơn Chờ Gom Hàng:
                  </p>
                  <p><span className="font-semibold">Hạn giữ sách:</span> {selectedOrderForDetail.holdData.holdUntil} (Còn {selectedOrderForDetail.holdData.daysRemaining || 2} ngày)</p>
                  <p><span className="font-semibold">Lý do:</span> {selectedOrderForDetail.holdData.holdReasonText}</p>
                  <p><span className="font-semibold">Ghi chú lưu giữ:</span> {selectedOrderForDetail.holdData.holdNotes || 'Không có ghi chú thêm'}</p>
                  <p><span className="font-semibold">Số sách tạm khóa tồn:</span> {selectedOrderForDetail.holdData.lockedStockCount || 1} cuốn</p>
                </div>
              )}

              {/* Customer Information */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-2">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <User className="w-3.5 h-3.5 text-blue-600" />
                  Thông Tin Người Nhận
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-700">
                  <p>
                    <span className="text-slate-400">Họ và tên:</span>{' '}
                    <span className="font-bold text-slate-900">{selectedOrderForDetail.customer.name}</span>
                  </p>
                  <p className="flex items-center gap-1.5">
                    <span className="text-slate-400">SĐT:</span>{' '}
                    <span className="font-mono font-bold text-slate-900">{selectedOrderForDetail.customer.phone}</span>
                    <button
                      onClick={() => copyToClipboard(selectedOrderForDetail.customer.phone, 'Số điện thoại')}
                      className="text-blue-600 hover:text-blue-800 p-0.5"
                    >
                      <Copy className="w-3 h-3" />
                    </button>
                  </p>
                  <p className="sm:col-span-2">
                    <span className="text-slate-400">Địa chỉ giao hàng:</span>{' '}
                    <span className="font-medium text-slate-900">{selectedOrderForDetail.customer.address}</span>
                  </p>
                  {selectedOrderForDetail.customer.socialHandle && (
                    <p className="sm:col-span-2">
                      <span className="text-slate-400">Tài khoản mạng xã hội:</span>{' '}
                      <span className="font-mono text-blue-600 font-semibold">{selectedOrderForDetail.customer.socialHandle}</span>
                    </p>
                  )}
                </div>
              </div>

              {/* Items List */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <Package className="w-3.5 h-3.5 text-blue-600" />
                  Danh Sách Sách Trong Đơn
                </h4>
                <div className="space-y-2">
                  {selectedOrderForDetail.items.map((item, idx) => (
                    <div
                      key={idx}
                      className="flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100"
                    >
                      <div className="flex items-center gap-3 min-w-0">
                        <img
                          src={item.image}
                          alt={item.title}
                          className="w-10 h-14 object-cover rounded-md border border-slate-200 flex-shrink-0"
                        />
                        <div className="min-w-0">
                          <p className="font-bold text-slate-900 truncate">{item.title}</p>
                          <p className="text-[11px] text-slate-500">
                            Số lượng: <span className="font-semibold text-slate-800">{item.quantity}</span>
                          </p>
                        </div>
                      </div>
                      <span className="font-bold text-slate-900 tabular-nums">
                        {(item.price * item.quantity).toLocaleString('vi-VN')}đ
                      </span>
                    </div>
                  ))}
                </div>

                {/* Calculation summary */}
                <div className="pt-2 border-t border-slate-100 space-y-1.5 text-xs text-slate-600">
                  <div className="flex justify-between">
                    <span>Tạm tính tiền sách:</span>
                    <span className="tabular-nums font-semibold">
                      {selectedOrderForDetail.subtotal.toLocaleString('vi-VN')}đ
                    </span>
                  </div>
                  <div className="flex justify-between">
                    <span>Phí vận chuyển:</span>
                    <span className="tabular-nums font-semibold">
                      {selectedOrderForDetail.shippingFee === 0
                        ? 'Miễn phí (Freeship)'
                        : `${selectedOrderForDetail.shippingFee.toLocaleString('vi-VN')}đ`}
                    </span>
                  </div>
                  {selectedOrderForDetail.discount ? (
                    <div className="flex justify-between text-rose-600">
                      <span>Giảm giá / Voucher:</span>
                      <span className="tabular-nums font-semibold">
                        -{selectedOrderForDetail.discount.toLocaleString('vi-VN')}đ
                      </span>
                    </div>
                  ) : null}
                  <div className="flex justify-between pt-1 border-t border-slate-200 text-sm font-black text-slate-900">
                    <span>Tổng tiền thanh toán:</span>
                    <span className="text-rose-600 tabular-nums">
                      {selectedOrderForDetail.totalAmount.toLocaleString('vi-VN')}đ
                    </span>
                  </div>
                </div>
              </div>

              {/* Notes */}
              {selectedOrderForDetail.notes && (
                <div className="p-3 rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900">
                  <p className="font-bold text-[11px] uppercase tracking-wider flex items-center gap-1 text-amber-800">
                    <Sparkles className="w-3.5 h-3.5 text-amber-600" />
                    Ghi Chú Đơn Hàng
                  </p>
                  <p className="mt-1 text-xs">{selectedOrderForDetail.notes}</p>
                </div>
              )}
            </div>

            {/* Modal Footer */}
            <div className="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
              <button
                onClick={() => setShowPrintModal(selectedOrderForDetail)}
                className="px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 font-bold rounded-xl border border-slate-200 text-xs transition-colors flex items-center gap-1.5 cursor-pointer"
              >
                <Printer className="w-4 h-4 text-slate-500" />
                <span>In Phiếu Đơn & Vận Đơn</span>
              </button>

              <button
                onClick={() => setSelectedOrderForDetail(null)}
                className="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition-colors cursor-pointer"
              >
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 5: PRINT PACKING SLIP & SHIPPING BARCODE           */}
      {/* ======================================================== */}
      {showPrintModal && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
          <div className="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-200 animate-in zoom-in-95">
            <div className="p-4 bg-slate-900 text-white flex items-center justify-between">
              <h3 className="font-bold text-sm flex items-center gap-2">
                <Printer className="w-4 h-4 text-blue-400" />
                Phiếu Giao Hàng & Mã Vận Đơn Điện Tử
              </h3>
              <button
                onClick={() => setShowPrintModal(null)}
                className="text-slate-400 hover:text-white"
              >
                ✕
              </button>
            </div>

            <div className="p-5 space-y-4 text-xs bg-slate-50">
              <div className="bg-white p-5 rounded-2xl border-2 border-dashed border-slate-300 space-y-3 font-sans shadow-xs">
                <div className="text-center border-b pb-2">
                  <h2 className="font-black text-sm text-slate-900">NHÀ SÁCH PHƯƠNG NAM - BOOKHUB</h2>
                  <p className="text-[10px] text-slate-500">Kênh bán: {getChannelMeta(showPrintModal.source).name}</p>
                  <p className="text-[10px] text-blue-600 font-mono">Mã đơn: {showPrintModal.id}</p>
                </div>

                <div className="space-y-1 text-[11px] text-slate-700">
                  <p><span className="font-bold">Người nhận:</span> {showPrintModal.customer.name}</p>
                  <p><span className="font-bold">Điện thoại:</span> {showPrintModal.customer.phone}</p>
                  <p><span className="font-bold">Địa chỉ:</span> {showPrintModal.customer.address}</p>
                  <p><span className="font-bold">Sách:</span> {showPrintModal.items[0]?.title} (x{showPrintModal.items[0]?.quantity})</p>
                  <p><span className="font-bold">Ghi chú:</span> {showPrintModal.notes || 'Không có'}</p>
                </div>

                <div className="pt-2 border-t flex justify-between font-black text-sm text-rose-600">
                  <span>Thu tiền người nhận (COD):</span>
                  <span>{showPrintModal.isPaid ? '0đ (ĐÃ THANH TOÁN)' : `${showPrintModal.totalAmount.toLocaleString('vi-VN')}đ`}</span>
                </div>

                {/* Barcode mockup */}
                <div className="pt-2 text-center">
                  <div className="inline-block bg-slate-900 text-white font-mono px-4 py-1.5 text-xs rounded tracking-widest font-black">
                    ||||| {showPrintModal.shippingCode || 'VTP-883910'} |||||
                  </div>
                  <p className="text-[9px] text-slate-400 mt-1">Đơn vị vận chuyển: {showPrintModal.shippingCarrier || 'Viettel Post / GHN'}</p>
                </div>
              </div>
            </div>

            <div className="p-3 bg-white border-t flex justify-end gap-2">
              <button
                onClick={() => {
                  showToast('Đang kết nối máy in nhiệt & in phiếu...');
                  setShowPrintModal(null);
                }}
                className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs"
              >
                In Phiếu Ngay
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

/**
 * Seller Center → Quản Lý Đơn Hàng.
 * Wraps ShopOrdersManager with local order/chat state (ported from bookowl-nest).
 */
interface ShopOrdersPageProps {
  /** Optional initial orders override (e.g. filtered for BookPress). */
  orders?: ShopOrder[];
  /** Optional heading shown above the manager. */
  title?: string;
}

export const ShopOrdersPage: React.FC<ShopOrdersPageProps> = ({ orders: initialOrders, title }) => {
  const [orders, setOrders] = useState<ShopOrder[]>(initialOrders ?? INITIAL_SHOP_ORDERS);
  const [chatConversations] = useState<OrderChatConversation[]>(INITIAL_CHAT_CONVERSATIONS);
  const [toastMsg, setToastMsg] = useState<string | null>(null);

  const showToast = (msg: string) => {
    setToastMsg(msg);
    window.setTimeout(() => setToastMsg(null), 3000);
  };

  const handleUpdateOrder = (updated: ShopOrder) => {
    setOrders((prev) => prev.map((o) => (o.id === updated.id ? updated : o)));
    showToast(`Đã cập nhật đơn hàng ${updated.id}`);
  };

  const handleAddOrder = (newOrder: ShopOrder) => {
    setOrders((prev) => [newOrder, ...prev]);
    showToast(`Đã tạo đơn hàng ${newOrder.id}`);
  };

  const handleConfirmDraftOrder = (order: ShopOrder) => {
    handleUpdateOrder({ ...order, status: 'confirmed', confirmedAt: 'vừa xong' });
    showToast(`Đã xác nhận đơn nháp ${order.id}`);
  };

  const handleNavigateToChat = (conversationId: string) => {
    const conv = chatConversations.find((c) => c.id === conversationId);
    if (conv) {
      showToast(`Mở hội thoại với ${conv.customer.name} (mở tab Tin Nhắn để xem chi tiết)`);
    } else {
      showToast('Không tìm thấy hội thoại liên kết');
    }
  };

  return (
    <>
      {title && <h1 className="text-xl font-bold text-slate-900 px-4 pt-4">{title}</h1>}
      <ShopOrdersManager
        orders={orders}
        onUpdateOrder={handleUpdateOrder}
        onAddOrder={handleAddOrder}
        onNavigateToChat={handleNavigateToChat}
        chatConversations={chatConversations}
        onConfirmDraftOrder={handleConfirmDraftOrder}
      />
      {toastMsg && (
        <div className="fixed top-4 left-1/2 -translate-x-1/2 bg-slate-900 text-white text-xs font-bold px-4 py-2 rounded-full shadow-2xl z-[70]">
          {toastMsg}
        </div>
      )}
    </>
  );
};
