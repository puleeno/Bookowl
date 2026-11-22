import React, { useEffect, useState } from 'react';
import { OrderKanbanBoard } from '../../Dashboard/src/components/pages/OrderKanbanBoard';
import { type ShopOrder } from '../../Dashboard/src/types';
import { fetchBookPressOrders, resolveSiteId } from './bookpressOrderMapper';

/**
 * BookPress site overview — Kanban trạng thái đơn hàng.
 * Mục "Tổng quan" đầu tiên trong menu "Bán hàng".
 */
export function BookPressOverview({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [orders, setOrders] = useState<ShopOrder[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    async function load() {
      if (!siteId) {
        setError('Không xác định được siteId.');
        setLoading(false);
        return;
      }
      setLoading(true);
      setError(null);
      try {
        const data = await fetchBookPressOrders(siteId);
        if (!cancelled) setOrders(data);
      } catch (e: any) {
        if (!cancelled) {
          setError(e?.message ?? 'Không tải được đơn hàng.');
          setOrders([]);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    }
    load();
    return () => { cancelled = true; };
  }, [siteId]);

  const openOrder = (order: ShopOrder) => {
    const base = window.location.pathname.split('/').slice(0, 4).join('/');
    window.history.pushState(null, '', `${base}/bookpress-order-detail?order=${encodeURIComponent(order.id)}`);
    window.dispatchEvent(new PopStateEvent('popstate'));
  };

  if (loading) {
    return <div style={{ padding: 24, color: '#64748b' }}>Đang tải đơn hàng…</div>;
  }

  if (error) {
    return <div style={{ padding: 24, color: '#dc2626' }}>{error}</div>;
  }

  return (
    <div className="p-4 md:p-6 space-y-3">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-lg font-extrabold text-slate-900">Tổng quan đơn hàng</h1>
          <p className="text-xs text-slate-500">Trạng thái đơn hàng theo từng cột — nhìn là nắm ngay tình hình.</p>
        </div>
        <span className="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold tabular-nums">
          {orders.length} đơn
        </span>
      </div>
      <OrderKanbanBoard orders={orders} onOpenOrder={openOrder} />
    </div>
  );
}