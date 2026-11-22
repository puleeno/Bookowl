import React from 'react';
import { INITIAL_SHOP_ORDERS } from '../../data/ordersData';
import { OrderDetailPage } from './OrderDetailPage';

export const OrderDetailScreen: React.FC = () => {
  const params = new URLSearchParams(window.location.search);
  const orderId = params.get('order') ?? '';
  const order = INITIAL_SHOP_ORDERS.find((o) => o.id === orderId);

  const goBack = () => {
    const base = window.location.pathname.startsWith('/bookpress/')
      ? window.location.pathname.split('/').slice(0, 4).join('/')
      : '/dashboard';
    window.history.pushState(null, '', `${base}/orders`);
    window.dispatchEvent(new PopStateEvent('popstate'));
  };

  if (!order) {
    return (
      <div className="p-6 text-center text-slate-500">
        Không tìm thấy đơn hàng <strong>{orderId}</strong>.
        <button onClick={goBack} className="block mx-auto mt-4 text-blue-600 font-bold cursor-pointer">
          ← Quay lại danh sách
        </button>
      </div>
    );
  }

  return <OrderDetailPage order={order} onBack={goBack} />;
};