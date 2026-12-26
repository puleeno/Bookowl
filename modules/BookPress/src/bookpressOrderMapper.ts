import { type ShopOrder, type ShopOrderStatus, type SnsChannel } from '../../Dashboard/src/types';
import { bpApiUrl } from './urls';

export interface ApiItem {
  id: string;
  name: string;
  price: number;
  quantity: number;
  image: string;
}

export interface ApiOrder {
  id: string;
  display_id?: string;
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

export function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

export function mapApiOrderToShopOrder(raw: ApiOrder): ShopOrder {
  const status = STATUS_MAP[raw.status] ?? 'processing';
  const source: SnsChannel = raw.source === 'facebook' ? 'facebook' : 'bookpress';

  // Đơn Nhanh.vn: người nhận là khách hàng, nguồn đơn là Nhanh.
  // Mặc định: khách hàng = khách hàng, người nhận mirrors.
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
      ? { name: raw.source_customer_name, phone: raw.source_customer_phone || '', address: '' }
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

/** Fetch orders for a BookPress site and map to ShopOrder[]. */
export async function fetchBookPressOrders(siteId: string): Promise<ShopOrder[]> {
  const all: any[] = [];
  let page = 1;
  const perPage = 200;
  while (true) {
    const res = await fetch(bpApiUrl(`/catalog/orders?page=${page}&per_page=${perPage}`), {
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
    const total = Number(data.total ?? 0);
    if (items.length < perPage || (total > 0 && all.length >= total)) break;
    page += 1;
    if (page > 50) break;
  }
  return all
    .filter((r) => !(r?.archived === true || r?.archived === 1 || r?.is_archived === true || r?.is_archived === 1))
    .map(mapApiOrderToShopOrder);
}