/**
 * Domain types for the Seller Center dashboard modules
 * (orders, chat, inventory, warehouse & API sync).
 *
 * Shapes are derived from the fixture data in `src/data/*` and the
 * components that consume them.
 */

// ============================================================================
// SHARED ENUMS
// ============================================================================

/** Kênh bán / nguồn đơn: sàn nội bộ, BookPress, SNS, web. */
export type SnsChannel =
  | 'bookhub'
  | 'bookpress'
  | 'facebook'
  | 'instagram'
  | 'tiktok'
  | 'zalo'
  | 'shopee'
  | 'web';

/** Trạng thái đơn hàng. */
export type ShopOrderStatus =
  | 'draft'
  | 'on_hold'
  | 'pending'
  | 'confirmed'
  | 'processing'
  | 'shipping'
  | 'delivered'
  | 'cancelled'
  | 'returned'
  | 'refunded';

/** Lý do giữ đơn. */
export type HoldOrderReason =
  | 'chờ_gom_đơn'
  | 'chờ_lương'
  | 'hẹn_ngày_lấy'
  | 'chờ_sách_mới_về'
  | 'khác';

// ============================================================================
// ORDERS (Quản Lý Đơn Hàng)
// ============================================================================

/** Một dòng sách trong đơn hàng. */
export interface ShopOrderBookItem {
  id: string;
  title: string;
  image: string;
  price: number;
  quantity: number;
}

/** Thông tin khách hàng của đơn hàng. */
export interface ShopOrderCustomer {
  name: string;
  avatar?: string;
  phone: string;
  address: string;
  socialHandle?: string;
}

/** Dữ liệu giữ đơn (tạm khóa tồn kho). */
export interface HoldOrderData {
  holdUntil: string;
  holdReason: HoldOrderReason;
  holdReasonText: string;
  holdNotes?: string;
  lockedStockCount?: number;
  daysRemaining?: number;
}

/** Đơn hàng ShopOwl (native + BookPress + SNS + web). */
export interface ShopOrder {
  id: string;
  source: SnsChannel;
  sourceConversationId?: string;
  sourceMessageSnippet?: string;
  customer: ShopOrderCustomer;
  /** Nguồn đơn hàng (ví dụ: Nhanh.vn) — khác với người nhận. */
  sourceCustomer?: ShopOrderCustomer;
  /** Người nhận thực tế (shippingAddress) — có thể khác khách hàng. */
  recipient?: ShopOrderCustomer;
  items: ShopOrderBookItem[];
  subtotal: number;
  shippingFee: number;
  discount: number;
  totalAmount: number;
  status: ShopOrderStatus;
  createdAt: string;
  confirmedAt?: string;
  paymentMethod: string;
  isPaid: boolean;
  shippingCode?: string;
  shippingCarrier?: string;
  notes: string;
  draftedByBookHub?: boolean;
  isMerged?: boolean;
  holdData?: HoldOrderData;
}

// ============================================================================
// CHAT (Hộp Thư Bán Hàng Đa Kênh)
// ============================================================================

/** Người nhắn tin (khách hàng) trong hội thoại. */
export interface ChatCustomer {
  id: string;
  name: string;
  avatar?: string;
  phone: string;
  email?: string;
  address: string;
  isOnline?: boolean;
  socialHandle?: string;
}

/** Đơn hàng tóm tắt gắn với hội thoại. */
export interface ChatOrderInfo {
  id: string;
  bookTitle: string;
  bookImage: string;
  quantity: number;
  price: number;
  shippingFee: number;
  status: string;
  date: string;
  paymentMethod: string;
  shippingCode?: string;
  holdUntil?: string;
}

/** Hành động đơn hàng được gắn kèm trong tin nhắn hệ thống. */
export type ChatOrderActionType = 'draft_created' | 'order_confirmed' | 'order_held';

export interface ChatMessage {
  id: string;
  sender: 'customer' | 'seller' | 'system';
  text: string;
  timestamp: string;
  isOrderCard?: boolean;
  linkedOrderId?: string;
  orderActionType?: ChatOrderActionType;
}

/** Hội thoại bán hàng trên một kênh SNS. */
export interface OrderChatConversation {
  id: string;
  channel: SnsChannel;
  channelBadge?: string;
  customer: ChatCustomer;
  order: ChatOrderInfo;
  unreadCount: number;
  lastMessage?: string;
  lastMessageTime?: string;
  tags?: string[];
  messages: ChatMessage[];
}

// ============================================================================
// INVENTORY (Kho Hàng & Sách)
// ============================================================================

/** Phân bổ tồn kho của một đầu sách theo từng kho. */
export interface WarehouseStockDistribution {
  warehouseId: string;
  warehouseName: string;
  inStock: number;
  allocatedStock: number;
  availableStock: number;
  shelfLocation?: string;
}

/** Đầu sách trong kho bán lẻ. */
export interface InventoryBookItem {
  id: string;
  sku: string;
  title: string;
  author: string;
  coverImage: string;
  price: number;
  costPrice: number;
  stock: number;
  location: string;
  tags: string[];
  publisher?: string;
  barcode?: string;
  isbn?: string;
  minStockAlert?: number;
  warehouseStock?: WarehouseStockDistribution[];
  lastSyncTime?: string;
  kiotvietId?: string;
  nhanhvnId?: string;
  sapoId?: string;
}

/** Một dòng sách trong phiếu nhập kho. */
export interface InboundReceiptItem {
  id: string;
  title: string;
  sku: string;
  barcode?: string;
  isbn?: string;
  author?: string;
  coverImage?: string;
  quantityExpected: number;
  quantityReceived: number;
  costPrice: number;
  retailPrice?: number;
  shelfLocation?: string;
  condition?: string;
}

/** Trạng thái phiếu nhập kho. */
export type InboundReceiptStatus = 'draft' | 'receiving' | 'completed';

/** Phiếu nhập kho (PNK). */
export interface InboundReceipt {
  id: string;
  receiptCode: string;
  supplierName: string;
  supplierContact?: string;
  dateCreated: string;
  dateReceived?: string;
  targetWarehouse: string;
  status: InboundReceiptStatus;
  subtotalCost: number;
  discountPercent?: number;
  discountAmount?: number;
  shippingCost?: number;
  totalCost: number;
  createdBy: string;
  notes?: string;
  items: InboundReceiptItem[];
}

/** Loại phát sinh tồn kho (thẻ kho). */
export type StockMovementType =
  | 'api_sync_in'
  | 'order_fulfilled'
  | 'inbound_receipt'
  | 'stock_adjustment';

/** Một dòng nhật ký tồn kho (thẻ kho). */
export interface StockMovementLog {
  id: string;
  timestamp: string;
  bookId: string;
  bookTitle: string;
  sku: string;
  type: StockMovementType;
  typeName: string;
  referenceCode: string;
  quantityChange: number;
  previousStock: number;
  newStock: number;
  actor: string;
  notes?: string;
}

// ============================================================================
// API SYNC (Đồng bộ ERP)
// ============================================================================

/** Nền tảng ERP/POS được tích hợp. */
export type SyncPlatform = 'kiotviet' | 'nhanhvn' | 'sapo';

/** Cấu hình kết nối API của một nền tảng. */
export interface ApiPlatformConfig {
  id: SyncPlatform;
  name: string;
  company: string;
  logoColor: string;
  status: string;
  lastSyncTime: string;
  clientId: string;
  clientSecret: string;
  apiEndpoint: string;
  branchName: string;
  autoSyncIntervalMinutes: number;
  syncInventory: boolean;
  syncPrice: boolean;
  syncOrders: boolean;
  linkedSkuCount: number;
  webhookUrl: string;
  pingLatencyMs: number;
}

/** Nhật ký đồng bộ API. */
export interface ApiSyncLog {
  id: string;
  timestamp: string;
  platform: SyncPlatform;
  platformName: string;
  action: string;
  status: string;
  itemsProcessed: number;
  itemsUpdated: number;
  details: string;
  payloadSnippet?: string;
}

/** Chênh lệch tồn kho giữa BookOwl và ERP. */
export interface SyncDiffItem {
  bookId: string;
  title: string;
  sku: string;
  localStock: number;
  remoteStock: number;
  difference: number;
  localPrice: number;
  remotePrice: number;
  status: 'synced' | 'different_stock';
}

// ============================================================================
// WAREHOUSE (Kho Hàng & Điều Chuyển)
// ============================================================================

/** Loại kho trong hệ thống. */
export type WarehouseType =
  | 'central'
  | 'retail_store'
  | 'satellite_branch'
  | 'vintage_rare'
  | 'consignment_fair';

/** Một kho hàng của hệ thống sách. */
export interface WarehouseLocation {
  id: string;
  code: string;
  name: string;
  type: WarehouseType;
  typeName: string;
  address: string;
  city: string;
  manager: string;
  phone: string;
  capacityMax: number;
  currentStock: number;
  priorityScore: number;
  allowDirectFulfillment: boolean;
  supportsExpress2H: boolean;
  notes: string;
}

/** Một dòng sách trong phiếu xuất kho. */
export interface OutboundDispatchItem {
  bookId: string;
  sku: string;
  title: string;
  coverImage?: string;
  shelfLocation: string;
  quantity: number;
  price: number;
}

/** Trạng thái phiếu xuất kho (PXK). */
export type OutboundDispatchStatus = 'packing' | 'dispatched';

/** Phiếu xuất kho (PXK). */
export interface OutboundDispatchSlip {
  id: string;
  slipCode: string;
  type: 'sales_order' | 'warehouse_transfer';
  typeName: string;
  warehouseId: string;
  warehouseName: string;
  targetDestination: string;
  linkedOrderId?: string;
  carrier?: string;
  shippingCode?: string;
  dateCreated: string;
  dateDispatched?: string;
  status: OutboundDispatchStatus;
  dispatcherName: string;
  notes?: string;
  items: OutboundDispatchItem[];
  totalQuantity: number;
  totalValue: number;
}

/** Một dòng sách trong phiếu điều chuyển kho. */
export interface WarehouseTransferItem {
  bookId: string;
  sku: string;
  title: string;
  quantity: number;
  sourceShelf: string;
  targetShelf: string;
}

/** Trạng thái phiếu điều chuyển kho (DCK). */
export type WarehouseTransferStatus = 'in_transit' | 'received';

/** Phiếu điều chuyển kho nội bộ (DCK). */
export interface WarehouseTransferSlip {
  id: string;
  transferCode: string;
  sourceWarehouseId: string;
  sourceWarehouseName: string;
  targetWarehouseId: string;
  targetWarehouseName: string;
  dateCreated: string;
  dateCompleted?: string;
  status: WarehouseTransferStatus;
  reason: string;
  reasonText: string;
  transporter: string;
  items: WarehouseTransferItem[];
  totalQuantity: number;
  notes?: string;
}