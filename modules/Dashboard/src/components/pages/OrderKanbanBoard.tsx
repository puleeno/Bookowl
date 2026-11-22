import React from 'react';
import {
  AlertCircle,
  Bookmark,
  CheckCircle2,
  Clock,
  Package,
  Sparkles,
  Truck,
} from 'lucide-react';
import { type ShopOrder, type ShopOrderStatus } from '../../types';

interface KanbanColumn {
  key: string;
  label: string;
  statuses: ShopOrderStatus[];
  accent: string;
  dot: string;
  soft: string;
  Icon: any;
}

const COLUMNS: KanbanColumn[] = [
  { key: 'draft', label: 'Nháp', statuses: ['draft'], accent: 'border-t-amber-400', dot: 'bg-amber-400', soft: 'bg-amber-50 text-amber-700', Icon: Sparkles },
  { key: 'pending', label: 'Chờ xử lý / Giữ đơn', statuses: ['pending', 'on_hold'], accent: 'border-t-yellow-400', dot: 'bg-yellow-400', soft: 'bg-yellow-50 text-yellow-700', Icon: Bookmark },
  { key: 'confirmed', label: 'Đã chốt', statuses: ['confirmed'], accent: 'border-t-blue-400', dot: 'bg-blue-400', soft: 'bg-blue-50 text-blue-700', Icon: CheckCircle2 },
  { key: 'processing', label: 'Đang xử lý', statuses: ['processing'], accent: 'border-t-sky-400', dot: 'bg-sky-400', soft: 'bg-sky-50 text-sky-700', Icon: Clock },
  { key: 'shipping', label: 'Đang giao', statuses: ['shipping'], accent: 'border-t-indigo-400', dot: 'bg-indigo-400', soft: 'bg-indigo-50 text-indigo-700', Icon: Truck },
  { key: 'delivered', label: 'Đã giao', statuses: ['delivered'], accent: 'border-t-emerald-400', dot: 'bg-emerald-400', soft: 'bg-emerald-50 text-emerald-700', Icon: CheckCircle2 },
  { key: 'cancelled', label: 'Đã hủy / Trả / Hoàn', statuses: ['cancelled', 'returned', 'refunded'], accent: 'border-t-rose-400', dot: 'bg-rose-400', soft: 'bg-rose-50 text-rose-700', Icon: AlertCircle },
];

interface OrderKanbanBoardProps {
  orders: ShopOrder[];
  onOpenOrder: (order: ShopOrder) => void;
}

export const OrderKanbanBoard: React.FC<OrderKanbanBoardProps> = ({ orders, onOpenOrder }) => {
  const grouped = COLUMNS.map((col) => ({
    ...col,
    orders: orders.filter((o) => col.statuses.includes(o.status)),
  }));

  if (orders.length === 0) {
    return (
      <div className="bg-white rounded-2xl md:rounded-3xl border border-slate-200/90 shadow-xs p-12 text-center space-y-3">
        <div className="w-14 h-14 bg-slate-100 text-slate-400 rounded-3xl flex items-center justify-center mx-auto">
          <Package className="w-7 h-7" />
        </div>
        <p className="text-slate-800 font-bold text-sm">Không có đơn hàng</p>
        <p className="text-slate-400 text-xs max-w-md mx-auto">
          Chưa có đơn hàng nào khớp với bộ lọc hiện tại.
        </p>
      </div>
    );
  }

  return (
    <div className="flex gap-3 overflow-x-auto pb-2 -mx-1 px-1">
      {grouped.map((col) => (
        <div
          key={col.key}
          className={`flex-shrink-0 w-[260px] bg-slate-50/70 rounded-2xl border border-slate-200/80 border-t-4 ${col.accent} flex flex-col`}
        >
          <div className="flex items-center justify-between px-3 py-2.5">
            <div className="flex items-center gap-1.5 min-w-0">
              <span className={`w-2 h-2 rounded-full ${col.dot}`} />
              <span className="text-xs font-extrabold text-slate-800 truncate">{col.label}</span>
            </div>
            <span className={`text-[11px] font-bold px-2 py-0.5 rounded-full tabular-nums ${col.soft}`}>
              {col.orders.length}
            </span>
          </div>

          <div className="flex-1 space-y-2 px-2 pb-2.5 overflow-y-auto max-h-[calc(100vh-260px)]">
            {col.orders.map((order) => (
              <button
                key={order.id}
                onClick={() => onOpenOrder(order)}
                className="w-full text-left bg-white rounded-xl border border-slate-200/90 shadow-2xs p-2.5 hover:border-blue-300 hover:shadow-sm transition-all cursor-pointer group"
              >
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono font-bold text-slate-900 text-[11px] truncate group-hover:text-blue-600">
                    {order.id}
                  </span>
                  <span className="text-[11px] font-extrabold text-rose-600 tabular-nums whitespace-nowrap">
                    {order.totalAmount.toLocaleString('vi-VN')}đ
                  </span>
                </div>
                <p className="mt-1 text-[11px] text-slate-600 font-semibold truncate">
                  {order.customer.name || 'Khách hàng'}
                </p>
                <p className="text-[10px] text-slate-400 truncate">
                  {order.items[0]?.title || '—'}
                  {order.items.length > 1 ? ` +${order.items.length - 1}` : ''}
                </p>
                <div className="mt-1.5 flex items-center justify-between">
                  <span className="text-[10px] text-slate-400">{order.createdAt}</span>
                  <span className="text-[10px] text-slate-400 tabular-nums">{order.items.length} SP</span>
                </div>
              </button>
            ))}

            {col.orders.length === 0 && (
              <div className="text-center text-[11px] text-slate-300 py-6">Không có đơn</div>
            )}
          </div>
        </div>
      ))}
    </div>
  );
};