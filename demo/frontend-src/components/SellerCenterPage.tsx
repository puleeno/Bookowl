import React, { useState, useMemo } from 'react';
import {
  ArrowLeft,
  LayoutDashboard,
  UploadCloud,
  Boxes,
  Gift,
  Calendar,
  BarChart2,
  Barcode,
  QrCode,
  FileSpreadsheet,
  FileText,
  Database,
  ShoppingBag,
  Camera,
  Image as ImageIcon,
  Plus,
  Check,
  Store,
  TrendingUp,
  Package,
  DollarSign,
  Search,
  Trash2,
  Edit,
  Sparkles,
  Zap,
  CheckCircle2,
  Tag,
  ChevronDown,
  Printer,
  Copy,
  RefreshCw,
  AlertTriangle,
  MapPin,
  ChevronLeft,
  ChevronRight,
  Filter,
  MessageSquare,
  Globe,
  ExternalLink,
  ShieldCheck,
  User,
  Share2,
  ArrowUpRight,
  Clock,
  Award,
  X,
  MessageCircle,
  Scale,
} from 'lucide-react';
import {
  BookDetail,
  BookInfo,
  AuctionItem,
  OrderChatConversation,
  BulkWeightLotItem,
  InventoryBookItem,
  ShopOrder,
} from '../types';
import { ChatOrderCenter } from './ChatOrderCenter';
import { BulkInventoryManager } from './BulkInventoryManager';
import { ShopOrdersManager } from './ShopOrdersManager';
import { INITIAL_SHOP_ORDERS } from '../data/ordersData';

interface SellerCenterPageProps {
  onBackToBookHub: () => void;
  onAddBook: (newBook: BookDetail) => void;
  onAddAuction?: (newAuction: AuctionItem) => void;
  onOpenBookPressSubsite?: () => void;
  existingBooksCount?: number;
  books?: BookDetail[];
  chatConversations: OrderChatConversation[];
  onUpdateConversation: (updated: OrderChatConversation) => void;
}

const INITIAL_INVENTORY_ITEMS: InventoryBookItem[] = [
  {
    id: 'inv-1',
    sku: 'DNT001',
    title: 'c Nh�n T�m',
    author: 'Dale Carnegie',
    coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
    price: 89000,
    costPrice: 65000,
    stock: 15,
    location: 'K A3 - L� 1',
    tags: ['K nng sng', 'Best seller'],
    publisher: 'NXB Tng Hp',
  },
  {
    id: 'inv-2',
    sku: 'NGK002',
    title: 'Nh� Gi Kim',
    author: 'Paulo Coelho',
    coverImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
    price: 78000,
    costPrice: 55000,
    stock: 28,
    location: 'K B2 - L� 3',
    tags: ['Vn hc', 'B�n chy'],
    publisher: 'NXB Nh� Nam',
  },
  {
    id: 'inv-3',
    sku: 'CCN003',
    title: 'C�y Cam Ngt Ca T�i',
    author: 'Jos� Mauro de Vasconcelos',
    coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
    price: 108000,
    costPrice: 82000,
    stock: 5,
    location: 'K C1 - L� 2',
    tags: ['Vn hc', 'Thiu nhi'],
    publisher: 'NXB Hi Nh� Vn',
  },
  {
    id: 'inv-4',
    sku: 'TDN004',
    title: 'T Duy Nhanh V� Chm',
    author: 'Daniel Kahneman',
    coverImage: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400',
    price: 180000,
    costPrice: 140000,
    stock: 42,
    location: 'K A1 - L� 4',
    tags: ['Kinh t', 'T�m l�'],
    publisher: 'NXB Th Gii',
  },
  {
    id: 'inv-5',
    sku: 'DML005',
    title: 'D M�n Phi�u Lu K� (n Bn Su Tm)',
    author: 'T� Ho�i',
    coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
    price: 120000,
    costPrice: 90000,
    stock: 12,
    location: 'K D3 - L� 1',
    tags: ['Thiu nhi', 'Kinh in'],
    publisher: 'NXB Kim ng',
  },
];

const SAMPLE_COVERS = [
  {
    title: 'D M�n Phi�u Lu K� (n Bn c Bit)',
    author: 'T� Ho�i',
    publisher: 'NXB Kim ng',
    year: '2024',
    category: 'Thiu nhi',
    price: 120000,
    originalPrice: 150000,
    image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
  },
  {
    title: 'C�y Cam Ngt Ca T�i',
    author: 'Jos� Mauro de Vasconcelos',
    publisher: 'NXB Hi Nh� Vn',
    year: '2023',
    category: 'Vn hc',
    price: 88000,
    originalPrice: 108000,
    image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
  },
  {
    title: 'Nh� Gi Kim (B�a Cng Su Tm)',
    author: 'Paulo Coelho',
    publisher: 'NXB Nh� Nam',
    year: '2022',
    category: 'Self-help',
    price: 135000,
    originalPrice: 160000,
    image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
  },
  {
    title: 'T Duy Nhanh V� Chm',
    author: 'Daniel Kahneman',
    publisher: 'NXB Kinh T',
    year: '2023',
    category: 'Kinh t',
    price: 180000,
    originalPrice: 220000,
    image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400',
  },
];

export const SellerCenterPage: React.FC<SellerCenterPageProps> = ({
  onBackToBookHub,
  onAddBook,
  onAddAuction,
  onOpenBookPressSubsite,
  existingBooksCount = 12,
  books = [],
  chatConversations,
  onUpdateConversation,
}) => {
  // Navigation Tabs in Seller Center Subsite
  const [activeTab, setActiveTab] = useState<
    'overview' | 'orders' | 'inventory' | 'bulk_inventory' | 'add_book' | 'messages' | 'bookpress' | 'promotions' | 'events' | 'stats'
  >('overview');

  // Shop Orders State (Unified across SNS & Messages)
  const [orders, setOrders] = useState<ShopOrder[]>(INITIAL_SHOP_ORDERS);
  const [selectedChatIdForFocus, setSelectedChatIdForFocus] = useState<string | undefined>(undefined);

  const handleUpdateOrder = (updatedOrder: ShopOrder) => {
    setOrders((prev) => prev.map((o) => (o.id === updatedOrder.id ? updatedOrder : o)));
  };

  const handleAddOrder = (newOrder: ShopOrder) => {
    setOrders((prev) => [newOrder, ...prev]);
  };

  const handleConfirmDraftOrder = (order: ShopOrder) => {
    const shippingCode = order.shippingCode || `SHIP-${Math.floor(100000 + Math.random() * 900000)}`;
    const updatedOrder: ShopOrder = {
      ...order,
      status: 'confirmed',
      confirmedAt: 'Va xong',
      shippingCode,
      shippingCarrier: order.shippingCarrier || 'Giao H�ng Nhanh (GHN)',
    };
    setOrders((prev) => prev.map((o) => (o.id === order.id ? updatedOrder : o)));

    // Two-way synchronization with chat conversation!
    if (order.sourceConversationId) {
      const targetChat = chatConversations.find((c) => c.id === order.sourceConversationId);
      if (targetChat) {
        const confirmMsg = {
          id: `msg-confirm-${Date.now()}`,
          sender: 'seller' as const,
          text: ` � CHT N: n h�ng ${order.id} � c ch shop x�c nhn th�nh c�ng!\n M� vn n: #${shippingCode} (n v: GHN / Viettel Post)\n Trng th�i: ang chun b b�n giao cho bu t�\n n h�ng v� cuc tr� chuyn n�y � c li�n kt hai chiu  theo d�i.`,
          timestamp: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
          isOrderCard: true,
          linkedOrderId: order.id,
          orderActionType: 'order_confirmed' as const,
        };
        const updatedChat = {
          ...targetChat,
          order: {
            ...targetChat.order,
            status: 'ang giao' as const,
            shippingCode,
          },
          messages: [...targetChat.messages, confirmMsg],
        };
        onUpdateConversation(updatedChat);
      }
    }
    showToast(`� x�c nhn cht n ${order.id}! � ng b li�n kt vi tin nhn.`);
  };

  const handleNavigateToChat = (conversationId: string) => {
    setSelectedChatIdForFocus(conversationId);
    setActiveTab('messages');
  };

  const handleNavigateToOrders = (_orderId?: string) => {
    setActiveTab('orders');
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
              holdReason: 'ch_gom_n',
              holdReasonText: reason,
              holdNotes: `Gi n qua tin nhn trong ${days} ng�y. L� do: ${reason}`,
              lockedStockCount: o.items.reduce((s, it) => s + it.quantity, 0),
              daysRemaining: days,
            },
          };
        }
        return o;
      })
    );
    showToast(`� cp nht trng th�i gi n ${orderId} (${days} ng�y) v�o Qun L� n!`);
  };

  // Sub-tabs inside inventory: 'retail' (Kho B�n L) | 'bulk_tons' (Kho Nhp Theo Tn)
  const [inventorySubTab, setInventorySubTab] = useState<'retail' | 'bulk_tons'>('retail');

  // BookPress Custom Domain settings
  const [customDomainInput, setCustomDomainInput] = useState('phuongnambooks.vn');
  const [subdomainSlug, setSubdomainSlug] = useState('phuongnam-books');
  const [isDnsVerified, setIsDnsVerified] = useState(true);
  const [subsiteSlogan, setSubsiteSlogan] = useState('Ni hi t tri thc & gieo mm am m� c s�ch');

  // Shop Owner Profile Modal
  const [showShopProfileModal, setShowShopProfileModal] = useState(false);
  const [copiedLink, setCopiedLink] = useState<'profile' | 'bookpress' | null>(null);

  // Local inventory list
  const [inventoryList, setInventoryList] = useState<InventoryBookItem[]>(() => {
    const extraFromProps = books.map((b, idx) => ({
      id: b.id || `prop-${idx}`,
      sku: `BH-${100 + idx}`,
      title: b.title,
      author: b.author,
      coverImage: b.coverImage,
      price: b.price,
      costPrice: Math.round(b.price * 0.7),
      stock: 20,
      location: `K A${(idx % 4) + 1} - L� ${(idx % 3) + 1}`,
      tags: [b.category || 'Mi ng', 'Ni bt'],
      publisher: b.publisher,
    }));
    return [...INITIAL_INVENTORY_ITEMS, ...extraFromProps];
  });

  // Inventory Table Filters & Selection
  const [searchQuery, setSearchQuery] = useState('');
  const [topHeaderSearch, setTopHeaderSearch] = useState('');
  const [selectedItemIds, setSelectedItemIds] = useState<string[]>([]);
  const [statusFilter, setStatusFilter] = useState('all');
  const [categoryFilter, setCategoryFilter] = useState('all');
  const [syncDropdownOpen, setSyncDropdownOpen] = useState(false);

  // Pagination
  const [currentPage, setCurrentPage] = useState(1);
  const itemsPerPage = 8;

  // Form State for "ng S�ch Mi"
  const [title, setTitle] = useState('');
  const [author, setAuthor] = useState('');
  const [publisher, setPublisher] = useState('NXB Kim ng');
  const [publishYear, setPublishYear] = useState('2024');
  const [selectedCategories, setSelectedCategories] = useState<string[]>(['Vn hc']);
  const [condition, setCondition] = useState<string>('S�ch mi 100%');
  const [conditionDetail, setConditionDetail] = useState('');

  // Images
  const [uploadedImages, setUploadedImages] = useState<string[]>([
    'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=500',
  ]);

  // Pricing & Stock
  const [originalPrice, setOriginalPrice] = useState<number | ''>(150000);
  const [salePrice, setSalePrice] = useState<number | ''>(120000);
  const [stockQuantity, setStockQuantity] = useState<number | ''>(10);
  const [location, setLocation] = useState('Tng 1, K A3');

  // Also create Auction
  const [alsoAuction, setAlsoAuction] = useState(false);
  const [startingPrice, setStartingPrice] = useState<number | ''>(50000);
  const [minBidStep, setMinBidStep] = useState<number | ''>(10000);

  // Category Options
  const [categoriesList, setCategoriesList] = useState<string[]>([
    'Vn hc',
    'Kinh t',
    'Self-help',
    'Thiu nhi',
    'T�m l�',
    'Lch s',
  ]);
  const [newCatInput, setNewCatInput] = useState('');
  const [showAddCatInput, setShowAddCatInput] = useState(false);

  // Feedback Toast
  const [toastMsg, setToastMsg] = useState<string | null>(null);

  const showToast = (msg: string) => {
    setToastMsg(msg);
    setTimeout(() => setToastMsg(null), 3000);
  };

  // Handler for unpacking bulk ton lot into retail inventory
  const handleUnpackBooksToRetail = (lot: BulkWeightLotItem, countToUnpack: number) => {
    const newItems: InventoryBookItem[] = [
      {
        id: `unpacked-${Date.now()}-1`,
        sku: `LOT-${lot.lotCode.replace('LOT-', '')}-B1`,
        title: `[T�ch L� ${lot.lotCode}] Tuyn Tp S�ch ${lot.categoryFocus}`,
        author: lot.supplier,
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
        price: Math.max(39000, lot.estimatedCostPerBook * 4),
        costPrice: lot.estimatedCostPerBook,
        stock: Math.round(countToUnpack * 0.6),
        location: lot.palletZone,
        tags: [lot.categoryFocus, `L� ${lot.qualityGrade}`, 'Mi T�ch Kin'],
        publisher: lot.supplier,
      },
      {
        id: `unpacked-${Date.now()}-2`,
        sku: `LOT-${lot.lotCode.replace('LOT-', '')}-B2`,
        title: `[T�ch L� ${lot.lotCode}] S�ch X B�n L Hng ${lot.qualityGrade}`,
        author: 'Nhiu T�c Gi',
        coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
        price: Math.max(29000, lot.estimatedCostPerBook * 3),
        costPrice: lot.estimatedCostPerBook,
        stock: Math.round(countToUnpack * 0.4),
        location: `${lot.palletZone} - K X`,
        tags: ['X Kho', `Hng ${lot.qualityGrade}`, 'ng Gi�'],
        publisher: lot.supplier,
      },
    ];

    setInventoryList((prev) => [...newItems, ...prev]);
    showToast(`� t ng to m� SKU v� chuyn ${countToUnpack} cun s�ch v�o kho b�n l!`);
  };

  const copyToClipboard = (text: string, type: 'profile' | 'bookpress') => {
    navigator.clipboard.writeText(text);
    setCopiedLink(type);
    showToast(`� sao ch�p li�n kt ${type === 'profile' ? 'Profile Ca H�ng' : 'BookPress'}!`);
    setTimeout(() => setCopiedLink(null), 2500);
  };

  const toggleCategory = (cat: string) => {
    if (selectedCategories.includes(cat)) {
      if (selectedCategories.length > 1) {
        setSelectedCategories(selectedCategories.filter((c) => c !== cat));
      }
    } else {
      setSelectedCategories([...selectedCategories, cat]);
    }
  };

  const handleAddNewCategory = () => {
    if (newCatInput.trim() && !categoriesList.includes(newCatInput.trim())) {
      const added = newCatInput.trim();
      setCategoriesList([...categoriesList, added]);
      setSelectedCategories([...selectedCategories, added]);
      setNewCatInput('');
      setShowAddCatInput(false);
    }
  };

  // Preset Auto Fill simulation
  const handleQuickImport = (type: string) => {
    const randomSample = SAMPLE_COVERS[Math.floor(Math.random() * SAMPLE_COVERS.length)];
    setTitle(randomSample.title);
    setAuthor(randomSample.author);
    setPublisher(randomSample.publisher);
    setPublishYear(randomSample.year);
    setSelectedCategories([randomSample.category]);
    setSalePrice(randomSample.price);
    setOriginalPrice(randomSample.originalPrice);
    setUploadedImages([randomSample.image]);
    setConditionDetail(`Ngun ${type}: � nhp t ng th�ng tin s�ch chun, tem b�a nguy�n vn.`);
    showToast(`� t ng nhp th�ng tin t ngun [${type}]!`);
  };

  // Submit Handler for Add Book
  const handleSubmitBook = (e: React.FormEvent) => {
    e.preventDefault();
    if (!title.trim() || !author.trim() || !salePrice) {
      showToast('Vui l�ng nhp y  T�n s�ch, T�c gi v� Gi� b�n!');
      return;
    }

    const newBookItem: BookDetail = {
      id: 'bk-' + Date.now(),
      title: title.trim(),
      author: author.trim(),
      coverImage:
        uploadedImages[0] ||
        'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
      price: Number(salePrice),
      originalPrice: originalPrice ? Number(originalPrice) : undefined,
      rating: 5.0,
      reviewCount: 1,
      category: selectedCategories.join(', '),
      publisher: publisher,
      pages: 280,
      description: conditionDetail || `S�ch mi ng t Nh� S�ch Phng Nam. V tr� kho: ${location}.`,
      condition: condition as any,
      sellerName: 'Nh� S�ch Phng Nam',
      sellerAvatar:
        'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100',
    };

    onAddBook(newBookItem);

    const newInvItem: InventoryBookItem = {
      id: newBookItem.id,
      sku: 'SKU-' + Math.floor(1000 + Math.random() * 9000),
      title: newBookItem.title,
      author: newBookItem.author,
      coverImage: newBookItem.coverImage,
      price: newBookItem.price,
      costPrice: Math.round(newBookItem.price * 0.7),
      stock: Number(stockQuantity) || 10,
      location: location || 'K A3 - L� 1',
      tags: selectedCategories,
      publisher: publisher,
    };
    setInventoryList((prev) => [newInvItem, ...prev]);

    if (alsoAuction && onAddAuction) {
      const newAuctionItem: AuctionItem = {
        id: 'auc-' + Date.now(),
        title: title.trim(),
        author: author.trim(),
        publisher: publisher,
        conditionTag: condition,
        description: conditionDetail || 'Phi�n u gi� do Nh� S�ch Phng Nam t chc.',
        images: uploadedImages,
        currentPrice: Number(startingPrice) || 50000,
        startingPrice: Number(startingPrice) || 50000,
        minBidStep: Number(minBidStep) || 10000,
        activeBiddersCount: 1,
        bidsCount: 0,
        endTimeSeconds: 86400,
        endTimeFormatted: 'C�n 24 gi',
        status: 'active',
        seller: {
          name: 'Nh� S�ch Phng Nam',
          avatar:
            'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100',
          rating: 4.95,
          location: 'TP. H Ch� Minh',
        },
        bidHistory: [],
        comments: [],
        category: selectedCategories[0],
      };
      onAddAuction(newAuctionItem);
    }

    showToast('� ng s�ch b�n th�nh c�ng l�n BookOwl!');
    setTimeout(() => {
      setActiveTab('inventory');
    }, 600);
  };

  // Filter inventory
  const filteredInventory = useMemo(() => {
    let list = [...inventoryList];
    const q = (searchQuery || topHeaderSearch).toLowerCase().trim();
    if (q) {
      list = list.filter(
        (item) =>
          item.title.toLowerCase().includes(q) ||
          item.author.toLowerCase().includes(q) ||
          item.sku.toLowerCase().includes(q) ||
          item.tags.some((t) => t.toLowerCase().includes(q))
      );
    }
    if (statusFilter === 'low_stock') {
      list = list.filter((item) => item.stock <= 15);
    } else if (statusFilter === 'in_stock') {
      list = list.filter((item) => item.stock > 15);
    }
    if (categoryFilter !== 'all') {
      list = list.filter((item) => item.tags.includes(categoryFilter));
    }
    return list;
  }, [inventoryList, searchQuery, topHeaderSearch, statusFilter, categoryFilter]);

  const allSelected =
    filteredInventory.length > 0 &&
    filteredInventory.every((item) => selectedItemIds.includes(item.id));

  const toggleSelectAll = () => {
    if (allSelected) {
      setSelectedItemIds([]);
    } else {
      setSelectedItemIds(filteredInventory.map((item) => item.id));
    }
  };

  const toggleSelectItem = (id: string) => {
    if (selectedItemIds.includes(id)) {
      setSelectedItemIds(selectedItemIds.filter((i) => i !== id));
    } else {
      setSelectedItemIds([...selectedItemIds, id]);
    }
  };

  const handleDeleteItem = (id: string, titleStr: string) => {
    setInventoryList((prev) => prev.filter((item) => item.id !== id));
    setSelectedItemIds((prev) => prev.filter((i) => i !== id));
    showToast(`� xo� s�ch "${titleStr}" khi kho!`);
  };

  const handleDuplicateItem = (item: InventoryBookItem) => {
    const newItem: InventoryBookItem = {
      ...item,
      id: 'inv-' + Date.now(),
      sku: item.sku + '-COPY',
      title: item.title + ' (Bn sao)',
    };
    setInventoryList((prev) => [newItem, ...prev]);
    showToast(`� nh�n bn "${item.title}"!`);
  };

  const paginatedInventory = useMemo(() => {
    const start = (currentPage - 1) * itemsPerPage;
    return filteredInventory.slice(start, start + itemsPerPage);
  }, [filteredInventory, currentPage]);

  const totalPages = Math.ceil(filteredInventory.length / itemsPerPage) || 1;
  const unreadMessagesCount = chatConversations.reduce((acc, c) => acc + c.unreadCount, 0);

  return (
    <div className="min-h-screen bg-slate-100 flex flex-col font-sans transition-colors animate-in fade-in duration-200 overflow-x-hidden">
      {/* Toast Alert */}
      {toastMsg && (
        <div className="fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 animate-in slide-in-from-top-2">
          <CheckCircle2 className="w-4 h-4 text-emerald-400" />
          <span>{toastMsg}</span>
        </div>
      )}

      {/* TOP HEADER OF SELLER CENTER SUBSITE */}
      <header className="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200 px-3 sm:px-4 py-2 sm:py-2.5 flex items-center justify-between shadow-xs gap-2 sm:gap-3 overflow-hidden">
        {/* Left: Back to BookOwl button & Logo */}
        <div className="flex items-center space-x-2 sm:space-x-3 flex-shrink-0">
          <button
            onClick={onBackToBookHub}
            className="flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer shadow-2xs group"
            title="Quay v trang ch�nh BookOwl"
            id="btn-back-to-bookowl"
          >
            <ArrowLeft className="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" />
            <span className="hidden sm:inline">V BookOwl</span>
          </button>

          <div className="h-5 w-px bg-slate-200 hidden sm:block" />

          {/* Logo & Subsite Title */}
          <div className="flex items-center space-x-2">
            <div className="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-black text-sm shadow-xs flex-shrink-0">
              O
            </div>
            <div>
              <div className="flex items-center gap-1.5">
                <span className="text-sm sm:text-base font-bold text-slate-900 tracking-tight leading-none">
                  BookOwl
                </span>
                <span className="bg-blue-50 text-blue-700 text-[10px] font-extrabold px-1.5 py-0.5 rounded-full border border-blue-200/60 whitespace-nowrap">
                  Seller Center<span className="hidden sm:inline"> Sub-site</span>
                </span>
              </div>
              <p className="text-[10px] text-slate-500 font-medium tracking-wide uppercase mt-0.5 hidden lg:block">
                Cng Qun L� B�n H�ng & Kho S�ch Tp Trung
              </p>
            </div>
          </div>
        </div>

        {/* Center: Search in Seller Center */}
        <div className="flex-1 max-w-md mx-2 hidden md:block">
          <div className="relative">
            <Search className="w-4 h-4 absolute left-3 top-2.5 text-slate-400" />
            <input
              type="text"
              value={topHeaderSearch}
              onChange={(e) => setTopHeaderSearch(e.target.value)}
              placeholder="T�m kim kho s�ch, ISBN, SKU, t�c gi..."
              className="w-full pl-9 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50/80 hover:bg-slate-50 focus:bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 transition-all"
            />
          </div>
        </div>

        {/* Right: Quick actions & Profile */}
        <div className="flex items-center space-x-1.5 sm:space-x-2 flex-shrink-0">
          {/* Quick Tab to Omnichannel Chat */}
          <button
            onClick={() => setActiveTab('messages')}
            className={`px-2.5 sm:px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer relative ${
              activeTab === 'messages'
                ? 'bg-blue-600 text-white border-blue-600'
                : 'bg-blue-50 hover:bg-blue-100 text-blue-700 border-blue-200/60'
            }`}
            title="Trung t�m tin nhn tp trung tt c k�nh SNS"
            id="btn-seller-chat-nav"
          >
            <MessageSquare className="w-4 h-4" />
            <span className="hidden md:inline">Tin Nhn a K�nh SNS</span>
            {unreadMessagesCount > 0 && (
              <span className="bg-rose-500 text-white text-[9px] font-bold px-1.5 py-0.2 rounded-full animate-pulse border border-white">
                {unreadMessagesCount}
              </span>
            )}
          </button>

          {/* Quick Link to BookPress Sub-site */}
          {onOpenBookPressSubsite && (
            <button
              onClick={onOpenBookPressSubsite}
              className="hidden sm:flex px-2.5 sm:px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/60 rounded-xl text-xs font-bold items-center gap-1.5 shadow-2xs transition-all cursor-pointer"
              title="Gh� thm website BookPress Sub-site ri�ng ca bn"
              id="btn-seller-bookpress-nav"
            >
              <Globe className="w-4 h-4 text-emerald-600" />
              <span className="hidden lg:inline">Xem Live BookPress</span>
            </button>
          )}

          {/* Shop Owner Profile Header Trigger */}
          <div
            onClick={() => setShowShopProfileModal(true)}
            className="flex items-center space-x-2 border-l border-slate-200 pl-2 pr-1 py-1 rounded-xl hover:bg-slate-50 cursor-pointer transition-colors"
            title="Click xem Profile Ca H�ng & Link BookPress"
            id="btn-seller-profile-avatar"
          >
            <div className="relative">
              <img
                src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100"
                alt="Shop Avatar"
                className="w-7 h-7 sm:w-8 sm:h-8 rounded-full border border-blue-500/40 object-cover ring-2 ring-blue-500/10"
              />
              <span className="absolute bottom-0 right-0 w-2 h-2 rounded-full bg-emerald-500 border border-white" />
            </div>
            <div className="hidden xl:block text-left">
              <p className="text-xs font-bold text-slate-900 leading-tight">Nh� S�ch Phng Nam</p>
              <p className="text-[10px] text-emerald-600 font-semibold flex items-center gap-1">
                <span> ang hot ng</span>
                <span className="text-slate-400 font-normal">� Xem H S</span>
              </p>
            </div>
          </div>
        </div>
      </header>

      {/* SUBSITE BODY (MOBILE TABS / DESKTOP SIDEBAR + MAIN CONTENT PAGE) */}
      <div className="flex-1 flex flex-col md:flex-row overflow-hidden">
        {/* MOBILE HORIZONTAL SCROLLING TABS (Replacing squished 64px vertical sidebar on mobile) */}
        <div className="md:hidden flex items-center gap-1.5 px-2.5 py-2 bg-white border-b border-slate-200 overflow-x-auto no-scrollbar shadow-2xs flex-shrink-0">
          {[
            { id: 'overview', label: 'Tng Quan', icon: LayoutDashboard },
            { id: 'orders', label: 'n H�ng', icon: ShoppingBag, count: orders.length },
            { id: 'inventory', label: 'Kho S�ch', icon: Boxes, count: inventoryList.length },
            { id: 'bulk_inventory', label: 'Nhp Tn', icon: Scale, badge: '12.8T' },
            { id: 'add_book', label: 'ng S�ch', icon: UploadCloud },
            { id: 'messages', label: 'Tin Nhn SNS', icon: MessageSquare, badge: unreadMessagesCount > 0 ? `${unreadMessagesCount}` : undefined },
            { id: 'bookpress', label: 'BookPress', icon: Globe },
            { id: 'promotions', label: 'Voucher', icon: Gift },
            { id: 'events', label: 'Hi S�ch', icon: Calendar },
            { id: 'stats', label: 'Thng K�', icon: BarChart2 },
          ].map((item) => {
            const Icon = item.icon;
            const isActive = activeTab === item.id;
            return (
              <button
                key={item.id}
                onClick={() => setActiveTab(item.id as any)}
                className={`flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all flex-shrink-0 cursor-pointer ${
                  isActive
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                }`}
              >
                <Icon className="w-3.5 h-3.5" />
                <span>{item.label}</span>
                {item.badge && (
                  <span className={`text-[9px] px-1 py-0.2 rounded-full font-extrabold ${isActive ? 'bg-white/20 text-white' : 'bg-rose-500 text-white'}`}>
                    {item.badge}
                  </span>
                )}
                {item.count !== undefined && !item.badge && (
                  <span className={`text-[10px] px-1.5 py-0.2 rounded-full font-bold tabular-nums ${isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-700'}`}>
                    {item.count}
                  </span>
                )}
              </button>
            );
          })}
        </div>

        {/* DESKTOP LEFT SIDEBAR NAVIGATION (hidden on mobile) */}
        <aside className="hidden md:flex md:w-60 flex-shrink-0 border-r border-slate-200/90 bg-white flex-col justify-between py-4 shadow-2xs">
          <nav className="space-y-1 px-2.5">
            {[
              { id: 'overview', label: 'Tng Quan', icon: LayoutDashboard },
              {
                id: 'orders',
                label: 'Qun L� n H�ng',
                icon: ShoppingBag,
                badge:
                  orders.filter((o) => o.status === 'on_hold').length > 0
                    ? `${orders.filter((o) => o.status === 'on_hold').length} gi`
                    : orders.filter((o) => o.status === 'draft').length > 0
                    ? `${orders.filter((o) => o.status === 'draft').length} nh�p`
                    : undefined,
                count: orders.length,
              },
              { id: 'inventory', label: 'Qun L� Kho', icon: Boxes, count: inventoryList.length },
              { id: 'bulk_inventory', label: 'Nhp Kho Theo Tn', icon: Scale, badge: '12.8 Tn' },
              { id: 'add_book', label: 'ng S�ch Mi', icon: UploadCloud },
              { id: 'messages', label: 'Tin Nhn a K�nh SNS', icon: MessageSquare, badge: unreadMessagesCount > 0 ? `${unreadMessagesCount} mi` : 'SNS' },
              { id: 'bookpress', label: 'BookPress Domain', icon: Globe, badge: 'Sub-site' },
              { id: 'promotions', label: 'Combo & Voucher', icon: Gift },
              { id: 'events', label: 'S Kin & Hi S�ch', icon: Calendar },
              { id: 'stats', label: 'Thng K� Doanh Thu', icon: BarChart2 },
            ].map((item) => {
              const Icon = item.icon;
              const isActive = activeTab === item.id;
              return (
                <button
                  key={item.id}
                  onClick={() => setActiveTab(item.id as any)}
                  className={`w-full flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                    isActive
                      ? 'bg-blue-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/90'
                  }`}
                  id={`seller-sidebar-${item.id}`}
                >
                  <Icon className="w-4 h-4 flex-shrink-0" />
                  <span className="truncate">{item.label}</span>
                  {item.badge && (
                    <span
                      className={`ml-auto text-[9px] font-extrabold px-1.5 py-0.2 rounded-full ${
                        isActive
                          ? 'bg-white/20 text-white'
                          : item.badge.includes('mi')
                          ? 'bg-rose-500 text-white'
                          : 'bg-emerald-500 text-white'
                      }`}
                    >
                      {item.badge}
                    </span>
                  )}
                  {item.count !== undefined && !item.badge && (
                    <span
                      className={`ml-auto text-[10px] px-2 py-0.2 rounded-full font-bold tabular-nums ${
                        isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'
                      }`}
                    >
                      {item.count}
                    </span>
                  )}
                </button>
              );
            })}
          </nav>

          {/* Sidebar Bottom VIP & Support Box */}
          <div className="px-3 space-y-2">
            <div className="p-3 rounded-2xl bg-gradient-to-br from-blue-50/80 to-indigo-50/80 border border-blue-100 text-center space-y-1.5 shadow-2xs">
              <div className="w-7 h-7 rounded-xl bg-blue-600 text-white flex items-center justify-center mx-auto shadow-xs">
                <Sparkles className="w-4 h-4" />
              </div>
              <p className="text-xs font-bold text-slate-900">Gian H�ng VIP</p>
              <p className="text-[10px] text-slate-500 leading-snug">
                ng b a k�nh SNS & T ng cht n kho
              </p>
              <button
                onClick={() => setShowShopProfileModal(true)}
                className="w-full mt-1 py-1.5 text-[10px] font-bold text-blue-700 bg-white hover:bg-blue-50 rounded-lg border border-blue-200 transition-colors shadow-2xs cursor-pointer"
              >
                H S & Link BookPress
              </button>
            </div>

            <button
              onClick={onBackToBookHub}
              className="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer"
            >
              <ArrowLeft className="w-3.5 h-3.5" /> V Mng X� Hi BookOwl
            </button>
          </div>
        </aside>

        {/* MAIN PAGE CONTENT AREA */}
        <main className="flex-1 overflow-y-auto p-3 sm:p-4 md:p-6 pb-24 md:pb-6 bg-slate-50/50">
          {/* TAB: QUN L� N H�NG (ORDERS MANAGEMENT) */}
          {activeTab === 'orders' && (
            <div className="space-y-4 animate-in fade-in duration-200 max-w-7xl mx-auto">
              <ShopOrdersManager
                orders={orders}
                onUpdateOrder={handleUpdateOrder}
                onAddOrder={handleAddOrder}
                onNavigateToChat={handleNavigateToChat}
                chatConversations={chatConversations}
                onConfirmDraftOrder={handleConfirmDraftOrder}
              />
            </div>
          )}

          {/* TAB: TIN NHN A K�NH SNS (OMNICHANNEL SALES CENTER) */}
          {activeTab === 'messages' && (
            <div className="space-y-3 animate-in fade-in duration-200 max-w-7xl mx-auto">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
                <div className="flex items-center space-x-2.5">
                  <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
                    <MessageSquare className="w-5 h-5" />
                  </div>
                  <div>
                    <h2 className="text-sm sm:text-base font-bold text-slate-900">
                      Hp Th B�n H�ng & Cht n Tp Trung a K�nh SNS
                    </h2>
                    <p className="text-[11px] text-slate-500">
                      ang ng b trc tip tin nhn t Facebook Messenger, Instagram DMs, TikTok Shop, Zalo OA, Shopee & BookPress Web.
                    </p>
                  </div>
                </div>

                <div className="flex items-center gap-2">
                  <button
                    onClick={() => setActiveTab('orders')}
                    className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer"
                  >
                    <ShoppingBag className="w-3.5 h-3.5" />
                    <span>M Qun L� n H�ng ({orders.length})</span>
                  </button>
                </div>
              </div>

              {/* Centralized Chat Order Center Component embedded in Subsite */}
              <ChatOrderCenter
                conversations={chatConversations}
                onUpdateConversation={onUpdateConversation}
                onNavigateToOrders={handleNavigateToOrders}
                onConfirmOrderFromChat={(orderId, convId) => {
                  const ord = orders.find((o) => o.id === orderId || o.sourceConversationId === convId);
                  if (ord) handleConfirmDraftOrder(ord);
                }}
                onHoldOrderFromChat={handleHoldOrderFromChat}
                selectedConversationId={selectedChatIdForFocus}
              />
            </div>
          )}

          {/* TAB: TNG QUAN (OVERVIEW) */}
          {activeTab === 'overview' && (
            <div className="space-y-4 animate-in fade-in duration-200 max-w-6xl mx-auto">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <div>
                  <h2 className="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                    Tng Quan Hot ng B�n H�ng Sub-site
                  </h2>
                  <p className="text-xs text-slate-500 mt-0.5">
                    S liu kinh doanh thi gian thc ti Nh� S�ch Phng Nam & BookPress Sub-site
                  </p>
                </div>
                <div className="flex items-center gap-2">
                  <button
                    onClick={() => setActiveTab('orders')}
                    className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95"
                  >
                    <ShoppingBag className="w-4 h-4" />
                    <span>Qun L� n H�ng ({orders.length})</span>
                  </button>
                  <button
                    onClick={() => setActiveTab('add_book')}
                    className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                  >
                    <Plus className="w-4 h-4" />
                    <span>ng S�ch Mi</span>
                  </button>
                  <button
                    onClick={() => setActiveTab('messages')}
                    className="px-3.5 py-2 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold rounded-xl shadow-2xs transition-all flex items-center gap-1.5 cursor-pointer"
                  >
                    <MessageCircle className="w-4 h-4" />
                    <span>Hp Th SNS ({unreadMessagesCount})</span>
                  </button>
                </div>
              </div>

              {/* Metric cards */}
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
                  <div className="flex items-center justify-between text-slate-500">
                    <span className="text-xs font-bold">Doanh Thu Th�ng</span>
                    <div className="p-1.5 bg-emerald-50 rounded-lg text-emerald-600">
                      <TrendingUp className="w-4 h-4" />
                    </div>
                  </div>
                  <p className="text-xl font-bold text-slate-900 tabular-nums">18.450.000</p>
                  <p className="text-[10px] text-emerald-600 font-semibold flex items-center gap-0.5">
                    <span> 12.5%</span>
                    <span className="text-slate-400 font-normal">so vi th�ng trc</span>
                  </p>
                </div>

                <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
                  <div className="flex items-center justify-between text-slate-500">
                    <span className="text-xs font-bold">S�ch � B�n</span>
                    <div className="p-1.5 bg-blue-50 rounded-lg text-blue-600">
                      <ShoppingBag className="w-4 h-4" />
                    </div>
                  </div>
                  <p className="text-xl font-bold text-slate-900 tabular-nums">248 cun</p>
                  <p className="text-[10px] text-blue-600 font-semibold">32 n ho�n tt</p>
                </div>

                <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
                  <div className="flex items-center justify-between text-slate-500">
                    <span className="text-xs font-bold">Kho Sn Phm</span>
                    <div className="p-1.5 bg-indigo-50 rounded-lg text-indigo-600">
                      <Boxes className="w-4 h-4" />
                    </div>
                  </div>
                  <p className="text-xl font-bold text-slate-900 tabular-nums">
                    {inventoryList.length} u s�ch
                  </p>
                  <p className="text-[10px] text-slate-400 font-medium">Kho: K A1 - D3</p>
                </div>

                <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
                  <div className="flex items-center justify-between text-slate-500">
                    <span className="text-xs font-bold">Tin Nhn a K�nh</span>
                    <div className="p-1.5 bg-amber-50 rounded-lg text-amber-500">
                      <MessageSquare className="w-4 h-4" />
                    </div>
                  </div>
                  <p className="text-xl font-bold text-slate-900 tabular-nums">
                    {chatConversations.length} hi thoi
                  </p>
                  <p className="text-[10px] text-blue-600 font-semibold">
                    {unreadMessagesCount} tin cha c
                  </p>
                </div>
              </div>

              {/* 4 Main Action Cards */}
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div
                  onClick={() => setActiveTab('orders')}
                  className="p-4 bg-gradient-to-br from-amber-500 to-orange-600 text-white rounded-2xl shadow-xs space-y-2 cursor-pointer hover:opacity-95 transition-opacity"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold bg-white/20 px-2 py-0.5 rounded-full uppercase tracking-wider">
                      BookOwl Drafts
                    </span>
                    <ArrowUpRight className="w-4 h-4 text-white/80" />
                  </div>
                  <h3 className="font-bold text-sm">Qun L� n H�ng</h3>
                  <p className="text-xs text-amber-100">
                    {orders.filter((o) => o.status === 'draft').length > 0
                      ? `${orders.filter((o) => o.status === 'draft').length} n nh�p ch confirm`
                      : `${orders.length} n t S�n BookOwl, BookPress & SNS`}
                  </p>
                </div>

                <div
                  onClick={() => setActiveTab('messages')}
                  className="p-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl shadow-xs space-y-2 cursor-pointer hover:opacity-95 transition-opacity"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold bg-white/20 px-2 py-0.5 rounded-full uppercase tracking-wider">
                      Omnichannel SNS
                    </span>
                    <ArrowUpRight className="w-4 h-4 text-white/80" />
                  </div>
                  <h3 className="font-bold text-sm">Tin Nhn a K�nh SNS</h3>
                  <p className="text-xs text-blue-100">
                    ng b chat Facebook, Instagram, TikTok, Zalo, Shopee...
                  </p>
                </div>

                <div
                  onClick={() => setActiveTab('bookpress')}
                  className="p-4 bg-white border border-slate-200 rounded-2xl shadow-xs space-y-2 cursor-pointer hover:border-blue-300 transition-colors"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-full border border-emerald-200">
                      Active SSL
                    </span>
                    <Globe className="w-4 h-4 text-emerald-600" />
                  </div>
                  <h3 className="font-bold text-sm text-slate-900">BookPress Custom Domain</h3>
                  <p className="text-xs text-slate-500">
                    Trang web ri�ng: <strong className="text-blue-600">{customDomainInput}</strong>
                  </p>
                </div>

                <div
                  onClick={() => setActiveTab('inventory')}
                  className="p-4 bg-white border border-slate-200 rounded-2xl shadow-xs space-y-2 cursor-pointer hover:border-blue-300 transition-colors"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full border border-blue-200">
                      {inventoryList.length} mt h�ng
                    </span>
                    <Boxes className="w-4 h-4 text-blue-600" />
                  </div>
                  <h3 className="font-bold text-sm text-slate-900">Kim K� Kho H�ng</h3>
                  <p className="text-xs text-slate-500">
                    In tem m� vch, xut Excel v� ng b kho c�c s�n TMT.
                  </p>
                </div>
              </div>
            </div>
          )}

          {/* TAB: QUN L� KHO (INVENTORY) HOC NHP THEO TN (BULK_INVENTORY) */}
          {(activeTab === 'inventory' || activeTab === 'bulk_inventory') && (
            <div className="space-y-4 animate-in fade-in duration-200 max-w-6xl mx-auto">
              {/* SUB-TABS: KHO S�CH TNG CUN VS KHO NHP THEO TN */}
              <div className="flex flex-wrap items-center justify-between gap-3 bg-white p-2.5 sm:p-3 rounded-2xl border border-slate-200 shadow-2xs">
                <div className="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl border border-slate-200/80">
                  <button
                    onClick={() => {
                      setInventorySubTab('retail');
                      setActiveTab('inventory');
                    }}
                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 ${
                      inventorySubTab === 'retail' && activeTab === 'inventory'
                        ? 'bg-white text-slate-900 shadow-xs'
                        : 'text-slate-600 hover:text-slate-900'
                    }`}
                  >
                    <Boxes className="w-4 h-4 text-blue-600" />
                    <span>Kho S�ch Tng Cun ({inventoryList.length})</span>
                  </button>

                  <button
                    onClick={() => {
                      setInventorySubTab('bulk_tons');
                      setActiveTab('bulk_inventory');
                    }}
                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 ${
                      inventorySubTab === 'bulk_tons' || activeTab === 'bulk_inventory'
                        ? 'bg-blue-600 text-white shadow-xs'
                        : 'text-slate-600 hover:text-slate-900'
                    }`}
                  >
                    <Scale className="w-4 h-4 text-cyan-300" />
                    <span>Kho Nhp Theo Tn (12.8 Tn)</span>
                    <span className="text-[10px] bg-white/20 text-white px-1.5 py-0.2 rounded-full font-bold">
                      HOT
                    </span>
                  </button>
                </div>

                <div className="flex items-center gap-2">
                  <button
                    onClick={() => {
                      setInventorySubTab('bulk_tons');
                      setActiveTab('bulk_inventory');
                    }}
                    className="px-3 py-1.5 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer shadow-2xs"
                  >
                    <Scale className="w-3.5 h-3.5 text-blue-600" />
                    <span>To Phiu C�n Xe Ti</span>
                  </button>
                </div>
              </div>

              {/* RENDER BULK INVENTORY COMPONENT */}
              {(inventorySubTab === 'bulk_tons' || activeTab === 'bulk_inventory') ? (
                <BulkInventoryManager
                  onUnpackBooksToRetail={handleUnpackBooksToRetail}
                  onToast={showToast}
                />
              ) : (
                <div className="space-y-3.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex flex-wrap items-center gap-2">
                      <button
                        onClick={() => setActiveTab('add_book')}
                        className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer"
                      >
                        <Plus className="w-4 h-4" />
                        <span>Th�m S�ch Mi</span>
                      </button>

                      <button
                        onClick={() => showToast('� xut file Excel kho s�ch th�nh c�ng!')}
                        className="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
                      >
                        <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
                        <span className="hidden sm:inline">Xut Excel</span>
                      </button>

                      <button
                        onClick={() => showToast('� gi lnh in tem m� vch sn phm!')}
                        className="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
                      >
                        <Barcode className="w-4 h-4 text-indigo-600" />
                        <span className="hidden sm:inline">In M� Vch</span>
                      </button>

                      <button
                        onClick={() =>
                          showToast(`ang chn ${selectedItemIds.length} sn phm  sa h�ng lot`)
                        }
                        className="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
                      >
                        <Edit className="w-4 h-4 text-blue-600" />
                        <span className="hidden sm:inline">Chnh Sa ({selectedItemIds.length})</span>
                      </button>
                    </div>

                    <div className="relative">
                      <button
                        onClick={() => setSyncDropdownOpen(!syncDropdownOpen)}
                        className="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
                      >
                        <RefreshCw className="w-3.5 h-3.5 text-blue-600" />
                        <span>ng B Kho</span>
                        <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
                      </button>

                      {syncDropdownOpen && (
                        <div className="absolute right-0 mt-1.5 w-44 rounded-2xl border border-slate-200 bg-white shadow-xl z-20 p-1 space-y-0.5 text-xs font-semibold animate-in fade-in">
                          <button
                            onClick={() => {
                              setSyncDropdownOpen(false);
                              showToast('� ng b kho vi Shopee Shop th�nh c�ng!');
                            }}
                            className="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-50 flex items-center gap-2 cursor-pointer text-slate-700"
                          >
                            <ShoppingBag className="w-3.5 h-3.5 text-orange-500" /> Shopee Shop
                          </button>
                          <button
                            onClick={() => {
                              setSyncDropdownOpen(false);
                              showToast('� ng b kho vi TikTok Shop!');
                            }}
                            className="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-50 flex items-center gap-2 cursor-pointer text-slate-700"
                          >
                            <Zap className="w-3.5 h-3.5 text-purple-500" /> TikTok Shop
                          </button>
                          <button
                            onClick={() => {
                              setSyncDropdownOpen(false);
                              showToast('� ng b d liu vi Nhanh.vn ERP!');
                            }}
                            className="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-50 flex items-center gap-2 cursor-pointer text-slate-700"
                          >
                            <Database className="w-3.5 h-3.5 text-emerald-500" /> Nhanh.vn ERP
                          </button>
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Filters */}
                  <div className="p-2.5 rounded-2xl border border-slate-200 bg-white shadow-2xs flex flex-wrap items-center gap-2">
                    <select
                      value={statusFilter}
                      onChange={(e) => setStatusFilter(e.target.value)}
                      className="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 focus:outline-hidden focus:ring-1 focus:ring-blue-500"
                    >
                      <option value="all">Trng th�i: Tt c</option>
                      <option value="in_stock">C�n h�ng di d�o (&gt;15)</option>
                      <option value="low_stock"> Tn kho thp (15)</option>
                    </select>

                    <select
                      value={categoryFilter}
                      onChange={(e) => setCategoryFilter(e.target.value)}
                      className="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 focus:outline-hidden focus:ring-1 focus:ring-blue-500"
                    >
                      <option value="all">Loi s�ch: Tt c</option>
                      <option value="Vn hc">Vn hc</option>
                      <option value="Kinh t">Kinh t</option>
                      <option value="K nng sng">K nng sng</option>
                      <option value="Thiu nhi">Thiu nhi</option>
                    </select>

                    <div className="flex-1 min-w-[200px] relative">
                      <Search className="w-3.5 h-3.5 absolute left-3 top-2.5 text-slate-400" />
                      <input
                        type="text"
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        placeholder="T�m theo t�n s�ch, t�c gi, SKU..."
                        className="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-1 focus:ring-blue-500"
                      />
                    </div>
                  </div>

                  {/* Table */}
                  <div className="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
                    <div className="overflow-x-auto">
                      <table className="w-full text-left text-xs border-collapse">
                        <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                          <tr>
                            <th className="p-3 w-10 text-center">
                              <input
                                type="checkbox"
                                checked={allSelected}
                                onChange={toggleSelectAll}
                                className="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 cursor-pointer"
                              />
                            </th>
                            <th className="p-3">Th�ng Tin S�ch</th>
                            <th className="p-3">Gi� B�n & Gi� Vn</th>
                            <th className="p-3 text-center">Tn Kho</th>
                            <th className="p-3">V Tr� K</th>
                            <th className="p-3 text-center w-28">Thao T�c</th>
                          </tr>
                        </thead>

                        <tbody className="divide-y divide-slate-100">
                          {paginatedInventory.length === 0 ? (
                            <tr>
                              <td colSpan={6} className="p-8 text-center text-slate-400 font-semibold">
                                Kh�ng t�m thy sn phm ph� hp vi b lc.
                              </td>
                            </tr>
                          ) : (
                            paginatedInventory.map((item) => {
                              const isSelected = selectedItemIds.includes(item.id);
                              const isLowStock = item.stock <= 15;
                              return (
                                <tr
                                  key={item.id}
                                  className={`transition-colors hover:bg-blue-50/40 ${
                                    isSelected ? 'bg-blue-50/60' : ''
                                  }`}
                                >
                                  <td className="p-3 text-center">
                                    <input
                                      type="checkbox"
                                      checked={isSelected}
                                      onChange={() => toggleSelectItem(item.id)}
                                      className="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 cursor-pointer"
                                    />
                                  </td>

                                  <td className="p-3">
                                    <div className="flex items-center space-x-3">
                                      <img
                                        src={item.coverImage}
                                        alt={item.title}
                                        className="w-10 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs flex-shrink-0"
                                      />
                                      <div className="space-y-1 min-w-0">
                                        <h4 className="font-bold text-slate-900 text-xs leading-tight line-clamp-1">
                                          {item.title}
                                        </h4>
                                        <p className="text-[10px] text-slate-500 font-medium">
                                          {item.author} � SKU: <span className="font-mono">{item.sku}</span>
                                        </p>
                                        <div className="flex flex-wrap gap-1">
                                          {item.tags.map((tag, tIdx) => (
                                            <span
                                              key={tIdx}
                                              className="px-1.5 py-0.2 rounded-md bg-slate-100 text-slate-600 text-[9px] font-bold"
                                            >
                                              {tag}
                                            </span>
                                          ))}
                                        </div>
                                      </div>
                                    </div>
                                  </td>

                                  <td className="p-3 whitespace-nowrap">
                                    <p className="font-extrabold text-slate-900 text-xs tabular-nums">
                                      {item.price.toLocaleString('vi-VN')}
                                    </p>
                                    <p className="text-[10px] text-slate-400 font-medium mt-0.5 tabular-nums">
                                      Vn: {item.costPrice.toLocaleString('vi-VN')}
                                    </p>
                                  </td>

                                  <td className="p-3 text-center whitespace-nowrap">
                                    <span
                                      className={`inline-flex items-center gap-1 font-bold text-xs px-2 py-0.5 rounded-full tabular-nums ${
                                        isLowStock
                                          ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                          : 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                      }`}
                                    >
                                      {item.stock} {isLowStock ? ' Thp' : 'cun'}
                                    </span>
                                  </td>

                                  <td className="p-3 whitespace-nowrap">
                                    <div className="flex items-center gap-1 text-[11px] text-slate-600 font-medium">
                                      <MapPin className="w-3.5 h-3.5 text-slate-400 flex-shrink-0" />
                                      <span>{item.location}</span>
                                    </div>
                                  </td>

                                  <td className="p-3 text-center whitespace-nowrap">
                                    <div className="flex items-center justify-center space-x-1">
                                      <button
                                        onClick={() => handleDuplicateItem(item)}
                                        title="Nh�n bn s�ch"
                                        className="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer"
                                      >
                                        <Copy className="w-3.5 h-3.5" />
                                      </button>
                                      <button
                                        onClick={() => showToast(`Chnh sa s�ch: ${item.title}`)}
                                        title="Sa th�ng tin"
                                        className="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer"
                                      >
                                        <Edit className="w-3.5 h-3.5" />
                                      </button>
                                      <button
                                        onClick={() => handleDeleteItem(item.id, item.title)}
                                        title="X�a khi kho"
                                        className="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                      >
                                        <Trash2 className="w-3.5 h-3.5" />
                                      </button>
                                    </div>
                                  </td>
                                </tr>
                              );
                            })
                          )}
                        </tbody>
                      </table>
                    </div>

                    <div className="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                      <span>
                        Hin th <strong>{paginatedInventory.length}</strong> tr�n{' '}
                        <strong>{filteredInventory.length}</strong> sn phm
                      </span>
                      <div className="flex items-center gap-1">
                        <button
                          onClick={() => setCurrentPage((p) => Math.max(1, p - 1))}
                          disabled={currentPage === 1}
                          className="p-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                          <ChevronLeft className="w-3.5 h-3.5" />
                        </button>
                        <span className="px-2 font-bold tabular-nums">
                          {currentPage} / {totalPages}
                        </span>
                        <button
                          onClick={() => setCurrentPage((p) => Math.min(totalPages, p + 1))}
                          disabled={currentPage === totalPages}
                          className="p-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                          <ChevronRight className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* TAB: NG S�CH MI (ADD BOOK) */}
          {activeTab === 'add_book' && (
            <div className="max-w-4xl mx-auto space-y-4 animate-in fade-in duration-200">
              <div className="flex items-center justify-between bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <div>
                  <h2 className="text-base font-bold text-slate-900 flex items-center gap-2">
                    <UploadCloud className="w-5 h-5 text-blue-600" />
                    ng S�ch Mi L�n BookOwl & BookPress Sub-site
                  </h2>
                  <p className="text-xs text-slate-500 mt-0.5">
                    S�ch ng ti �y s t ng hin th tr�n gian h�ng BookOwl v� website sub-site ca bn
                  </p>
                </div>
                <button
                  onClick={() => setActiveTab('inventory')}
                  className="text-xs text-slate-600 hover:text-slate-900 font-bold"
                >
                  Xem kho s�ch 
                </button>
              </div>

              {/* Quick Auto-fill Presets */}
              <div className="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs space-y-2">
                <p className="text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                  Nhp Nhanh Qua M� Vch / ISBN Chun:
                </p>
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
                  {[
                    { id: 'ISBN', label: 'Qu�t M� ISBN', icon: Barcode, color: 'text-blue-600 bg-blue-50' },
                    { id: 'QR', label: 'Qu�t QR B�a', icon: QrCode, color: 'text-indigo-600 bg-indigo-50' },
                    { id: 'Excel', label: 'File Excel', icon: FileSpreadsheet, color: 'text-emerald-600 bg-emerald-50' },
                    { id: 'Shopee', label: 'Shopee Sync', icon: ShoppingBag, color: 'text-orange-600 bg-orange-50' },
                  ].map((imp) => {
                    const ImpIcon = imp.icon;
                    return (
                      <button
                        key={imp.id}
                        type="button"
                        onClick={() => handleQuickImport(imp.label)}
                        className="p-2.5 rounded-xl border border-slate-200 hover:border-blue-400 bg-slate-50/60 hover:bg-white text-center transition-all cursor-pointer flex items-center justify-center gap-2 shadow-2xs active:scale-95"
                      >
                        <div className={`p-1.5 rounded-lg ${imp.color}`}>
                          <ImpIcon className="w-4 h-4" />
                        </div>
                        <span className="text-xs font-bold text-slate-700">{imp.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>

              {/* Form Body */}
              <form
                onSubmit={handleSubmitBook}
                className="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs grid grid-cols-1 lg:grid-cols-12 gap-5"
              >
                <div className="lg:col-span-7 space-y-3.5">
                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">
                      T�n S�ch <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="text"
                      required
                      value={title}
                      onChange={(e) => setTitle(e.target.value)}
                      placeholder="Nhp t�n s�ch y ..."
                      className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                    />
                  </div>

                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">
                      T�c Gi <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="text"
                      required
                      value={author}
                      onChange={(e) => setAuthor(e.target.value)}
                      placeholder="Nhp t�n t�c gi..."
                      className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                    />
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-bold text-slate-700 mb-1">Nh� Xut Bn</label>
                      <select
                        value={publisher}
                        onChange={(e) => setPublisher(e.target.value)}
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                      >
                        <option value="NXB Kim ng">NXB Kim ng</option>
                        <option value="NXB Nh� Nam">NXB Nh� Nam</option>
                        <option value="NXB Tr">NXB Tr</option>
                        <option value="NXB Vn Hc">NXB Vn Hc</option>
                        <option value="NXB Tng Hp">NXB Tng Hp</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-xs font-bold text-slate-700 mb-1">Nm Xut Bn</label>
                      <input
                        type="text"
                        value={publishYear}
                        onChange={(e) => setPublishYear(e.target.value)}
                        placeholder="2024"
                        className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                      />
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1.5">Th Loi</label>
                    <div className="flex flex-wrap items-center gap-1.5">
                      {categoriesList.map((cat) => {
                        const isSel = selectedCategories.includes(cat);
                        return (
                          <button
                            type="button"
                            key={cat}
                            onClick={() => toggleCategory(cat)}
                            className={`px-3 py-1 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                              isSel
                                ? 'bg-blue-600 text-white shadow-2xs'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            }`}
                          >
                            {cat}
                          </button>
                        );
                      })}

                      {showAddCatInput ? (
                        <div className="flex items-center space-x-1">
                          <input
                            type="text"
                            value={newCatInput}
                            onChange={(e) => setNewCatInput(e.target.value)}
                            placeholder="Th loi mi..."
                            className="px-2 py-1 rounded-lg border border-blue-400 text-xs w-28 focus:outline-hidden"
                          />
                          <button
                            type="button"
                            onClick={handleAddNewCategory}
                            className="p-1 bg-blue-600 text-white rounded-lg cursor-pointer"
                          >
                            <Check className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      ) : (
                        <button
                          type="button"
                          onClick={() => setShowAddCatInput(true)}
                          className="px-2.5 py-1 rounded-xl text-xs font-semibold text-slate-500 border border-dashed border-slate-300 hover:border-blue-500 hover:text-blue-600 transition-colors flex items-center gap-1 cursor-pointer"
                        >
                          <Plus className="w-3.5 h-3.5" /> Th�m
                        </button>
                      )}
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">T�nh Trng S�ch</label>
                    <select
                      value={condition}
                      onChange={(e) => setCondition(e.target.value)}
                      className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                    >
                      <option value="S�ch mi 100%">S�ch mi 100% (Nguy�n m�ng co)</option>
                      <option value="98% Likenew">98% Likenew (� c 1 ln)</option>
                      <option value="S�ch c su tm">S�ch c su tm him</option>
                    </select>
                  </div>

                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-1">M� T & Ghi Ch�</label>
                    <textarea
                      rows={3}
                      value={conditionDetail}
                      onChange={(e) => setConditionDetail(e.target.value)}
                      placeholder="M� t t�m tt ni dung, cht lng giy, qu� tng k�m nu c�..."
                      className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                    />
                  </div>
                </div>

                <div className="lg:col-span-5 space-y-3.5">
                  <div>
                    <label className="block text-xs font-bold text-slate-700 mb-2">nh B�a S�ch</label>
                    <div className="grid grid-cols-2 gap-2">
                      {[0, 1, 2, 3].map((idx) => {
                        const img = uploadedImages[idx];
                        return (
                          <div
                            key={idx}
                            className="aspect-[3/4] rounded-xl border border-slate-200 bg-slate-50 flex flex-col items-center justify-center relative overflow-hidden group shadow-2xs"
                          >
                            {img ? (
                              <>
                                <img src={img} alt="Cover" className="w-full h-full object-cover" />
                                <button
                                  type="button"
                                  onClick={() =>
                                    setUploadedImages(uploadedImages.filter((_, i) => i !== idx))
                                  }
                                  className="absolute top-1.5 right-1.5 p-1 bg-red-600 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer shadow-xs"
                                >
                                  <X className="w-3.5 h-3.5" />
                                </button>
                              </>
                            ) : (
                              <div className="text-center p-2 space-y-1">
                                <Plus className="w-5 h-5 text-slate-400 mx-auto" />
                                <span className="text-[10px] font-bold text-slate-400 block">
                                  {idx === 0 ? 'B�a ch�nh' : `nh ${idx + 1}`}
                                </span>
                              </div>
                            )}
                          </div>
                        );
                      })}
                    </div>

                    <div className="flex items-center gap-2 mt-2">
                      <button
                        type="button"
                        onClick={() => {
                          const randomCover =
                            SAMPLE_COVERS[Math.floor(Math.random() * SAMPLE_COVERS.length)].image;
                          setUploadedImages([...uploadedImages, randomCover]);
                        }}
                        className="flex-1 py-1.5 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-2xs"
                      >
                        <Camera className="w-3.5 h-3.5 text-blue-600" /> Th�m nh Mu
                      </button>
                    </div>
                  </div>

                  <div className="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-slate-700">
                      Gi� B�n & V Tr� Lu Kho
                    </h4>

                    <div className="grid grid-cols-2 gap-2.5">
                      <div>
                        <label className="block text-[11px] font-bold text-slate-600 mb-1">Gi� B�a (Gc)</label>
                        <div className="relative">
                          <input
                            type="number"
                            value={originalPrice}
                            onChange={(e) =>
                              setOriginalPrice(e.target.value ? Number(e.target.value) : '')
                            }
                            placeholder="150000"
                            className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold tabular-nums"
                          />
                          <span className="absolute right-2 top-2 text-[10px] text-slate-400"></span>
                        </div>
                      </div>

                      <div>
                        <label className="block text-[11px] font-bold text-blue-600 mb-1">Gi� B�n *</label>
                        <div className="relative">
                          <input
                            type="number"
                            required
                            value={salePrice}
                            onChange={(e) =>
                              setSalePrice(e.target.value ? Number(e.target.value) : '')
                            }
                            placeholder="120000"
                            className="w-full px-3 py-1.5 rounded-xl border border-blue-300 bg-white text-xs font-extrabold text-blue-600 tabular-nums"
                          />
                          <span className="absolute right-2 top-2 text-[10px] text-blue-400"></span>
                        </div>
                      </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                      <div>
                        <label className="block text-[11px] font-bold text-slate-600 mb-1">S Lng Kho</label>
                        <input
                          type="number"
                          value={stockQuantity}
                          onChange={(e) =>
                            setStockQuantity(e.target.value ? Number(e.target.value) : '')
                          }
                          placeholder="10"
                          className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold tabular-nums"
                        />
                      </div>

                      <div>
                        <label className="block text-[11px] font-bold text-slate-600 mb-1">V Tr� K Kho</label>
                        <input
                          type="text"
                          value={location}
                          onChange={(e) => setLocation(e.target.value)}
                          placeholder="K A3 - L� 1"
                          className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium"
                        />
                      </div>
                    </div>

                    <div className="pt-2 border-t border-slate-200">
                      <label className="flex items-center gap-2 cursor-pointer">
                        <input
                          type="checkbox"
                          checked={alsoAuction}
                          onChange={(e) => setAlsoAuction(e.target.checked)}
                          className="w-4 h-4 rounded text-blue-600 focus:ring-blue-500"
                        />
                        <span className="text-xs font-bold text-slate-700">
                          To th�m phi�n u gi� s�ch n�y
                        </span>
                      </label>
                    </div>
                  </div>

                  <div className="pt-2 flex items-center justify-end gap-2">
                    <button
                      type="button"
                      onClick={() => setActiveTab('inventory')}
                      className="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl cursor-pointer"
                    >
                      Hy
                    </button>
                    <button
                      type="submit"
                      className="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer"
                    >
                      <Check className="w-4 h-4" />
                      <span>ng B�n Ngay</span>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          )}

          {/* TAB: BOOKPRESS & CUSTOM DOMAIN */}
          {activeTab === 'bookpress' && (
            <div className="space-y-4 animate-in fade-in duration-200 max-w-6xl mx-auto">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 text-white p-4 sm:p-5 rounded-2xl shadow-sm">
                <div className="flex items-center space-x-3.5">
                  <div className="p-3 bg-white/20 rounded-2xl border border-white/20 text-white flex-shrink-0">
                    <Globe className="w-7 h-7 text-emerald-300" />
                  </div>
                  <div>
                    <div className="flex items-center gap-2">
                      <h2 className="text-base sm:text-lg font-bold tracking-tight">
                        BookPress Sub-Site & Custom Domain Engine
                      </h2>
                      <span className="bg-emerald-400 text-slate-900 text-[10px] font-extrabold px-2 py-0.5 rounded-full">
                        SSL Active
                      </span>
                    </div>
                    <p className="text-xs text-blue-100 mt-0.5">
                      X�y dng trang web b�n s�ch ri�ng c lp vi t�n min t�y chnh (Custom Domain) chy tr�n nn tng BookPress.
                    </p>
                  </div>
                </div>

                {onOpenBookPressSubsite && (
                  <button
                    onClick={onOpenBookPressSubsite}
                    className="px-4 py-2 bg-white text-blue-700 hover:bg-blue-50 font-bold text-xs rounded-xl shadow-xs transition-all active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap flex-shrink-0"
                  >
                    <ExternalLink className="w-4 h-4 text-blue-600" />
                    <span>Xem Live Sub-site</span>
                  </button>
                )}
              </div>

              <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div className="lg:col-span-2 space-y-4">
                  <div className="p-4 sm:p-5 bg-white rounded-2xl border border-slate-200 shadow-xs space-y-4">
                    <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                      <Globe className="w-4 h-4 text-blue-600" /> Cu H�nh T�n Min Ri�ng (Custom Domain)
                    </h3>

                    <div className="space-y-3">
                      <div>
                        <label className="text-xs font-bold text-slate-700 block mb-1">
                          T�n Min Ri�ng Ca Bn:
                        </label>
                        <div className="flex items-center gap-2">
                          <div className="relative flex-1">
                            <span className="absolute left-3 top-2.5 text-xs text-slate-400 font-mono">
                              https://
                            </span>
                            <input
                              type="text"
                              value={customDomainInput}
                              onChange={(e) => setCustomDomainInput(e.target.value)}
                              placeholder="nhasachphuongnam.vn"
                              className="w-full pl-18 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-mono font-bold text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500"
                            />
                          </div>
                          <button
                            onClick={() => {
                              setIsDnsVerified(true);
                              showToast('ang kim tra kt ni DNS... X�c thc SSL th�nh c�ng!');
                            }}
                            className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer whitespace-nowrap"
                          >
                            Kim Tra DNS
                          </button>
                        </div>
                        <p className="text-[10px] text-slate-500 mt-1">
                          V� d: <code className="text-blue-600 font-bold">phuongnambooks.vn</code> hoc{' '}
                          <code className="text-blue-600 font-bold">tiemsachphuongnam.com</code>
                        </p>
                      </div>

                      <div className="pt-2 border-t border-slate-100">
                        <label className="text-xs font-bold text-slate-700 block mb-1">
                          a Ch BookPress Sub-domain Min Ph�:
                        </label>
                        <div className="flex items-center gap-1 bg-slate-50 p-2 rounded-xl border border-slate-200 text-xs font-mono">
                          <span className="text-slate-400">https://</span>
                          <input
                            type="text"
                            value={subdomainSlug}
                            onChange={(e) => setSubdomainSlug(e.target.value)}
                            className="bg-transparent font-bold text-blue-600 focus:outline-hidden w-36"
                          />
                          <span className="text-slate-600 font-bold">.bookpress.vn</span>
                        </div>
                      </div>
                    </div>

                    <div className="mt-4 pt-3 border-t border-slate-100 space-y-2">
                      <p className="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <CheckCircle2 className="w-4 h-4 text-emerald-500" />
                        Bn Ghi DNS Cn Cu H�nh Ti PA Vit Nam / Mt B�o / Cloudflare:
                      </p>

                      <div className="overflow-x-auto rounded-xl border border-slate-200">
                        <table className="w-full text-left text-[11px]">
                          <thead className="font-bold bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                              <th className="p-2">Loi Record</th>
                              <th className="p-2">T�n (Host)</th>
                              <th className="p-2">Gi� Tr (Points To)</th>
                              <th className="p-2 text-right">Trng Th�i</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-slate-100 font-mono">
                            <tr>
                              <td className="p-2 font-bold text-blue-600">A Record</td>
                              <td className="p-2 text-slate-600">@</td>
                              <td className="p-2 font-bold text-slate-900">34.120.88.99</td>
                              <td className="p-2 text-right">
                                <span className="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-2 py-0.5 rounded-full">
                                   � Kt Ni
                                </span>
                              </td>
                            </tr>
                            <tr>
                              <td className="p-2 font-bold text-blue-600">CNAME</td>
                              <td className="p-2 text-slate-600">www</td>
                              <td className="p-2 font-bold text-slate-900">cname.bookpress.vn</td>
                              <td className="p-2 text-right">
                                <span className="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-2 py-0.5 rounded-full">
                                   � Kt Ni
                                </span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>

                  <div className="p-4 sm:p-5 bg-white rounded-2xl border border-slate-200 shadow-xs space-y-3">
                    <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                       T�y Bin Slogan & Giao Din BookPress Sub-Site
                    </h3>
                    <div className="space-y-1.5">
                      <label className="text-xs font-bold text-slate-700 block">
                        Slogan Hin Th u Trang Sub-site:
                      </label>
                      <input
                        type="text"
                        value={subsiteSlogan}
                        onChange={(e) => setSubsiteSlogan(e.target.value)}
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500"
                      />
                    </div>
                  </div>
                </div>

                <div className="space-y-4">
                  <div className="bg-white border border-slate-200 p-5 rounded-2xl shadow-xs space-y-4">
                    <div className="flex items-center justify-between">
                      <span className="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                        Trng Th�i Sub-site
                      </span>
                      <span className="flex items-center gap-1 text-[11px] font-bold text-emerald-600">
                        <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                        Hot ng
                      </span>
                    </div>

                    <div>
                      <p className="text-[11px] text-slate-500 font-medium">Domain Ch�nh Thc:</p>
                      <p className="text-sm font-bold font-mono text-slate-900 truncate mt-0.5">
                        https://{customDomainInput || `${subdomainSlug}.bookpress.vn`}
                      </p>
                    </div>

                    <div className="pt-3 border-t border-slate-100 space-y-2 text-xs">
                      <div className="flex justify-between">
                        <span className="text-slate-500">Chng ch SSL:</span>
                        <span className="font-bold text-emerald-600"> � Cp T ng</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-slate-500">Lt truy cp h�m nay:</span>
                        <span className="font-bold text-slate-900 tabular-nums">1,420 lt</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-slate-500">n h�ng qua Sub-site:</span>
                        <span className="font-bold text-blue-600 tabular-nums">18 n (2.4M )</span>
                      </div>
                    </div>

                    {onOpenBookPressSubsite && (
                      <button
                        onClick={onOpenBookPressSubsite}
                        className="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer flex items-center justify-center gap-1.5"
                      >
                        <ExternalLink className="w-4 h-4" /> M Trang Web B�n S�ch
                      </button>
                    )}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* TAB: PROMOTIONS, EVENTS, STATS */}
          {(activeTab === 'promotions' || activeTab === 'events' || activeTab === 'stats') && (
            <div className="bg-white p-8 rounded-2xl border border-slate-200 shadow-xs text-center space-y-3 max-w-2xl mx-auto my-8 animate-in fade-in">
              <div className="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto shadow-2xs">
                {activeTab === 'promotions' && <Gift className="w-6 h-6" />}
                {activeTab === 'events' && <Calendar className="w-6 h-6" />}
                {activeTab === 'stats' && <BarChart2 className="w-6 h-6" />}
              </div>
              <h3 className="text-base font-bold text-slate-900">
                {activeTab === 'promotions' && 'Chng Tr�nh Khuyn M�i & Voucher a K�nh'}
                {activeTab === 'events' && 'Qun L� S Kin & Hi S�ch nh K'}
                {activeTab === 'stats' && 'B�o C�o Doanh Thu B�n H�ng & Chuyn i'}
              </h3>
              <p className="text-xs text-slate-500 max-w-md mx-auto">
                C�ng c h tr tng trng doanh s a nn tng d�nh ri�ng cho i t�c Nh� S�ch Phng Nam
                tr�n BookHub Seller Center.
              </p>
              <div className="pt-2 flex justify-center gap-2">
                <button
                  onClick={() => setActiveTab('inventory')}
                  className="px-4 py-2 bg-blue-600 text-white font-bold text-xs rounded-xl cursor-pointer"
                >
                  Xem Kho S�ch
                </button>
              </div>
            </div>
          )}
        </main>
      </div>

      {/* SHOP OWNER PROFILE MODAL */}
      {showShopProfileModal && (
        <div className="fixed inset-0 z-60 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 animate-in fade-in">
          <div className="bg-white rounded-3xl border border-slate-200/90 shadow-2xl max-w-md w-full overflow-hidden animate-in zoom-in-95">
            <div className="relative h-28 bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 p-3 flex justify-between items-start">
              <span className="bg-white/20 text-white text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">
                H S Ch Ca H�ng
              </span>
              <button
                onClick={() => setShowShopProfileModal(false)}
                className="p-1 rounded-full bg-black/20 hover:bg-black/40 text-white transition-colors cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="px-5 pb-5 pt-0 -mt-10 space-y-4">
              <div className="flex items-end justify-between">
                <img
                  src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=160"
                  alt="Shop Avatar"
                  className="w-20 h-20 rounded-2xl object-cover border-4 border-white shadow-md ring-1 ring-slate-200"
                />
                <span className="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
                  <ShieldCheck className="w-3.5 h-3.5 text-emerald-600" /> i T�c Ch�nh H�ng
                </span>
              </div>

              <div>
                <h3 className="text-base font-extrabold text-slate-900">Nh� S�ch Phng Nam</h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  Chuy�n s�ch bn quyn mi 100%, s�ch him chn lc & n bn c bit
                </p>
              </div>

              {/* Quick Stats */}
              <div className="grid grid-cols-3 gap-2 bg-slate-50 p-2.5 rounded-2xl border border-slate-100 text-center">
                <div>
                  <span className="block text-sm font-extrabold text-slate-900 tabular-nums">4.95 </span>
                  <span className="text-[10px] text-slate-400 font-medium">3,840 �nh gi�</span>
                </div>
                <div>
                  <span className="block text-sm font-extrabold text-blue-600 tabular-nums">14.5k</span>
                  <span className="text-[10px] text-slate-400 font-medium">S�ch � b�n</span>
                </div>
                <div>
                  <span className="block text-sm font-extrabold text-slate-900 tabular-nums">18.2k</span>
                  <span className="text-[10px] text-slate-400 font-medium">Ngi theo d�i</span>
                </div>
              </div>

              {/* PROMINENT LINKS: STORE PROFILE & BOOKPRESS */}
              <div className="space-y-2.5 pt-1">
                {/* 1. Link Profile Ca H�ng BookOwl */}
                <div className="p-3 rounded-2xl border border-slate-200 bg-white hover:border-blue-300 transition-colors shadow-2xs space-y-1.5">
                  <div className="flex items-center justify-between">
                    <span className="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                      <Store className="w-3.5 h-3.5 text-blue-600" />
                      Link Profile Ca H�ng tr�n BookOwl:
                    </span>
                    <button
                      onClick={() =>
                        copyToClipboard('https://bookowl.vn/store/@nhasachphuongnam', 'profile')
                      }
                      className="text-[10px] font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 cursor-pointer"
                    >
                      {copiedLink === 'profile' ? (
                        <>
                          <Check className="w-3 h-3 text-emerald-600" /> � ch�p
                        </>
                      ) : (
                        <>
                          <Copy className="w-3 h-3" /> Sao ch�p
                        </>
                      )}
                    </button>
                  </div>
                  <div className="p-2 rounded-xl bg-slate-50 border border-slate-200/80 font-mono text-[11px] text-slate-800 break-all select-all flex items-center justify-between">
                    <span>https://bookowl.vn/store/@nhasachphuongnam</span>
                  </div>
                </div>

                {/* 2. Link BookPress Sub-site & Custom Domain */}
                <div className="p-3 rounded-2xl border border-emerald-200 bg-emerald-50/40 hover:border-emerald-300 transition-colors shadow-2xs space-y-1.5">
                  <div className="flex items-center justify-between">
                    <span className="text-[11px] font-bold text-emerald-800 flex items-center gap-1.5">
                      <Globe className="w-3.5 h-3.5 text-emerald-600" />
                      Link Trang Ri�ng BookPress (Custom Domain):
                    </span>
                    <button
                      onClick={() =>
                        copyToClipboard(`https://${customDomainInput}`, 'bookpress')
                      }
                      className="text-[10px] font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-1 cursor-pointer"
                    >
                      {copiedLink === 'bookpress' ? (
                        <>
                          <Check className="w-3 h-3 text-emerald-600" /> � ch�p
                        </>
                      ) : (
                        <>
                          <Copy className="w-3 h-3" /> Sao ch�p
                        </>
                      )}
                    </button>
                  </div>
                  <div className="p-2 rounded-xl bg-white border border-emerald-200 font-mono text-[11px] text-emerald-800 break-all select-all flex items-center justify-between">
                    <span className="font-bold">https://{customDomainInput}</span>
                    <span className="text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.2 rounded-md font-bold">
                      Domain ri�ng
                    </span>
                  </div>
                </div>
              </div>

              {/* Action Buttons */}
              <div className="grid grid-cols-2 gap-2 pt-2">
                <button
                  onClick={() => {
                    setShowShopProfileModal(false);
                    onBackToBookHub();
                  }}
                  className="py-2.5 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs text-center transition-colors shadow-2xs cursor-pointer flex items-center justify-center gap-1.5"
                >
                  <Store className="w-3.5 h-3.5 text-blue-600" /> V Gian H�ng BookOwl
                </button>
                {onOpenBookPressSubsite && (
                  <button
                    onClick={() => {
                      setShowShopProfileModal(false);
                      onOpenBookPressSubsite();
                    }}
                    className="py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs text-center transition-all shadow-xs cursor-pointer flex items-center justify-center gap-1.5"
                  >
                    <Globe className="w-3.5 h-3.5 text-emerald-300" /> M BookPress
                  </button>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
