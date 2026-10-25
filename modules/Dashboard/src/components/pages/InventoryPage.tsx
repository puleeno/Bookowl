import React, { useEffect, useState, useMemo } from 'react';
import { Boxes, Plus, FileText, Printer, Search, CheckCircle2, AlertTriangle, DollarSign, Eye, X, Check, RefreshCw, Database, FileSpreadsheet, Edit, Trash2, Scan, Cpu, History, Clock, Radio, SlidersHorizontal } from 'lucide-react';
import { type InventoryBookItem, type InboundReceipt, type InboundReceiptItem, type StockMovementLog, type ApiPlatformConfig, type ApiSyncLog, type SyncDiffItem, type SyncPlatform } from '../../types';
import { EditInventoryBookModal } from '../../components/EditInventoryBookModal';
import { INITIAL_INVENTORY_ITEMS } from '../../data/inventoryData';

interface WarehouseInventoryManagerProps {
  inventoryList: InventoryBookItem[];
  onUpdateInventory: (updatedList: InventoryBookItem[]) => void;
  onToast: (msg: string) => void;
  onOpenBulkInventory?: () => void;
  initialTab?: 'retail' | 'inbound' | 'api_sync' | 'stock_card';
}

// Initial Mock Inbound Receipts (Phiếu Nhập Kho)
const INITIAL_INBOUND_RECEIPTS: InboundReceipt[] = [
  {
    id: 'pnk-1',
    receiptCode: 'PNK-2026-10-042',
    supplierName: 'Nhà Xuất Bản Kim Đồng',
    supplierContact: '024 3943 4730 - kinhdoanh@nxbkimdong.com.vn',
    dateCreated: '05/10/2026 - 09:30',
    dateReceived: '05/10/2026 - 11:15',
    targetWarehouse: 'Kho Tổng TP.HCM (Kệ A1 - A4)',
    status: 'completed',
    subtotalCost: 18500000,
    discountPercent: 10,
    discountAmount: 1850000,
    shippingCost: 150000,
    totalCost: 16800000,
    createdBy: 'Trần Văn Kho (Quản lý kho)',
    notes: 'Nhập lô sách thiếu nhi & manga tái bản quý 4/2026. Đã kiểm đủ 100% không móp góc.',
    items: [
      {
        id: 'pni-1',
        title: 'Thám Tử Lừng Danh Conan (Tập 102 - Bìa Rời)',
        sku: 'KD-CONAN-102',
        barcode: '8935244876512',
        isbn: '978-604-2-28190-1',
        author: 'Gosho Aoyama',
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
        quantityExpected: 150,
        quantityReceived: 150,
        costPrice: 22000,
        retailPrice: 35000,
        shelfLocation: 'Kệ A1-03',
        condition: 'Mới 100%',
      },
      {
        id: 'pni-2',
        title: 'Dế Mèn Phiêu Lưu Ký (Ấn Bản Minh Họa Màu)',
        sku: 'KD-DEMEN-VIP',
        barcode: '8935244899120',
        isbn: '978-604-2-19201-4',
        author: 'Tô Hoài',
        coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
        quantityExpected: 100,
        quantityReceived: 100,
        costPrice: 95000,
        retailPrice: 160000,
        shelfLocation: 'Kệ A2-01',
        condition: 'Mới 100%',
      },
    ],
  },
  {
    id: 'pnk-2',
    receiptCode: 'PNK-2026-10-043',
    supplierName: 'Công Ty CP Phát Hành Sách Fahasa',
    supplierContact: '028 3838 8888 - sales@fahasa.com',
    dateCreated: '06/10/2026 - 08:15',
    targetWarehouse: 'Kho Sách Bán Lẻ (Kệ B1 - B3)',
    status: 'receiving',
    subtotalCost: 12600000,
    discountPercent: 5,
    discountAmount: 630000,
    shippingCost: 80000,
    totalCost: 12050000,
    createdBy: 'Nguyễn Thị Thu (Thủ kho)',
    notes: 'Đang mở kiện kiểm đếm thực tế theo biên bản giao nhận xe tải Fahasa Express.',
    items: [
      {
        id: 'pni-3',
        title: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
        sku: 'TH-ATOMIC-01',
        barcode: '8935251412034',
        isbn: '978-604-56-7890-1',
        author: 'James Clear',
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
        quantityExpected: 50,
        quantityReceived: 38,
        costPrice: 110000,
        retailPrice: 189000,
        shelfLocation: 'Kệ B1-04',
        condition: 'Mới 100%',
      },
      {
        id: 'pni-4',
        title: 'Đắc Nhân Tâm',
        sku: 'TH-DACNHANTAM',
        barcode: '8935251400222',
        isbn: '978-604-58-1234-5',
        author: 'Dale Carnegie',
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
        quantityExpected: 40,
        quantityReceived: 40,
        costPrice: 95000,
        retailPrice: 169000,
        shelfLocation: 'Kệ B2-02',
        condition: 'Mới 100%',
      },
    ],
  },
  {
    id: 'pnk-3',
    receiptCode: 'PNK-2026-10-040',
    supplierName: 'Đơn Vị Thu Gom Sách Cũ Tuyển Chọn HN',
    supplierContact: '0912 345 678 - sachtuyenchon@gmail.com',
    dateCreated: '02/10/2026 - 14:00',
    dateReceived: '02/10/2026 - 16:30',
    targetWarehouse: 'Kho Sách Cũ & Sưu Tầm (Kệ C1)',
    status: 'completed',
    subtotalCost: 8400000,
    totalCost: 8400000,
    createdBy: 'Trần Văn Kho (Quản lý kho)',
    notes: 'Lô sách văn học trước 2000, độ mới trên 90%, đã khử nấm mốc và dán tem bảo quản.',
    items: [
      {
        id: 'pni-5',
        title: 'Harry Potter Trọn Bộ 7 Tập (Bìa Cứng Cũ)',
        sku: 'CU-HP-BIA-CUNG',
        author: 'J.K. Rowling',
        coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
        quantityExpected: 12,
        quantityReceived: 12,
        costPrice: 200000,
        retailPrice: 350000,
        shelfLocation: 'Kệ C1-01',
        condition: '98% Likenew',
      },
    ],
  },
];

// Initial Stock Movement Logs (Thẻ Kho)
const INITIAL_STOCK_LOGS: StockMovementLog[] = [
  {
    id: 'slog-1',
    timestamp: '06/10/2026 10:15',
    bookId: 'item-1',
    bookTitle: 'Atomic Habits - Thay Đổi Tí Hon',
    sku: 'TH-ATOMIC-01',
    type: 'api_sync_in',
    typeName: 'Đồng bộ từ KiotViet API',
    referenceCode: 'SYNC-KV-8812',
    quantityChange: 10,
    previousStock: 18,
    newStock: 28,
    actor: 'KiotViet API Gateway',
    notes: 'Kéo tồn kho từ Chi nhánh Quận 1 qua Webhook tự động.',
  },
  {
    id: 'slog-2',
    timestamp: '06/10/2026 09:40',
    bookId: 'item-2',
    bookTitle: 'Đắc Nhân Tâm',
    sku: 'TH-DACNHANTAM',
    type: 'order_fulfilled',
    typeName: 'Xuất bán đơn hàng BookOwl',
    referenceCode: 'ORD-BO-88412',
    quantityChange: -1,
    previousStock: 46,
    newStock: 45,
    actor: 'Hệ thống tự động',
    notes: 'Trừ kho tự động khi bưu tá GHN lấy hàng thành công.',
  },
  {
    id: 'slog-3',
    timestamp: '05/10/2026 11:15',
    bookId: 'item-3',
    bookTitle: 'Dế Mèn Phiêu Lưu Ký (Màu)',
    sku: 'KD-DEMEN-VIP',
    type: 'inbound_receipt',
    typeName: 'Nhập kho theo phiếu PNK',
    referenceCode: 'PNK-2026-10-042',
    quantityChange: 100,
    previousStock: 12,
    newStock: 112,
    actor: 'Trần Văn Kho',
    notes: 'Hoàn tất nghiệm thu phiếu nhập từ NXB Kim Đồng.',
  },
  {
    id: 'slog-4',
    timestamp: '04/10/2026 16:30',
    bookId: 'item-4',
    bookTitle: 'Tư Duy Nhanh Và Chậm',
    sku: 'TD-NHANH-CHAM',
    type: 'api_sync_in',
    typeName: 'Đồng bộ từ Nhanh.vn ERP',
    referenceCode: 'SYNC-NHANH-994',
    quantityChange: 5,
    previousStock: 20,
    newStock: 25,
    actor: 'Nhanh.vn Webhook',
    notes: 'Đồng bộ cân bằng kho ERP Nhanh.vn.',
  },
  {
    id: 'slog-5',
    timestamp: '03/10/2026 14:00',
    bookId: 'item-5',
    bookTitle: 'Cây Cam Ngọt Của Tôi',
    sku: 'VH-CAM-NGOT',
    type: 'stock_adjustment',
    typeName: 'Kiểm kê cân bằng kho',
    referenceCode: 'KK-2026-Q4-01',
    quantityChange: -2,
    previousStock: 34,
    newStock: 32,
    actor: 'Nguyễn Thị Thu',
    notes: 'Hao hụt rách bìa trong quá trình trưng bày tại hội sách.',
  },
];

// Initial API Platform Configurations (KiotViet, Nhanh.vn, Sapo)
const INITIAL_PLATFORM_CONFIGS: ApiPlatformConfig[] = [
  {
    id: 'kiotviet',
    name: 'KiotViet POS',
    company: 'Công ty CP Phần mềm Citigo',
    logoColor: 'from-blue-600 to-indigo-700',
    status: 'connected',
    lastSyncTime: '10 phút trước (06/10 10:15)',
    clientId: 'KV_PHUONGNAM_STORE_01',
    clientSecret: '••••••••••••••••9f88c',
    apiEndpoint: 'https://public.kiotapi.com/api/v1/products',
    branchName: 'Chi nhánh Quận 1 (Kho Tổng)',
    autoSyncIntervalMinutes: 15,
    syncInventory: true,
    syncPrice: true,
    syncOrders: true,
    linkedSkuCount: 1450,
    webhookUrl: 'https://bookowl.vn/api/webhooks/kiotviet',
    pingLatencyMs: 38,
  },
  {
    id: 'nhanhvn',
    name: 'Nhanh.vn ERP',
    company: 'Công ty CP VNP Group (Nhanh.vn)',
    logoColor: 'from-emerald-600 to-teal-700',
    status: 'connected',
    lastSyncTime: '25 phút trước (06/10 10:00)',
    clientId: 'NHANH_APP_ID_9921',
    clientSecret: '••••••••••••••••77a1b',
    apiEndpoint: 'https://open.nhanh.vn/api/product/search',
    branchName: 'Kho ERP Nhanh.vn - Hà Nội & HCM',
    autoSyncIntervalMinutes: 30,
    syncInventory: true,
    syncPrice: false,
    syncOrders: true,
    linkedSkuCount: 1280,
    webhookUrl: 'https://bookowl.vn/api/webhooks/nhanhvn',
    pingLatencyMs: 42,
  },
  {
    id: 'sapo',
    name: 'Sapo Omnichannel',
    company: 'Công ty CP Công nghệ Sapo',
    logoColor: 'from-amber-600 to-orange-700',
    status: 'connected',
    lastSyncTime: '1 giờ trước (06/10 09:20)',
    clientId: 'SAPO_CLIENT_KEY_552',
    clientSecret: '••••••••••••••••44e21',
    apiEndpoint: 'https://nhasachphuongnam.mysapo.net/admin/products.json',
    branchName: 'Sapo POS - Kho Online',
    autoSyncIntervalMinutes: 60,
    syncInventory: true,
    syncPrice: true,
    syncOrders: false,
    linkedSkuCount: 960,
    webhookUrl: 'https://bookowl.vn/api/webhooks/sapo',
    pingLatencyMs: 45,
  },
];

// Initial API Sync Logs
const INITIAL_SYNC_LOGS: ApiSyncLog[] = [
  {
    id: 'synclog-1',
    timestamp: '06/10/2026 10:15',
    platform: 'kiotviet',
    platformName: 'KiotViet POS',
    action: 'sync_stock',
    status: 'success',
    itemsProcessed: 1450,
    itemsUpdated: 14,
    details: 'Đồng bộ tồn kho 2 chiều thành công. Đã cập nhật 14 SKU có phát sinh bán lẻ tại cửa hàng.',
    payloadSnippet: '{"status": 200, "message": "Success", "branchId": 1024, "updated": 14}',
  },
  {
    id: 'synclog-2',
    timestamp: '06/10/2026 10:00',
    platform: 'nhanhvn',
    platformName: 'Nhanh.vn ERP',
    action: 'sync_stock',
    status: 'success',
    itemsProcessed: 1280,
    itemsUpdated: 8,
    details: 'Nhận Webhook từ Nhanh.vn: 8 sản phẩm thay đổi tồn kho sau khi xuất kho logistics.',
    payloadSnippet: '{"code": 1, "data": {"total": 8, "syncMode": "realtime_webhook"}}',
  },
  {
    id: 'synclog-3',
    timestamp: '06/10/2026 09:20',
    platform: 'sapo',
    platformName: 'Sapo Omnichannel',
    action: 'sync_catalog',
    status: 'success',
    itemsProcessed: 960,
    itemsUpdated: 3,
    details: 'Đã kéo 3 sản phẩm mới từ danh mục Sapo POS vào kho BookOwl.',
  },
];

// Movements data (moved from /dashboard/inventory-movements — Phiếu Nhập/Xuất Kho)
const MOVEMENT_TYPE_LABELS: Record<number, string> = { 1: 'Nhập từ NCC', 2: 'Xuất cho NCC', 3: 'Nhập khác', 4: 'Xuất khác' };
const MOVEMENT_STATUS_LABELS: Record<number, string> = { 0: 'Đã xóa', 1: 'Mới', 2: 'Đã duyệt', 3: 'Hoàn tất' };

interface InventoryMovementRow {
  id: string;
  code: string;
  type: number;
  supplierName: string;
  depotName: string;
  totalQuantity: number;
  totalAmount: number;
  status: number;
  createdAt: string;
}

const MOVEMENTS_DATA: InventoryMovementRow[] = [
  {
    id: 'mov-1',
    code: 'PNK-2026-10-042',
    type: 1,
    supplierName: 'Nhà Xuất Bản Kim Đồng',
    depotName: 'Kho Tổng TP.HCM',
    totalQuantity: 150,
    totalAmount: 16800000,
    status: 3,
    createdAt: '05/10/2026 09:30',
  },
  {
    id: 'mov-2',
    code: 'PNK-2026-10-043',
    type: 1,
    supplierName: 'Công Ty CP Phát Hành Sách Fahasa',
    depotName: 'Kho Sách Bán Lẻ',
    totalQuantity: 90,
    totalAmount: 12050000,
    status: 1,
    createdAt: '06/10/2026 08:15',
  },
  {
    id: 'mov-3',
    code: 'PXK-2026-10-011',
    type: 2,
    supplierName: 'Cổ Phần Phân Hối Sách',
    depotName: 'Kho Tổng TP.HCM',
    totalQuantity: 40,
    totalAmount: 6800000,
    status: 3,
    createdAt: '04/10/2026 16:30',
  },
  {
    id: 'mov-4',
    code: 'PNK-2026-10-040',
    type: 3,
    supplierName: 'Đơn Vị Thu Gom Sách Cũ',
    depotName: 'Kho Sách Cũ',
    totalQuantity: 12,
    totalAmount: 8400000,
    status: 3,
    createdAt: '02/10/2026 14:00',
  },
  {
    id: 'mov-5',
    code: 'PXK-2026-10-009',
    type: 4,
    supplierName: 'Khách lẻ',
    depotName: 'Kho Tổng TP.HCM',
    totalQuantity: 5,
    totalAmount: 425000,
    status: 2,
    createdAt: '01/10/2026 10:45',
  },
];

export const WarehouseInventoryManager: React.FC<WarehouseInventoryManagerProps> = ({
  inventoryList,
  onUpdateInventory,
  onToast,
  initialTab,
}) => {
  // Navigation Tabs: 'retail' (Tồn kho bán lẻ) | 'inbound' (Phiếu Nhập Kho) | 'api_sync' (Đồng bộ API ERP) | 'stock_card' (Thẻ kho)
  const [activeTab, setActiveTab] = useState<'retail' | 'inbound' | 'api_sync' | 'stock_card'>(() => {
    if (initialTab) return initialTab;
    if (typeof window !== 'undefined' && window.location.search) {
      const params = new URLSearchParams(window.location.search);
      const tab = params.get('tab') as 'retail' | 'inbound' | 'api_sync' | 'stock_card' | null;
      if (tab) return tab;
    }
    return 'retail';
  });

  // Search & Filters for Retail
  const [searchQuery, setSearchQuery] = useState('');
  const [categoryFilter] = useState('all');
  const [stockStatusFilter, setStockStatusFilter] = useState<'all' | 'in_stock' | 'low_stock' | 'out_of_stock'>('all');
  const [selectedItemIds, setSelectedItemIds] = useState<string[]>([]);

  // Edit Book Modal State
  const [editingBookItem, setEditingBookItem] = useState<InventoryBookItem | null>(null);
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);

  // Inbound Receipts State
  const [inboundReceipts, setInboundReceipts] = useState<InboundReceipt[]>(INITIAL_INBOUND_RECEIPTS);
  const [showCreateReceiptModal, setShowCreateReceiptModal] = useState(false);
  const [selectedReceiptForView, setSelectedReceiptForView] = useState<InboundReceipt | null>(null);
  const [selectedReceiptForScan, setSelectedReceiptForScan] = useState<InboundReceipt | null>(null);
  const [printReceiptModal, setPrintReceiptModal] = useState<InboundReceipt | null>(null);
  const [selectedPayloadModal, setSelectedPayloadModal] = useState<ApiSyncLog | null>(null);

  // New Receipt Form State
  const [newSupplier, setNewSupplier] = useState('Nhà Xuất Bản Kim Đồng');
  const [newWarehouse, setNewWarehouse] = useState('Kho Tổng TP.HCM (Kệ A1 - A4)');
  const [newReceiptNotes, setNewReceiptNotes] = useState('');
  const [newReceiptLines, setNewReceiptLines] = useState<InboundReceiptItem[]>([
    {
      id: 'line-1',
      title: 'Tư Duy Nhanh Và Chậm',
      sku: 'TD-NHANH-CHAM',
      isbn: '978-604-58-1200-0',
      barcode: '8935251499211',
      author: 'Daniel Kahneman',
      quantityExpected: 30,
      quantityReceived: 30,
      costPrice: 110000,
      retailPrice: 180000,
      shelfLocation: 'Kệ A3-02',
      condition: 'Mới 100%',
    },
  ]);

  // Stock Movement Logs State
  const [stockLogs, setStockLogs] = useState<StockMovementLog[]>(INITIAL_STOCK_LOGS);

  // API Sync State
  const [platformConfigs, setPlatformConfigs] = useState<ApiPlatformConfig[]>(INITIAL_PLATFORM_CONFIGS);
  const [syncLogs, setSyncLogs] = useState<ApiSyncLog[]>(INITIAL_SYNC_LOGS);
  const [activeSyncPlatform, setActiveSyncPlatform] = useState<SyncPlatform>('kiotviet');
  const [syncRunning, setSyncRunning] = useState(false);
  const [syncProgressStep, setSyncProgressStep] = useState<number>(0);
  const [showSyncDiffModal, setShowSyncDiffModal] = useState(false);
  const [showApiConfigModal, setShowApiConfigModal] = useState<ApiPlatformConfig | null>(null);
  const [isPinging, setIsPinging] = useState(false);
  const [pingResult, setPingResult] = useState<string | null>(null);

  // Simulated Sync Diffs (So sánh lệch tồn kho giữa BookOwl và ERP)
  const [syncDiffs, setSyncDiffs] = useState<SyncDiffItem[]>([
    {
      bookId: 'item-1',
      title: 'Atomic Habits - Thay Đổi Tí Hon',
      sku: 'TH-ATOMIC-01',
      localStock: 28,
      remoteStock: 35,
      difference: 7,
      localPrice: 189000,
      remotePrice: 189000,
      status: 'different_stock',
    },
    {
      bookId: 'item-2',
      title: 'Đắc Nhân Tâm',
      sku: 'TH-DACNHANTAM',
      localStock: 45,
      remoteStock: 40,
      difference: -5,
      localPrice: 169000,
      remotePrice: 169000,
      status: 'different_stock',
    },
    {
      bookId: 'item-3',
      title: 'Cây Cam Ngọt Của Tôi',
      sku: 'VH-CAM-NGOT',
      localStock: 32,
      remoteStock: 32,
      difference: 0,
      localPrice: 108000,
      remotePrice: 108000,
      status: 'synced',
    },
    {
      bookId: 'item-4',
      title: 'Nhà Giả Kim (Bìa Cứng Đặc Biệt)',
      sku: 'VH-NHAGIAKIM',
      localStock: 14,
      remoteStock: 25,
      difference: 11,
      localPrice: 135000,
      remotePrice: 135000,
      status: 'different_stock',
    },
  ]);

  // Overall Warehouse Stats
  const warehouseStats = useMemo(() => {
    const totalItems = inventoryList.reduce((acc, cur) => acc + cur.stock, 0);
    const totalCostValue = inventoryList.reduce((acc, cur) => acc + cur.stock * cur.costPrice, 0);
    const totalRetailValue = inventoryList.reduce((acc, cur) => acc + cur.stock * cur.price, 0);
    const lowStockCount = inventoryList.filter((item) => item.stock <= 15).length;
    return { totalItems, totalCostValue, totalRetailValue, lowStockCount };
  }, [inventoryList]);

  // Filtered Retail Inventory
  const filteredRetailInventory = useMemo(() => {
    return inventoryList.filter((item) => {
      const matchSearch =
        item.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
        item.author.toLowerCase().includes(searchQuery.toLowerCase()) ||
        item.sku.toLowerCase().includes(searchQuery.toLowerCase());

      const matchCat = categoryFilter === 'all' || item.tags.some((t) => t.includes(categoryFilter));

      let matchStock = true;
      if (stockStatusFilter === 'in_stock') matchStock = item.stock > 15;
      if (stockStatusFilter === 'low_stock') matchStock = item.stock > 0 && item.stock <= 15;
      if (stockStatusFilter === 'out_of_stock') matchStock = item.stock === 0;

      return matchSearch && matchCat && matchStock;
    });
  }, [inventoryList, searchQuery, categoryFilter, stockStatusFilter]);

  // Handle Quick In-line Stock Adjustment (+ / -)
  const handleAdjustStock = (bookId: string, delta: number) => {
    const item = inventoryList.find((b) => b.id === bookId);
    if (!item) return;
    const newStock = Math.max(0, item.stock + delta);
    const updated = inventoryList.map((b) => (b.id === bookId ? { ...b, stock: newStock } : b));
    onUpdateInventory(updated);

    // Record Stock Card Movement
    const newLog: StockMovementLog = {
      id: `slog-${Date.now()}`,
      timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
      bookId: item.id,
      bookTitle: item.title,
      sku: item.sku,
      type: 'stock_adjustment',
      typeName: 'Điều chỉnh tồn kho nhanh',
      referenceCode: `ADJ-${item.sku}`,
      quantityChange: delta,
      previousStock: item.stock,
      newStock: newStock,
      actor: 'Chủ shop (Minh Anh)',
      notes: delta > 0 ? 'Cộng thêm số lượng trực tiếp tại kệ' : 'Trừ số lượng trực tiếp tại kệ',
    };
    setStockLogs([newLog, ...stockLogs]);
    onToast(`Đã cập nhật tồn kho "${item.title}": ${item.stock} → ${newStock} cuốn!`);
  };

  // Open Edit Book Modal
  const handleOpenEditBook = (book: InventoryBookItem) => {
    setEditingBookItem(book);
    setIsEditModalOpen(true);
  };

  // Save changes from Edit Book Modal
  const handleSaveEditedBook = (updatedItem: InventoryBookItem, originalItem: InventoryBookItem) => {
    const updatedList = inventoryList.map((item) => (item.id === updatedItem.id ? updatedItem : item));
    onUpdateInventory(updatedList);

    // If stock changed, record to stock movement log for audit trail
    if (updatedItem.stock !== originalItem.stock) {
      const diff = updatedItem.stock - originalItem.stock;
      const newLog: StockMovementLog = {
        id: `slog-${Date.now()}`,
        timestamp: new Date().toLocaleString('vi-VN', {
          hour: '2-digit',
          minute: '2-digit',
          day: '2-digit',
          month: '2-digit',
          year: 'numeric',
        }),
        bookId: updatedItem.id,
        bookTitle: updatedItem.title,
        sku: updatedItem.sku,
        type: 'stock_adjustment',
        typeName: 'Kiểm kê & Sửa thông tin sách',
        referenceCode: `EDIT-${updatedItem.sku}`,
        quantityChange: diff,
        previousStock: originalItem.stock,
        newStock: updatedItem.stock,
        actor: 'Chủ shop (Minh Anh)',
        notes: `Cập nhật dữ liệu sách trong kho: tồn kho từ ${originalItem.stock} → ${updatedItem.stock} cuốn`,
      };
      setStockLogs((prev) => [newLog, ...prev]);
    }

    onToast(`Đã cập nhật thông tin sách "${updatedItem.title}" thành công!`);
  };

  // Delete Book from Inventory
  const handleDeleteBookFromInventory = (bookId: string, bookTitle: string) => {
    const updatedList = inventoryList.filter((item) => item.id !== bookId);
    onUpdateInventory(updatedList);
    setSelectedItemIds((prev) => prev.filter((id) => id !== bookId));
    onToast(`Đã xóa sách "${bookTitle}" khỏi kho hàng!`);
  };

  // Submit and Create New Inbound Receipt (Tạo Phiếu Nhập Kho)
  const handleSaveInboundReceipt = (status: 'draft' | 'completed' = 'completed') => {
    if (newReceiptLines.length === 0) {
      onToast('Vui lòng thêm ít nhất 1 đầu sách vào phiếu nhập!');
      return;
    }

    const subtotal = newReceiptLines.reduce((acc, l) => acc + l.quantityReceived * l.costPrice, 0);
    const newReceipt: InboundReceipt = {
      id: `pnk-${Date.now()}`,
      receiptCode: `PNK-2026-10-${String(inboundReceipts.length + 44).padStart(3, '0')}`,
      supplierName: newSupplier,
      dateCreated: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
      dateReceived: status === 'completed' ? new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }) : undefined,
      targetWarehouse: newWarehouse,
      status: status,
      subtotalCost: subtotal,
      totalCost: subtotal,
      createdBy: 'Chủ shop (Minh Anh)',
      notes: newReceiptNotes || 'Phiếu nhập kho định kỳ tại BookOwl Warehouse.',
      items: newReceiptLines,
    };

    setInboundReceipts([newReceipt, ...inboundReceipts]);
    setShowCreateReceiptModal(false);

    // If completed, automatically inject into inventoryList and record Stock Movements
    if (status === 'completed') {
      let updatedInv = [...inventoryList];
      const newLogs: StockMovementLog[] = [];

      newReceiptLines.forEach((line) => {
        const existingIdx = updatedInv.findIndex((b) => b.sku === line.sku || b.title === line.title);
        if (existingIdx >= 0) {
          const oldStock = updatedInv[existingIdx].stock;
          const addedStock = line.quantityReceived;
          updatedInv[existingIdx] = {
            ...updatedInv[existingIdx],
            stock: oldStock + addedStock,
            costPrice: line.costPrice,
            location: line.shelfLocation || updatedInv[existingIdx].location,
          };
          newLogs.push({
            id: `slog-${Date.now()}-${line.sku}`,
            timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
            bookId: updatedInv[existingIdx].id,
            bookTitle: line.title,
            sku: line.sku,
            type: 'inbound_receipt',
            typeName: 'Nhập kho theo phiếu PNK',
            referenceCode: newReceipt.receiptCode,
            quantityChange: addedStock,
            previousStock: oldStock,
            newStock: oldStock + addedStock,
            actor: 'Chủ shop (Minh Anh)',
            notes: `Nhập từ nhà cung cấp: ${newSupplier}`,
          });
        } else {
          // Add brand new product to retail inventory
          const newItem: InventoryBookItem = {
            id: `inv-${Date.now()}-${Math.random().toString(36).substring(2, 6)}`,
            sku: line.sku,
            title: line.title,
            author: line.author || 'Tác giả mới',
            coverImage: line.coverImage || 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
            price: line.retailPrice || Math.round(line.costPrice * 1.6),
            costPrice: line.costPrice,
            stock: line.quantityReceived,
            location: line.shelfLocation || 'Kệ Mới',
            tags: ['Sách Mới Nhập'],
            barcode: line.barcode,
            isbn: line.isbn,
          };
          updatedInv.push(newItem);
          newLogs.push({
            id: `slog-${Date.now()}-${line.sku}`,
            timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
            bookId: newItem.id,
            bookTitle: newItem.title,
            sku: newItem.sku,
            type: 'inbound_receipt',
            typeName: 'Nhập kho đầu sách mới',
            referenceCode: newReceipt.receiptCode,
            quantityChange: line.quantityReceived,
            previousStock: 0,
            newStock: line.quantityReceived,
            actor: 'Chủ shop (Minh Anh)',
            notes: `Khởi tạo đầu sách mới từ phiếu nhập: ${newReceipt.receiptCode}`,
          });
        }
      });

      onUpdateInventory(updatedInv);
      setStockLogs([...newLogs, ...stockLogs]);
      onToast(`Tạo thành công & Đã nhập kho phiếu [${newReceipt.receiptCode}] (+${newReceiptLines.reduce((a, b) => a + b.quantityReceived, 0)} cuốn)!`);
    } else {
      onToast(`Đã lưu nháp Phiếu Nhập Kho [${newReceipt.receiptCode}]!`);
    }
  };

  // Confirm Receipt from Scanned Inbound Modal
  const handleConfirmReceivingReceipt = (receipt: InboundReceipt) => {
    const updatedReceipts = inboundReceipts.map((r) =>
      r.id === receipt.id
        ? {
            ...r,
            status: 'completed' as const,
            dateReceived: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
          }
        : r
    );
    setInboundReceipts(updatedReceipts);
    setSelectedReceiptForScan(null);

    // Apply stock additions
    let updatedInv = [...inventoryList];
    const newLogs: StockMovementLog[] = [];

    receipt.items.forEach((line) => {
      const idx = updatedInv.findIndex((b) => b.sku === line.sku || b.title === line.title);
      if (idx >= 0) {
        const oldStock = updatedInv[idx].stock;
        const addCount = line.quantityReceived;
        updatedInv[idx] = {
          ...updatedInv[idx],
          stock: oldStock + addCount,
        };
        newLogs.push({
          id: `slog-sc-${Date.now()}-${line.sku}`,
          timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
          bookId: updatedInv[idx].id,
          bookTitle: line.title,
          sku: line.sku,
          type: 'inbound_receipt',
          typeName: 'Nghiệm thu kiểm hàng quét Barcode',
          referenceCode: receipt.receiptCode,
          quantityChange: addCount,
          previousStock: oldStock,
          newStock: oldStock + addCount,
          actor: 'Thủ kho (Quét Barcode)',
          notes: `Đã kiểm đủ ${line.quantityReceived}/${line.quantityExpected} cuốn thực tế.`,
        });
      }
    });

    onUpdateInventory(updatedInv);
    setStockLogs([...newLogs, ...stockLogs]);
    onToast(`Đã nghiệm thu kiểm hàng & nhập kho hoàn tất phiếu [${receipt.receiptCode}]!`);
  };

  // Run Real Interactive Bi-Directional API Sync
  const handleTriggerSyncNow = (platform: SyncPlatform) => {
    setActiveSyncPlatform(platform);
    setSyncRunning(true);
    setSyncProgressStep(1);

    // Prepare platform-specific live diffs
    if (platform === 'nhanhvn') {
      setSyncDiffs([
        {
          bookId: 'item-1',
          title: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
          sku: 'TH-ATOMIC-01',
          localStock: 28,
          remoteStock: 34,
          difference: 6,
          localPrice: 189000,
          remotePrice: 189000,
          status: 'different_stock',
        },
        {
          bookId: 'item-2',
          title: 'Đắc Nhân Tâm',
          sku: 'TH-DACNHANTAM',
          localStock: 45,
          remoteStock: 45,
          difference: 0,
          localPrice: 169000,
          remotePrice: 169000,
          status: 'synced',
        },
        {
          bookId: 'item-4',
          title: 'Tư Duy Nhanh Và Chậm (Ấn Bản 2026)',
          sku: 'TD-NHANH-CHAM',
          localStock: 25,
          remoteStock: 32,
          difference: 7,
          localPrice: 180000,
          remotePrice: 180000,
          status: 'different_stock',
        },
        {
          bookId: 'item-5',
          title: 'Cây Cam Ngọt Của Tôi',
          sku: 'VH-CAM-NGOT',
          localStock: 32,
          remoteStock: 28,
          difference: -4,
          localPrice: 108000,
          remotePrice: 108000,
          status: 'different_stock',
        },
      ]);
    } else if (platform === 'sapo') {
      setSyncDiffs([
        {
          bookId: 'item-2',
          title: 'Đắc Nhân Tâm',
          sku: 'TH-DACNHANTAM',
          localStock: 45,
          remoteStock: 52,
          difference: 7,
          localPrice: 169000,
          remotePrice: 169000,
          status: 'different_stock',
        },
        {
          bookId: 'item-3',
          title: 'Dế Mèn Phiêu Lưu Ký (Minh Họa Màu)',
          sku: 'KD-DEMEN-VIP',
          localStock: 112,
          remoteStock: 98,
          difference: -14,
          localPrice: 160000,
          remotePrice: 160000,
          status: 'different_stock',
        },
        {
          bookId: 'item-1',
          title: 'Atomic Habits - Thay Đổi Tí Hon',
          sku: 'TH-ATOMIC-01',
          localStock: 28,
          remoteStock: 28,
          difference: 0,
          localPrice: 189000,
          remotePrice: 189000,
          status: 'synced',
        },
      ]);
    } else {
      // KiotViet POS
      setSyncDiffs([
        {
          bookId: 'item-1',
          title: 'Atomic Habits - Thay Đổi Tí Hon',
          sku: 'TH-ATOMIC-01',
          localStock: 28,
          remoteStock: 35,
          difference: 7,
          localPrice: 189000,
          remotePrice: 189000,
          status: 'different_stock',
        },
        {
          bookId: 'item-2',
          title: 'Đắc Nhân Tâm',
          sku: 'TH-DACNHANTAM',
          localStock: 45,
          remoteStock: 40,
          difference: -5,
          localPrice: 169000,
          remotePrice: 169000,
          status: 'different_stock',
        },
        {
          bookId: 'item-3',
          title: 'Cây Cam Ngọt Của Tôi',
          sku: 'VH-CAM-NGOT',
          localStock: 32,
          remoteStock: 32,
          difference: 0,
          localPrice: 108000,
          remotePrice: 108000,
          status: 'synced',
        },
        {
          bookId: 'item-4',
          title: 'Nhà Giả Kim (Bìa Cứng Đặc Biệt)',
          sku: 'VH-NHAGIAKIM',
          localStock: 14,
          remoteStock: 25,
          difference: 11,
          localPrice: 135000,
          remotePrice: 135000,
          status: 'different_stock',
        },
      ]);
    }

    // Step 1: Connect API Gateway
    setTimeout(() => {
      setSyncProgressStep(2); // Fetch remote catalog
      setTimeout(() => {
        setSyncProgressStep(3); // Analyze diffs
        setTimeout(() => {
          setSyncProgressStep(4); // Ready to view diffs
          setSyncRunning(false);
          setShowSyncDiffModal(true);
        }, 700);
      }, 700);
    }, 600);
  };

  // Apply Sync Diffs into Local Inventory
  const handleApplySyncUpdates = () => {
    let updatedInv = [...inventoryList];
    let updatedCount = 0;
    const newLogs: StockMovementLog[] = [];
    const currentPlatformName = platformConfigs.find((p) => p.id === activeSyncPlatform)?.name || 'KiotViet';

    syncDiffs.forEach((diff) => {
      if (diff.status === 'different_stock') {
        const idx = updatedInv.findIndex((b) => b.id === diff.bookId || b.sku === diff.sku);
        if (idx >= 0) {
          const oldStock = updatedInv[idx].stock;
          const targetStock = diff.remoteStock;
          const change = targetStock - oldStock;
          updatedInv[idx] = {
            ...updatedInv[idx],
            stock: targetStock,
            lastSyncTime: 'Vừa xong',
          };
          updatedCount++;

          newLogs.push({
            id: `slog-sync-${Date.now()}-${diff.sku}`,
            timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
            bookId: diff.bookId,
            bookTitle: diff.title,
            sku: diff.sku,
            type: 'api_sync_in',
            typeName: `Đồng bộ từ ${currentPlatformName}`,
            referenceCode: `SYNC-${activeSyncPlatform.toUpperCase()}-${Math.floor(1000 + Math.random() * 9000)}`,
            quantityChange: change,
            previousStock: oldStock,
            newStock: targetStock,
            actor: `${currentPlatformName} API Gateway`,
            notes: `Cập nhật cân bằng kho tự động từ ${currentPlatformName} (${oldStock} → ${targetStock} cuốn)`,
          });
        }
      }
    });

    onUpdateInventory(updatedInv);
    setStockLogs([...newLogs, ...stockLogs]);

    // Record Sync Log
    const newSyncLog: ApiSyncLog = {
      id: `synclog-${Date.now()}`,
      timestamp: new Date().toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric' }),
      platform: activeSyncPlatform,
      platformName: currentPlatformName,
      action: 'sync_stock',
      status: 'success',
      itemsProcessed: 1450,
      itemsUpdated: updatedCount,
      details: `Đồng bộ thành công. Đã cân bằng số lượng tồn kho cho ${updatedCount} đầu sách theo ${currentPlatformName}.`,
      payloadSnippet: JSON.stringify({
        status: 200,
        platform: activeSyncPlatform,
        timestamp: new Date().toISOString(),
        updatedCount,
        appliedDiffs: syncDiffs.filter((d) => d.status === 'different_stock').map((d) => ({ sku: d.sku, newStock: d.remoteStock })),
      }, null, 2),
    };
    setSyncLogs([newSyncLog, ...syncLogs]);

    // Update Platform config last sync time
    setPlatformConfigs((prev) =>
      prev.map((p) =>
        p.id === activeSyncPlatform
          ? { ...p, lastSyncTime: 'Vừa xong', pingLatencyMs: Math.floor(30 + Math.random() * 20) }
          : p
      )
    );

    setShowSyncDiffModal(false);
    onToast(`Đã đồng bộ thành công tồn kho từ ${currentPlatformName}! Đã cập nhật ${updatedCount} đầu sách.`);
  };

  // Test Ping Connection
  const handleTestPing = (cfg: ApiPlatformConfig) => {
    setIsPinging(true);
    setPingResult(null);
    setTimeout(() => {
      setIsPinging(false);
      const latency = Math.floor(28 + Math.random() * 25);
      setPingResult(`Kết nối thành công! HTTP 200 OK • Thời gian phản hồi: ${latency}ms • Token hợp lệ.`);
      onToast(`Ping ${cfg.name} thành công (${latency}ms)!`);
    }, 900);
  };

  return (
    <div className="space-y-4 max-w-7xl mx-auto">
      {/* =========================================================================
          TOP STATS SUMMARY CARDS (TRÁI TIM QUẢN LÝ KHO)
         ========================================================================= */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {/* Card 1: Tổng Giá Trị Tồn Kho */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1 relative overflow-hidden">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Tổng Giá Trị Kho</span>
            <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
              <DollarSign className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-black text-slate-900 tabular-nums">
            {(warehouseStats.totalRetailValue / 1000000).toFixed(1)} Triệu đ
          </p>
          <p className="text-[10px] text-slate-500 font-medium">
            Giá vốn ước tính: <span className="font-bold text-slate-700">{(warehouseStats.totalCostValue / 1000000).toFixed(1)} Triệu đ</span>
          </p>
          <div className="absolute top-0 right-0 w-24 h-24 bg-blue-500/5 rounded-full blur-2xl pointer-events-none" />
        </div>

        {/* Card 2: Tổng Đầu Sách & Số Lượng */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-1 relative overflow-hidden">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Tổng Sách Tồn Kho</span>
            <div className="p-2 rounded-xl bg-indigo-50 text-indigo-600">
              <Boxes className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-black text-slate-900 tabular-nums">
            {warehouseStats.totalItems.toLocaleString('vi-VN')} cuốn
          </p>
          <p className="text-[10px] text-indigo-600 font-semibold flex items-center gap-1">
            <Check className="w-3 h-3" />
            <span>{inventoryList.length} đầu sách SKU đang quản lý</span>
          </p>
        </div>

        {/* Card 3: Cảnh Báo Tồn Kho Thấp */}
        <div
          onClick={() => {
            setActiveTab('retail');
            setStockStatusFilter('low_stock');
          }}
          className="p-4 rounded-2xl bg-white border border-amber-200 shadow-2xs space-y-1 cursor-pointer hover:border-amber-400 transition-colors relative overflow-hidden"
        >
          <div className="flex items-center justify-between text-amber-700">
            <span className="text-xs font-bold">Cảnh Báo Hết Hàng</span>
            <div className="p-2 rounded-xl bg-amber-50 text-amber-600">
              <AlertTriangle className="w-4 h-4" />
            </div>
          </div>
          <p className="text-xl font-black text-amber-900 tabular-nums">
            {warehouseStats.lowStockCount} đầu sách
          </p>
          <p className="text-[10px] text-amber-700 font-medium flex items-center gap-1">
            <span>≤ 15 cuốn · Bấm để xem danh sách cần nhập</span>
          </p>
        </div>

        {/* Card 4: Trạng Thái Đồng Bộ API ERP */}
        <div
          onClick={() => setActiveTab('api_sync')}
          className="p-4 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-2xs space-y-1 cursor-pointer hover:opacity-95 transition-all"
        >
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold text-emerald-100 flex items-center gap-1">
              <Cpu className="w-3.5 h-3.5" /> API Sync Gateway
            </span>
            <span className="w-2.5 h-2.5 rounded-full bg-emerald-300 animate-ping" />
          </div>
          <p className="text-xl font-black tracking-tight flex items-center gap-1.5">
            <span>KiotViet & Nhanh</span>
          </p>
          <p className="text-[10px] text-emerald-100 flex items-center justify-between">
            <span>3 cổng API đang hoạt động</span>
            <span className="underline font-bold">Chi tiết →</span>
          </p>
        </div>
      </div>

      {/* =========================================================================
          MAIN NAVIGATION SUB-TABS (4 CHỨC NĂNG KHO TRỌNG YẾU)
         ========================================================================= */}
      <div className="bg-white p-2 sm:p-2.5 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div className="flex items-center gap-1 overflow-x-auto no-scrollbar">
          <button
            onClick={() => setActiveTab('retail')}
            className={`px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all flex items-center gap-1.5 cursor-pointer ${
              activeTab === 'retail'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
            }`}
          >
            <Boxes className="w-4 h-4" />
            <span>Tồn Kho Bán Lẻ ({inventoryList.length})</span>
          </button>

          <button
            onClick={() => setActiveTab('inbound')}
            className={`px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all flex items-center gap-1.5 cursor-pointer relative ${
              activeTab === 'inbound'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
            }`}
          >
            <FileText className="w-4 h-4 text-emerald-400" />
            <span>Phiếu Nhập Kho PNK ({inboundReceipts.length})</span>
            {inboundReceipts.some((r) => r.status === 'receiving') && (
              <span className="w-2 h-2 rounded-full bg-amber-500 animate-pulse" />
            )}
          </button>

          <button
            onClick={() => setActiveTab('api_sync')}
            className={`px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all flex items-center gap-1.5 cursor-pointer relative ${
              activeTab === 'api_sync'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
            }`}
          >
            <RefreshCw className="w-4 h-4 text-cyan-300" />
            <span>Đồng Bộ API (Nhanh/Sapo/KiotViet)</span>
            <span className="text-[9px] bg-emerald-500 text-white font-extrabold px-1.5 py-0.2 rounded-full">
              LIVE
            </span>
          </button>

          <button
            onClick={() => setActiveTab('stock_card')}
            className={`px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all flex items-center gap-1.5 cursor-pointer ${
              activeTab === 'stock_card'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
            }`}
          >
            <History className="w-4 h-4" />
            <span>Thẻ Kho & Lịch Sử Biến Động</span>
          </button>
        </div>

        {/* Right Action: Inbound Shortcut Button */}
        <div className="flex items-center gap-2 flex-shrink-0">
          <button
            onClick={() => setShowCreateReceiptModal(true)}
            className="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer"
          >
            <Plus className="w-4 h-4" />
            <span>Tạo Phiếu Nhập Kho</span>
          </button>
        </div>
      </div>

      {/* =========================================================================
          TAB 1: TỒN KHO BÁN LẺ (RETAIL INVENTORY)
         ========================================================================= */}
      {activeTab === 'retail' && (
        <div className="space-y-3.5 animate-in fade-in duration-200">
          {/* Action & Filter Toolbar */}
          <div className="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
            {/* Quick Actions */}
            <div className="flex flex-wrap items-center gap-2">
              <button
                onClick={() => setShowCreateReceiptModal(true)}
                className="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-4 h-4" /> Nhập Sách Vào Kho
              </button>

              <button
                onClick={() => handleTriggerSyncNow('kiotviet')}
                className="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl flex items-center gap-1.5 cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5 text-blue-600" /> Đồng Bộ KiotViet
              </button>

              <button
                onClick={() => handleTriggerSyncNow('nhanhvn')}
                className="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl flex items-center gap-1.5 cursor-pointer"
              >
                <Database className="w-3.5 h-3.5 text-emerald-600" /> Đồng Bộ Nhanh.vn
              </button>

              <button
                onClick={() => onToast('Đã xuất file kiểm kê Excel thành công!')}
                className="px-3 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl flex items-center gap-1.5 cursor-pointer shadow-2xs"
              >
                <FileSpreadsheet className="w-4 h-4 text-emerald-600" /> Xuất Excel
              </button>
            </div>

            {/* Search Input */}
            <div className="relative flex-1 sm:max-w-xs">
              <Search className="w-3.5 h-3.5 absolute left-3 top-2.5 text-slate-400" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Tìm tên sách, SKU, mã vạch..."
                className="w-full pl-8 pr-3 py-2 bg-white rounded-xl border border-slate-200 text-xs text-slate-900 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
              />
            </div>
          </div>

          {/* Filter Pills */}
          <div className="flex flex-wrap items-center gap-2 p-2 bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
            <span className="text-slate-400 text-[11px] font-bold uppercase tracking-wider mr-1">Lọc trạng thái:</span>
            {[
              { id: 'all', label: 'Tất cả' },
              { id: 'in_stock', label: 'Còn hàng (>15)' },
              { id: 'low_stock', label: '⚠️ Sắp hết (≤15)' },
              { id: 'out_of_stock', label: 'Hết hàng (0)' },
            ].map((st) => (
              <button
                key={st.id}
                onClick={() => setStockStatusFilter(st.id as any)}
                className={`px-2.5 py-1 rounded-lg transition-colors cursor-pointer ${
                  stockStatusFilter === st.id ? 'bg-blue-600 text-white font-bold' : 'hover:bg-slate-100 text-slate-600'
                }`}
              >
                {st.label}
              </button>
            ))}
          </div>

          {/* Bulk Selection Action Bar */}
          {selectedItemIds.length > 0 && (
            <div className="flex flex-wrap items-center justify-between gap-2 p-3 bg-blue-50/90 border border-blue-200 rounded-2xl text-xs text-blue-900 shadow-xs animate-in fade-in">
              <div className="flex items-center gap-2">
                <CheckCircle2 className="w-4 h-4 text-blue-600 flex-shrink-0" />
                <span className="font-bold">Đã chọn {selectedItemIds.length} cuốn sách trong kho</span>
              </div>
              <div className="flex items-center gap-2">
                {selectedItemIds.length === 1 && (
                  <button
                    onClick={() => {
                      const selectedBook = inventoryList.find((b) => b.id === selectedItemIds[0]);
                      if (selectedBook) handleOpenEditBook(selectedBook);
                    }}
                    className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl flex items-center gap-1.5 cursor-pointer shadow-xs transition-colors"
                  >
                    <Edit className="w-3.5 h-3.5" />
                    <span>Sửa Thông Tin Sách Này</span>
                  </button>
                )}
                <button
                  onClick={() => {
                    if (confirm(`Bạn có chắc muốn xóa ${selectedItemIds.length} sách đã chọn khỏi kho?`)) {
                      const updated = inventoryList.filter((b) => !selectedItemIds.includes(b.id));
                      onUpdateInventory(updated);
                      setSelectedItemIds([]);
                      onToast(`Đã xóa ${selectedItemIds.length} cuốn sách khỏi kho!`);
                    }
                  }}
                  className="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl border border-rose-200 flex items-center gap-1.5 cursor-pointer transition-colors"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  <span>Xóa Khỏi Kho ({selectedItemIds.length})</span>
                </button>
                <button
                  onClick={() => setSelectedItemIds([])}
                  className="px-2.5 py-1.5 text-slate-500 hover:text-slate-800 font-semibold cursor-pointer transition-colors"
                >
                  Bỏ chọn
                </button>
              </div>
            </div>
          )}

          {/* Table */}
          <div className="rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-xs">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                  <tr>
                    <th className="p-3 w-10 text-center">
                      <input
                        type="checkbox"
                        checked={selectedItemIds.length === filteredRetailInventory.length && filteredRetailInventory.length > 0}
                        onChange={(e) => {
                          if (e.target.checked) setSelectedItemIds(filteredRetailInventory.map((i) => i.id));
                          else setSelectedItemIds([]);
                        }}
                        className="w-4 h-4 rounded text-blue-600 focus:ring-blue-500"
                      />
                    </th>
                    <th className="p-3">Sản Phẩm & Mã SKU</th>
                    <th className="p-3">Giá Bán / Giá Vốn</th>
                    <th className="p-3 text-center">Tồn Kho Hiện Tại</th>
                    <th className="p-3">Vị Trí Kệ</th>
                    <th className="p-3">Đồng Bộ ERP</th>
                    <th className="p-3 text-center w-48">Thao Tác Quản Lý</th>
                  </tr>
                </thead>

                <tbody className="divide-y divide-slate-100">
                  {filteredRetailInventory.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="p-8 text-center text-slate-400 font-semibold">
                        Không tìm thấy đầu sách nào phù hợp.
                      </td>
                    </tr>
                  ) : (
                    filteredRetailInventory.map((item) => {
                      const isLow = item.stock <= 15;
                      const isOut = item.stock === 0;
                      return (
                        <tr key={item.id} className="hover:bg-blue-50/40 transition-colors">
                          <td className="p-3 text-center">
                            <input
                              type="checkbox"
                              checked={selectedItemIds.includes(item.id)}
                              onChange={(e) => {
                                if (e.target.checked) setSelectedItemIds([...selectedItemIds, item.id]);
                                else setSelectedItemIds(selectedItemIds.filter((id) => id !== item.id));
                              }}
                              className="w-4 h-4 rounded text-blue-600"
                            />
                          </td>

                          <td className="p-3">
                            <div
                              onClick={() => handleOpenEditBook(item)}
                              className="flex items-center space-x-3 cursor-pointer group"
                              title="Nhấp để chỉnh sửa thông tin sách"
                            >
                              <img
                                src={item.coverImage}
                                alt={item.title}
                                className="w-10 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs flex-shrink-0 group-hover:ring-2 group-hover:ring-blue-400 transition-all"
                              />
                              <div className="space-y-0.5 min-w-0">
                                <h4 className="font-bold text-slate-900 text-xs leading-tight line-clamp-1 group-hover:text-blue-600 transition-colors flex items-center gap-1">
                                  <span>{item.title}</span>
                                  <Edit className="w-3 h-3 text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0" />
                                </h4>
                                <p className="text-[10px] text-slate-500 font-medium">
                                  {item.author} · SKU: <span className="font-mono font-bold text-slate-700">{item.sku}</span>
                                </p>
                                <div className="flex flex-wrap gap-1 pt-0.5">
                                  {item.tags.map((t, idx) => (
                                    <span key={idx} className="text-[9px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-bold">
                                      {t}
                                    </span>
                                  ))}
                                </div>
                              </div>
                            </div>
                          </td>

                          <td className="p-3 whitespace-nowrap">
                            <p className="font-black text-slate-900 text-xs tabular-nums">
                              {item.price.toLocaleString('vi-VN')}đ
                            </p>
                            <p className="text-[10px] text-slate-400 font-medium tabular-nums">
                              Vốn: {item.costPrice.toLocaleString('vi-VN')}đ
                            </p>
                          </td>

                          <td className="p-3 text-center whitespace-nowrap">
                            <span
                              className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-black tabular-nums shadow-2xs ${
                                isOut
                                  ? 'bg-rose-100 text-rose-700 border border-rose-300'
                                  : isLow
                                  ? 'bg-amber-100 text-amber-800 border border-amber-300'
                                  : 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                              }`}
                            >
                              {item.stock} cuốn
                            </span>
                          </td>

                          <td className="p-3 whitespace-nowrap">
                            <span className="font-mono text-xs font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-lg border border-slate-200">
                              {item.location}
                            </span>
                          </td>

                          <td className="p-3 whitespace-nowrap">
                            <span className="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200/80">
                              <CheckCircle2 className="w-3 h-3 text-emerald-600" />
                              <span>Đã sync KiotViet</span>
                            </span>
                          </td>

                          {/* Action Adjust buttons & Edit */}
                          <td className="p-3 text-center whitespace-nowrap">
                            <div className="flex items-center justify-center space-x-1.5">
                              <button
                                onClick={() => handleOpenEditBook(item)}
                                className="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs flex items-center gap-1 transition-all cursor-pointer shadow-2xs border border-blue-200/60"
                                title="Chỉnh sửa thông tin chi tiết của sách (Tên, Giá, Tồn kho, Kệ, SKU...)"
                              >
                                <Edit className="w-3.5 h-3.5" />
                                <span>Sửa</span>
                              </button>
                              <div className="w-px h-4 bg-slate-200"></div>
                              <button
                                onClick={() => handleAdjustStock(item.id, -1)}
                                className="w-7 h-7 rounded-lg bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 font-bold flex items-center justify-center transition-colors cursor-pointer text-xs"
                                title="Giảm 1 cuốn"
                              >
                                -
                              </button>
                              <button
                                onClick={() => handleAdjustStock(item.id, 1)}
                                className="w-7 h-7 rounded-lg bg-slate-100 hover:bg-emerald-100 text-slate-700 hover:text-emerald-700 font-bold flex items-center justify-center transition-colors cursor-pointer text-xs"
                                title="Tăng 1 cuốn"
                              >
                                +
                              </button>
                              <button
                                onClick={() => handleAdjustStock(item.id, 10)}
                                className="px-1.5 h-7 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-bold text-[10px] flex items-center justify-center transition-colors cursor-pointer"
                                title="Nhập thêm 10 cuốn"
                              >
                                +10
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
          </div>
        </div>
      )}

      {/* =========================================================================
          TAB 2: QUY TRÌNH NHẬP KHO (INBOUND RECEIPTS - PNK)
         ========================================================================= */}
      {activeTab === 'inbound' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          {/* Top Banner explaining the rigorous workflow */}
          <div className="p-4 bg-gradient-to-r from-emerald-700 to-teal-800 text-white rounded-2xl flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 shadow-md">
            <div className="flex items-center space-x-3">
              <div className="p-3 bg-white/20 rounded-xl flex-shrink-0">
                <FileText className="w-6 h-6 text-emerald-200" />
              </div>
              <div>
                <h3 className="text-sm font-black tracking-tight">Quy Trình Quản Lý & Lập Phiếu Nhập Kho (Inbound PNK)</h3>
                <p className="text-xs text-emerald-100 mt-0.5">
                  Kiểm soát dòng hàng từ NXB & NCC · Quét Barcode nghiệm thu thực tế · Tự động tăng tồn kho & ghi Thẻ kho.
                </p>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <button
                onClick={() => setShowCreateReceiptModal(true)}
                className="px-4 py-2 bg-white text-emerald-800 hover:bg-emerald-50 font-bold text-xs rounded-xl shadow-xs transition-transform active:scale-95 flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
              >
                <Plus className="w-4 h-4 text-emerald-700" /> Lập Phiếu Nhập Mới
              </button>
            </div>
          </div>

          {/* List of Inbound Receipts */}
          <div className="rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-xs">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                  <tr>
                    <th className="p-3">Mã Phiếu & Ngày Lập</th>
                    <th className="p-3">Nhà Cung Cấp / Đối Tác</th>
                    <th className="p-3">Kho Đích & Kệ</th>
                    <th className="p-3 text-center">Số Lượng Nhập</th>
                    <th className="p-3">Tổng Tiền Hàng</th>
                    <th className="p-3 text-center">Trạng Thái</th>
                    <th className="p-3 text-center w-40">Thao Tác</th>
                  </tr>
                </thead>

                <tbody className="divide-y divide-slate-100">
                  {inboundReceipts.map((rc) => {
                    const totalQty = rc.items.reduce((acc, l) => acc + l.quantityReceived, 0);
                    return (
                      <tr key={rc.id} className="hover:bg-slate-50/70 transition-colors">
                        <td className="p-3">
                          <span className="font-mono font-black text-blue-600 text-xs block">
                            {rc.receiptCode}
                          </span>
                          <span className="text-[10px] text-slate-400 font-medium">
                            {rc.dateCreated}
                          </span>
                        </td>

                        <td className="p-3">
                          <p className="font-bold text-slate-900 text-xs">{rc.supplierName}</p>
                          <p className="text-[10px] text-slate-500 font-medium">{rc.supplierContact}</p>
                        </td>

                        <td className="p-3">
                          <p className="font-medium text-slate-800 text-xs">{rc.targetWarehouse}</p>
                          <p className="text-[10px] text-slate-400">Người lập: {rc.createdBy}</p>
                        </td>

                        <td className="p-3 text-center">
                          <span className="font-black text-slate-900 text-xs tabular-nums">
                            {totalQty} cuốn
                          </span>
                          <span className="text-[10px] text-slate-400 block">
                            ({rc.items.length} đầu sách)
                          </span>
                        </td>

                        <td className="p-3 whitespace-nowrap">
                          <span className="font-black text-emerald-700 text-xs tabular-nums block">
                            {rc.totalCost.toLocaleString('vi-VN')}đ
                          </span>
                          {rc.discountAmount ? (
                            <span className="text-[9px] text-slate-400">CK: -{rc.discountAmount.toLocaleString('vi-VN')}đ</span>
                          ) : null}
                        </td>

                        <td className="p-3 text-center whitespace-nowrap">
                          {rc.status === 'completed' ? (
                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                              <CheckCircle2 className="w-3 h-3 text-emerald-600" /> Đã Nhập Kho
                            </span>
                          ) : rc.status === 'receiving' ? (
                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300 animate-pulse">
                              <Scan className="w-3 h-3 text-amber-600" /> Đang Kiểm Hàng
                            </span>
                          ) : (
                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                              <Clock className="w-3 h-3 text-slate-500" /> Lưu Nháp
                            </span>
                          )}
                        </td>

                        <td className="p-3 text-center whitespace-nowrap">
                          <div className="flex items-center justify-center space-x-1.5">
                            {/* If receiving, provide Barcode Scan action */}
                            {rc.status === 'receiving' ? (
                              <button
                                onClick={() => setSelectedReceiptForScan(rc)}
                                className="px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-xl flex items-center gap-1 shadow-xs cursor-pointer"
                                title="Quét Barcode nghiệm thu"
                              >
                                <Scan className="w-3.5 h-3.5" /> Quét Barcode
                              </button>
                            ) : null}

                            {/* View details */}
                            <button
                              onClick={() => setSelectedReceiptForView(rc)}
                              className="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 cursor-pointer"
                              title="Xem chi tiết phiếu nhập"
                            >
                              <Eye className="w-3.5 h-3.5" />
                            </button>

                            {/* Print Receipt */}
                            <button
                              onClick={() => setPrintReceiptModal(rc)}
                              className="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 cursor-pointer"
                              title="In phiếu nhập kho chuẩn"
                            >
                              <Printer className="w-3.5 h-3.5 text-blue-600" />
                            </button>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          TAB 2 (CONT): PHIẾU NHẬP KHO - BẢNG BIẾN ĐỘNG TỒN KHO (moved from /dashboard/inventory-movements)
         ========================================================================= */}
      {activeTab === 'inbound' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          <div className="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div className="p-3.5 border-b border-slate-100 flex items-center justify-between">
              <div className="flex items-center space-x-2">
                <History className="w-4 h-4 text-blue-600" />
                <h4 className="font-bold text-sm text-slate-900">Phiếu Nhập Kho — Biến động tồn kho</h4>
              </div>
              <span className="text-[10px] text-slate-400 font-medium">Nhập / Xuất kho theo phiếu</span>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                  <tr>
                    <th className="p-3">Mã Phiếu</th>
                    <th className="p-3">Loại</th>
                    <th className="p-3">Nhà Cung Cấp</th>
                    <th className="p-3 text-center">Kho</th>
                    <th className="p-3 text-center">Số Lượng</th>
                    <th className="p-3 text-center">Thành Tiền</th>
                    <th className="p-3 text-center">Trạng Thái</th>
                    <th className="p-3 text-center">Ngày Tạo</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {MOVEMENTS_DATA.map((m) => (
                    <tr key={m.id} className="hover:bg-slate-50/70 transition-colors">
                      <td className="p-3 font-mono font-bold text-slate-800 text-xs">{m.code}</td>
                      <td className="p-3">
                        <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium ${
                          m.type === 1 ? 'bg-blue-50 text-blue-700 border border-blue-200' :
                          m.type === 2 ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                          m.type === 3 ? 'bg-amber-50 text-amber-700 border border-amber-200' :
                          'bg-slate-50 text-slate-700 border border-slate-200'
                        }`}>
                          {MOVEMENT_TYPE_LABELS[m.type] || m.type}
                        </span>
                      </td>
                      <td className="p-3 text-slate-700">{m.supplierName}</td>
                      <td className="p-3 text-center text-slate-600">{m.depotName}</td>
                      <td className="p-3 text-center font-mono font-bold text-slate-900">{m.totalQuantity} cuốn</td>
                      <td className="p-3 text-center font-mono font-bold text-emerald-700">{m.totalAmount.toLocaleString('vi-VN')}đ</td>
                      <td className="p-3 text-center">
                        <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-bold ${
                          m.status === 3 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' :
                          m.status === 2 ? 'bg-blue-100 text-blue-800 border border-blue-200' :
                          m.status === 1 ? 'bg-amber-100 text-amber-800 border border-amber-200' :
                          'bg-rose-100 text-rose-800 border border-rose-200'
                        }`}>
                          {MOVEMENT_STATUS_LABELS[m.status] || m.status}
                        </span>
                      </td>
                      <td className="p-3 font-mono text-slate-500 text-[11px]">{m.createdAt}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          TAB 3: TRUNG TÂM KẾT NỐI & ĐỒNG BỘ API (NHANH.VN, SAPO, KIOTVIET)
         ========================================================================= */}
      {activeTab === 'api_sync' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          {/* Header Description */}
          <div className="p-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-3 shadow-lg border border-white/10">
            <div className="flex items-center space-x-3">
              <div className="p-3 bg-white/10 rounded-xl backdrop-blur-xs flex-shrink-0">
                <Cpu className="w-7 h-7 text-cyan-400" />
              </div>
              <div>
                <h3 className="text-base font-black tracking-tight flex items-center gap-2">
                  <span>Trung Tâm Kết Nối & Đồng Bộ API Đa Kênh ERP</span>
                  <span className="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold px-2 py-0.5 rounded-full">
                    Hai Chiều (Bi-directional)
                  </span>
                </h3>
                <p className="text-xs text-slate-300 mt-0.5">
                  Tự động đồng bộ số lượng tồn kho theo thời gian thực với KiotViet POS, Nhanh.vn ERP, Sapo & TikTok Shop.
                </p>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <button
                onClick={() => handleTriggerSyncNow('kiotviet')}
                disabled={syncRunning}
                className="px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl shadow-md transition-all active:scale-95 flex items-center gap-2 cursor-pointer disabled:opacity-50"
              >
                <RefreshCw className={`w-4 h-4 ${syncRunning ? 'animate-spin' : ''}`} />
                <span>{syncRunning ? 'Đang Đồng Bộ...' : 'Kích Hoạt Đồng Bộ Ngay'}</span>
              </button>
            </div>
          </div>

          {/* Connected Platforms Cards Grid */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
            {platformConfigs.map((cfg) => (
              <div
                key={cfg.id}
                className="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3 relative overflow-hidden group hover:border-blue-300 transition-colors"
              >
                {/* Header Platform */}
                <div className="flex items-center justify-between border-b border-slate-100 pb-2.5">
                  <div className="flex items-center space-x-2.5">
                    <div className={`w-9 h-9 rounded-xl bg-gradient-to-tr ${cfg.logoColor} text-white flex items-center justify-center font-black text-sm shadow-xs flex-shrink-0`}>
                      {cfg.id === 'kiotviet' ? 'KV' : cfg.id === 'nhanhvn' ? 'NH' : 'SP'}
                    </div>
                    <div>
                      <h4 className="font-extrabold text-sm text-slate-900 leading-tight">{cfg.name}</h4>
                      <p className="text-[10px] text-slate-400 font-medium">{cfg.company}</p>
                    </div>
                  </div>

                  <span className="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                    <span className="w-1.5 h-1.5 rounded-full bg-emerald-500" /> Đã kết nối
                  </span>
                </div>

                {/* Configuration details */}
                <div className="space-y-1.5 text-xs text-slate-600">
                  <div className="flex items-center justify-between">
                    <span className="text-slate-400">Chi nhánh liên kết:</span>
                    <span className="font-bold text-slate-800 text-[11px] truncate max-w-[150px]">{cfg.branchName}</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-400">Số lượng SKU đã link:</span>
                    <span className="font-mono font-bold text-blue-600">{cfg.linkedSkuCount.toLocaleString('vi-VN')} SKU</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-400">Lần đồng bộ gần nhất:</span>
                    <span className="font-medium text-slate-700 text-[11px]">{cfg.lastSyncTime}</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-400">Độ trễ API (Ping):</span>
                    <span className="font-mono text-emerald-600 font-bold text-[11px]">{cfg.pingLatencyMs || 38}ms (Rất tốt)</span>
                  </div>
                </div>

                {/* Action buttons on card */}
                <div className="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2">
                  <button
                    onClick={() => handleTriggerSyncNow(cfg.id)}
                    className="py-1.5 px-2 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs rounded-xl flex items-center justify-center gap-1 transition-colors cursor-pointer"
                  >
                    <RefreshCw className="w-3 h-3" /> Sync Ngay
                  </button>

                  <button
                    onClick={() => {
                      setShowApiConfigModal(cfg);
                      setPingResult(null);
                    }}
                    className="py-1.5 px-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl flex items-center justify-center gap-1 transition-colors cursor-pointer"
                  >
                    <SlidersHorizontal className="w-3 h-3" /> Cấu Hình
                  </button>
                </div>
              </div>
            ))}
          </div>

          {/* Sync Audit Logs Section */}
          <div className="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div className="p-3.5 border-b border-slate-100 flex items-center justify-between">
              <div className="flex items-center space-x-2">
                <History className="w-4 h-4 text-blue-600" />
                <h4 className="font-extrabold text-xs sm:text-sm text-slate-900">
                  Nhật Ký Phiên Đồng Bộ API Gần Nhất (Audit Trail)
                </h4>
              </div>
              <span className="text-[10px] text-slate-400 font-medium">Tự động ghi nhận mọi thay đổi</span>
            </div>

            <div className="divide-y divide-slate-100 max-h-64 overflow-y-auto">
              {syncLogs.map((log) => (
                <div key={log.id} className="p-3 hover:bg-slate-50/80 transition-colors flex items-center justify-between text-xs">
                  <div className="space-y-0.5">
                    <div className="flex items-center space-x-2">
                      <span className="font-mono text-[11px] font-bold text-slate-500">{log.timestamp}</span>
                      <span className="font-bold text-slate-900 px-1.5 py-0.2 rounded bg-slate-100 text-[10px]">
                        {log.platformName}
                      </span>
                      <span className="text-emerald-600 font-bold text-[10px] flex items-center gap-0.5">
                        <Check className="w-3 h-3" /> Hoàn tất ({log.itemsUpdated} SKU cập nhật)
                      </span>
                    </div>
                    <p className="text-slate-600 text-[11px]">{log.details}</p>
                  </div>

                  {log.payloadSnippet && (
                    <button
                      onClick={() => setSelectedPayloadModal(log)}
                      className="text-[10px] font-bold text-blue-600 hover:underline cursor-pointer flex-shrink-0 ml-2"
                    >
                      Xem Payload
                    </button>
                  )}
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          TAB 4: THẺ KHO & LỊCH SỬ BIẾN ĐỘNG (STOCK MOVEMENT AUDIT TRAIL)
         ========================================================================= */}
      {activeTab === 'stock_card' && (
        <div className="space-y-3.5 animate-in fade-in duration-200">
          <div className="bg-white p-3 rounded-2xl border border-slate-200 flex items-center justify-between">
            <div>
              <h4 className="font-bold text-sm text-slate-900 flex items-center gap-1.5">
                <History className="w-4 h-4 text-blue-600" /> Thẻ Kho Điện Tử (Stock Card Ledger)
              </h4>
              <p className="text-xs text-slate-500 mt-0.5">
                Truy vết nguồn gốc từng cuốn sách: Ngày nhập, đơn bán, đồng bộ API ERP hoặc xuất hủy.
              </p>
            </div>
            <button
              onClick={() => onToast('Đã xuất Thẻ Kho ra file Excel!')}
              className="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer flex items-center gap-1"
            >
              <FileSpreadsheet className="w-3.5 h-3.5 text-emerald-600" /> Xuất Sổ Kho
            </button>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                  <tr>
                    <th className="p-3">Thời Gian</th>
                    <th className="p-3">Sản Phẩm & SKU</th>
                    <th className="p-3">Loại Biến Động</th>
                    <th className="p-3">Mã Chứng Từ</th>
                    <th className="p-3 text-center">Tồn Trước</th>
                    <th className="p-3 text-center">Biến Động</th>
                    <th className="p-3 text-center">Tồn Sau</th>
                    <th className="p-3">Người / Tác Nhân</th>
                  </tr>
                </thead>

                <tbody className="divide-y divide-slate-100">
                  {stockLogs.map((log) => {
                    const isPositive = log.quantityChange > 0;
                    return (
                      <tr key={log.id} className="hover:bg-slate-50/70 transition-colors">
                        <td className="p-3 whitespace-nowrap font-mono text-slate-500 text-[11px]">
                          {log.timestamp}
                        </td>
                        <td className="p-3">
                          <p className="font-bold text-slate-900 text-xs line-clamp-1">{log.bookTitle}</p>
                          <p className="font-mono text-[10px] text-slate-400">{log.sku}</p>
                        </td>
                        <td className="p-3">
                          <span className="font-semibold text-slate-800 text-[11px] block">{log.typeName}</span>
                          <span className="text-[10px] text-slate-400">{log.notes}</span>
                        </td>
                        <td className="p-3 whitespace-nowrap font-mono text-blue-600 font-bold text-xs">
                          {log.referenceCode}
                        </td>
                        <td className="p-3 text-center font-mono text-slate-600 text-xs tabular-nums">
                          {log.previousStock}
                        </td>
                        <td className="p-3 text-center whitespace-nowrap">
                          <span
                            className={`inline-block font-mono font-black text-xs px-2 py-0.5 rounded-md tabular-nums ${
                              isPositive ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
                            }`}
                          >
                            {isPositive ? `+${log.quantityChange}` : log.quantityChange}
                          </span>
                        </td>
                        <td className="p-3 text-center font-mono font-black text-slate-900 text-xs tabular-nums">
                          {log.newStock}
                        </td>
                        <td className="p-3 text-slate-600 text-[11px]">
                          {log.actor}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: TẠO PHIẾU NHẬP KHO MỚI (INBOUND RECEIPT BUILDER)
         ========================================================================= */}
      {showCreateReceiptModal && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-4xl p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4 my-8">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <h3 className="font-black text-base sm:text-lg text-slate-900 flex items-center gap-2">
                  <FileText className="w-5 h-5 text-emerald-600" />
                  Lập Phiếu Nhập Kho Mới (Goods Inbound Receipt)
                </h3>
                <p className="text-xs text-slate-500 mt-0.5">
                  Mã phiếu tự sinh: PNK-2026-10-{String(inboundReceipts.length + 44).padStart(3, '0')}
                </p>
              </div>
              <button
                onClick={() => setShowCreateReceiptModal(false)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Inbound Header Fields */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
              <div>
                <label className="block text-[11px] font-bold text-slate-700 mb-1">Nhà Cung Cấp / Đối Tác *</label>
                <select
                  value={newSupplier}
                  onChange={(e) => setNewSupplier(e.target.value)}
                  className="w-full p-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800"
                >
                  <option value="Nhà Xuất Bản Kim Đồng">Nhà Xuất Bản Kim Đồng</option>
                  <option value="Nhà Xuất Bản Trẻ">Nhà Xuất Bản Trẻ</option>
                  <option value="Công Ty CP Phát Hành Sách Fahasa">Công Ty CP Phát Hành Sách Fahasa</option>
                  <option value="Đơn Vị Thu Gom Sách Cũ Tuyển Chọn HN">Đơn Vị Thu Gom Sách Cũ Tuyển Chọn HN</option>
                  <option value="Công Ty Sách Nhã Nam">Công Ty Sách Nhã Nam</option>
                </select>
              </div>

              <div>
                <label className="block text-[11px] font-bold text-slate-700 mb-1">Kho Nhận Hàng *</label>
                <select
                  value={newWarehouse}
                  onChange={(e) => setNewWarehouse(e.target.value)}
                  className="w-full p-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800"
                >
                  <option value="Kho Tổng TP.HCM (Kệ A1 - A4)">Kho Tổng TP.HCM (Kệ A1 - A4)</option>
                  <option value="Kho Sách Bán Lẻ (Kệ B1 - B3)">Kho Sách Bán Lẻ (Kệ B1 - B3)</option>
                  <option value="Kho Sách Cũ & Sưu Tầm (Kệ C1)">Kho Sách Cũ & Sưu Tầm (Kệ C1)</option>
                  <option value="Kho Chi Nhánh Hà Nội">Kho Chi Nhánh Hà Nội</option>
                </select>
              </div>

              <div>
                <label className="block text-[11px] font-bold text-slate-700 mb-1">Ghi Chú Phiếu</label>
                <input
                  type="text"
                  value={newReceiptNotes}
                  onChange={(e) => setNewReceiptNotes(e.target.value)}
                  placeholder="Ví dụ: Nhập theo hợp đồng số HD-092..."
                  className="w-full p-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800"
                />
              </div>
            </div>

            {/* Inbound Lines Table */}
            <div className="space-y-2">
              <div className="flex items-center justify-between">
                <span className="font-extrabold text-xs text-slate-800">Danh Sách Sách Trong Phiếu Nhập:</span>
                <button
                  type="button"
                  onClick={() => {
                    const newLine: InboundReceiptItem = {
                      id: `line-${Date.now()}`,
                      title: 'Sách Mới Thêm Vào Phiếu',
                      sku: `SKU-${Math.floor(1000 + Math.random() * 9000)}`,
                      quantityExpected: 20,
                      quantityReceived: 20,
                      costPrice: 50000,
                      retailPrice: 90000,
                      shelfLocation: 'Kệ A1-01',
                      condition: 'Mới 100%',
                    };
                    setNewReceiptLines([...newReceiptLines, newLine]);
                  }}
                  className="px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg text-xs font-bold flex items-center gap-1 cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" /> Thêm Dòng Sách
                </button>
              </div>

              <div className="border border-slate-200 rounded-2xl overflow-hidden max-h-56 overflow-y-auto">
                <table className="w-full text-left text-xs">
                  <thead className="bg-slate-100 text-slate-600 font-bold text-[10px] uppercase">
                    <tr>
                      <th className="p-2.5">Tên Sách & Mã SKU</th>
                      <th className="p-2.5 text-center w-24">Số Lượng</th>
                      <th className="p-2.5 w-32">Đơn Giá Vốn</th>
                      <th className="p-2.5 w-28">Vị Trí Kệ</th>
                      <th className="p-2.5 text-right w-28">Thành Tiền</th>
                      <th className="p-2.5 w-10"></th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {newReceiptLines.map((line, idx) => (
                      <tr key={line.id} className="hover:bg-slate-50">
                        <td className="p-2">
                          <input
                            type="text"
                            value={line.title}
                            onChange={(e) => {
                              const updated = [...newReceiptLines];
                              updated[idx].title = e.target.value;
                              setNewReceiptLines(updated);
                            }}
                            className="w-full p-1.5 border rounded-lg text-xs font-bold"
                          />
                          <input
                            type="text"
                            value={line.sku}
                            onChange={(e) => {
                              const updated = [...newReceiptLines];
                              updated[idx].sku = e.target.value;
                              setNewReceiptLines(updated);
                            }}
                            placeholder="Mã SKU"
                            className="w-full p-1 border rounded-lg text-[10px] font-mono mt-1 text-slate-500"
                          />
                        </td>
                        <td className="p-2 text-center">
                          <input
                            type="number"
                            min="1"
                            value={line.quantityReceived}
                            onChange={(e) => {
                              const updated = [...newReceiptLines];
                              updated[idx].quantityReceived = Number(e.target.value);
                              updated[idx].quantityExpected = Number(e.target.value);
                              setNewReceiptLines(updated);
                            }}
                            className="w-16 p-1.5 border rounded-lg text-xs text-center font-bold"
                          />
                        </td>
                        <td className="p-2">
                          <input
                            type="number"
                            value={line.costPrice}
                            onChange={(e) => {
                              const updated = [...newReceiptLines];
                              updated[idx].costPrice = Number(e.target.value);
                              setNewReceiptLines(updated);
                            }}
                            className="w-28 p-1.5 border rounded-lg text-xs font-bold"
                          />
                        </td>
                        <td className="p-2">
                          <input
                            type="text"
                            value={line.shelfLocation}
                            onChange={(e) => {
                              const updated = [...newReceiptLines];
                              updated[idx].shelfLocation = e.target.value;
                              setNewReceiptLines(updated);
                            }}
                            className="w-24 p-1.5 border rounded-lg text-xs"
                          />
                        </td>
                        <td className="p-2 text-right font-black text-slate-900 tabular-nums">
                          {(line.quantityReceived * line.costPrice).toLocaleString('vi-VN')}đ
                        </td>
                        <td className="p-2 text-center">
                          <button
                            type="button"
                            onClick={() => setNewReceiptLines(newReceiptLines.filter((_, i) => i !== idx))}
                            className="p-1 text-slate-400 hover:text-rose-600 rounded"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>

            {/* Total Summary Footer */}
            <div className="flex items-center justify-between border-t border-slate-100 pt-3">
              <div>
                <span className="text-xs text-slate-500">Tổng Tiền Hàng Nhập:</span>
                <p className="text-xl font-black text-emerald-700 tabular-nums">
                  {newReceiptLines.reduce((acc, l) => acc + l.quantityReceived * l.costPrice, 0).toLocaleString('vi-VN')}đ
                </p>
              </div>

              <div className="flex items-center space-x-2">
                <button
                  type="button"
                  onClick={() => handleSaveInboundReceipt('draft')}
                  className="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                  Lưu Nháp Phiếu
                </button>
                <button
                  type="button"
                  onClick={() => handleSaveInboundReceipt('completed')}
                  className="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md cursor-pointer flex items-center gap-1.5"
                >
                  <Check className="w-4 h-4" /> Xác Nhận Nhập Kho Ngay
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: QUÉT BARCODE & KIỂM HÀNG THỰC TẾ (BARCODE SCANNER INBOUND)
         ========================================================================= */}
      {selectedReceiptForScan && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-2xl p-6 shadow-2xl border border-slate-200 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <h3 className="font-black text-lg text-slate-900 flex items-center gap-2">
                  <Scan className="w-5 h-5 text-amber-600" />
                  Nghiệm Thu Kiểm Đếm & Quét Mã Vạch Barcode
                </h3>
                <p className="text-xs text-slate-500">
                  Phiếu: <span className="font-mono font-bold text-blue-600">{selectedReceiptForScan.receiptCode}</span> · {selectedReceiptForScan.supplierName}
                </p>
              </div>
              <button
                onClick={() => setSelectedReceiptForScan(null)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Simulated Barcode Scanner Camera Preview */}
            <div className="p-4 bg-slate-900 text-white rounded-2xl relative overflow-hidden flex flex-col items-center justify-center space-y-2 border border-slate-800">
              <div className="w-64 h-24 border-2 border-emerald-400 rounded-xl relative flex items-center justify-center shadow-lg">
                <span className="w-full h-0.5 bg-rose-500 absolute animate-pulse" />
                <span className="text-[10px] font-mono text-emerald-300 font-bold bg-slate-950/80 px-2 py-0.5 rounded">
                  [QUÉT MÃ ISBN / BARCODE SÁCH]
                </span>
              </div>
              <p className="text-xs text-slate-300">
                Camera quét tự động hoặc bấm nút giả lập bên dưới để nghiệm thu số lượng.
              </p>
            </div>

            {/* Check lines */}
            <div className="space-y-2 max-h-60 overflow-y-auto">
              {selectedReceiptForScan.items.map((line) => (
                <div key={line.id} className="p-3 rounded-xl border border-slate-200 flex items-center justify-between bg-slate-50/50">
                  <div>
                    <h5 className="font-bold text-xs text-slate-900">{line.title}</h5>
                    <p className="text-[10px] text-slate-500 font-mono">
                      Mã: {line.sku} · Barcode: {line.barcode || 'Chưa gán'} · Vị trí: {line.shelfLocation}
                    </p>
                  </div>
                  <div className="flex items-center space-x-2">
                    <span className="text-xs font-bold text-slate-700">
                      Đã đếm: <span className="text-emerald-700 font-black">{line.quantityReceived}</span> / {line.quantityExpected} cuốn
                    </span>
                    <button
                      onClick={() => onToast(`Đã quét thêm 1 cuốn [${line.title}]!`)}
                      className="px-2.5 py-1 bg-amber-500 text-white font-bold text-xs rounded-lg hover:bg-amber-600 cursor-pointer"
                    >
                      + Quét 1 Cuốn
                    </button>
                  </div>
                </div>
              ))}
            </div>

            <div className="flex items-center justify-end space-x-2 border-t border-slate-100 pt-3">
              <button
                onClick={() => setSelectedReceiptForScan(null)}
                className="px-4 py-2 border rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50"
              >
                Hủy
              </button>
              <button
                onClick={() => handleConfirmReceivingReceipt(selectedReceiptForScan)}
                className="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-md cursor-pointer flex items-center gap-1.5"
              >
                <Check className="w-4 h-4" /> Hoàn Tất Kiểm Hàng & Nhập Kho
              </button>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: TIẾN TRÌNH & SO SÁNH LỆCH TỒN KHO API (API SYNC DIFFS MODAL)
         ========================================================================= */}
      {showSyncDiffModal && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-3xl p-6 shadow-2xl border border-slate-200 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <h3 className="font-black text-lg text-slate-900 flex items-center gap-2">
                  <RefreshCw className="w-5 h-5 text-blue-600" />
                  Kết Quả Phân Tích Lệch Tồn Kho ({platformConfigs.find((p) => p.id === activeSyncPlatform)?.name})
                </h3>
                <p className="text-xs text-slate-500">
                  So sánh trực tiếp dữ liệu tồn kho giữa BookOwl và hệ thống ERP từ xa.
                </p>
              </div>
              <button
                onClick={() => setShowSyncDiffModal(false)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Diffs Table */}
            <div className="border border-slate-200 rounded-2xl overflow-hidden max-h-72 overflow-y-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b text-slate-600 font-bold uppercase text-[10px]">
                  <tr>
                    <th className="p-3">Đầu Sách & SKU</th>
                    <th className="p-3 text-center">Tồn BookOwl</th>
                    <th className="p-3 text-center">Tồn {platformConfigs.find((p) => p.id === activeSyncPlatform)?.name}</th>
                    <th className="p-3 text-center">Chênh Lệch</th>
                    <th className="p-3 text-center">Hành Động Khuyến Nghị</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {syncDiffs.map((diff) => (
                    <tr key={diff.sku} className="hover:bg-slate-50/70">
                      <td className="p-3">
                        <p className="font-bold text-slate-900 text-xs">{diff.title}</p>
                        <p className="font-mono text-[10px] text-slate-400">{diff.sku}</p>
                      </td>
                      <td className="p-3 text-center font-mono font-bold text-slate-700 text-xs">
                        {diff.localStock}
                      </td>
                      <td className="p-3 text-center font-mono font-bold text-blue-700 text-xs">
                        {diff.remoteStock}
                      </td>
                      <td className="p-3 text-center whitespace-nowrap">
                        {diff.difference > 0 ? (
                          <span className="font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md font-mono">
                            +{diff.difference} cuốn
                          </span>
                        ) : diff.difference < 0 ? (
                          <span className="font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md font-mono">
                            {diff.difference} cuốn
                          </span>
                        ) : (
                          <span className="font-bold text-slate-400 bg-slate-50 px-2 py-0.5 rounded-md font-mono">
                            0 (Khớp)
                          </span>
                        )}
                      </td>
                      <td className="p-3 text-center whitespace-nowrap">
                        {diff.difference !== 0 ? (
                          <span className="text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200">
                            Cập nhật theo ERP
                          </span>
                        ) : (
                          <span className="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                            ✅ Đồng bộ chuẩn
                          </span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            {/* Actions */}
            <div className="flex items-center justify-between border-t border-slate-100 pt-3">
              <span className="text-xs text-slate-500">
                Phát hiện <span className="font-bold text-blue-600">3 đầu sách</span> có chênh lệch số lượng bán lẻ.
              </span>

              <div className="flex items-center space-x-2">
                <button
                  onClick={() => setShowSyncDiffModal(false)}
                  className="px-4 py-2 border rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50"
                >
                  Bỏ Qua
                </button>
                <button
                  onClick={handleApplySyncUpdates}
                  className="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md cursor-pointer flex items-center gap-1.5"
                >
                  <Check className="w-4 h-4" /> Áp Dụng Cập Nhật Vào Kho BookOwl
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: CẤU HÌNH API CREDENTIALS & PING TEST
         ========================================================================= */}
      {showApiConfigModal && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-lg p-6 shadow-2xl border border-slate-200 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <h3 className="font-black text-base text-slate-900 flex items-center gap-2">
                <SlidersHorizontal className="w-5 h-5 text-blue-600" />
                Cấu Hình Kết Nối API ({showApiConfigModal.name})
              </h3>
              <button
                onClick={() => setShowApiConfigModal(null)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3 text-xs">
              <div>
                <label className="block font-bold text-slate-700 mb-1">API Endpoint Gateway:</label>
                <input
                  type="text"
                  defaultValue={showApiConfigModal.apiEndpoint}
                  className="w-full p-2 border rounded-xl bg-slate-50 font-mono text-[11px]"
                />
              </div>

              <div>
                <label className="block font-bold text-slate-700 mb-1">App Client ID:</label>
                <input
                  type="text"
                  defaultValue={showApiConfigModal.clientId}
                  className="w-full p-2 border rounded-xl bg-slate-50 font-mono text-xs"
                />
              </div>

              <div>
                <label className="block font-bold text-slate-700 mb-1">Secret Key / Token:</label>
                <input
                  type="password"
                  defaultValue={showApiConfigModal.clientSecret}
                  className="w-full p-2 border rounded-xl bg-slate-50 font-mono text-xs"
                />
              </div>

              <div>
                <label className="block font-bold text-slate-700 mb-1">Webhook URL Nhận Biến Động Tồn Kho 2 Chiều:</label>
                <input
                  type="text"
                  readOnly
                  value={showApiConfigModal.webhookUrl}
                  className="w-full p-2 border rounded-xl bg-slate-100 font-mono text-[11px] text-slate-600 select-all"
                />
              </div>

              {/* Ping Result Box */}
              {pingResult && (
                <div className="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono text-[11px] animate-in fade-in">
                  {pingResult}
                </div>
              )}
            </div>

            <div className="flex items-center justify-between border-t border-slate-100 pt-3">
              <button
                type="button"
                onClick={() => handleTestPing(showApiConfigModal)}
                disabled={isPinging}
                className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs rounded-xl flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
              >
                <Radio className={`w-3.5 h-3.5 text-blue-600 ${isPinging ? 'animate-ping' : ''}`} />
                <span>{isPinging ? 'Đang gửi test ping...' : 'Kiểm Tra Kết Nối (Ping Test)'}</span>
              </button>

              <button
                type="button"
                onClick={() => {
                  setShowApiConfigModal(null);
                  onToast(`Đã lưu cấu hình API cho ${showApiConfigModal.name}!`);
                }}
                className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs cursor-pointer"
              >
                Lưu Cấu Hình
              </button>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: IN PHIẾU NHẬP KHO CHUẨN (PRINT PREVIEW DIALOG)
         ========================================================================= */}
      {printReceiptModal && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto animate-in fade-in">
          <div className="bg-white rounded-2xl w-full max-w-2xl p-6 sm:p-8 shadow-2xl border border-slate-300 space-y-5 my-8 text-slate-900">
            {/* Print Header */}
            <div className="flex items-start justify-between border-b pb-4">
              <div>
                <h2 className="text-xl font-black text-slate-900 tracking-tight uppercase">
                  PHIẾU NHẬP KHO
                </h2>
                <p className="text-xs font-mono font-bold text-blue-700">Mã: {printReceiptModal.receiptCode}</p>
                <p className="text-xs text-slate-500">Ngày lập: {printReceiptModal.dateCreated}</p>
              </div>
              <div className="text-right">
                <span className="font-bold text-sm text-slate-800 block">Nhà Sách BookOwl Store</span>
                <span className="text-[11px] text-slate-500 block">Địa chỉ: Số 123 Đường Sách, TP.HCM</span>
                <span className="text-[11px] font-mono text-slate-400">Hotline: 1900 6868</span>
              </div>
            </div>

            {/* Supplier Details */}
            <div className="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-3 rounded-xl border border-slate-200">
              <div>
                <span className="text-slate-500">Đơn vị giao hàng / NCC:</span>
                <p className="font-bold text-slate-900">{printReceiptModal.supplierName}</p>
                <p className="text-[11px] text-slate-500">{printReceiptModal.supplierContact}</p>
              </div>
              <div>
                <span className="text-slate-500">Kho lưu trữ:</span>
                <p className="font-bold text-slate-900">{printReceiptModal.targetWarehouse}</p>
                <p className="text-[11px] text-slate-500">Người lập phiếu: {printReceiptModal.createdBy}</p>
              </div>
            </div>

            {/* Print Items Table */}
            <table className="w-full text-left text-xs border border-slate-200">
              <thead className="bg-slate-100 font-bold uppercase text-[10px]">
                <tr>
                  <th className="p-2 border">STT</th>
                  <th className="p-2 border">Tên Sách & Tác Giả</th>
                  <th className="p-2 border text-center">ĐVT</th>
                  <th className="p-2 border text-center">Số Lượng</th>
                  <th className="p-2 border text-right">Đơn Giá Vốn</th>
                  <th className="p-2 border text-right">Thành Tiền</th>
                </tr>
              </thead>
              <tbody>
                {printReceiptModal.items.map((it, idx) => (
                  <tr key={it.id}>
                    <td className="p-2 border text-center">{idx + 1}</td>
                    <td className="p-2 border font-bold">{it.title}</td>
                    <td className="p-2 border text-center">Cuốn</td>
                    <td className="p-2 border text-center font-bold">{it.quantityReceived}</td>
                    <td className="p-2 border text-right tabular-nums">{it.costPrice.toLocaleString('vi-VN')}đ</td>
                    <td className="p-2 border text-right font-black tabular-nums">
                      {(it.quantityReceived * it.costPrice).toLocaleString('vi-VN')}đ
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>

            {/* Print Summary */}
            <div className="flex justify-between items-center text-xs pt-2">
              <span className="italic text-slate-500">Ghi chú: {printReceiptModal.notes}</span>
              <div className="text-right">
                <span className="text-xs text-slate-500">Tổng cộng thành tiền:</span>
                <p className="text-lg font-black text-slate-900 tabular-nums">
                  {printReceiptModal.totalCost.toLocaleString('vi-VN')} VNĐ
                </p>
              </div>
            </div>

            {/* Signature Area */}
            <div className="grid grid-cols-3 text-center text-xs pt-6 pb-2">
              <div>
                <span className="font-bold block">Người Giao Hàng</span>
                <span className="text-[10px] text-slate-400 italic">(Ký, ghi rõ họ tên)</span>
              </div>
              <div>
                <span className="font-bold block">Thủ Kho Nghiệm Thu</span>
                <span className="text-[10px] text-slate-400 italic">(Ký, ghi rõ họ tên)</span>
              </div>
              <div>
                <span className="font-bold block">Kế Toán / Quản Lý</span>
                <span className="text-[10px] text-slate-400 italic">(Ký, đóng dấu)</span>
              </div>
            </div>

            {/* Dialog buttons */}
            <div className="flex items-center justify-end space-x-2 border-t pt-4">
              <button
                onClick={() => setPrintReceiptModal(null)}
                className="px-4 py-2 border rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50"
              >
                Đóng
              </button>
              <button
                onClick={() => {
                  window.print?.();
                  onToast('Đã gửi lệnh in phiếu nhập kho tới máy in!');
                }}
                className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer"
              >
                <Printer className="w-4 h-4" /> Xác Nhận In Phiếu
              </button>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: TIẾN TRÌNH CHẠY ĐỒNG BỘ API TRỰC QUAN (LIVE SYNC PROGRESS MODAL)
         ========================================================================= */}
      {syncRunning && (
        <div className="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-md p-6 shadow-2xl border border-slate-200 text-center space-y-5">
            <div className="relative mx-auto w-16 h-16 flex items-center justify-center">
              <div className="absolute inset-0 rounded-full border-4 border-blue-100 border-t-blue-600 animate-spin" />
              <Cpu className="w-7 h-7 text-blue-600" />
            </div>

            <div className="space-y-1">
              <h3 className="font-black text-base text-slate-900">
                Đang Đồng Bộ Với {platformConfigs.find((p) => p.id === activeSyncPlatform)?.name} API
              </h3>
              <p className="text-xs text-slate-500 font-medium">
                Vui lòng đợi trong giây lát, hệ thống đang kết nối Gateway...
              </p>
            </div>

            {/* Stepper */}
            <div className="space-y-2.5 text-left text-xs bg-slate-50 p-4 rounded-2xl border border-slate-200">
              <div className="flex items-center gap-2.5">
                <span className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
                  syncProgressStep >= 1 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600'
                }`}>
                  {syncProgressStep > 1 ? '✓' : '1'}
                </span>
                <span className={syncProgressStep >= 1 ? 'font-bold text-slate-800' : 'text-slate-400'}>
                  Bắt tay SSL & Xác thực OAuth2 Client Token
                </span>
              </div>

              <div className="flex items-center gap-2.5">
                <span className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
                  syncProgressStep >= 2 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600'
                }`}>
                  {syncProgressStep > 2 ? '✓' : '2'}
                </span>
                <span className={syncProgressStep >= 2 ? 'font-bold text-slate-800' : 'text-slate-400'}>
                  Tải snapshot tồn kho thời gian thực từ ERP
                </span>
              </div>

              <div className="flex items-center gap-2.5">
                <span className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
                  syncProgressStep >= 3 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600'
                }`}>
                  {syncProgressStep > 3 ? '✓' : '3'}
                </span>
                <span className={syncProgressStep >= 3 ? 'font-bold text-slate-800' : 'text-slate-400'}>
                  So sánh lệch số lượng SKU giữa BookOwl & ERP
                </span>
              </div>

              <div className="flex items-center gap-2.5">
                <span className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
                  syncProgressStep >= 4 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600'
                }`}>
                  {syncProgressStep >= 4 ? '✓' : '4'}
                </span>
                <span className={syncProgressStep >= 4 ? 'font-bold text-slate-800' : 'text-slate-400'}>
                  Chuẩn bị bảng đối soát và cập nhật kho
                </span>
              </div>
            </div>

            <div className="text-[11px] font-mono text-slate-400 flex items-center justify-center gap-1.5">
              <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
              <span>Gateway latency: 38ms · TLS 1.3 Active</span>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: XEM CHI TIẾT PHIẾU NHẬP KHO (INBOUND RECEIPT DETAIL VIEW)
         ========================================================================= */}
      {selectedReceiptForView && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto animate-in fade-in">
          <div className="bg-white rounded-3xl w-full max-w-3xl p-6 shadow-2xl border border-slate-200 space-y-4 my-8">
            <div className="flex items-start justify-between border-b border-slate-100 pb-3">
              <div>
                <div className="flex items-center gap-2">
                  <h3 className="font-black text-lg text-slate-900">
                    Chi Tiết Phiếu Nhập Kho: <span className="font-mono text-blue-600">{selectedReceiptForView.receiptCode}</span>
                  </h3>
                  {selectedReceiptForView.status === 'completed' ? (
                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                      ✓ Đã Nhập Kho
                    </span>
                  ) : selectedReceiptForView.status === 'receiving' ? (
                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                      Đang Kiểm Hàng
                    </span>
                  ) : (
                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                      Lưu Nháp
                    </span>
                  )}
                </div>
                <p className="text-xs text-slate-500 mt-0.5">
                  Ngày lập: {selectedReceiptForView.dateCreated} {selectedReceiptForView.dateReceived ? `· Nghiệm thu: ${selectedReceiptForView.dateReceived}` : ''}
                </p>
              </div>
              <button
                onClick={() => setSelectedReceiptForView(null)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Info Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div className="p-3 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-1">
                <span className="text-slate-400 text-[11px] font-bold uppercase">Nhà Cung Cấp / Đối Tác</span>
                <p className="font-bold text-slate-900">{selectedReceiptForView.supplierName}</p>
                <p className="text-[11px] text-slate-600">{selectedReceiptForView.supplierContact}</p>
              </div>

              <div className="p-3 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-1">
                <span className="text-slate-400 text-[11px] font-bold uppercase">Kho Đích & Người Lập</span>
                <p className="font-bold text-slate-900">{selectedReceiptForView.targetWarehouse}</p>
                <p className="text-[11px] text-slate-600">Thủ kho lập phiếu: {selectedReceiptForView.createdBy}</p>
              </div>
            </div>

            {/* Items Table */}
            <div className="border border-slate-200 rounded-2xl overflow-hidden max-h-60 overflow-y-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead className="bg-slate-50 border-b text-slate-600 font-bold uppercase text-[10px]">
                  <tr>
                    <th className="p-2.5">STT</th>
                    <th className="p-2.5">Tên Sách & Mã SKU</th>
                    <th className="p-2.5 text-center">Dự Kiến</th>
                    <th className="p-2.5 text-center">Thực Nhận</th>
                    <th className="p-2.5 text-right">Đơn Giá Vốn</th>
                    <th className="p-2.5">Kệ Lưu Trữ</th>
                    <th className="p-2.5 text-right">Thành Tiền</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {selectedReceiptForView.items.map((it, idx) => (
                    <tr key={it.id} className="hover:bg-slate-50/70">
                      <td className="p-2.5 text-center text-slate-400">{idx + 1}</td>
                      <td className="p-2.5">
                        <p className="font-bold text-slate-900 line-clamp-1">{it.title}</p>
                        <p className="font-mono text-[10px] text-slate-400">SKU: {it.sku} {it.barcode ? `· ${it.barcode}` : ''}</p>
                      </td>
                      <td className="p-2.5 text-center font-mono font-medium text-slate-600">{it.quantityExpected}</td>
                      <td className="p-2.5 text-center font-mono font-bold text-emerald-700">{it.quantityReceived}</td>
                      <td className="p-2.5 text-right font-mono tabular-nums">{it.costPrice.toLocaleString('vi-VN')}đ</td>
                      <td className="p-2.5 font-mono text-[11px] text-slate-600">{it.shelfLocation}</td>
                      <td className="p-2.5 text-right font-mono font-bold text-slate-900 tabular-nums">
                        {(it.quantityReceived * it.costPrice).toLocaleString('vi-VN')}đ
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            {/* Total and Notes */}
            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
              <div className="text-xs text-slate-600">
                <span className="font-bold text-slate-700">Ghi chú phiếu:</span> {selectedReceiptForView.notes}
              </div>
              <div className="text-right sm:flex-shrink-0">
                <span className="text-xs text-slate-500">Tổng Tiền Thanh Toán:</span>
                <p className="text-lg font-black text-emerald-700 tabular-nums">
                  {selectedReceiptForView.totalCost.toLocaleString('vi-VN')} VNĐ
                </p>
              </div>
            </div>

            {/* Actions */}
            <div className="flex items-center justify-between border-t border-slate-100 pt-3">
              <button
                onClick={() => setSelectedReceiptForView(null)}
                className="px-4 py-2 border rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50"
              >
                Đóng
              </button>

              <div className="flex items-center space-x-2">
                {selectedReceiptForView.status === 'receiving' && (
                  <button
                    onClick={() => {
                      setSelectedReceiptForScan(selectedReceiptForView);
                      setSelectedReceiptForView(null);
                    }}
                    className="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer"
                  >
                    <Scan className="w-4 h-4" /> Quét Barcode Nghiệm Thu
                  </button>
                )}

                <button
                  onClick={() => {
                    setPrintReceiptModal(selectedReceiptForView);
                    setSelectedReceiptForView(null);
                  }}
                  className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs flex items-center gap-1.5 cursor-pointer"
                >
                  <Printer className="w-4 h-4" /> In Phiếu Nhập Kho
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: XEM PAYLOAD JSON AUDIT TRAIL (WEBHOOK / API INSPECTOR)
         ========================================================================= */}
      {selectedPayloadModal && (
        <div className="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 animate-in fade-in">
          <div className="bg-slate-900 rounded-3xl w-full max-w-2xl p-6 shadow-2xl border border-slate-800 space-y-4 text-white">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <div className="flex items-center space-x-2">
                <Database className="w-5 h-5 text-emerald-400" />
                <h3 className="font-bold text-sm text-slate-100">
                  API & Webhook Payload Inspector · {selectedPayloadModal.platformName}
                </h3>
              </div>
              <button
                onClick={() => setSelectedPayloadModal(null)}
                className="p-1.5 text-slate-400 hover:text-white rounded-full"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-2 text-xs">
              <div className="flex items-center justify-between font-mono text-[11px] text-slate-400 bg-slate-950 p-2 rounded-xl">
                <span>Timestamp: {selectedPayloadModal.timestamp}</span>
                <span className="text-emerald-400 font-bold">HTTP 200 OK · Webhook Signed</span>
              </div>

              <div className="bg-slate-950 p-4 rounded-2xl border border-slate-800 overflow-x-auto max-h-72">
                <pre className="font-mono text-emerald-400 text-xs leading-relaxed">
                  {selectedPayloadModal.payloadSnippet}
                </pre>
              </div>
            </div>

            <div className="flex items-center justify-between border-t border-slate-800 pt-3">
              <button
                onClick={() => {
                  navigator.clipboard?.writeText(selectedPayloadModal.payloadSnippet || '');
                  onToast('Đã sao chép API Payload vào clipboard!');
                }}
                className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs rounded-xl flex items-center gap-1 cursor-pointer"
              >
                Sao Chép Payload JSON
              </button>

              <button
                onClick={() => setSelectedPayloadModal(null)}
                className="px-4 py-1.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl cursor-pointer"
              >
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL: CHỈNH SỬA THÔNG TIN CHI TIẾT SÁCH TRONG KHO (EDIT INVENTORY BOOK)
         ========================================================================= */}
      <EditInventoryBookModal
        isOpen={isEditModalOpen}
        item={editingBookItem}
        onClose={() => {
          setIsEditModalOpen(false);
          setEditingBookItem(null);
        }}
        onSave={handleSaveEditedBook}
        onDelete={handleDeleteBookFromInventory}
        onToast={onToast}
      />
    </div>
  );
};

interface StockApiItem {
  variantExternalId: string;
  sku: string | null;
  barcode: string | null;
  title: string;
  coverImage: string | null;
  onHand: number;
  reserved: number;
  available: number;
  reorderPoint: number;
  status: string;
}

const FALLBACK_COVER =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="112"><rect width="80" height="112" fill="#e2e8f0"/><path d="M20 34h40v44H20z" fill="#cbd5e1"/><path d="M26 42h28v4H26zm0 10h28v4H26zm0 10h18v4H26z" fill="#94a3b8"/></svg>',
  );

const statusTag = (item: StockApiItem): string => {
  if (item.onHand <= 0) return 'Hết hàng';
  if (item.reorderPoint > 0 && item.onHand <= item.reorderPoint) return 'Sắp hết hàng';
  return 'Còn hàng';
};

const toInventoryBookItem = (item: StockApiItem): InventoryBookItem => ({
  id: item.variantExternalId,
  sku: item.sku ?? '',
  title: item.title,
  author: '—',
  coverImage: item.coverImage || FALLBACK_COVER,
  price: 0,
  costPrice: 0,
  stock: item.onHand ?? 0,
  location: '—',
  tags: [statusTag(item)],
  barcode: item.barcode ?? undefined,
  minStockAlert: item.reorderPoint ?? undefined,
});

/**
 * Seller Center → Kho Hàng & Sách.
 * Wraps WarehouseInventoryManager with local inventory state (ported from bookowl-nest).
 */
export const InventoryPage: React.FC = () => {
  const [inventoryList, setInventoryList] = useState<InventoryBookItem[]>(INITIAL_INVENTORY_ITEMS);
  const [toastMsg, setToastMsg] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const res = await fetch('/api/admin/stock?per_page=100', { credentials: 'same-origin' });
        if (!res.ok) return;
        const json = await res.json();
        const items: StockApiItem[] = json?.data?.items ?? [];
        if (cancelled) return;
        setInventoryList(items.map(toInventoryBookItem));
      } catch {
        // Keep the static demo list when the stock API is unavailable.
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const showToast = (msg: string) => {
    setToastMsg(msg);
    window.setTimeout(() => setToastMsg(null), 3000);
  };

  return (
    <>
      <WarehouseInventoryManager
        inventoryList={inventoryList}
        onUpdateInventory={setInventoryList}
        onToast={showToast}
      />
      {toastMsg && (
        <div className="fixed top-4 left-1/2 -translate-x-1/2 bg-slate-900 text-white text-xs font-bold px-4 py-2 rounded-full shadow-2xl z-[70]">
          {toastMsg}
        </div>
      )}
    </>
  );
};
