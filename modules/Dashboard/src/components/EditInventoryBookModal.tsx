import React, { useState } from 'react';
import { X, Save, BookOpen, DollarSign, Layers, MapPin, Building, AlertTriangle, Trash2, RefreshCw, Image as ImageIcon, ShieldCheck } from 'lucide-react';
import { type InventoryBookItem, type WarehouseStockDistribution } from '../types';

export interface EditInventoryBookModalProps {
  isOpen: boolean;
  item: InventoryBookItem | null;
  onClose: () => void;
  onSave: (updatedItem: InventoryBookItem, originalItem: InventoryBookItem) => void;
  onDelete?: (bookId: string, bookTitle: string) => void;
  onToast?: (message: string) => void;
}

const PRESET_CATEGORIES = [
  'Văn học',
  'Kinh tế',
  'Kỹ năng sống',
  'Thiếu nhi',
  'Tâm lý',
  'Manga - Comic',
  'Kinh điển',
  'Lịch sử',
  'Bán chạy',
  'Ấn bản đặc biệt',
  'Ngoại văn',
];

const PRESET_PUBLISHERS = [
  'NXB Kim Đồng',
  'NXB Trẻ',
  'NXB Nhã Nam',
  'NXB Tổng Hợp TP.HCM',
  'NXB Thế Giới',
  'NXB Hội Nhà Văn',
  'NXB Phụ Nữ',
  'NXB Dân Trí',
  'NXB Lao Động',
  'First News - Trí Việt',
];

const PRESET_LOCATIONS = [
  'Kệ A1 - Lô 1 (Tiền Sảnh)',
  'Kệ A2 - Lô 2 (Văn Học)',
  'Kệ A3 - Lô 1 (Kỹ Năng)',
  'Kệ B1 - Lô 3 (Kinh Tế)',
  'Kệ B2 - Lô 3 (Tâm Lý)',
  'Kệ C1 - Lô 2 (Thiếu Nhi)',
  'Kệ D1 - Kho Pallet Tầng 1',
  'Kệ D3 - Lô 1 (Kinh Điển)',
  'Kệ Trưng Bày Nổi Bật',
];

const SAMPLE_COVERS = [
  {
    name: 'Đại Dương Đen',
    url: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
  },
  {
    name: 'Cây Cam Ngọt',
    url: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
  },
  {
    name: 'Tư Duy Nhanh Chậm',
    url: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400',
  },
  {
    name: 'Nhà Giả Kim',
    url: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
  },
  {
    name: 'Muôn Kiếp Nhân Sinh',
    url: 'https://images.unsplash.com/photo-1516979187457-637abb4f9353?auto=format&fit=crop&q=80&w=400',
  },
  {
    name: 'Sách Nghệ Thuật & Ảnh',
    url: 'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?auto=format&fit=crop&q=80&w=400',
  },
];

export const EditInventoryBookModal: React.FC<EditInventoryBookModalProps> = ({
  isOpen,
  item,
  onClose,
  onSave,
  onDelete,
  onToast,
}) => {
  if (!isOpen || !item) return null;

  // Form states initialized with item data
  const [title, setTitle] = useState(item.title);
  const [author, setAuthor] = useState(item.author);
  const [publisher, setPublisher] = useState(item.publisher || 'NXB Tổng Hợp TP.HCM');
  const [sku, setSku] = useState(item.sku);
  const [barcode, setBarcode] = useState(item.barcode || '89352448' + Math.floor(10000 + Math.random() * 90000));
  const [isbn, setIsbn] = useState(item.isbn || '978-604-2-' + Math.floor(10000 + Math.random() * 90000));
  const [price, setPrice] = useState(item.price);
  const [costPrice, setCostPrice] = useState(item.costPrice);
  const [stock, setStock] = useState(item.stock);
  const [minStockAlert, setMinStockAlert] = useState(item.minStockAlert || 10);
  const [location, setLocation] = useState(item.location);
  const [tags, setTags] = useState<string[]>(item.tags || []);
  const [coverImage, setCoverImage] = useState(item.coverImage);
  const [newTagInput, setNewTagInput] = useState('');
  const [activeTab, setActiveTab] = useState<'general' | 'pricing' | 'inventory' | 'sync'>('general');
  const [showDeleteConfirm, setShowDeleteConfirm] = useState(false);

  // Multi-warehouse distribution state
  const [warehouseStock, setWarehouseStock] = useState<WarehouseStockDistribution[]>(() => {
    if (item.warehouseStock && item.warehouseStock.length > 0) {
      return item.warehouseStock;
    }
    // Default distribution across 3 primary warehouses
    const total = item.stock;
    const hcmStock = Math.ceil(total * 0.6);
    const storeQ1Stock = Math.floor(total * 0.25);
    const hnStock = Math.max(0, total - hcmStock - storeQ1Stock);
    return [
      {
        warehouseId: 'wh-hcm-main',
        warehouseName: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
        inStock: hcmStock,
        allocatedStock: 0,
        availableStock: hcmStock,
        shelfLocation: location || 'Kệ A3 - Lô 1',
      },
      {
        warehouseId: 'wh-store-q1',
        warehouseName: 'Kho Cửa Hàng Trưng Bày (Quận 1 - TP.HCM)',
        inStock: storeQ1Stock,
        allocatedStock: 0,
        availableStock: storeQ1Stock,
        shelfLocation: 'Kệ Trưng Bày Tiền Sảnh',
      },
      {
        warehouseId: 'wh-hn-hub',
        warehouseName: 'Kho Chi Nhánh Miền Bắc (Cầu Giấy - Hà Nội)',
        inStock: hnStock,
        allocatedStock: 0,
        availableStock: hnStock,
        shelfLocation: 'Kệ B2 - Lô 1',
      },
    ];
  });

  // Calculate profit margin & gross profit
  const grossProfit = price - costPrice;
  const profitMarginPercent = price > 0 ? Math.round((grossProfit / price) * 100) : 0;

  // Handle adding tag
  const handleAddTag = (tagToAdd: string) => {
    const trimmed = tagToAdd.trim();
    if (!trimmed) return;
    if (!tags.includes(trimmed)) {
      setTags([...tags, trimmed]);
    }
    setNewTagInput('');
  };

  // Handle removing tag
  const handleRemoveTag = (tagToRemove: string) => {
    setTags(tags.filter((t) => t !== tagToRemove));
  };

  // Generate new SKU
  const handleGenerateSku = () => {
    const prefix = author
      .split(' ')
      .map((w) => w[0])
      .join('')
      .toUpperCase()
      .slice(0, 3) || 'BK';
    const rand = Math.floor(100 + Math.random() * 900);
    const newGeneratedSku = `${prefix}-${rand}`;
    setSku(newGeneratedSku);
    if (onToast) onToast(`Đã tạo mã SKU mới: ${newGeneratedSku}`);
  };

  // Handle quick stock adjust
  const handleAdjustStock = (delta: number) => {
    const newSt = Math.max(0, stock + delta);
    setStock(newSt);
  };

  // Update specific warehouse stock
  const handleUpdateWarehouseStock = (whId: string, newQty: number) => {
    const safeQty = Math.max(0, newQty);
    const updated = warehouseStock.map((w) =>
      w.warehouseId === whId ? { ...w, inStock: safeQty, availableStock: safeQty } : w
    );
    setWarehouseStock(updated);
    // Auto-update total stock to match sum
    const newTotal = updated.reduce((sum, w) => sum + w.inStock, 0);
    setStock(newTotal);
  };

  // Submit Save
  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();

    if (!title.trim()) {
      if (onToast) onToast('Vui lòng nhập tựa sách!');
      return;
    }
    if (!sku.trim()) {
      if (onToast) onToast('Vui lòng nhập mã SKU!');
      return;
    }
    if (price < 0 || costPrice < 0) {
      if (onToast) onToast('Giá bán và giá vốn không được âm!');
      return;
    }

    const updatedItem: InventoryBookItem = {
      ...item,
      title: title.trim(),
      author: author.trim() || 'Nhiều tác giả',
      publisher: publisher.trim(),
      sku: sku.trim().toUpperCase(),
      barcode: barcode.trim(),
      isbn: isbn.trim(),
      price: Number(price),
      costPrice: Number(costPrice),
      stock: Number(stock),
      minStockAlert: Number(minStockAlert),
      location: location.trim() || 'Kệ kho chung',
      tags: tags.length > 0 ? tags : ['Sách'],
      coverImage: coverImage.trim() || item.coverImage,
      warehouseStock: warehouseStock,
      lastSyncTime: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
    };

    onSave(updatedItem, item);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-sm animate-in fade-in duration-200">
      <div
        className="bg-white rounded-3xl shadow-2xl border border-slate-200/80 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden animate-in zoom-in-95 duration-200"
        role="dialog"
        aria-modal="true"
      >
        {/* Modal Top Header */}
        <div className="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-blue-50/40 flex items-center justify-between gap-3 flex-shrink-0">
          <div className="flex items-center space-x-3 min-w-0">
            <div className="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center shadow-md shadow-blue-500/20 flex-shrink-0">
              <BookOpen className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="flex items-center gap-2 flex-wrap">
                <h2 className="text-base sm:text-lg font-black text-slate-900 tracking-tight truncate">
                  Chỉnh Sửa Thông Tin Sách Trong Kho
                </h2>
                <span className="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-800 border border-slate-300">
                  {sku}
                </span>
                <span
                  className={`text-[10px] font-extrabold px-2 py-0.5 rounded-full border ${
                    stock === 0
                      ? 'bg-rose-50 text-rose-700 border-rose-200'
                      : stock <= minStockAlert
                      ? 'bg-amber-50 text-amber-700 border-amber-200'
                      : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  }`}
                >
                  {stock === 0 ? 'Hết hàng' : stock <= minStockAlert ? '⚠️ Sắp hết hàng' : 'Còn hàng'} ({stock} cuốn)
                </span>
              </div>
              <p className="text-xs text-slate-500 truncate mt-0.5">
                Cập nhật thông tin xuất bản, bảng giá niêm yết, số lượng tồn kho và vị trí lưu trữ thực tế.
              </p>
            </div>
          </div>

          <button
            onClick={onClose}
            className="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer flex-shrink-0"
            title="Đóng modal (Esc)"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Modal Navigation Sub-Tabs */}
        <div className="flex items-center gap-1 px-5 pt-2 pb-0 border-b border-slate-200 bg-white overflow-x-auto no-scrollbar flex-shrink-0">
          {[
            { id: 'general', label: '1. Thông Tin & Xuất Bản', icon: BookOpen },
            { id: 'pricing', label: '2. Giá Bán & Lợi Nhuận', icon: DollarSign },
            { id: 'inventory', label: '3. Tồn Kho & Vị Trí Kệ', icon: Layers },
            { id: 'sync', label: '4. Đa Kho & Đồng Bộ ERP', icon: Building },
          ].map((tab) => {
            const Icon = tab.icon;
            const isActive = activeTab === tab.id;
            return (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id as any)}
                className={`flex items-center gap-2 px-3.5 py-2.5 text-xs font-bold border-b-2 transition-all whitespace-nowrap cursor-pointer ${
                  isActive
                    ? 'border-blue-600 text-blue-600 bg-blue-50/50 rounded-t-lg'
                    : 'border-transparent text-slate-500 hover:text-slate-900 hover:bg-slate-50 rounded-t-lg'
                }`}
              >
                <Icon className="w-3.5 h-3.5" />
                <span>{tab.label}</span>
              </button>
            );
          })}
        </div>

        {/* Modal Scrollable Body */}
        <form onSubmit={handleSave} className="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6">
          {/* TAB 1: GENERAL INFORMATION */}
          {activeTab === 'general' && (
            <div className="space-y-5 animate-in fade-in duration-150">
              {/* Top Banner with cover preview and main fields */}
              <div className="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                {/* Left: Book Cover preview & URL input */}
                <div className="md:col-span-4 bg-slate-50 p-4 rounded-2xl border border-slate-200 flex flex-col items-center text-center">
                  <div className="relative group w-32 h-44 rounded-xl overflow-hidden shadow-md border border-slate-200 bg-white mb-3">
                    <img
                      src={coverImage}
                      alt={title}
                      className="w-full h-full object-cover transition-transform group-hover:scale-105 duration-200"
                      onError={() =>
                        setCoverImage(
                          'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'
                        )
                      }
                    />
                    <div className="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                      <span className="text-white text-[10px] font-bold px-2 py-1 bg-black/60 rounded-md backdrop-blur-xs flex items-center gap-1">
                        <ImageIcon className="w-3 h-3" /> Xem trước
                      </span>
                    </div>
                  </div>

                  <label className="text-[11px] font-bold text-slate-600 mb-1 w-full text-left">
                    Link Ảnh Bìa Sách:
                  </label>
                  <input
                    type="url"
                    value={coverImage}
                    onChange={(e) => setCoverImage(e.target.value)}
                    placeholder="https://... ảnh bìa sách"
                    className="w-full px-2.5 py-1.5 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                  />

                  {/* Sample Cover Picker */}
                  <div className="w-full mt-3 pt-2 border-t border-slate-200/80 text-left">
                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">
                      Chọn nhanh bìa mẫu có sẵn:
                    </span>
                    <div className="grid grid-cols-6 gap-1.5">
                      {SAMPLE_COVERS.map((sc, idx) => (
                        <button
                          key={idx}
                          type="button"
                          onClick={() => setCoverImage(sc.url)}
                          title={sc.name}
                          className="w-full aspect-2/3 rounded-md overflow-hidden border border-slate-200 hover:border-blue-500 hover:scale-105 transition-all cursor-pointer"
                        >
                          <img src={sc.url} alt={sc.name} className="w-full h-full object-cover" />
                        </button>
                      ))}
                    </div>
                  </div>
                </div>

                {/* Right: Title, Author, Publisher, SKU, Barcode */}
                <div className="md:col-span-8 space-y-4">
                  <div>
                    <label className="block text-xs font-bold text-slate-800 mb-1">
                      Tựa Đề Sách <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="text"
                      required
                      value={title}
                      onChange={(e) => setTitle(e.target.value)}
                      placeholder="Nhập tên sách đầy đủ..."
                      className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                    />
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-bold text-slate-800 mb-1">
                        Tác Giả <span className="text-rose-500">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        value={author}
                        onChange={(e) => setAuthor(e.target.value)}
                        placeholder="Tên tác giả / dịch giả..."
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                      />
                    </div>

                    <div>
                      <label className="block text-xs font-bold text-slate-800 mb-1">
                        Nhà Xuất Bản
                      </label>
                      <div className="relative">
                        <input
                          type="text"
                          value={publisher}
                          onChange={(e) => setPublisher(e.target.value)}
                          placeholder="Chọn hoặc nhập NXB..."
                          className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                        />
                      </div>
                      <div className="flex flex-wrap gap-1 mt-1.5">
                        {PRESET_PUBLISHERS.slice(0, 4).map((p) => (
                          <button
                            key={p}
                            type="button"
                            onClick={() => setPublisher(p)}
                            className="text-[9px] px-1.5 py-0.5 rounded bg-slate-100 hover:bg-blue-100 text-slate-600 hover:text-blue-700 font-semibold cursor-pointer transition-colors"
                          >
                            + {p}
                          </button>
                        ))}
                      </div>
                    </div>
                  </div>

                  {/* SKU & Barcode & ISBN */}
                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                    <div>
                      <div className="flex items-center justify-between mb-1">
                        <label className="text-xs font-bold text-slate-800">
                          Mã SKU <span className="text-rose-500">*</span>
                        </label>
                        <button
                          type="button"
                          onClick={handleGenerateSku}
                          className="text-[10px] text-blue-600 hover:underline font-bold flex items-center gap-0.5 cursor-pointer"
                        >
                          <RefreshCw className="w-2.5 h-2.5" /> Tạo lại
                        </button>
                      </div>
                      <input
                        type="text"
                        required
                        value={sku}
                        onChange={(e) => setSku(e.target.value.toUpperCase())}
                        placeholder="VD: DNT-001"
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 uppercase"
                      />
                    </div>

                    <div>
                      <label className="block text-xs font-bold text-slate-800 mb-1">
                        Mã Vạch Barcode (EAN-13)
                      </label>
                      <input
                        type="text"
                        value={barcode}
                        onChange={(e) => setBarcode(e.target.value)}
                        placeholder="893..."
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-medium text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                      />
                    </div>

                    <div>
                      <label className="block text-xs font-bold text-slate-800 mb-1">
                        Mã ISBN-13
                      </label>
                      <input
                        type="text"
                        value={isbn}
                        onChange={(e) => setIsbn(e.target.value)}
                        placeholder="978-604-..."
                        className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-medium text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30"
                      />
                    </div>
                  </div>

                  {/* Category & Tags */}
                  <div>
                    <label className="block text-xs font-bold text-slate-800 mb-1">
                      Thể Loại & Nhãn Phân Loại (Tags)
                    </label>
                    <div className="flex flex-wrap items-center gap-1.5 p-2 bg-slate-50 rounded-xl border border-slate-200 mb-2">
                      {tags.map((t) => (
                        <span
                          key={t}
                          className="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-lg bg-blue-100 text-blue-800 border border-blue-200"
                        >
                          {t}
                          <button
                            type="button"
                            onClick={() => handleRemoveTag(t)}
                            className="hover:text-rose-600 cursor-pointer"
                          >
                            <X className="w-3 h-3" />
                          </button>
                        </span>
                      ))}

                      <div className="flex items-center gap-1">
                        <input
                          type="text"
                          value={newTagInput}
                          onChange={(e) => setNewTagInput(e.target.value)}
                          onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                              e.preventDefault();
                              handleAddTag(newTagInput);
                            }
                          }}
                          placeholder="Thêm tag mới + Enter..."
                          className="px-2 py-0.5 text-xs bg-white rounded-md border border-slate-200 text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-1 focus:ring-blue-500 w-36"
                        />
                        <button
                          type="button"
                          onClick={() => handleAddTag(newTagInput)}
                          className="px-2 py-0.5 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-xs font-bold cursor-pointer"
                        >
                          +
                        </button>
                      </div>
                    </div>

                    <div className="flex flex-wrap gap-1">
                      <span className="text-[10px] text-slate-400 font-bold uppercase mr-1 pt-0.5">Gợi ý:</span>
                      {PRESET_CATEGORIES.map((cat) => (
                        <button
                          key={cat}
                          type="button"
                          onClick={() => handleAddTag(cat)}
                          className={`text-[10px] px-2 py-0.5 rounded-md font-semibold transition-colors cursor-pointer ${
                            tags.includes(cat)
                              ? 'bg-blue-600 text-white'
                              : 'bg-white hover:bg-slate-100 text-slate-600 border border-slate-200'
                          }`}
                        >
                          {cat}
                        </button>
                      ))}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* TAB 2: PRICING & MARGINS */}
          {activeTab === 'pricing' && (
            <div className="space-y-5 animate-in fade-in duration-150">
              <div className="p-4 bg-gradient-to-r from-blue-50 via-indigo-50 to-emerald-50 rounded-2xl border border-blue-200/60 flex items-center justify-between">
                <div>
                  <h3 className="text-sm font-black text-slate-900">Thiết Lập Giá Bán & Tỷ Suất Lợi Nhuận</h3>
                  <p className="text-xs text-slate-600 mt-0.5">
                    Tự động tính toán lợi nhuận gộp và biên lợi nhuận (%) tương ứng trên từng cuốn sách bán ra.
                  </p>
                </div>
                <div className="text-right">
                  <span className="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">
                    Biên Lợi Nhuận:
                  </span>
                  <span
                    className={`text-lg font-black tabular-nums ${
                      profitMarginPercent >= 30
                        ? 'text-emerald-600'
                        : profitMarginPercent >= 15
                        ? 'text-amber-600'
                        : 'text-rose-600'
                    }`}
                  >
                    {profitMarginPercent}%
                  </span>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {/* Giá bán lẻ niêm yết */}
                <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                  <div className="flex items-center justify-between">
                    <label className="text-xs font-bold text-slate-800">
                      Giá Bán Niêm Yết (VNĐ) <span className="text-rose-500">*</span>
                    </label>
                    <span className="text-[10px] font-extrabold px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                      Hiển thị tới khách mua
                    </span>
                  </div>
                  <div className="relative">
                    <input
                      type="number"
                      required
                      min={0}
                      step={1000}
                      value={price}
                      onChange={(e) => setPrice(Number(e.target.value))}
                      className="w-full pl-4 pr-12 py-3 rounded-xl border border-slate-200 text-lg font-black text-slate-900 tabular-nums focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    />
                    <span className="absolute right-4 top-3.5 text-xs font-bold text-slate-400">VNĐ</span>
                  </div>
                  <p className="text-[11px] text-slate-500">
                    Bằng chữ: <strong className="text-slate-800">{price.toLocaleString('vi-VN')} đồng</strong>
                  </p>
                </div>

                {/* Giá vốn nhập kho */}
                <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                  <div className="flex items-center justify-between">
                    <label className="text-xs font-bold text-slate-800">
                      Giá Vốn Nhập Kho (VNĐ) <span className="text-rose-500">*</span>
                    </label>
                    <span className="text-[10px] font-extrabold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                      Giá từ NXB / Nhà Phân Phối
                    </span>
                  </div>
                  <div className="relative">
                    <input
                      type="number"
                      required
                      min={0}
                      step={1000}
                      value={costPrice}
                      onChange={(e) => setCostPrice(Number(e.target.value))}
                      className="w-full pl-4 pr-12 py-3 rounded-xl border border-slate-200 text-lg font-black text-slate-900 tabular-nums focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    />
                    <span className="absolute right-4 top-3.5 text-xs font-bold text-slate-400">VNĐ</span>
                  </div>
                  <p className="text-[11px] text-slate-500">
                    Bằng chữ: <strong className="text-slate-800">{costPrice.toLocaleString('vi-VN')} đồng</strong>
                  </p>
                </div>
              </div>

              {/* Profit Summary Breakdown */}
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                  <span className="text-[10px] text-slate-500 font-bold uppercase block">Lợi Nhuận Gộp / Cuốn</span>
                  <span
                    className={`text-base font-black tabular-nums ${
                      grossProfit >= 0 ? 'text-emerald-700' : 'text-rose-600'
                    }`}
                  >
                    {grossProfit.toLocaleString('vi-VN')}đ
                  </span>
                </div>

                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                  <span className="text-[10px] text-slate-500 font-bold uppercase block">Tỷ Suất Lợi Nhuận</span>
                  <span className="text-base font-black text-indigo-700 tabular-nums">{profitMarginPercent}%</span>
                </div>

                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                  <span className="text-[10px] text-slate-500 font-bold uppercase block">Đánh Giá Tỷ Suất</span>
                  <span
                    className={`inline-flex items-center gap-1 text-xs font-black px-2 py-0.5 rounded-full mt-0.5 ${
                      profitMarginPercent >= 30
                        ? 'bg-emerald-100 text-emerald-800'
                        : profitMarginPercent >= 15
                        ? 'bg-amber-100 text-amber-800'
                        : 'bg-rose-100 text-rose-800'
                    }`}
                  >
                    {profitMarginPercent >= 30 ? 'Siêu tốt (≥30%)' : profitMarginPercent >= 15 ? 'Ổn định (15-29%)' : 'Biên mỏng (<15%)'}
                  </span>
                </div>
              </div>
            </div>
          )}

          {/* TAB 3: INVENTORY & SHELF LOCATION */}
          {activeTab === 'inventory' && (
            <div className="space-y-5 animate-in fade-in duration-150">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {/* Total Stock */}
                <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                  <label className="text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span>Số Lượng Tồn Kho Thực Tế (Tổng)</span>
                    <span className="text-[10px] text-slate-400 font-medium">Đơn vị: cuốn</span>
                  </label>
                  <div className="flex items-center space-x-2">
                    <button
                      type="button"
                      onClick={() => handleAdjustStock(-10)}
                      className="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 font-bold text-xs cursor-pointer transition-colors"
                      title="Giảm 10 cuốn"
                    >
                      -10
                    </button>
                    <button
                      type="button"
                      onClick={() => handleAdjustStock(-1)}
                      className="w-10 py-2 rounded-xl bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 font-bold text-sm cursor-pointer transition-colors"
                      title="Giảm 1 cuốn"
                    >
                      -
                    </button>
                    <input
                      type="number"
                      required
                      min={0}
                      value={stock}
                      onChange={(e) => setStock(Math.max(0, Number(e.target.value)))}
                      className="flex-1 py-2 text-center rounded-xl border border-slate-200 text-xl font-black text-slate-900 tabular-nums focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                    />
                    <button
                      type="button"
                      onClick={() => handleAdjustStock(1)}
                      className="w-10 py-2 rounded-xl bg-slate-100 hover:bg-emerald-100 text-slate-700 hover:text-emerald-700 font-bold text-sm cursor-pointer transition-colors"
                      title="Tăng 1 cuốn"
                    >
                      +
                    </button>
                    <button
                      type="button"
                      onClick={() => handleAdjustStock(10)}
                      className="px-2.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs cursor-pointer transition-colors"
                      title="Tăng 10 cuốn"
                    >
                      +10
                    </button>
                  </div>

                  <p className="text-[11px] text-slate-500">
                    Giá trị tồn kho theo vốn:{' '}
                    <strong className="text-slate-800">{(stock * costPrice).toLocaleString('vi-VN')}đ</strong>
                  </p>
                </div>

                {/* Min Stock Alert */}
                <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                  <label className="text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span>Định Mức Tồn Kho Tối Thiểu (Cảnh báo)</span>
                    <span className="text-[10px] text-amber-600 font-bold">⚠️ Báo động khi ≤ mức này</span>
                  </label>
                  <input
                    type="number"
                    min={0}
                    value={minStockAlert}
                    onChange={(e) => setMinStockAlert(Math.max(0, Number(e.target.value)))}
                    className="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-base font-bold text-slate-900 tabular-nums focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                  />
                  <p className="text-[11px] text-slate-500">
                    Khi số lượng dưới mức này, hệ thống sẽ tự động ghim cảnh báo cần nhập thêm hàng.
                  </p>
                </div>
              </div>

              {/* Shelf Location */}
              <div className="p-4 bg-white rounded-2xl border border-slate-200 space-y-3">
                <label className="block text-xs font-bold text-slate-800">
                  Vị Trí Lưu Kho / Kệ Sách <span className="text-rose-500">*</span>
                </label>
                <div className="relative">
                  <MapPin className="w-4 h-4 text-slate-400 absolute left-3 top-3" />
                  <input
                    type="text"
                    required
                    value={location}
                    onChange={(e) => setLocation(e.target.value)}
                    placeholder="VD: Kệ A3 - Lô 1, Tủ Sách Quý..."
                    className="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20"
                  />
                </div>
                <div className="flex flex-wrap gap-1.5 pt-1">
                  <span className="text-[10px] text-slate-400 font-bold uppercase mr-1 pt-0.5">Vị trí phổ biến:</span>
                  {PRESET_LOCATIONS.map((loc) => (
                    <button
                      key={loc}
                      type="button"
                      onClick={() => setLocation(loc)}
                      className={`text-[10px] px-2 py-0.5 rounded-md font-medium transition-colors cursor-pointer ${
                        location === loc
                          ? 'bg-blue-600 text-white font-bold'
                          : 'bg-slate-100 hover:bg-slate-200 text-slate-700'
                      }`}
                    >
                      {loc}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          )}

          {/* TAB 4: MULTI-WAREHOUSE DISTRIBUTION & ERP SYNC */}
          {activeTab === 'sync' && (
            <div className="space-y-5 animate-in fade-in duration-150">
              {/* Multi-warehouse table */}
              <div className="space-y-3">
                <div className="flex items-center justify-between">
                  <h3 className="text-xs font-bold text-slate-800 uppercase tracking-wider">
                    Phân Bổ Tồn Kho Theo Chi Nhánh & Kho Vệ Tinh
                  </h3>
                  <span className="text-xs font-bold text-slate-600">
                    Tổng cộng: <strong className="text-blue-600 font-black">{stock}</strong> cuốn
                  </span>
                </div>

                <div className="rounded-xl border border-slate-200 overflow-hidden bg-white">
                  <table className="w-full text-left text-xs">
                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold text-[10px] uppercase">
                      <tr>
                        <th className="p-3">Kho Lưu Trữ</th>
                        <th className="p-3">Vị Trí Kệ</th>
                        <th className="p-3 text-center">Tồn Kho (Cuốn)</th>
                        <th className="p-3 text-center">Khả Dụng</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {warehouseStock.map((wh) => (
                        <tr key={wh.warehouseId} className="hover:bg-slate-50">
                          <td className="p-3 font-semibold text-slate-800">
                            <div className="flex items-center gap-1.5">
                              <Building className="w-3.5 h-3.5 text-blue-600 flex-shrink-0" />
                              <span>{wh.warehouseName}</span>
                            </div>
                          </td>
                          <td className="p-3">
                            <span className="font-mono text-[11px] text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
                              {wh.shelfLocation}
                            </span>
                          </td>
                          <td className="p-3 text-center">
                            <input
                              type="number"
                              min={0}
                              value={wh.inStock}
                              onChange={(e) =>
                                handleUpdateWarehouseStock(wh.warehouseId, Number(e.target.value))
                              }
                              className="w-20 text-center py-1 border border-slate-200 rounded-lg font-bold text-slate-900 tabular-nums focus:outline-hidden focus:ring-1 focus:ring-blue-500"
                            />
                          </td>
                          <td className="p-3 text-center font-bold text-emerald-700 tabular-nums">
                            {wh.availableStock} cuốn
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>

              {/* ERP Sync Info */}
              <div className="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                <h4 className="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                  <ShieldCheck className="w-4 h-4 text-emerald-600" />
                  <span>Mã Khóa Đồng Bộ Với Phần Mềm Bán Hàng (ERP)</span>
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div>
                    <label className="text-[11px] font-bold text-slate-600 block mb-1">Mã KiotViet Product ID</label>
                    <input
                      type="text"
                      value={item.kiotvietId || `KV-${item.sku}`}
                      readOnly
                      className="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-600"
                    />
                  </div>
                  <div>
                    <label className="text-[11px] font-bold text-slate-600 block mb-1">Mã Nhanh.vn ID</label>
                    <input
                      type="text"
                      value={item.nhanhvnId || `NHANH-${item.sku}`}
                      readOnly
                      className="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-600"
                    />
                  </div>
                  <div>
                    <label className="text-[11px] font-bold text-slate-600 block mb-1">Mã Sapo POS ID</label>
                    <input
                      type="text"
                      value={item.sapoId || `SAPO-${item.sku}`}
                      readOnly
                      className="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-600"
                    />
                  </div>
                </div>
                <p className="text-[10px] text-slate-400">
                  Lần đồng bộ 2 chiều gần nhất: {item.lastSyncTime || 'Hôm nay - 10:15'}. Tự động đồng bộ số lượng khi lưu thay đổi.
                </p>
              </div>
            </div>
          )}

          {/* Delete Confirmation Warning Box */}
          {showDeleteConfirm && (
            <div className="p-4 bg-rose-50 border border-rose-200 rounded-2xl space-y-3 animate-in fade-in duration-200">
              <div className="flex items-center gap-2 text-rose-800 font-bold text-xs">
                <AlertTriangle className="w-4 h-4 text-rose-600" />
                <span>Xác nhận xóa đầu sách này khỏi kho hàng?</span>
              </div>
              <p className="text-xs text-rose-700">
                Thao tác này sẽ gỡ bỏ <strong>{title}</strong> (SKU: {sku}) khỏi danh sách tồn kho bán lẻ.
              </p>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => {
                    if (onDelete) onDelete(item.id, title);
                    onClose();
                  }}
                  className="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer"
                >
                  Xác Nhận Xóa
                </button>
                <button
                  type="button"
                  onClick={() => setShowDeleteConfirm(false)}
                  className="px-3 py-1.5 bg-white text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Hủy Bỏ
                </button>
              </div>
            </div>
          )}

          {/* Modal Footer Controls */}
          <div className="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div className="flex items-center gap-2 w-full sm:w-auto">
              {onDelete && !showDeleteConfirm && (
                <button
                  type="button"
                  onClick={() => setShowDeleteConfirm(true)}
                  className="px-3 py-2 text-rose-600 hover:bg-rose-50 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                  <Trash2 className="w-4 h-4" />
                  <span>Xóa Khỏi Kho</span>
                </button>
              )}
            </div>

            <div className="flex items-center gap-2 w-full sm:w-auto justify-end">
              <button
                type="button"
                onClick={onClose}
                className="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors cursor-pointer"
              >
                Hủy Bỏ
              </button>
              <button
                type="submit"
                className="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-black shadow-md shadow-blue-500/20 flex items-center gap-1.5 transition-all cursor-pointer"
              >
                <Save className="w-4 h-4" />
                <span>Lưu Thay Đổi Thông Tin</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  );
};
