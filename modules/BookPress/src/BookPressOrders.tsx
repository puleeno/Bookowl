import React, { useEffect, useState } from 'react';
import { ShopOrdersPage } from '../../Dashboard/src/components/pages/ShopOrdersPage';
import { type ShopOrder, type ShopOrderStatus, type SnsChannel } from '../../Dashboard/src/types';
import { bpApiUrl } from './urls';

interface ApiItem {
  id: string;
  name: string;
  price: number;
  quantity: number;
  image: string;
}

interface ApiOrder {
  id: string;
  display_id: string;
  external_id: string;
  code: string;
  status: string;
  source: string;
  customer_name: string;
  customer_mobile: string;
  customer_email: string;
  customer_address: string;
  recipient_name: string;
  recipient_mobile: string;
  recipient_email: string;
  recipient_address: string;
  source_customer_name: string;
  source_customer_phone: string;
  shipping_code: string;
  shipping_carrier: string;
  payment_method: string;
  notes: string;
  total_amount: number;
  item_count: number;
  items: ApiItem[];
  created_at: number;
}

const STATUS_MAP: Record<string, ShopOrderStatus> = {
  '42': 'pending',
  '54': 'confirmed',
  '59': 'processing',
  '60': 'shipping',
  '63': 'delivered',
  '64': 'cancelled',
  '71': 'returned',
  '72': 'refunded',
};

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

function mapApiOrderToShopOrder(raw: ApiOrder): ShopOrder {
  const status = STATUS_MAP[raw.status] ?? 'processing';
  const source: SnsChannel = raw.source === 'facebook' ? 'facebook' : 'bookpress';

  // For Nhanh orders, recipient is the customer; source customer is Nhanh.
  // For default, customer is the customer and recipient mirrors it.
  const customerName = raw.recipient_name || raw.customer_name || 'Khách hàng';
  const customerPhone = raw.recipient_mobile || raw.customer_mobile || '';
  const customerAddress = raw.recipient_address || raw.customer_address || '';

  return {
    id: raw.display_id || raw.id,
    source,
    customer: {
      name: customerName,
      phone: customerPhone,
      address: customerAddress,
      avatar: '',
      email: raw.recipient_email || raw.customer_email || '',
    },
    sourceCustomer: raw.source_customer_name
      ? {
          name: raw.source_customer_name,
          phone: raw.source_customer_phone || '',
          address: '',
        }
      : undefined,
    recipient: {
      name: customerName,
      phone: customerPhone,
      address: customerAddress,
      avatar: '',
      email: raw.recipient_email || raw.customer_email || '',
    },
    items: (raw.items ?? []).map((item) => ({
      id: item.id,
      title: item.name,
      image: item.image || '',
      price: item.price,
      quantity: item.quantity,
    })),
    subtotal: raw.total_amount,
    shippingFee: 0,
    discount: 0,
    totalAmount: raw.total_amount,
    status,
    createdAt: raw.created_at ? new Date(raw.created_at * 1000).toLocaleDateString('vi-VN') : '',
    paymentMethod: raw.payment_method || '',
    isPaid: false,
    shippingCode: raw.shipping_code || undefined,
    shippingCarrier: raw.shipping_carrier || undefined,
    notes: raw.notes || '',
  };
}

export function BookPressOrders({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [orders, setOrders] = useState<ShopOrder[]>([]);
  const [createdOrder, setCreatedOrder] = useState<ShopOrder | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const pending = sessionStorage.getItem('bookpress_created_order');
    if (pending) {
      try {
        setCreatedOrder(JSON.parse(pending) as ShopOrder);
      } catch {
        // ignore malformed
      }
      sessionStorage.removeItem('bookpress_created_order');
    }
  }, []);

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
         const all: any[] = [];
         let page = 1;
         let total = 0;
         while (true) {
           const res = await fetch(bpApiUrl(`/catalog/orders?page=${page}&per_page=200`), {
             credentials: 'same-origin',
             headers: { Accept: 'application/json' },
           });
           const payload = await res.json().catch(() => null);
           if (!res.ok || payload?.success === false) {
             throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
           }
           const data = payload?.data ?? payload ?? {};
           const items = Array.isArray(data.items) ? data.items : [];
           all.push(...items);
           total = Number(data.total ?? all.length);
           if (items.length === 0 || all.length >= total || items.length < 200) break;
           page += 1;
         }
         const fetched = all.map(mapApiOrderToShopOrder);
         if (!cancelled) {
           setOrders(createdOrder ? [createdOrder, ...fetched] : fetched);
         }
      } catch (e: any) {
        if (!cancelled) {
          setError(e?.message ?? 'Không tải được đơn hàng.');
          setOrders(createdOrder ? [createdOrder] : []);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    }
    load();
    return () => { cancelled = true; };
  }, [siteId, createdOrder]);

  if (loading) {
    return <div style={{ padding: 24, color: '#64748b' }}>Đang tải đơn hàng…</div>;
  }

  if (error) {
    return <div style={{ padding: 24, color: '#dc2626' }}>{error}</div>;
  }

  return <ShopOrdersPage orders={orders} title="Đơn hàng" />;
}