export interface User {
  id: string;
  name: string;
  role: string;
  roles?: string[];
  groups?: string[];
  avatar?: string;
  email?: string;
  permissions?: string[];
}

export interface MenuItem {
  id: string;
  label: string;
  url: string;
  icon?: string;
  priority: number;
  screenId?: string;
  children?: MenuItem[];
  items?: MenuItem[];
}

export interface MenuSection {
  id: string;
  title: string;
  priority: number;
  icon?: string;
  screenId?: string;
  items: MenuItem[];
}

export interface SubsystemNavItem {
  id: string;
  label: string;
  subLabel?: string;
  icon?: string;
  screenId?: string;
  priority?: number;
  url?: string;
  items?: SubsystemNavItem[];
}

export interface DashboardWidget {
  id: string;
  title: string;
  component: string;
  grid: 'half' | 'full';
  priority: number;
  visible: boolean;
  props: {
    content: string;
    column: number;
  };
}

export interface Screen {
  id: string;
  title: string;
  icon: string;
  position: number;
  component?: string | null;
  /** URL of the module screen bundle (from SpaController::dashboardScreens). */
  componentUrl?: string | null;
  source?: string;
  settings?: Record<string, unknown>;
  /** Required permission slug to view this screen (e.g. "orders:edit"). */
  permission?: string | null;
}

export interface Permission {
  slug: string;
  name: string;
  description?: string;
  resource?: string;
  module?: string;
}

export interface Role {
  slug: string;
  name: string;
  description?: string;
  module?: string;
  is_system?: boolean;
  permissions?: string[];
}

export interface UserGroup {
  slug: string;
  name: string;
  description?: string;
  module?: string;
  is_system?: boolean;
  roles?: string[];
}

export interface ModulePermission {
  module: string;
  label: string;
  resource: string;
  features: string[];
  roles: string[];
  groups: string[];
}

export interface ScreenOption {
  id: string;
  label: string;
  type: 'number' | 'checkbox' | 'select' | 'text';
  default: unknown;
  options?: { value: string; label: string }[];
}

export interface ScreenOptionsContext {
  screenId: string;
  title: string;
  options: ScreenOption[];
}

export interface AdminBarItem {
  id: string;
  label: string;
  icon: string;
  href?: string;
  type: 'link' | 'button' | 'notification';
  badge?: number | string;
}

export interface AdminBarContext {
  items: AdminBarItem[];
}

export interface InitialState {
  user: User;
  screens: Screen[];
  menuSections: MenuSection[];
  subsystems?: SubsystemNavItem[];
  widgets: DashboardWidget[];
  screenOptions: ScreenOptionsContext[];
  adminBar: AdminBarContext;
  permissions?: Permission[];
  roles?: Role[];
  userGroups?: UserGroup[];
  page: {
    path: string;
    title: string;
    screenId: string;
  };
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  error?: string;
}

declare global {
  interface Window {
    __INITIAL_DASHBOARD_STATE__?: InitialState;
  }
}

export {};

// ============================================================================
// FRONTEND TYPES MATCHING bookowl-nest/src/types.ts
// ============================================================================

export type TabType = 'home' | 'reviews' | 'store' | 'clubs' | 'auction' | 'messages' | 'profile';

export type SnsChannel = 'bookhub' | 'bookpress' | 'facebook' | 'instagram' | 'tiktok' | 'zalo' | 'shopee' | 'web';

export type ShopOrderStatus = 'draft' | 'pending' | 'confirmed' | 'shipping' | 'delivered' | 'cancelled' | 'on_hold';

export interface ShopOrderBookItem {
  id?: string;
  title: string;
  image: string;
  price: number;
  quantity: number;
}

export interface HoldOrderData {
  holdUntil: string;
  holdReason: 'chờ_gom_đơn' | 'chờ_lương' | 'hẹn_ngày_lấy' | 'chờ_sách_mới_về' | 'khác';
  holdReasonText?: string;
  holdNotes?: string;
  lockedStockCount?: number;
  daysRemaining?: number;
}

export interface DraftOrderData {
  orderId: string;
  items: ShopOrderBookItem[];
  subtotal: number;
  shippingFee: number;
  totalAmount: number;
  recipientName: string;
  recipientPhone: string;
  recipientAddress: string;
  status: 'draft' | 'confirmed';
  notes?: string;
  confirmedAt?: string;
}

export interface ShopOrder {
  id: string;
  source: 'messages' | 'bookhub' | 'bookpress' | 'facebook' | 'zalo' | 'tiktok' | 'instagram' | 'shopee' | 'web';
  sourceConversationId?: string;
  sourceMessageSnippet?: string;
  customer: {
    name: string;
    avatar?: string;
    phone: string;
    address: string;
    socialHandle?: string;
  };
  items: ShopOrderBookItem[];
  subtotal: number;
  shippingFee: number;
  discount?: number;
  totalAmount: number;
  status: ShopOrderStatus;
  createdAt: string;
  confirmedAt?: string;
  paymentMethod: string;
  isPaid?: boolean;
  notes?: string;
  shippingCode?: string;
  shippingCarrier?: string;
  draftedByBookHub?: boolean;
  holdData?: HoldOrderData;
  isMerged?: boolean;
  mergedFromOrderIds?: string[];
  fulfillmentWarehouseId?: string;
  fulfillmentWarehouseName?: string;
  outboundSlipCode?: string;
  fulfillmentStatus?: 'unassigned' | 'routed' | 'picking' | 'dispatched';
  routingRecommendation?: {
    recommendedWarehouseId: string;
    recommendedWarehouseName: string;
    matchReason: string;
    isInStockFull: boolean;
    missingItemsCount: number;
    savingsNote?: string;
  };
}

export interface ChatMessage {
  id: string;
  sender: 'customer' | 'seller' | 'system';
  text: string;
  timestamp: string;
  mediaUrl?: string;
  isOrderCard?: boolean;
  draftOrder?: DraftOrderData;
  linkedOrderId?: string;
  orderActionType?: 'draft_created' | 'order_confirmed' | 'order_shipping' | 'order_held' | 'order_merged';
}

export interface OrderChatConversation {
  id: string;
  channel?: SnsChannel;
  channelBadge?: string;
  linkedOrderId?: string;
  customer: {
    id: string;
    name: string;
    avatar: string;
    phone: string;
    email: string;
    address: string;
    isOnline?: boolean;
    socialHandle?: string;
  };
  order: {
    id: string;
    bookTitle: string;
    bookImage: string;
    quantity: number;
    price: number;
    shippingFee: number;
    status: 'Chờ xử lý' | 'Nháp' | 'Giữ đơn' | 'Đang giao' | 'Đã hoàn thành' | 'Đã hủy' | 'Đang giữ đơn';
    date: string;
    paymentMethod: string;
    shippingCode?: string;
    holdUntil?: string;
  };
  unreadCount: number;
  lastMessage: string;
  lastMessageTime: string;
  messages: ChatMessage[];
  tags?: string[];
}

export interface BidHistoryItem {
  id: string;
  bidderName: string;
  bidderAvatar: string;
  timeAgo: string;
  amount: number;
  isValid: boolean;
}

export interface AuctionComment {
  id: string;
  userName: string;
  userAvatar: string;
  text: string;
  timeAgo: string;
  likes: number;
  isLiked?: boolean;
}

export interface AuctionItem {
  id: string;
  title: string;
  author: string;
  publisher: string;
  isbn?: string;
  conditionTag: string;
  description: string;
  images: string[];
  currentPrice: number;
  startingPrice: number;
  minBidStep: number;
  activeBiddersCount: number;
  bidsCount: number;
  endTimeSeconds: number;
  endTimeFormatted: string;
  status: 'active' | 'upcoming' | 'ended';
  seller: {
    name: string;
    avatar: string;
    rating: number;
    location: string;
    phone?: string;
  };
  bidHistory: BidHistoryItem[];
  comments: AuctionComment[];
  category?: string;
  isLiked?: boolean;
}

export interface Author {
  name: string;
  avatar: string;
  verified?: boolean;
  badge?: string;
}

export interface BookInfo {
  id?: string;
  title: string;
  authorName: string;
  price: number;
  originalPrice?: number;
  unit?: string;
  deliveryTime?: string;
  ctaText: string;
  ctaStyle: 'pink' | 'blue' | 'coral' | 'outline';
  stockStatus?: string;
  rating?: number;
  pages?: number;
  category?: string;
  publisher?: string;
  description?: string;
}

export interface CommentItem {
  id: string;
  userName: string;
  userAvatar: string;
  text: string;
  timeAgo: string;
}

export interface Post {
  id: string;
  author: Author;
  timeAgo: string;
  content: string;
  imageUrl?: string;
  bookInfo?: BookInfo;
  actionType?: 'buy_direct' | 'buy_marketplace' | 'follow_club' | 'read_sample' | 'discussion';
  stats: {
    likes: number;
    commentsCount: number;
    shares: number;
    isSaved: boolean;
    isLiked: boolean;
  };
  comments?: CommentItem[];
  categoryTag?: string;
  isFollowingClub?: boolean;
  bookCard?: {
    title: string;
    author: string;
    image: string;
    price: number;
  };
}

export interface StoryCategory {
  id: string;
  title: string;
  imageUrl: string;
  isAddButton?: boolean;
  badge?: string;
  filterKey: string;
}

export interface OrderItem {
  id: string;
  bookTitle: string;
  bookImage: string;
  price: number;
  quantity: number;
  sellerName: string;
  status: 'Đang xử lý' | 'Đang giao hàng' | 'Đã giao hàng';
  date: string;
  recipientName: string;
  phone: string;
  address: string;
  paymentMethod: 'COD' | 'MoMo' | 'VNPay' | 'Thẻ ATM';
}

export interface AppNotification {
  id: string;
  title: string;
  message: string;
  timeAgo: string;
  read: boolean;
  avatar: string;
  type: 'order' | 'comment' | 'club' | 'promotion';
}

export interface BookDetail {
  id: string;
  title: string;
  author: string;
  coverImage: string;
  price: number;
  originalPrice?: number;
  rating: number;
  reviewCount: number;
  category: string;
  publisher: string;
  pages: number;
  description: string;
  sampleChapterText?: string;
  condition: 'Sách mới 100%' | '98% Likenew' | 'Sách cũ sưu tầm';
  sellerName: string;
  sellerAvatar: string;
  galleryImages?: string[];
  isbn?: string;
  dimensions?: string;
  weightGrams?: number;
  coverType?: string;
  publicationYear?: number;
  translator?: string;
  distributor?: string;
  stockCount?: number;
  soldCount?: number;
  keyTakeaways?: string[];
  tableOfContents?: string[];
}

export interface BulkWeightLotItem {
  id: string;
  lotCode: string;
  name: string;
  supplier: string;
  dateImported: string;
  grossWeightKg: number;
  tareWeightKg: number;
  netWeightKg: number;
  netWeightTons: number;
  estimatedBooksCount: number;
  avgBookWeightGrams: number;
  costPerTon: number;
  costPerKg: number;
  estimatedCostPerBook: number;
  totalLotCost: number;
  qualityGrade: 'A' | 'B' | 'C' | 'D';
  categoryFocus: string;
  palletZone: string;
  unpackStatus: 'pending' | 'unpacking' | 'completed';
  unpackedCount: number;
  truckPlate?: string;
  notes?: string;
}

export interface WarehouseStockDistribution {
  warehouseId: string;
  warehouseName: string;
  inStock: number;
  allocatedStock: number;
  availableStock: number;
  shelfLocation: string;
}

export interface WarehouseLocation {
  id: string;
  code: string;
  name: string;
  type: 'central' | 'retail_store' | 'satellite_branch' | 'vintage_rare' | 'consignment_fair';
  typeName: string;
  address: string;
  city: 'TP.HCM' | 'Hà Nội' | 'Đà Nẵng' | 'Khác';
  manager: string;
  phone: string;
  capacityMax: number;
  currentStock: number;
  priorityScore: number;
  allowDirectFulfillment: boolean;
  supportsExpress2H: boolean;
  notes?: string;
}

export interface OutboundDispatchSlipItem {
  bookId: string;
  sku: string;
  title: string;
  coverImage?: string;
  shelfLocation: string;
  quantity: number;
  price: number;
}

export interface OutboundDispatchSlip {
  id: string;
  slipCode: string;
  type: 'sales_order' | 'warehouse_transfer' | 'return_publisher' | 'liquidation_damage';
  typeName: string;
  warehouseId: string;
  warehouseName: string;
  targetDestination: string;
  linkedOrderId?: string;
  carrier?: string;
  shippingCode?: string;
  dateCreated: string;
  dateDispatched?: string;
  status: 'pending_picking' | 'packing' | 'dispatched' | 'cancelled';
  items: OutboundDispatchSlipItem[];
  totalQuantity: number;
  totalValue: number;
  dispatcherName: string;
  notes?: string;
}

export interface WarehouseTransferSlip {
  id: string;
  transferCode: string;
  sourceWarehouseId: string;
  sourceWarehouseName: string;
  targetWarehouseId: string;
  targetWarehouseName: string;
  dateCreated: string;
  dateCompleted?: string;
  status: 'draft' | 'in_transit' | 'received' | 'cancelled';
  reason: 'refill_retail_store' | 'rebalance_stock' | 'fair_exhibition' | 'customer_reserve';
  reasonText: string;
  items: {
    bookId: string;
    sku: string;
    title: string;
    quantity: number;
    sourceShelf: string;
    targetShelf: string;
  }[];
  totalQuantity: number;
  transporter: string;
  notes?: string;
}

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
  kiotvietId?: string;
  nhanhvnId?: string;
  sapoId?: string;
  lastSyncTime?: string;
  warehouseStock?: WarehouseStockDistribution[];
}

export interface InboundReceiptItem {
  id: string;
  bookId?: string;
  title: string;
  sku: string;
  barcode?: string;
  isbn?: string;
  author?: string;
  coverImage?: string;
  quantityExpected: number;
  quantityReceived: number;
  costPrice: number;
  retailPrice: number;
  shelfLocation: string;
  condition: string;
}

export interface InboundReceipt {
  id: string;
  receiptCode: string;
  supplierName: string;
  supplierContact?: string;
  dateCreated: string;
  dateReceived?: string;
  targetWarehouse: string;
  status: 'draft' | 'receiving' | 'completed' | 'cancelled';
  items: InboundReceiptItem[];
  subtotalCost: number;
  discountPercent?: number;
  discountAmount?: number;
  shippingCost?: number;
  totalCost: number;
  createdBy: string;
  notes?: string;
}

export interface StockMovementLog {
  id: string;
  timestamp: string;
  bookId: string;
  bookTitle: string;
  sku: string;
  type:
    | 'inbound_receipt'
    | 'order_fulfilled'
    | 'outbound_order'
    | 'warehouse_transfer'
    | 'api_sync_in'
    | 'api_sync_out'
    | 'stock_adjustment'
    | 'bulk_unpack';
  typeName: string;
  referenceCode: string;
  warehouseId?: string;
  warehouseName?: string;
  quantityChange: number;
  previousStock: number;
  newStock: number;
  actor: string;
  notes?: string;
}

export type SyncPlatform = 'kiotviet' | 'nhanhvn' | 'sapo' | 'shopee' | 'tiktok';

export interface ApiPlatformConfig {
  id: SyncPlatform;
  name: string;
  company: string;
  logoColor: string;
  status: 'connected' | 'disconnected' | 'syncing' | 'error';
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
  pingLatencyMs?: number;
}

export interface ApiSyncLog {
  id: string;
  timestamp: string;
  platform: SyncPlatform;
  platformName: string;
  action: 'sync_stock' | 'sync_catalog' | 'sync_order' | 'webhook_update';
  status: 'success' | 'warning' | 'error';
  itemsProcessed: number;
  itemsUpdated: number;
  details: string;
  payloadSnippet?: string;
}

export interface SyncDiffItem {
  bookId: string;
  title: string;
  sku: string;
  localStock: number;
  remoteStock: number;
  difference: number;
  localPrice: number;
  remotePrice: number;
  status: 'different_stock' | 'different_price' | 'new_remote_item' | 'synced';
}

export interface UserChatContact {
  id: string;
  name: string;
  avatar: string;
  isOnline: boolean;
  type: 'store' | 'friend' | 'club';
  badge?: string;
  verified?: boolean;
  lastMessage: string;
  lastMessageTime: string;
  unreadCount: number;
}

export interface UserChatMessage {
  id: string;
  sender: 'me' | 'other';
  text: string;
  timestamp: string;
  isLikeSticker?: boolean;
  attachedBook?: {
    id: string;
    title: string;
    author: string;
    coverImage: string;
    price: number;
  };
  reactions?: { [emoji: string]: number };
  myReaction?: string;
}
