import React, { useState, useMemo } from 'react';
import {
  ShoppingBag,
  Search,
  Filter,
  CheckCircle2,
  Clock,
  Truck,
  MessageSquare,
  Sparkles,
  ExternalLink,
  ChevronRight,
  ArrowRight,
  Printer,
  Copy,
  Plus,
  RefreshCw,
  AlertCircle,
  Eye,
  Edit3,
  Check,
  X,
  Tag,
  DollarSign,
  Package,
  Calendar,
  Share2,
  Phone,
  MapPin,
  User,
  Bookmark,
  Layers,
  AlertTriangle,
  Send,
  Trash2,
  Globe,
  LayoutList,
  Grid,
} from 'lucide-react';
import {
  ShopOrder,
  ShopOrderStatus,
  SnsChannel,
  OrderChatConversation,
  ShopOrderBookItem,
  HoldOrderData,
} from '../types';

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
    title: 'c Nh�n T�m (Kh Ln c Bit)',
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    price: 89000,
    quantity: 1,
  },
  {
    id: 'cat-2',
    title: 'Nh� Gi Kim (Bn c Bit B�a Cng)',
    image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300',
    price: 135000,
    quantity: 1,
  },
  {
    id: 'cat-3',
    title: 'C�y Cam Ngt Ca T�i (Bn T�i Bn Minh Ha M�u)',
    image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
    price: 108000,
    quantity: 1,
  },
  {
    id: 'cat-4',
    title: 'T Duy Nhanh V� Chm',
    image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300',
    price: 180000,
    quantity: 1,
  },
  {
    id: 'cat-5',
    title: 'i Dng en - Nhng C�u Chuyn V Trm Cm',
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    price: 125000,
    quantity: 1,
  },
  {
    id: 'cat-6',
    title: 'D M�n Phi�u Lu K� (n Bn Su Tm)',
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

  // --- SON N (ORDER COMPOSER) STATE ---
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
  const [composePaymentMethod, setComposePaymentMethod] = useState('COD - Thu tin khi nhn');
  const [composeNotes, setComposeNotes] = useState('');
  // Hold options during compose
  const [composeHoldReason, setComposeHoldReason] = useState<
    'ch_gom_n' | 'ch_lng' | 'hn_ng�y_ly' | 'ch_s�ch_mi_v' | 'kh�c'
  >('ch_gom_n');
  const [composeHoldDays, setComposeHoldDays] = useState<number>(3);
  const [composeHoldNotes, setComposeHoldNotes] = useState('Kh�ch hn canh th�m s�ch live ri gom ship chung.');

  // --- GI N & GP N ACTIONS MODAL STATE ---
  const [orderToHold, setOrderToHold] = useState<ShopOrder | null>(null);
  const [holdModalReason, setHoldModalReason] = useState<
    'ch_gom_n' | 'ch_lng' | 'hn_ng�y_ly' | 'ch_s�ch_mi_v' | 'kh�c'
  >('ch_gom_n');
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
    showToast(`� sao ch�p ${label}: ${text}`);
  };

  // Helper for Order Channel & Platform brand styling
  const getChannelMeta = (channel: string) => {
    switch (channel) {
      case 'bookhub':
        return {
          name: 'S�n BookOwl (Native)',
          short: 'BookOwl Native',
          badgeClass: 'bg-blue-600 text-white border-blue-700 shadow-2xs',
          dotClass: 'bg-white',
          tag: 'S�n H Thng',
        };
      case 'bookpress':
      case 'web':
        return {
          name: 'BookPress Web',
          short: 'BookPress Web',
          badgeClass: 'bg-emerald-600 text-white border-emerald-700 shadow-2xs',
          dotClass: 'bg-white',
          tag: 'Web Ri�ng',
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
          name: 'K�nh Kh�c',
          short: 'Kh�c',
          badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
          dotClass: 'bg-slate-400',
          tag: 'H Thng',
        };
    }
  };

  const getStatusMeta = (status: ShopOrderStatus) => {
    switch (status) {
      case 'draft':
        return {
          label: 'Nh�p',
          badgeClass: 'bg-amber-50 text-amber-800 border-amber-300 ring-1 ring-amber-400/30',
          icon: Sparkles,
          iconColor: 'text-amber-600',
        };
      case 'on_hold':
        return {
          label: 'Gi n',
          badgeClass: 'bg-purple-50 text-purple-900 border-purple-300 ring-1 ring-purple-400/30 font-bold',
          icon: Bookmark,
          iconColor: 'text-purple-600',
        };
      case 'pending':
        return {
          label: 'Ch x l�',
          badgeClass: 'bg-yellow-50 text-yellow-800 border-yellow-200',
          icon: Clock,
          iconColor: 'text-yellow-600',
        };
      case 'confirmed':
        return {
          label: '� cht',
          badgeClass: 'bg-blue-50 text-blue-800 border-blue-200',
          icon: CheckCircle2,
          iconColor: 'text-blue-600',
        };
      case 'shipping':
        return {
          label: 'ang giao',
          badgeClass: 'bg-indigo-50 text-indigo-800 border-indigo-200',
          icon: Truck,
          iconColor: 'text-indigo-600',
        };
      case 'delivered':
        return {
          label: '� giao',
          badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200',
          icon: CheckCircle2,
          iconColor: 'text-emerald-600',
        };
      case 'cancelled':
        return {
          label: '� hy',
          badgeClass: 'bg-rose-50 text-rose-800 border-rose-200',
          icon: AlertCircle,
          iconColor: 'text-rose-600',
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
        confirmedAt: 'Va xong',
        shippingCode: `SHIP-${Math.floor(100000 + Math.random() * 900000)}`,
        shippingCarrier: 'Giao H�ng Nhanh (GHN)',
      });
    }
    showToast(`� x�c nhn cht n ${order.id}! � to link li�n kt vi cuc hi thoi.`);
  };

  // Handle Mark Shipping
  const handleShipOrder = (order: ShopOrder) => {
    const updated: ShopOrder = {
      ...order,
      status: 'shipping',
      shippingCode: order.shippingCode || `VNPOST-${Math.floor(100000 + Math.random() * 900000)}`,
      shippingCarrier: order.shippingCarrier || 'Viettel Post Chuyn Ph�t Nhanh',
    };
    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`n h�ng ${order.id} � chuyn sang trng th�i ang giao h�ng!`);
  };

  // --- ACTIONS CHO T�NH NNG "GI N" ---
  // 1. Chuyn n sang Gi n
  const handleApplyHoldOrder = () => {
    if (!orderToHold) return;
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + holdModalDays);
    const holdDateStr = `${targetDate.toLocaleDateString('vi-VN')} - 18:00`;

    const reasonMap: Record<string, string> = {
      ch_gom_n: 'Ch gom n (canh th�m s�ch)',
      ch_lng: 'Hn ng�y nhn lng',
      hn_ng�y_ly: 'Kh�ch hn ng�y ly/gi sau',
      ch_s�ch_mi_v: 'Ch s�ch tp tip theo v',
      kh�c: 'Gi h�ng theo y�u cu',
    };

    const holdData: HoldOrderData = {
      holdUntil: holdDateStr,
      holdReason: holdModalReason,
      holdReasonText: reasonMap[holdModalReason],
      holdNotes: holdModalNotes || `Tm kh�a tn kho s�ch n ng�y ${holdDateStr}.`,
      lockedStockCount: orderToHold.items.reduce((acc, it) => acc + it.quantity, 0),
      daysRemaining: holdModalDays,
    };

    const updated: ShopOrder = {
      ...orderToHold,
      status: 'on_hold',
      holdData,
      notes: `${orderToHold.notes ? orderToHold.notes + ' | ' : ''}ang gi n n ${holdDateStr} (${reasonMap[holdModalReason]})`,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === updated.id) {
      setSelectedOrderForDetail(updated);
    }
    setOrderToHold(null);
    showToast(`� chuyn n ${updated.id} sang trng th�i GI N (${holdModalDays} ng�y)! Tn kho � c tm kh�a.`);
  };

  // 2. Gia hn thi gian gi n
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
          holdReason: 'ch_gom_n',
          holdReasonText: 'Ch gom n',
        }),
        holdUntil: newHoldUntil,
        daysRemaining: newDays,
        holdNotes: `${order.holdData?.holdNotes || ''} (Gia hn th�m +${additionalDays} ng�y)`.trim(),
      },
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`� gia hn n ${order.id} th�m +${additionalDays} ng�y (n: ${newHoldUntil})!`);
  };

  // 3. X gi n (Hy gi & Ho�n kho)
  const handleReleaseHold = (order: ShopOrder) => {
    const updated: ShopOrder = {
      ...order,
      status: 'cancelled',
      holdData: undefined,
      notes: `${order.notes || ''} [� x gi n, ho�n tr s�ch v kho v�o ${new Date().toLocaleTimeString('vi-VN')}]`,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`� x gi n ${order.id}! To�n b s�ch � c ho�n tr li kho b�n l.`);
  };

  // 4. Cht giao n ang gi (Chuyn sang Confirmed / Shipping)
  const handleConfirmHeldOrderToShip = (order: ShopOrder) => {
    const shippingCode = `SHIP-${Math.floor(100000 + Math.random() * 900000)}`;
    const updated: ShopOrder = {
      ...order,
      status: 'confirmed',
      confirmedAt: 'Va xong',
      shippingCode,
      shippingCarrier: 'Giao H�ng Nhanh (GHN)',
      notes: `${order.notes || ''} [Kh�ch � cht gom xong n gi, chuyn xut kho giao h�ng]`,
    };

    onUpdateOrder(updated);
    if (selectedOrderForDetail?.id === order.id) {
      setSelectedOrderForDetail(updated);
    }
    showToast(`� cht n gi ${order.id} th�nh c�ng! M� vn n #${shippingCode}. Sn s�ng xut kho.`);
  };

  // 5. Gp n (Merge items into held order)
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
      notes: `${orderToMerge.notes || ''} | [� gp th�m ${mergeQuantity} cun "${selectedBookToMerge.title}"]`,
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
    showToast(`� gp th�nh c�ng cun "${selectedBookToMerge.title}" v�o n ${updated.id}! Tng n mi: ${newTotal.toLocaleString('vi-VN')}.`);
  };

  // 6. Gi tin nhn nhc hn gi s�ch cho kh�ch
  const handleSendHoldReminderMessage = (order: ShopOrder) => {
    if (!order.sourceConversationId) {
      showToast('n n�y kh�ng c� li�n kt hi thoi tin nhn.');
      return;
    }
    onNavigateToChat(order.sourceConversationId);
    showToast(`ang m cuc tr� chuyn vi ${order.customer.name}  gi tin nhn nhc n gi.`);
  };

  // --- SUBMIT SON N (ORDER COMPOSER SUBMIT) ---
  const handleSubmitComposeOrder = (e: React.FormEvent) => {
    e.preventDefault();
    if (!composeCustomerName.trim() || !composePhone.trim() || composeItems.length === 0) {
      showToast('Vui l�ng in y  t�n kh�ch, s in thoi v� chn �t nht 1 cun s�ch!');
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
        ch_gom_n: 'Ch gom n (canh th�m s�ch)',
        ch_lng: 'Hn ng�y nhn lng',
        hn_ng�y_ly: 'Kh�ch hn ng�y ly/gi sau',
        ch_s�ch_mi_v: 'Ch s�ch tp tip theo v',
        kh�c: 'Gi h�ng theo y�u cu',
      };

      newOrder = {
        id: newOrderId,
        source: composeChannel,
        sourceConversationId: composeSelectedConvId || undefined,
        customer: {
          name: composeCustomerName,
          phone: composePhone,
          address: composeAddress || 'Nhn ti quy / Cha c� a ch',
          socialHandle: composeSocialHandle || undefined,
          avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
        },
        items: composeItems,
        subtotal,
        shippingFee: Number(composeShippingFee),
        discount: Number(composeDiscount),
        totalAmount,
        status: 'on_hold',
        createdAt: 'Va xong',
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

      showToast(`� son & LU GI N ${newOrderId} cho kh�ch (${composeHoldDays} ng�y)! Tn kho � c tm kh�a.`);
    } else {
      newOrder = {
        id: newOrderId,
        source: composeChannel,
        sourceConversationId: composeSelectedConvId || undefined,
        customer: {
          name: composeCustomerName,
          phone: composePhone,
          address: composeAddress || 'a ch ti�u chun',
          socialHandle: composeSocialHandle || undefined,
          avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
        },
        items: composeItems,
        subtotal,
        shippingFee: Number(composeShippingFee),
        discount: Number(composeDiscount),
        totalAmount,
        status: 'confirmed',
        createdAt: 'Va xong',
        confirmedAt: 'Va xong',
        paymentMethod: composePaymentMethod,
        shippingCode: `SHIP-${Math.floor(100000 + Math.random() * 900000)}`,
        shippingCarrier: 'Giao H�ng Nhanh (GHN)',
        notes: composeNotes,
      };

      showToast(`� son v� CHT N ${newOrderId} th�nh c�ng!`);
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
                Qun L� n H�ng & Son / Gi n Cho Kh�ch
              </h2>
              {onHoldOrders.length > 0 && (
                <span className="bg-purple-100 text-purple-900 text-xs font-bold px-2.5 py-0.5 rounded-full border border-purple-200 flex items-center gap-1">
                  <Bookmark className="w-3.5 h-3.5 text-purple-600" />
                  {onHoldOrders.length} n gi ({lockedBooksTotal} cun)
                </span>
              )}
            </div>
            <p className="text-xs text-slate-500 mt-0.5">
              H thng son n linh hot, gi n ch gom & li�n kt hai chiu vi hp th SNS.
            </p>
          </div>
        </div>

        {/* Top Actions: Son n & Lc Gi n */}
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
            <span>n gi ({onHoldOrders.length})</span>
          </button>

          <button
            onClick={() => {
              setComposerMode('ship_now');
              setShowComposeModal(true);
            }}
            className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
          >
            <Plus className="w-4 h-4" />
            <span>Son n Mi</span>
          </button>

          <button
            onClick={() => {
              setComposerMode('hold_order');
              setShowComposeModal(true);
            }}
            className="px-3 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
            title="Son n v� tm gi h�ng trong kho cho kh�ch ch gom th�m s�ch"
          >
            <Bookmark className="w-3.5 h-3.5" />
            <span>Son & Gi n</span>
          </button>
        </div>
      </div>

      {/* KPI METRIC CARDS */}
      <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
        {/* Card 1: Total Orders */}
        <div className="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-[11px] font-bold">Tng n H�ng</span>
            <div className="p-1.5 bg-blue-50 text-blue-600 rounded-lg">
              <ShoppingBag className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-extrabold text-slate-900 tabular-nums">{totalOrders}</p>
          <p className="text-[10px] text-slate-500">n t tin nhn, SNS & Web</p>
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
              n Gi
            </span>
            <span className="text-[10px] font-black bg-purple-200 text-purple-900 px-1.5 py-0.2 rounded-md">
              {lockedBooksTotal} cun
            </span>
          </div>
          <p className="text-xl font-black text-purple-950 tabular-nums">{onHoldOrders.length} n</p>
          <p className="text-[10px] text-purple-800 font-semibold">Tm kh�a tn kho</p>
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
              n Nh�p
            </span>
            <span className="p-1 bg-amber-200 text-amber-900 rounded font-black text-[9px]">AI</span>
          </div>
          <p className="text-xl font-black text-amber-900 tabular-nums">{draftOrders.length}</p>
          <p className="text-[10px] text-amber-700 font-semibold">T son t chat</p>
        </div>

        {/* Card 4: Shipping Orders */}
        <div className="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-[11px] font-bold">ang Giao</span>
            <div className="p-1.5 bg-indigo-50 text-indigo-600 rounded-lg">
              <Truck className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-extrabold text-slate-900 tabular-nums">{shippingOrders.length}</p>
          <p className="text-[10px] text-slate-500">C� m� vn n</p>
        </div>

        {/* Card 5: Total Revenue */}
        <div className="p-3.5 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-xs space-y-1 col-span-2 lg:col-span-1">
          <div className="flex items-center justify-between text-emerald-100">
            <span className="text-[11px] font-bold">Doanh Thu n Cht</span>
            <div className="p-1.5 bg-white/20 rounded-lg text-white">
              <DollarSign className="w-4 h-4" />
            </div>
          </div>
          <p className="text-lg font-black tabular-nums">{totalRevenue.toLocaleString('vi-VN')}</p>
          <p className="text-[10px] text-emerald-100">� tr voucher & ship</p>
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
              placeholder="T�m theo m� n, t�n kh�ch, s in thoi, l� do gi n, t�n s�ch..."
              className="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
            />
            {searchQuery && (
              <button
                onClick={() => setSearchQuery('')}
                className="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold"
              >
                
              </button>
            )}
          </div>

          <button
            onClick={() => {
              setSearchQuery('');
              setStatusFilter('all');
              setChannelFilter('all');
              showToast('� t li tt c b lc');
            }}
            className="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer whitespace-nowrap self-stretch sm:self-auto justify-center"
          >
            <RefreshCw className="w-3.5 h-3.5" />
            <span>t Li</span>
          </button>
        </div>

        {/* Status Tab Chips */}
        <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 border-t border-slate-100">
          {[
            { id: 'all', label: 'Tt c', count: orders.length },
            {
              id: 'on_hold',
              label: 'Gi n',
              count: onHoldOrders.length,
              colorScheme: 'purple',
            },
            {
              id: 'draft',
              label: 'Nh�p',
              count: draftOrders.length,
              colorScheme: 'amber',
            },
            { id: 'confirmed', label: '� cht', count: confirmedOrders.length },
            { id: 'shipping', label: 'ang giao', count: shippingOrders.length },
            { id: 'delivered', label: '� giao', count: deliveredOrders.length },
            {
              id: 'cancelled',
              label: '� hy',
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

        {/* Order Sources (S�n BookHub, BookPress, SNS) */}
        <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 border-t border-slate-100">
          <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex-shrink-0 flex items-center gap-1 mr-1">
            <Filter className="w-3 h-3 text-slate-400" /> Ngun n:
          </span>
          {[
            { id: 'all', label: 'Tt c ngun' },
            { id: 'bookhub', label: 'S�n BookOwl (Native)' },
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
            Danh S�ch n H�ng
          </h3>
          <span className="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full font-bold tabular-nums">
            {filteredOrders.length} n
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
            title="Xem danh s�ch dng bng ph�n ct gn g�ng chun s�n TMT"
          >
            <LayoutList className="w-3.5 h-3.5" />
            <span className="hidden sm:inline">Dng Bng</span>
          </button>
          <button
            onClick={() => setViewMode('card')}
            className={`px-2.5 py-1 rounded-lg font-bold flex items-center gap-1.5 transition-all cursor-pointer ${
              viewMode === 'card'
                ? 'bg-white text-slate-900 shadow-2xs'
                : 'text-slate-500 hover:text-slate-800'
            }`}
            title="Xem danh s�ch dng th chi tit"
          >
            <Grid className="w-3.5 h-3.5" />
            <span className="hidden sm:inline">Dng Th</span>
          </button>
        </div>
      </div>

      {/* ORDERS LIST CONTAINER */}
      {filteredOrders.length === 0 ? (
        <div className="bg-white rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs p-12 text-center space-y-3">
          <div className="w-14 h-14 bg-slate-100 text-slate-400 rounded-3xl flex items-center justify-center mx-auto">
            <ShoppingBag className="w-7 h-7" />
          </div>
          <p className="text-slate-800 font-bold text-sm">Kh�ng t�m thy n h�ng n�o</p>
          <p className="text-slate-400 text-xs max-w-md mx-auto">
            Kh�ng c� n h�ng n�o khp vi b lc hoc t kh�a t�m kim.
          </p>
        </div>
      ) : viewMode === 'table' ? (
        /* ======================================================== */
        /* VIEW 1: DNG BNG (STRUCTURED SELLER CENTER TABLE)        */
        /* ======================================================== */
        <div className="bg-white rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-xs">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                  <th className="py-3 px-4 min-w-[170px]">M� n & Ngun</th>
                  <th className="py-3 px-4 min-w-[190px]">Kh�ch H�ng</th>
                  <th className="py-3 px-4 min-w-[280px]">Sn Phm S�ch</th>
                  <th className="py-3 px-4 min-w-[130px] text-right">Tng Tin</th>
                  <th className="py-3 px-4 min-w-[120px] text-center">Trng Th�i</th>
                  <th className="py-3 px-4 min-w-[170px] text-right">Thao T�c</th>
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
                      className={`transition-colors hover:bg-slate-50/80 ${
                        isOnHold ? 'bg-purple-50/30' : isDraft ? 'bg-amber-50/20' : ''
                      }`}
                    >
                      {/* Ct 1: M� n & Ngun */}
                      <td className="py-3.5 px-4 align-top">
                        <div className="space-y-1">
                          <div className="flex items-center gap-1.5">
                            <span className="font-mono font-bold text-slate-900 text-xs">
                              {order.id}
                            </span>
                            <button
                              onClick={() => copyToClipboard(order.id, 'M� n')}
                              className="text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer"
                              title="Sao ch�p m� n"
                            >
                              <Copy className="w-3 h-3" />
                            </button>
                          </div>

                          <div className="flex items-center gap-1">
                            {order.source === 'bookhub' ? (
                              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-600 text-white shadow-2xs">
                                <ShoppingBag className="w-3 h-3" /> S�n BookOwl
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

                      {/* Ct 2: Kh�ch H�ng */}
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
                              title="M cuc tr� chuyn tr�n k�nh SNS"
                            >
                              <MessageSquare className="w-3 h-3" />
                              <span>M chat ({channelMeta.short})</span>
                            </button>
                          ) : order.source === 'bookhub' ? (
                            <span className="text-[10px] text-blue-600 font-medium block">
                              c gi s�n BookOwl
                            </span>
                          ) : order.source === 'bookpress' || order.source === 'web' ? (
                            <span className="text-[10px] text-emerald-600 font-medium block">
                              Kh�ch sub-site ri�ng
                            </span>
                          ) : null}
                        </div>
                      </td>

                      {/* Ct 3: Sn Phm S�ch */}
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
                                    +{order.items.length - 1} cun
                                  </span>
                                )}
                                {order.isMerged && (
                                  <span className="text-[9px] bg-blue-50 text-blue-700 font-bold px-1.5 py-0.2 rounded border border-blue-200 flex items-center gap-0.5">
                                    <Layers className="w-2.5 h-2.5" /> Gp n
                                  </span>
                                )}
                              </div>
                            </div>
                          </div>

                          {isOnHold && order.holdData && (
                            <div className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-50 text-purple-900 border border-purple-200 text-[10px] font-semibold">
                              <Bookmark className="w-3 h-3 text-purple-600 flex-shrink-0" />
                              <span>Gi n: {order.holdData.holdUntil} (C�n {order.holdData.daysRemaining || 2} ng�y)</span>
                            </div>
                          )}
                        </div>
                      </td>

                      {/* Ct 4: Tng Tin */}
                      <td className="py-3.5 px-4 align-top text-right">
                        <div className="space-y-0.5">
                          <p className="font-extrabold text-sm text-rose-600 tabular-nums">
                            {order.totalAmount.toLocaleString('vi-VN')}
                          </p>
                          <p className="text-[10px] text-slate-500 truncate max-w-[120px] ml-auto" title={order.paymentMethod}>
                            {order.paymentMethod}
                          </p>
                          <p className="text-[10px]">
                            {order.shippingFee === 0 ? (
                              <span className="text-emerald-600 font-bold">Freeship</span>
                            ) : (
                              <span className="text-slate-400 font-mono">Ship: {order.shippingFee.toLocaleString('vi-VN')}</span>
                            )}
                          </p>
                        </div>
                      </td>

                      {/* Ct 5: Trng Th�i */}
                      <td className="py-3.5 px-4 align-top text-center">
                        <div className="inline-flex flex-col items-center gap-1">
                          <span className={`text-[10px] font-bold px-2.5 py-0.5 rounded-md border flex items-center gap-1 ${statusMeta.badgeClass}`}>
                            <StatusIcon className={`w-3 h-3 ${statusMeta.iconColor}`} />
                            {statusMeta.label}
                          </span>
                          {order.isPaid && (
                            <span className="text-[9px] text-emerald-600 font-semibold">
                               � thanh to�n
                            </span>
                          )}
                          {order.shippingCode && (
                            <span className="text-[9px] text-blue-600 font-mono" title={order.shippingCarrier}>
                              #{order.shippingCode}
                            </span>
                          )}
                        </div>
                      </td>

                      {/* Ct 6: Thao T�c */}
                      <td className="py-3.5 px-4 align-top text-right">
                        <div className="flex items-center justify-end gap-1.5 flex-wrap">
                          {isOnHold ? (
                            <>
                              <button
                                onClick={() => handleConfirmHeldOrderToShip(order)}
                                className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                title="Kh�ch gom xong -> chuyn xut kho giao h�ng ngay"
                              >
                                <Check className="w-3.5 h-3.5" />
                                <span>Cht giao</span>
                              </button>
                              <button
                                onClick={() => handleExtendHold(order, 3)}
                                className="p-1.5 bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 rounded-lg text-xs font-bold cursor-pointer"
                                title="Gia hn th�m +3 ng�y gi"
                              >
                                +3N
                              </button>
                            </>
                          ) : isDraft ? (
                            <>
                              <button
                                onClick={() => handleConfirm(order)}
                                className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                title="X�c nhn cht n nh�p"
                              >
                                <Check className="w-3.5 h-3.5" />
                                <span>Cht n</span>
                              </button>
                              <button
                                onClick={() => {
                                  setOrderToHold(order);
                                  setHoldModalDays(3);
                                  setHoldModalNotes('Kh�ch xin gi n  xem th�m.');
                                }}
                                className="p-1.5 bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 rounded-lg text-xs font-bold cursor-pointer"
                                title="Chuyn sang Gi n"
                              >
                                <Bookmark className="w-3.5 h-3.5 text-purple-600" />
                              </button>
                            </>
                          ) : order.status === 'confirmed' ? (
                            <button
                              onClick={() => handleShipOrder(order)}
                              className="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-all flex items-center gap-1 cursor-pointer"
                              title="B�n giao n cho bu t� vn chuyn"
                            >
                              <Truck className="w-3.5 h-3.5" />
                              <span>Giao h�ng</span>
                            </button>
                          ) : (
                            <button
                              onClick={() => setShowPrintModal(order)}
                              className="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors cursor-pointer"
                              title="In phiu gi / M� vn n"
                            >
                              <Printer className="w-3.5 h-3.5" />
                            </button>
                          )}

                          <button
                            onClick={() => setSelectedOrderForDetail(order)}
                            className="p-1.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-lg transition-colors cursor-pointer"
                            title="Xem chi tit n h�ng"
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
        /* VIEW 2: DNG TH (CLEAN SEGMENTED CARD VIEW)              */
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
                        {order.items.length > 1 && ` (+${order.items.length - 1} cun kh�c)`}
                      </p>
                    </div>
                  </div>

                  {isOnHold && order.holdData && (
                    <div className="p-1.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-900 text-[11px] flex items-center justify-between">
                      <span className="font-semibold flex items-center gap-1">
                        <Bookmark className="w-3 h-3 text-purple-600" />
                        C�n {order.holdData.daysRemaining || 2} ng�y gi
                      </span>
                      <button
                        onClick={() => handleExtendHold(order, 3)}
                        className="text-[10px] font-bold text-purple-700 bg-white border border-purple-300 px-1.5 py-0.5 rounded cursor-pointer"
                      >
                        +3 Ng�y
                      </button>
                    </div>
                  )}
                </div>

                {/* Card Bottom: Total + Actions */}
                <div className="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                  <div>
                    <span className="text-[10px] text-slate-400 block">Tng thanh to�n:</span>
                    <span className="text-sm font-black text-rose-600 tabular-nums">
                      {order.totalAmount.toLocaleString('vi-VN')}
                    </span>
                  </div>

                  <div className="flex items-center gap-1.5">
                    {isOnHold ? (
                      <button
                        onClick={() => handleConfirmHeldOrderToShip(order)}
                        className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Cht giao
                      </button>
                    ) : isDraft ? (
                      <button
                        onClick={() => handleConfirm(order)}
                        className="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Cht n
                      </button>
                    ) : order.status === 'confirmed' ? (
                      <button
                        onClick={() => handleShipOrder(order)}
                        className="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-2xs cursor-pointer"
                      >
                        Giao h�ng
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
                      onClick={() => setSelectedOrderForDetail(order)}
                      className="px-2 py-1.5 border border-slate-200 bg-white text-slate-700 text-xs font-bold rounded-xl cursor-pointer"
                    >
                      Chi tit
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 1: B SON N H�NG TO�N DIN (ORDER COMPOSER POS) */}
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
                    {composerMode === 'hold_order' ? 'Son n & Tm Gi H�ng Cho Kh�ch' : 'Son n H�ng Mi Cho Kh�ch'}
                  </h3>
                  <p className="text-[11px] text-slate-500">
                    Chn s�ch t kho, nhp th�ng tin kh�ch t hi thoi SNS & t�y chn gi n ch gom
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
                  Cht & Giao Ngay
                </button>
                <button
                  type="button"
                  onClick={() => setComposerMode('hold_order')}
                  className={`px-3 py-1 text-xs font-bold rounded-lg transition-all cursor-pointer flex items-center gap-1 ${
                    composerMode === 'hold_order' ? 'bg-purple-600 text-white shadow-2xs' : 'text-purple-800'
                  }`}
                >
                  <Bookmark className="w-3 h-3" />
                  <span>Gi n Ch Gom</span>
                </button>
              </div>

              <button
                onClick={() => setShowComposeModal(false)}
                className="w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center font-bold text-sm cursor-pointer"
              >
                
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
                      <p className="font-bold text-blue-900">in nhanh t tin nhn mng x� hi ang chat:</p>
                      <p className="text-[11px] text-blue-700">Chn kh�ch h�ng t 6 k�nh SNS  t ng ly t�n, s in thoi & a ch</p>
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
                        showToast(`� ly th�ng tin ca kh�ch: ${chat.customer.name}`);
                      }
                    }}
                  >
                    <option value="">-- Chn kh�ch t Chat SNS --</option>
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
                  1. Th�ng Tin Kh�ch H�ng & K�nh B�n
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">K�nh ph�t sinh n:</label>
                    <select
                      value={composeChannel}
                      onChange={(e) => setComposeChannel(e.target.value as any)}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-semibold"
                    >
                      <option value="bookhub">S�n BookOwl (Native)</option>
                      <option value="bookpress">BookPress Web (Sub-site)</option>
                      <option value="facebook">Facebook Messenger</option>
                      <option value="tiktok">TikTok Shop</option>
                      <option value="instagram">Instagram Direct</option>
                      <option value="zalo">Zalo OA</option>
                      <option value="shopee">Shopee Mall</option>
                    </select>
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">T�n kh�ch h�ng:</label>
                    <input
                      type="text"
                      required
                      value={composeCustomerName}
                      onChange={(e) => setComposeCustomerName(e.target.value)}
                      placeholder="V� d: Ho�ng Yn"
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">S in thoi:</label>
                    <input
                      type="text"
                      required
                      value={composePhone}
                      onChange={(e) => setComposePhone(e.target.value)}
                      placeholder="V� d: 0918 888 222"
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white font-mono"
                    />
                  </div>
                  <div className="sm:col-span-2">
                    <label className="block text-slate-600 font-bold mb-1">a ch giao h�ng:</label>
                    <input
                      type="text"
                      value={composeAddress}
                      onChange={(e) => setComposeAddress(e.target.value)}
                      placeholder="S nh�, ng, phng/x�, qun/huyn, tnh th�nh..."
                      className="w-full p-2 border rounded-xl bg-slate-50 focus:bg-white"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Nick mng x� hi (t�y chn):</label>
                    <input
                      type="text"
                      value={composeSocialHandle}
                      onChange={(e) => setComposeSocialHandle(e.target.value)}
                      placeholder="V� d: @hoangyen.read"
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
                    2. S�ch Chn Trong n ({composeItems.length} cun)
                  </h4>
                  <div className="flex items-center gap-1 text-[11px] text-slate-500">
                    <span>Th�m nhanh:</span>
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
                          showToast(`� th�m "${bk.title}" v�o n`);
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
                            {item.price.toLocaleString('vi-VN')} / cun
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
                          {(item.price * item.quantity).toLocaleString('vi-VN')}
                        </span>

                        <button
                          type="button"
                          onClick={() => {
                            if (composeItems.length > 1) {
                              setComposeItems((prev) => prev.filter((_, i) => i !== idx));
                            } else {
                              showToast('n cn c� �t nht 1 cun s�ch');
                            }
                          }}
                          className="p-1 text-slate-400 hover:text-rose-600"
                        >
                          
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
                        showToast(`� th�m "${book.title}"`);
                      }
                    }}
                  >
                    <option value="">-- Th�m ta s�ch kh�c t kho --</option>
                    {AVAILABLE_CATALOG_BOOKS.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.title} - {b.price.toLocaleString('vi-VN')}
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
                    3. C�i t Gi n & Kh�a Tn Kho Cho Kh�ch
                  </h4>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-slate-800">
                    <div>
                      <label className="block text-purple-950 font-bold mb-1">L� do gi n:</label>
                      <select
                        value={composeHoldReason}
                        onChange={(e) => setComposeHoldReason(e.target.value as any)}
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white font-semibold"
                      >
                        <option value="ch_gom_n">Ch gom n (canh th�m s�ch livestream)</option>
                        <option value="ch_lng">Hn ng�y nhn lng</option>
                        <option value="hn_ng�y_ly">Kh�ch hn ng�y ly/gi sau</option>
                        <option value="ch_s�ch_mi_v">Ch s�ch tp tip theo v gom ship</option>
                        <option value="kh�c">Y�u cu c bit ca kh�ch</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-purple-950 font-bold mb-1">Thi hn gi s�ch:</label>
                      <select
                        value={composeHoldDays}
                        onChange={(e) => setComposeHoldDays(Number(e.target.value))}
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white font-semibold"
                      >
                        <option value={1}>Gi trong 24 gi</option>
                        <option value={2}>Gi trong 48 gi</option>
                        <option value={3}>Gi trong 3 ng�y (khuy�n d�ng)</option>
                        <option value={5}>Gi trong 5 ng�y</option>
                        <option value={7}>Gi 1 tun (7 ng�y - Hn lng)</option>
                        <option value={10}>Gi 10 ng�y (Kh�ch th�n thit)</option>
                      </select>
                    </div>

                    <div className="sm:col-span-2">
                      <label className="block text-purple-950 font-bold mb-1">Ghi ch� lu gi n:</label>
                      <input
                        type="text"
                        value={composeHoldNotes}
                        onChange={(e) => setComposeHoldNotes(e.target.value)}
                        placeholder="V� d: Kh�ch dn gi n  canh phi�n live th 6 gom th�m s�ch vn hc..."
                        className="w-full p-2 border border-purple-200 rounded-xl bg-white"
                      />
                      <p className="text-[10px] text-purple-700 mt-1">
                         S lng {composeItems.reduce((acc, it) => acc + it.quantity, 0)} cun s�ch trong n s c tm kh�a trong kho  tr�nh t�nh trng b�n tr�ng (oversell).
                      </p>
                    </div>
                  </div>
                </div>
              )}

              {/* Step 4: Pricing & Payment */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <DollarSign className="w-3.5 h-3.5 text-blue-600" />
                  {composerMode === 'hold_order' ? '4. Thanh To�n & Chit Khu' : '3. Thanh To�n & Vn Chuyn'}
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Ph� vn chuyn (VN):</label>
                    <input
                      type="number"
                      value={composeShippingFee}
                      onChange={(e) => setComposeShippingFee(Number(e.target.value))}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-mono"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">Gim gi� / Voucher (VN):</label>
                    <input
                      type="number"
                      value={composeDiscount}
                      onChange={(e) => setComposeDiscount(Number(e.target.value))}
                      className="w-full p-2 border rounded-xl bg-slate-50 font-mono text-rose-600"
                    />
                  </div>
                  <div>
                    <label className="block text-slate-600 font-bold mb-1">H�nh thc thanh to�n:</label>
                    <select
                      value={composePaymentMethod}
                      onChange={(e) => setComposePaymentMethod(e.target.value)}
                      className="w-full p-2 border rounded-xl bg-slate-50"
                    >
                      <option value="COD - Thu tin khi nhn">COD - Thu tin khi nhn</option>
                      <option value="Chuyn khon VietQR">Chuyn khon VietQR</option>
                      <option value="V� MoMo">V� MoMo</option>
                      <option value="Thanh to�n khi cht gom n">Thanh to�n khi cht gom n</option>
                    </select>
                  </div>
                </div>

                {/* Total Summary */}
                <div className="pt-2 border-t flex items-center justify-between text-xs">
                  <div>
                    <span className="text-slate-500">Tm t�nh tin s�ch: </span>
                    <strong className="font-bold text-slate-800">
                      {composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0).toLocaleString('vi-VN')}
                    </strong>
                  </div>
                  <div className="text-right">
                    <span className="text-slate-500 mr-2">Tng cng:</span>
                    <span className="text-base font-black text-rose-600 tabular-nums">
                      {Math.max(
                        0,
                        composeItems.reduce((acc, it) => acc + it.price * it.quantity, 0) +
                          Number(composeShippingFee) -
                          Number(composeDiscount)
                      ).toLocaleString('vi-VN')}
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
                  Hy B
                </button>

                {composerMode === 'hold_order' ? (
                  <button
                    type="submit"
                    className="px-5 py-2.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-extrabold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
                  >
                    <Bookmark className="w-4 h-4" />
                    <span>Lu & Gi n Cho Kh�ch ({composeHoldDays} ng�y)</span>
                  </button>
                ) : (
                  <button
                    type="submit"
                    className="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
                  >
                    <Check className="w-4 h-4" />
                    <span>Ho�n Tt & Cht n Giao Ngay</span>
                  </button>
                )}
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 2: GP TH�M S�CH V�O N ANG GI (MERGE ORDER)    */}
      {/* ======================================================== */}
      {orderToMerge && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
          <div className="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-200 animate-in zoom-in-95">
            <div className="p-4 bg-purple-900 text-white flex items-center justify-between">
              <h3 className="font-bold text-sm flex items-center gap-2">
                <Layers className="w-4 h-4 text-purple-300" />
                Gp Th�m S�ch V�o n ang Gi #{orderToMerge.id}
              </h3>
              <button onClick={() => setOrderToMerge(null)} className="text-slate-400 hover:text-white"></button>
            </div>

            <div className="p-5 space-y-4 text-xs">
              <div className="p-3 bg-purple-50 rounded-2xl border border-purple-200">
                <p className="font-bold text-purple-950">Kh�ch h�ng: {orderToMerge.customer.name}</p>
                <p className="text-[11px] text-purple-800">
                  n ang gi hin c�: {orderToMerge.items.length} cun � Tm t�nh: {orderToMerge.totalAmount.toLocaleString('vi-VN')}
                </p>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Chn cun s�ch mun gp th�m v�o n:</label>
                <select
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                  onChange={(e) => {
                    const book = AVAILABLE_CATALOG_BOOKS.find((b) => b.id === e.target.value);
                    if (book) setSelectedBookToMerge(book);
                  }}
                >
                  {AVAILABLE_CATALOG_BOOKS.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.title} - {b.price.toLocaleString('vi-VN')}
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex items-center justify-between">
                <span className="font-bold text-slate-700">S lng gp th�m:</span>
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
                  <span>Tin s�ch gp th�m:</span>
                  <span className="font-bold text-slate-900">
                    {(selectedBookToMerge.price * mergeQuantity).toLocaleString('vi-VN')}
                  </span>
                </div>
                <div className="flex justify-between font-black text-rose-600 text-sm pt-1 border-t">
                  <span>Tng tin n sau khi gp:</span>
                  <span>
                    {(orderToMerge.totalAmount + selectedBookToMerge.price * mergeQuantity).toLocaleString('vi-VN')}
                  </span>
                </div>
              </div>

              <div className="pt-2 flex justify-end gap-2">
                <button
                  type="button"
                  onClick={() => setOrderToMerge(null)}
                  className="px-4 py-2 border rounded-xl"
                >
                  Hy
                </button>
                <button
                  type="button"
                  onClick={handleMergeBookIntoHoldOrder}
                  className="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl shadow-xs"
                >
                  X�c Nhn Gp S�ch V�o n
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* ======================================================== */}
      {/* MODAL 3: CHUYN N SANG CH  GI N (HOLD ORDER)    */}
      {/* ======================================================== */}
      {orderToHold && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
          <div className="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-200 animate-in zoom-in-95">
            <div className="p-4 bg-purple-900 text-white flex items-center justify-between">
              <h3 className="font-bold text-sm flex items-center gap-2">
                <Bookmark className="w-4 h-4 text-purple-300" />
                Chuyn n #{orderToHold.id} Sang Gi n
              </h3>
              <button onClick={() => setOrderToHold(null)} className="text-slate-400 hover:text-white"></button>
            </div>

            <div className="p-5 space-y-3.5 text-xs">
              <p className="text-slate-600">
                Tm kh�a s�ch trong kho v� lu n ch kh�ch gom th�m hoc hn ng�y ly.
              </p>

              <div>
                <label className="block text-slate-700 font-bold mb-1">L� do gi n:</label>
                <select
                  value={holdModalReason}
                  onChange={(e) => setHoldModalReason(e.target.value as any)}
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                >
                  <option value="ch_gom_n">Ch gom n (canh th�m s�ch livestream)</option>
                  <option value="ch_lng">Hn ng�y nhn lng</option>
                  <option value="hn_ng�y_ly">Kh�ch hn ng�y ly/gi sau</option>
                  <option value="ch_s�ch_mi_v">Ch s�ch tp tip theo v gom ship</option>
                  <option value="kh�c">Y�u cu c bit ca kh�ch</option>
                </select>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">S ng�y gi n:</label>
                <select
                  value={holdModalDays}
                  onChange={(e) => setHoldModalDays(Number(e.target.value))}
                  className="w-full p-2.5 border rounded-xl bg-slate-50 font-semibold"
                >
                  <option value={1}>1 ng�y (24 gi)</option>
                  <option value={2}>2 ng�y (48 gi)</option>
                  <option value={3}>3 ng�y (ti�u chun)</option>
                  <option value={5}>5 ng�y</option>
                  <option value={7}>7 ng�y (1 tun)</option>
                </select>
              </div>

              <div>
                <label className="block text-slate-700 font-bold mb-1">Ghi ch� gi h�ng:</label>
                <input
                  type="text"
                  value={holdModalNotes}
                  onChange={(e) => setHoldModalNotes(e.target.value)}
                  placeholder="Ghi ch� hn gi hoc dn kho..."
                  className="w-full p-2 border rounded-xl bg-slate-50"
                />
              </div>

              <div className="pt-2 flex justify-end gap-2">
                <button
                  type="button"
                  onClick={() => setOrderToHold(null)}
                  className="px-4 py-2 border rounded-xl"
                >
                  Hy
                </button>
                <button
                  type="button"
                  onClick={handleApplyHoldOrder}
                  className="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl shadow-xs"
                >
                  X�c Nhn Gi n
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
                      Chi Tit n H�ng {selectedOrderForDetail.id}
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
                    Khi to l�c: {selectedOrderForDetail.createdAt}
                  </p>
                </div>
              </div>

              <button
                onClick={() => setSelectedOrderForDetail(null)}
                className="w-8 h-8 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center font-bold text-sm cursor-pointer transition-colors"
              >
                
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
                      Li�n Kt Tin Nhn Tr� Chuyn {getChannelMeta(selectedOrderForDetail.source).name}
                    </p>
                    <p className="text-[11px] text-blue-700 truncate">
                      Tr�ch on: "{selectedOrderForDetail.sourceMessageSnippet || 'Trao i cht n qua SNS'}"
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
                    <span>M Chat Ngay</span>
                    <ExternalLink className="w-3.5 h-3.5" />
                  </button>
                </div>
              )}

              {/* Status & Hold Banner */}
              <div className="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                  <span className="text-slate-500 text-[11px] block">Trng th�i n:</span>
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
                        <span>Cht Xut Kho Giao Ngay</span>
                      </button>
                      <button
                        onClick={() => handleSendHoldReminderMessage(selectedOrderForDetail)}
                        className="px-3 py-2 bg-purple-100 hover:bg-purple-200 text-purple-900 font-bold rounded-xl flex items-center gap-1 cursor-pointer"
                      >
                        <Send className="w-3.5 h-3.5" />
                        <span>Nhn Nhc Hn Gi</span>
                      </button>
                    </>
                  ) : selectedOrderForDetail.status === 'draft' ? (
                    <button
                      onClick={() => handleConfirm(selectedOrderForDetail)}
                      className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95"
                    >
                      <Check className="w-4 h-4" />
                      <span>Ch Shop X�c Nhn (Cht n)</span>
                    </button>
                  ) : (
                    <span className="text-emerald-700 font-bold bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-200 flex items-center gap-1">
                      <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                      � x�c nhn & ng b
                    </span>
                  )}
                </div>
              </div>

              {/* Hold Data Details (If On-Hold) */}
              {selectedOrderForDetail.status === 'on_hold' && selectedOrderForDetail.holdData && (
                <div className="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 text-purple-950 space-y-1.5">
                  <p className="font-extrabold text-xs text-purple-900 flex items-center gap-1.5">
                    <Bookmark className="w-4 h-4 text-purple-700" />
                    Th�ng Tin Gi n Ch Gom H�ng:
                  </p>
                  <p><span className="font-semibold">Hn gi s�ch:</span> {selectedOrderForDetail.holdData.holdUntil} (C�n {selectedOrderForDetail.holdData.daysRemaining || 2} ng�y)</p>
                  <p><span className="font-semibold">L� do:</span> {selectedOrderForDetail.holdData.holdReasonText}</p>
                  <p><span className="font-semibold">Ghi ch� lu gi:</span> {selectedOrderForDetail.holdData.holdNotes || 'Kh�ng c� ghi ch� th�m'}</p>
                  <p><span className="font-semibold">S s�ch tm kh�a tn:</span> {selectedOrderForDetail.holdData.lockedStockCount || 1} cun</p>
                </div>
              )}

              {/* Customer Information */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-2">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <User className="w-3.5 h-3.5 text-blue-600" />
                  Th�ng Tin Ngi Nhn
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-700">
                  <p>
                    <span className="text-slate-400">H v� t�n:</span>{' '}
                    <span className="font-bold text-slate-900">{selectedOrderForDetail.customer.name}</span>
                  </p>
                  <p className="flex items-center gap-1.5">
                    <span className="text-slate-400">ST:</span>{' '}
                    <span className="font-mono font-bold text-slate-900">{selectedOrderForDetail.customer.phone}</span>
                    <button
                      onClick={() => copyToClipboard(selectedOrderForDetail.customer.phone, 'S in thoi')}
                      className="text-blue-600 hover:text-blue-800 p-0.5"
                    >
                      <Copy className="w-3 h-3" />
                    </button>
                  </p>
                  <p className="sm:col-span-2">
                    <span className="text-slate-400">a ch giao h�ng:</span>{' '}
                    <span className="font-medium text-slate-900">{selectedOrderForDetail.customer.address}</span>
                  </p>
                  {selectedOrderForDetail.customer.socialHandle && (
                    <p className="sm:col-span-2">
                      <span className="text-slate-400">T�i khon mng x� hi:</span>{' '}
                      <span className="font-mono text-blue-600 font-semibold">{selectedOrderForDetail.customer.socialHandle}</span>
                    </p>
                  )}
                </div>
              </div>

              {/* Items List */}
              <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                  <Package className="w-3.5 h-3.5 text-blue-600" />
                  Danh S�ch S�ch Trong n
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
                            S lng: <span className="font-semibold text-slate-800">{item.quantity}</span>
                          </p>
                        </div>
                      </div>
                      <span className="font-bold text-slate-900 tabular-nums">
                        {(item.price * item.quantity).toLocaleString('vi-VN')}
                      </span>
                    </div>
                  ))}
                </div>

                {/* Calculation summary */}
                <div className="pt-2 border-t border-slate-100 space-y-1.5 text-xs text-slate-600">
                  <div className="flex justify-between">
                    <span>Tm t�nh tin s�ch:</span>
                    <span className="tabular-nums font-semibold">
                      {selectedOrderForDetail.subtotal.toLocaleString('vi-VN')}
                    </span>
                  </div>
                  <div className="flex justify-between">
                    <span>Ph� vn chuyn:</span>
                    <span className="tabular-nums font-semibold">
                      {selectedOrderForDetail.shippingFee === 0
                        ? 'Min ph� (Freeship)'
                        : `${selectedOrderForDetail.shippingFee.toLocaleString('vi-VN')}`}
                    </span>
                  </div>
                  {selectedOrderForDetail.discount ? (
                    <div className="flex justify-between text-rose-600">
                      <span>Gim gi� / Voucher:</span>
                      <span className="tabular-nums font-semibold">
                        -{selectedOrderForDetail.discount.toLocaleString('vi-VN')}
                      </span>
                    </div>
                  ) : null}
                  <div className="flex justify-between pt-1 border-t border-slate-200 text-sm font-black text-slate-900">
                    <span>Tng tin thanh to�n:</span>
                    <span className="text-rose-600 tabular-nums">
                      {selectedOrderForDetail.totalAmount.toLocaleString('vi-VN')}
                    </span>
                  </div>
                </div>
              </div>

              {/* Notes */}
              {selectedOrderForDetail.notes && (
                <div className="p-3 rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900">
                  <p className="font-bold text-[11px] uppercase tracking-wider flex items-center gap-1 text-amber-800">
                    <Sparkles className="w-3.5 h-3.5 text-amber-600" />
                    Ghi Ch� n H�ng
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
                <span>In Phiu n & Vn n</span>
              </button>

              <button
                onClick={() => setSelectedOrderForDetail(null)}
                className="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition-colors cursor-pointer"
              >
                �ng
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
                Phiu Giao H�ng & M� Vn n in T
              </h3>
              <button
                onClick={() => setShowPrintModal(null)}
                className="text-slate-400 hover:text-white"
              >
                
              </button>
            </div>

            <div className="p-5 space-y-4 text-xs bg-slate-50">
              <div className="bg-white p-5 rounded-2xl border-2 border-dashed border-slate-300 space-y-3 font-sans shadow-xs">
                <div className="text-center border-b pb-2">
                  <h2 className="font-black text-sm text-slate-900">NH� S�CH PHNG NAM - BOOKHUB</h2>
                  <p className="text-[10px] text-slate-500">K�nh b�n: {getChannelMeta(showPrintModal.source).name}</p>
                  <p className="text-[10px] text-blue-600 font-mono">M� n: {showPrintModal.id}</p>
                </div>

                <div className="space-y-1 text-[11px] text-slate-700">
                  <p><span className="font-bold">Ngi nhn:</span> {showPrintModal.customer.name}</p>
                  <p><span className="font-bold">in thoi:</span> {showPrintModal.customer.phone}</p>
                  <p><span className="font-bold">a ch:</span> {showPrintModal.customer.address}</p>
                  <p><span className="font-bold">S�ch:</span> {showPrintModal.items[0]?.title} (x{showPrintModal.items[0]?.quantity})</p>
                  <p><span className="font-bold">Ghi ch�:</span> {showPrintModal.notes || 'Kh�ng c�'}</p>
                </div>

                <div className="pt-2 border-t flex justify-between font-black text-sm text-rose-600">
                  <span>Thu tin ngi nhn (COD):</span>
                  <span>{showPrintModal.isPaid ? '0 (� THANH TO�N)' : `${showPrintModal.totalAmount.toLocaleString('vi-VN')}`}</span>
                </div>

                {/* Barcode mockup */}
                <div className="pt-2 text-center">
                  <div className="inline-block bg-slate-900 text-white font-mono px-4 py-1.5 text-xs rounded tracking-widest font-black">
                    ||||| {showPrintModal.shippingCode || 'VTP-883910'} |||||
                  </div>
                  <p className="text-[9px] text-slate-400 mt-1">n v vn chuyn: {showPrintModal.shippingCarrier || 'Viettel Post / GHN'}</p>
                </div>
              </div>
            </div>

            <div className="p-3 bg-white border-t flex justify-end gap-2">
              <button
                onClick={() => {
                  showToast('ang kt ni m�y in nhit & in phiu...');
                  setShowPrintModal(null);
                }}
                className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs"
              >
                In Phiu Ngay
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
