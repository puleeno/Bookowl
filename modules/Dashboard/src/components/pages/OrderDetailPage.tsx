import React from 'react';
import { ArrowLeft, CheckCircle2, Clock, Copy, Package, ShoppingBag, Sparkles, Truck, User, AlertCircle } from 'lucide-react';
import { type ShopOrder, type ShopOrderStatus, type SnsChannel } from '../../types';

interface OrderDetailPageProps {
  order: ShopOrder;
  onBack: () => void;
}

const STATUS_META: Record<ShopOrderStatus, { label: string; className: string; Icon: any }> = {
  draft: { label: 'Nháp', className: 'bg-amber-50 text-amber-800 border-amber-300', Icon: Sparkles },
  pending: { label: 'Chờ xử lý', className: 'bg-yellow-50 text-yellow-800 border-yellow-200', Icon: Clock },
  confirmed: { label: 'Đã chốt', className: 'bg-blue-50 text-blue-800 border-blue-200', Icon: CheckCircle2 },
  processing: { label: 'Đang xử lý', className: 'bg-blue-50 text-blue-800 border-blue-200', Icon: Clock },
  shipping: { label: 'Đang giao', className: 'bg-indigo-50 text-indigo-800 border-indigo-200', Icon: Truck },
  delivered: { label: 'Đã giao', className: 'bg-emerald-50 text-emerald-800 border-emerald-200', Icon: CheckCircle2 },
  cancelled: { label: 'Đã hủy', className: 'bg-rose-50 text-rose-800 border-rose-200', Icon: AlertCircle },
  returned: { label: 'Trả hàng', className: 'bg-rose-50 text-rose-800 border-rose-200', Icon: AlertCircle },
  refunded: { label: 'Hoàn tiền', className: 'bg-rose-50 text-rose-800 border-rose-200', Icon: AlertCircle },
  on_hold: { label: 'Giữ đơn', className: 'bg-purple-50 text-purple-900 border-purple-300', Icon: Package },
};

const CHANNEL_META: Record<SnsChannel, { name: string; className: string }> = {
  bookhub: { name: 'Sàn BookOwl', className: 'bg-blue-600 text-white' },
  bookpress: { name: 'BookPress Web', className: 'bg-emerald-600 text-white' },
  facebook: { name: 'Facebook', className: 'bg-blue-700 text-white' },
  instagram: { name: 'Instagram', className: 'bg-pink-600 text-white' },
  tiktok: { name: 'TikTok', className: 'bg-slate-900 text-white' },
  zalo: { name: 'Zalo', className: 'bg-sky-600 text-white' },
  shopee: { name: 'Shopee', className: 'bg-orange-600 text-white' },
  web: { name: 'Website', className: 'bg-emerald-600 text-white' },
};

export const OrderDetailPage: React.FC<OrderDetailPageProps> = ({ order, onBack }) => {
  const statusMeta = STATUS_META[order.status] ?? STATUS_META.processing;
  const channelMeta = CHANNEL_META[order.source] ?? CHANNEL_META.web;
  const StatusIcon = statusMeta.Icon;

  const copy = (text: string, label: string) => {
    navigator.clipboard?.writeText(text);
    // eslint-disable-next-line no-alert
    alert(`Đã sao chép ${label}: ${text}`);
  };

  return (
    <div className="p-4 md:p-6 max-w-3xl mx-auto space-y-4">
      <button
        onClick={onBack}
        className="inline-flex items-center gap-1.5 text-sm font-bold text-slate-600 hover:text-slate-900 cursor-pointer"
      >
        <ArrowLeft className="w-4 h-4" />
        Quay lại danh sách
      </button>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div className="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <div className="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center">
              <ShoppingBag className="w-4 h-4" />
            </div>
            <div>
              <h1 className="font-extrabold text-slate-900 text-base">
                Chi Tiết Đơn Hàng {order.id}
              </h1>
              <div className="flex items-center gap-2 mt-1">
                <span className={`text-[10px] font-bold px-2 py-0.5 rounded-md ${channelMeta.className}`}>
                  {channelMeta.name}
                </span>
                <span className={`text-[10px] font-bold px-2 py-0.5 rounded-md border flex items-center gap-1 ${statusMeta.className}`}>
                  <StatusIcon className="w-3 h-3" />
                  {statusMeta.label}
                </span>
              </div>
            </div>
          </div>
          <span className="text-[11px] text-slate-500">{order.createdAt}</span>
        </div>

        <div className="p-5 space-y-4 text-xs">
          {order.sourceCustomer && (
            <div className="p-4 rounded-2xl border border-slate-200 space-y-2">
              <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
                <ShoppingBag className="w-3.5 h-3.5 text-blue-600" />
                Khách Hàng (Nguồn Đơn)
              </h4>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-700">
                <p>
                  <span className="text-slate-400">Tên nguồn:</span>{' '}
                  <span className="font-bold text-slate-900">{order.sourceCustomer.name}</span>
                </p>
                {order.sourceCustomer.phone && (
                  <p className="flex items-center gap-1.5">
                    <span className="text-slate-400">SĐT:</span>{' '}
                    <span className="font-mono font-bold text-slate-900">{order.sourceCustomer.phone}</span>
                  </p>
                )}
              </div>
            </div>
          )}

          <div className="p-4 rounded-2xl border border-slate-200 space-y-2">
            <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
              <User className="w-3.5 h-3.5 text-blue-600" />
              {order.sourceCustomer ? 'Thông Tin Người Nhận' : 'Thông Tin Khách Hàng'}
            </h4>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-700">
              <p>
                <span className="text-slate-400">Họ và tên:</span>{' '}
                <span className="font-bold text-slate-900">{order.customer.name}</span>
              </p>
              <p className="flex items-center gap-1.5">
                <span className="text-slate-400">SĐT:</span>{' '}
                <span className="font-mono font-bold text-slate-900">{order.customer.phone}</span>
                {order.customer.phone && (
                  <button onClick={() => copy(order.customer.phone, 'Số điện thoại')} className="text-blue-600 hover:text-blue-800 p-0.5">
                    <Copy className="w-3 h-3" />
                  </button>
                )}
              </p>
              <p className="sm:col-span-2">
                <span className="text-slate-400">Địa chỉ giao hàng:</span>{' '}
                <span className="font-medium text-slate-900">{order.customer.address || '—'}</span>
              </p>
              {order.customer.socialHandle && (
                <p className="sm:col-span-2">
                  <span className="text-slate-400">Tài khoản mạng xã hội:</span>{' '}
                  <span className="font-mono text-blue-600 font-semibold">{order.customer.socialHandle}</span>
                </p>
              )}
            </div>
          </div>

          <div className="p-4 rounded-2xl border border-slate-200 space-y-3">
            <h4 className="font-bold text-slate-800 uppercase text-[11px] tracking-wider flex items-center gap-1.5">
              <Package className="w-3.5 h-3.5 text-blue-600" />
              Danh Sách Sách Trong Đơn
            </h4>
            <div className="space-y-2">
              {order.items.map((item, idx) => (
                <div key={idx} className="flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100">
                  <div className="flex items-center gap-3 min-w-0">
                    <img
                      src={item.image || 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200'}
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

            <div className="pt-2 border-t border-slate-100 space-y-1.5 text-xs text-slate-600">
              <div className="flex justify-between">
                <span>Tạm tính tiền sách:</span>
                <span className="tabular-nums font-semibold">{order.subtotal.toLocaleString('vi-VN')}đ</span>
              </div>
              <div className="flex justify-between">
                <span>Phí vận chuyển:</span>
                <span className="tabular-nums font-semibold">
                  {order.shippingFee === 0 ? 'Miễn phí (Freeship)' : `${order.shippingFee.toLocaleString('vi-VN')}đ`}
                </span>
              </div>
              {order.discount ? (
                <div className="flex justify-between text-rose-600">
                  <span>Giảm giá / Voucher:</span>
                  <span className="tabular-nums font-semibold">-{order.discount.toLocaleString('vi-VN')}đ</span>
                </div>
              ) : null}
              <div className="flex justify-between pt-1 border-t border-slate-200 text-sm font-black text-slate-900">
                <span>Tổng tiền thanh toán:</span>
                <span className="text-rose-600 tabular-nums">{order.totalAmount.toLocaleString('vi-VN')}đ</span>
              </div>
            </div>
          </div>

          {order.notes && (
            <div className="p-3 rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900">
              <p className="font-bold text-[11px] uppercase tracking-wider flex items-center gap-1 text-amber-800">
                <Sparkles className="w-3.5 h-3.5 text-amber-600" />
                Ghi Chú Đơn Hàng
              </p>
              <p className="mt-1 text-xs">{order.notes}</p>
            </div>
          )}

          {order.paymentMethod && (
            <div className="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-slate-700">
              <span className="text-slate-400">Phương thức thanh toán:</span>{' '}
              <span className="font-semibold">{order.paymentMethod}</span>
            </div>
          )}

          {order.shippingCode && (
            <div className="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-slate-700">
              <span className="text-slate-400">Mã vận đơn:</span>{' '}
              <span className="font-mono font-semibold">{order.shippingCode}</span>
              {order.shippingCarrier && <span className="text-slate-500"> · {order.shippingCarrier}</span>}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};