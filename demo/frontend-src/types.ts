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
  holdUntil: string; // e.g. "12/08/2026 - 18:00"
  holdReason: 'ch_gom_n' | 'ch_lng' | 'hn_ng�y_ly' | 'ch_s�ch_mi_v' | 'kh�c';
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
  id: string; // e.g. "ORD-2026-SNS-108"
  source: 'messages' | 'bookhub' | 'bookpress' | 'facebook' | 'zalo' | 'tiktok' | 'instagram' | 'shopee' | 'web';
  sourceConversationId?: string; // Links back to the exact chat!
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
  draftedByBookHub?: boolean; // true if auto-drafted from messages/SNS
  holdData?: HoldOrderData;
  isMerged?: boolean;
  mergedFromOrderIds?: string[];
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
    id: string; // e.g. "#BH12345"
    bookTitle: string;
    bookImage: string;
    quantity: number;
    price: number;
    shippingFee: number;
    status: 'Ch x l�' | 'ang giao' | '� ho�n th�nh' | '� hy' | 'ang gi n';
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
  conditionTag: string; // e.g. "Nh mi", "Likenew 98%", "Su tm him"
  description: string;
  images: string[];
  currentPrice: number;
  startingPrice: number;
  minBidStep: number;
  activeBiddersCount: number;
  bidsCount: number;
  endTimeSeconds: number; // remaining seconds for timer
  endTimeFormatted: string; // e.g. "Kt th�c 21:00"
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
  unit?: string; // e.g. "", "/b"
  deliveryTime?: string;
  ctaText: string; // e.g. "t Ngay", "Mua Ngay", "Follow", "c Th"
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
  status: 'ang x l�' | 'ang giao h�ng' | '� giao h�ng';
  date: string;
  recipientName: string;
  phone: string;
  address: string;
  paymentMethod: 'COD' | 'MoMo' | 'VNPay' | 'Th ATM';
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
  condition: 'S�ch mi 100%' | '98% Likenew' | 'S�ch c su tm';
  sellerName: string;
  sellerAvatar: string;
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
}
