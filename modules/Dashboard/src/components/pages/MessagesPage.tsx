import React, { useState } from 'react';
import { MessageSquare, ShoppingBag } from 'lucide-react';
import { type OrderChatConversation, type ShopOrder } from '../../types';
import { type ScreenProps } from '../../screens/registry';
import { ChatOrderCenter } from '../ChatOrderCenter';
import { INITIAL_CHAT_CONVERSATIONS } from '../../data/chatData';
import { INITIAL_SHOP_ORDERS } from '../../data/ordersData';

/**
 * Seller Center → Tin Nhắn & CSKH.
 * Cloned from bookowl-nest SellerCenterPage messages tab
 * ("Hộp Thư Bán Hàng & Chốt Đơn Tập Trung Đa Kênh SNS" + ChatOrderCenter).
 */
export const MessagesPage: React.FC<ScreenProps> = ({ onNavigate }) => {
  const [chatConversations, setChatConversations] = useState<OrderChatConversation[]>(
    INITIAL_CHAT_CONVERSATIONS,
  );
  const [orders, setOrders] = useState<ShopOrder[]>(INITIAL_SHOP_ORDERS);
  const [toastMsg, setToastMsg] = useState<string | null>(null);

  const showToast = (msg: string) => {
    setToastMsg(msg);
    window.setTimeout(() => setToastMsg(null), 3000);
  };

  const onUpdateConversation = (updated: OrderChatConversation) => {
    setChatConversations((prev) => prev.map((c) => (c.id === updated.id ? updated : c)));
  };

  const handleNavigateToOrders = (_orderId?: string) => {
    onNavigate?.('orders');
  };

  const handleConfirmDraftOrder = (order: ShopOrder) => {
    const shippingCode = order.shippingCode || `SHIP-${Math.floor(100000 + Math.random() * 900000)}`;
    const updatedOrder: ShopOrder = {
      ...order,
      status: 'confirmed',
      confirmedAt: 'Vừa xong',
      shippingCode,
      shippingCarrier: order.shippingCarrier || 'Giao Hàng Nhanh (GHN)',
    };
    setOrders((prev) => prev.map((o) => (o.id === order.id ? updatedOrder : o)));

    // Two-way synchronization with chat conversation!
    if (order.sourceConversationId) {
      const targetChat = chatConversations.find((c) => c.id === order.sourceConversationId);
      if (targetChat) {
        const confirmMsg = {
          id: `msg-confirm-${Date.now()}`,
          sender: 'seller' as const,
          text: `✅ ĐÃ CHỐT ĐƠN: Đơn hàng ${order.id} đã được chủ shop xác nhận thành công!\n• Mã vận đơn: #${shippingCode} (Đơn vị: GHN / Viettel Post)\n• Trạng thái: Đang chuẩn bị bàn giao cho bưu tá\n🔗 Đơn hàng và cuộc trò chuyện này đã được liên kết hai chiều để theo dõi.`,
          timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
          isOrderCard: true,
          linkedOrderId: order.id,
          orderActionType: 'order_confirmed' as const,
        };
        const updatedChat = {
          ...targetChat,
          order: {
            ...targetChat.order,
            status: 'Đang giao' as const,
            shippingCode,
          },
          messages: [...targetChat.messages, confirmMsg],
        };
        onUpdateConversation(updatedChat);
      }
    }
    showToast(`Đã xác nhận chốt đơn ${order.id}! Đã đồng bộ liên kết với tin nhắn.`);
  };

  const handleConfirmOrderFromChat = (orderId: string, conversationId: string) => {
    const ord = orders.find((o) => o.id === orderId || o.sourceConversationId === conversationId);
    if (ord) handleConfirmDraftOrder(ord);
  };

  const handleHoldOrderFromChat = (orderId: string, days: number, reason: string) => {
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + days);
    const holdDateStr = `${targetDate.toLocaleDateString('vi-VN')} - 18:00`;

    setOrders((prev) =>
      prev.map((o) => {
        if (o.id === orderId || o.sourceConversationId === orderId) {
          return {
            ...o,
            status: 'on_hold',
            holdData: {
              holdUntil: holdDateStr,
              holdReason: 'chờ_gom_đơn',
              holdReasonText: reason,
              holdNotes: `Giữ đơn qua tin nhắn trong ${days} ngày. Lý do: ${reason}`,
              lockedStockCount: o.items.reduce((s, it) => s + it.quantity, 0),
              daysRemaining: days,
            },
          };
        }
        return o;
      }),
    );
    showToast(`Đã cập nhật trạng thái giữ đơn ${orderId} (${days} ngày) vào Quản Lý Đơn!`);
  };

  return (
    <div className="space-y-3 animate-in fade-in duration-200 max-w-7xl mx-auto">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
        <div className="flex items-center space-x-2.5">
          <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
            <MessageSquare className="w-5 h-5" />
          </div>
          <div>
            <h2 className="text-sm sm:text-base font-bold text-slate-900">
              Hộp Thư Bán Hàng & Chốt Đơn Tập Trung Đa Kênh SNS
            </h2>
            <p className="text-[11px] text-slate-500">
              Đang đồng bộ trực tiếp tin nhắn từ Facebook Messenger, Instagram DMs, TikTok Shop, Zalo OA, Shopee & BookPress Web.
            </p>
          </div>
        </div>

        <div className="flex items-center gap-2">
          <button
            onClick={() => onNavigate?.('orders')}
            className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer"
          >
            <ShoppingBag className="w-3.5 h-3.5" />
            <span>Mở Quản Lý Đơn Hàng ({orders.length})</span>
          </button>
        </div>
      </div>

      {/* Centralized Chat Order Center Component embedded in Subsite */}
      <ChatOrderCenter
        conversations={chatConversations}
        onUpdateConversation={onUpdateConversation}
        onNavigateToOrders={handleNavigateToOrders}
        onConfirmOrderFromChat={handleConfirmOrderFromChat}
        onHoldOrderFromChat={handleHoldOrderFromChat}
        selectedConversationId={undefined}
      />

      {toastMsg && (
        <div className="fixed top-4 left-1/2 -translate-x-1/2 bg-slate-900 text-white text-xs font-bold px-4 py-2 rounded-full shadow-2xl z-[70]">
          {toastMsg}
        </div>
      )}
    </div>
  );
};
