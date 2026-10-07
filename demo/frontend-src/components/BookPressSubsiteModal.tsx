import React, { useState } from 'react';
import {
  Globe,
  CheckCircle2,
  Copy,
  ExternalLink,
  ShieldCheck,
  Star,
  ShoppingBag,
  MessageSquare,
  Sparkles,
  Search,
  Filter,
  Share2,
  X,
  Phone,
  MapPin,
  Clock,
  Award,
  Tag,
  Store,
  ChevronRight,
  Info,
  Check,
  Zap,
  Wand2,
} from 'lucide-react';
import { BookDetail, BookInfo } from '../types';

export interface BookPressStoreData {
  id: string;
  storeName: string;
  slug: string;
  customDomain?: string;
  isCustomDomainActive?: boolean;
  sslStatus?: 'active' | 'pending' | 'none';
  slogan: string;
  description: string;
  logo: string;
  banner: string;
  rating: number;
  reviewsCount: number;
  followersCount: number;
  salesCount: number;
  joinedDate: string;
  location: string;
  phone: string;
  email: string;
  theme: 'amber' | 'blue' | 'emerald' | 'rose' | 'dark';
  vouchers: {
    code: string;
    discount: string;
    minOrder: string;
    badge: string;
  }[];
}

interface BookPressSubsiteModalProps {
  isOpen: boolean;
  onClose: () => void;
  storeData?: BookPressStoreData;
  books?: BookDetail[];
  onBuyBook: (bookInfo: BookInfo) => void;
  onInspectBook: (book: BookDetail) => void;
  onOpenChatWithSeller?: (sellerName: string) => void;
}

export const DEFAULT_BOOKPRESS_STORE: BookPressStoreData = {
  id: 'store-bp-01',
  storeName: 'Nh� S�ch Nht Nam (BookPress)',
  slug: 'tiemsachnhatnam',
  customDomain: 'nhatnambooks.vn',
  isCustomDomainActive: true,
  sslStatus: 'active',
  slogan: 'Ni kt ni tri thc & gieo mm am m� c s�ch',
  description:
    'Chuy�n cung cp c�c u s�ch bn quyn mi 100%, s�ch xa him chn lc, giao h�ng ho tc to�n quc vi �ng g�i 3 lp chng s�c bo v ti a.',
  logo: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200',
  banner: 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=1200',
  rating: 4.95,
  reviewsCount: 3840,
  followersCount: 18200,
  salesCount: 14500,
  joinedDate: 'Th�ng 3/2023',
  location: 'Qun 1, Th�nh ph H Ch� Minh',
  phone: '0908 888 999',
  email: 'contact@nhatnambooks.vn',
  theme: 'blue',
  vouchers: [
    { code: 'BOOKPRESS20K', discount: 'Gim 20.000', minOrder: 'Cho n t 150k', badge: 'M� C QUYN' },
    { code: 'FREESHIPBP', discount: 'Freeship 0', minOrder: 'Cho n t 200k', badge: 'FREESHIP' },
    { code: 'VIP15OFF', discount: 'Gim 15%', minOrder: 'Ti a 50k', badge: 'KH�CH H�NG TH�N THIT' },
  ],
};

export const BookPressSubsiteModal: React.FC<BookPressSubsiteModalProps> = ({
  isOpen,
  onClose,
  storeData = DEFAULT_BOOKPRESS_STORE,
  books = [],
  onBuyBook,
  onInspectBook,
  onOpenChatWithSeller,
}) => {
  const [activeTab, setActiveTab] = useState<'home' | 'catalog' | 'vouchers' | 'about'>('home');
  const [searchQuery, setSearchQuery] = useState('');
  const [isFollowing, setIsFollowing] = useState(false);
  const [copiedDomain, setCopiedDomain] = useState(false);
  const [claimedVouchers, setClaimedVouchers] = useState<Record<string, boolean>>({});

  if (!isOpen) return null;

  // Filter books for this store
  const storeBooks = books.filter(
    (b) =>
      b.sellerName?.toLowerCase().includes(storeData.storeName.toLowerCase()) ||
      storeData.storeName.toLowerCase().includes(b.sellerName?.toLowerCase() || '') ||
      true // fallback to show catalog if matching mock
  );

  const filteredCatalog = storeBooks.filter((b) =>
    b.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
    b.author.toLowerCase().includes(searchQuery.toLowerCase())
  );

  const fullDomainUrl = storeData.isCustomDomainActive && storeData.customDomain
    ? `https://${storeData.customDomain}`
    : `https://${storeData.slug}.bookpress.vn`;

  const handleCopyDomain = () => {
    navigator.clipboard.writeText(fullDomainUrl);
    setCopiedDomain(true);
    setTimeout(() => setCopiedDomain(false), 2000);
  };

  const handleClaimVoucher = (code: string) => {
    setClaimedVouchers((prev) => ({ ...prev, [code]: true }));
  };

  // Theme color styles
  const themeStyles = {
    blue: {
      bg: 'from-slate-900 via-blue-950 to-slate-900',
      accent: 'bg-blue-600 hover:bg-blue-700 text-white',
      badge: 'bg-blue-500/20 text-blue-300 border-blue-400/30',
      border: 'border-blue-500/30',
    },
    amber: {
      bg: 'from-amber-950 via-slate-900 to-stone-900',
      accent: 'bg-amber-600 hover:bg-amber-700 text-white',
      badge: 'bg-amber-500/20 text-amber-300 border-amber-400/30',
      border: 'border-amber-500/30',
    },
    emerald: {
      bg: 'from-emerald-950 via-slate-900 to-teal-950',
      accent: 'bg-emerald-600 hover:bg-emerald-700 text-white',
      badge: 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30',
      border: 'border-emerald-500/30',
    },
    rose: {
      bg: 'from-rose-950 via-slate-900 to-pink-950',
      accent: 'bg-rose-600 hover:bg-rose-700 text-white',
      badge: 'bg-rose-500/20 text-rose-300 border-rose-400/30',
      border: 'border-rose-500/30',
    },
    dark: {
      bg: 'from-slate-950 via-zinc-900 to-black',
      accent: 'bg-indigo-600 hover:bg-indigo-700 text-white',
      badge: 'bg-indigo-500/20 text-indigo-300 border-indigo-400/30',
      border: 'border-indigo-500/30',
    },
  }[storeData.theme || 'blue'];

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-0 sm:p-3 md:p-6 overflow-y-auto animate-in fade-in">
      <div className="w-full max-w-5xl bg-white min-h-screen sm:min-h-[850px] sm:rounded-3xl shadow-2xl flex flex-col overflow-hidden relative border border-slate-200">
        
        {/*  BookPress Platform Domain Bar Header */}
        <div className="bg-slate-900 text-slate-200 text-xs px-3 py-2 flex flex-wrap items-center justify-between gap-2 border-b border-slate-800">
          <div className="flex items-center gap-2 min-w-0">
            <span className="flex items-center gap-1 font-black bg-gradient-to-r from-blue-400 to-indigo-400 text-transparent bg-clip-text text-sm">
              <Sparkles className="w-4 h-4 text-amber-400" /> BookPress
            </span>
            <span className="hidden sm:inline text-slate-500">|</span>
            
            {/* Domain Pill Display */}
            <div className="flex items-center gap-1.5 bg-slate-800/90 hover:bg-slate-800 text-slate-200 px-2.5 py-1 rounded-full border border-slate-700 text-xs font-mono truncate">
              <Globe className="w-3.5 h-3.5 text-emerald-400 flex-shrink-0" />
              <span className="font-semibold text-emerald-300 truncate">{fullDomainUrl}</span>
              {storeData.isCustomDomainActive && (
                <span className="bg-emerald-500/20 text-emerald-400 text-[9px] font-bold px-1.5 py-0.2 rounded-full border border-emerald-500/40">
                  Custom Domain
                </span>
              )}
            </div>

            <button
              onClick={handleCopyDomain}
              className="p-1 text-slate-400 hover:text-white rounded-md hover:bg-slate-800 transition-colors cursor-pointer"
              title="Sao ch�p li�n kt sub-site"
            >
              {copiedDomain ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
            </button>
          </div>

          <div className="flex items-center gap-2">
            <span className="text-[10px] text-slate-400 hidden md:inline">
              Trang web ca h�ng c lp chy tr�n h tng BookPress
            </span>
            <button
              onClick={onClose}
              className="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-full transition-colors cursor-pointer"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>

        {/* Scrollable Subsite Body */}
        <div className="flex-1 overflow-y-auto bg-slate-50">
          
          {/* Hero Banner Header */}
          <div className="relative h-44 sm:h-60 w-full overflow-hidden bg-slate-900">
            <img
              src={storeData.banner}
              alt={storeData.storeName}
              className="w-full h-full object-cover opacity-60"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent" />

            {/* Sub-site Badge Overlay */}
            <div className="absolute top-3 right-3 flex items-center gap-2">
              <span className="bg-slate-900/80 backdrop-blur-md text-white text-[10px] font-bold px-3 py-1 rounded-full border border-white/20 flex items-center gap-1">
                <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" /> SSL Chng Gi Mo
              </span>
            </div>

            {/* Store Profile Identity Card */}
            <div className="absolute bottom-3 left-3 right-3 sm:left-6 sm:right-6 flex flex-col sm:flex-row items-start sm:items-end justify-between gap-3 text-white">
              <div className="flex items-end space-x-3 sm:space-x-4">
                <img
                  src={storeData.logo}
                  alt={storeData.storeName}
                  className="w-16 h-16 sm:w-22 sm:h-22 rounded-2xl object-cover border-2 border-white shadow-xl bg-white"
                />
                <div>
                  <div className="flex items-center gap-2 flex-wrap">
                    <h1 className="text-base sm:text-2xl font-black tracking-tight text-white drop-shadow-md">
                      {storeData.storeName}
                    </h1>
                    <span className="bg-blue-600 text-white text-[9px] font-black px-2 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-0.5">
                      <CheckCircle2 className="w-3 h-3" /> Chnh H�ng
                    </span>
                  </div>
                  <p className="text-xs text-slate-200 mt-1 max-w-lg line-clamp-1 italic">
                    "{storeData.slogan}"
                  </p>
                  <div className="flex items-center gap-3 text-[11px] text-slate-300 mt-1.5 flex-wrap">
                    <span className="flex items-center text-amber-300 font-bold">
                      <Star className="w-3.5 h-3.5 fill-amber-400 mr-1" />
                      {storeData.rating} ({storeData.reviewsCount} �nh gi�)
                    </span>
                    <span></span>
                    <span className="font-semibold text-white">
                      {storeData.followersCount.toLocaleString()} ngi theo d�i
                    </span>
                    <span></span>
                    <span>� b�n {storeData.salesCount.toLocaleString()} cun</span>
                  </div>
                </div>
              </div>

              {/* Action Buttons */}
              <div className="flex items-center gap-2 w-full sm:w-auto">
                <button
                  onClick={() => setIsFollowing(!isFollowing)}
                  className={`flex-1 sm:flex-initial px-4 py-2 rounded-xl text-xs font-black transition-all shadow-md cursor-pointer ${
                    isFollowing
                      ? 'bg-slate-700 text-slate-200 hover:bg-slate-600'
                      : 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white hover:opacity-90 active:scale-95'
                  }`}
                >
                  {isFollowing ? ' � Theo D�i Shop' : '+ Theo D�i Shop'}
                </button>

                {onOpenChatWithSeller && (
                  <button
                    onClick={() => onOpenChatWithSeller(storeData.storeName)}
                    className="flex-1 sm:flex-initial px-4 py-2 bg-white/20 hover:bg-white/30 text-white font-bold text-xs rounded-xl backdrop-blur-md border border-white/30 transition-all cursor-pointer flex items-center justify-center gap-1.5"
                  >
                    <MessageSquare className="w-4 h-4" /> Nhn Tin Shop
                  </button>
                )}
              </div>
            </div>
          </div>

          {/* Subsite Navigation Bar */}
          <div className="sticky top-0 z-20 bg-white border-b border-slate-200 px-3 sm:px-6 py-2 flex items-center justify-between gap-2 shadow-xs">
            <div className="flex items-center gap-1 overflow-x-auto no-scrollbar py-0.5">
              <button
                onClick={() => setActiveTab('home')}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap cursor-pointer ${
                  activeTab === 'home'
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                 Trang Ch Shop
              </button>
              <button
                onClick={() => setActiveTab('catalog')}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap cursor-pointer ${
                  activeTab === 'catalog'
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                 Tt C S�ch ({storeBooks.length})
              </button>
              <button
                onClick={() => setActiveTab('vouchers')}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap cursor-pointer ${
                  activeTab === 'vouchers'
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                 Voucher Shop
              </button>
              <button
                onClick={() => setActiveTab('about')}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap cursor-pointer ${
                  activeTab === 'about'
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                 Gii Thiu & Li�n H
              </button>
            </div>

            {/* Custom Domain Badge */}
            <div className="hidden md:flex items-center gap-1.5 bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2.5 py-1 rounded-lg border border-emerald-200">
              <Globe className="w-3.5 h-3.5" /> BookPress Storefront
            </div>
          </div>

          {/* TAB 1: HOME */}
          {activeTab === 'home' && (
            <div className="p-3 sm:p-6 space-y-6">
              
              {/* Voucher Highlight Banner */}
              <div className="bg-gradient-to-r from-amber-500 via-rose-500 to-indigo-600 rounded-2xl p-4 text-white shadow-md flex flex-col md:flex-row items-center justify-between gap-3">
                <div className="flex items-center space-x-3">
                  <div className="p-2.5 bg-white/20 rounded-xl">
                    <Tag className="w-6 h-6 text-yellow-200" />
                  </div>
                  <div>
                    <h3 className="text-sm font-black uppercase tracking-wide">
                      u �i c Quyn Ti Sub-site {storeData.storeName}
                    </h3>
                    <p className="text-xs text-amber-100 mt-0.5">
                      Nhp m� c quyn ti gi h�ng gim trc tip ti 50.000 khi mua qua domain ri�ng!
                    </p>
                  </div>
                </div>
                <button
                  onClick={() => setActiveTab('vouchers')}
                  className="px-4 py-2 bg-white text-slate-900 hover:bg-amber-50 font-black text-xs rounded-xl shadow-xs transition-transform active:scale-95 cursor-pointer whitespace-nowrap"
                >
                  Sn Voucher Ngay
                </button>
              </div>

              {/* Featured Store Highlights Grid */}
              <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div className="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs text-center space-y-1">
                  <ShieldCheck className="w-6 h-6 text-blue-600 mx-auto" />
                  <p className="text-xs font-bold text-slate-900">100% S�ch Tht</p>
                  <p className="text-[10px] text-slate-500">Ho�n tin 200% nu ph�t hin s�ch gi</p>
                </div>
                <div className="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs text-center space-y-1">
                  <Zap className="w-6 h-6 text-amber-500 mx-auto" />
                  <p className="text-xs font-bold text-slate-900">Giao Ho Tc 2H</p>
                  <p className="text-[10px] text-slate-500">H tr ni th�nh TP.HCM & H� Ni</p>
                </div>
                <div className="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs text-center space-y-1">
                  <Award className="w-6 h-6 text-emerald-600 mx-auto" />
                  <p className="text-xs font-bold text-slate-900">Bc S�ch Min Ph�</p>
                  <p className="text-[10px] text-slate-500">Tng k�m bookmark c quyn</p>
                </div>
                <div className="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs text-center space-y-1">
                  <Globe className="w-6 h-6 text-indigo-600 mx-auto" />
                  <p className="text-xs font-bold text-slate-900">Custom Domain</p>
                  <p className="text-[10px] text-slate-500">H tng c lp n nh 99.9%</p>
                </div>
              </div>

              {/* Featured Books Collection */}
              <div>
                <div className="flex items-center justify-between mb-3">
                  <h3 className="text-sm sm:text-base font-extrabold text-slate-900 flex items-center gap-1.5">
                     S�ch Ni Bt B�n Chy Nht
                  </h3>
                  <button
                    onClick={() => setActiveTab('catalog')}
                    className="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-0.5 cursor-pointer"
                  >
                    Xem tt c <ChevronRight className="w-3.5 h-3.5" />
                  </button>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                  {storeBooks.slice(0, 5).map((b) => (
                    <div
                      key={b.id}
                      className="bg-white rounded-2xl border border-slate-200/80 p-2.5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group"
                    >
                      <div className="relative overflow-hidden rounded-xl">
                        <img
                          src={b.coverImage}
                          alt={b.title}
                          onClick={() => onInspectBook(b)}
                          className="w-full h-36 sm:h-44 object-cover rounded-xl group-hover:scale-105 transition-transform duration-300 cursor-pointer"
                        />
                        <span className="absolute top-1.5 left-1.5 bg-slate-900/80 backdrop-blur-md text-amber-300 text-[9px] font-bold px-2 py-0.5 rounded-full">
                          {b.condition}
                        </span>
                      </div>

                      <div className="mt-2 flex-1 flex flex-col justify-between">
                        <div>
                          <h4
                            onClick={() => onInspectBook(b)}
                            className="font-bold text-xs text-slate-900 line-clamp-2 hover:text-blue-600 cursor-pointer leading-snug"
                          >
                            {b.title}
                          </h4>
                          <p className="text-[10px] text-slate-500 mt-0.5 truncate">{b.author}</p>
                        </div>

                        <div className="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                          <div>
                            <p className="text-xs font-black text-rose-600">
                              {formatPrice(b.price)}
                            </p>
                          </div>
                          <button
                            onClick={() =>
                              onBuyBook({
                                id: b.id,
                                title: b.title,
                                authorName: b.author,
                                price: b.price,
                                ctaText: 'Mua Ngay',
                                ctaStyle: 'coral',
                              })
                            }
                            className="p-1.5 bg-rose-500 hover:bg-rose-600 text-white rounded-lg transition-transform active:scale-90 cursor-pointer shadow-xs"
                            title="Mua s�ch ngay"
                          >
                            <ShoppingBag className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </div>

              {/* Store Biography & Mission */}
              <div className="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <h3 className="text-xs font-black text-slate-900 uppercase tracking-wider text-slate-500">
                  V Ch�ng T�i ({storeData.storeName})
                </h3>
                <p className="text-xs text-slate-700 leading-relaxed font-medium">
                  {storeData.description}
                </p>
              </div>
            </div>
          )}

          {/* TAB 2: CATALOG */}
          {activeTab === 'catalog' && (
            <div className="p-3 sm:p-6 space-y-4">
              {/* Search Bar inside Store */}
              <div className="relative">
                <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                <input
                  type="text"
                  placeholder={`T�m kim t�c phm trong nh� s�ch ${storeData.storeName}...`}
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  className="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-xs"
                />
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                {filteredCatalog.map((b) => (
                  <div
                    key={b.id}
                    className="bg-white rounded-2xl border border-slate-200/80 p-2.5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group"
                  >
                    <div className="relative overflow-hidden rounded-xl">
                      <img
                        src={b.coverImage}
                        alt={b.title}
                        onClick={() => onInspectBook(b)}
                        className="w-full h-36 sm:h-44 object-cover rounded-xl group-hover:scale-105 transition-transform duration-300 cursor-pointer"
                      />
                      <span className="absolute top-1.5 left-1.5 bg-slate-900/80 backdrop-blur-md text-amber-300 text-[9px] font-bold px-2 py-0.5 rounded-full">
                        {b.condition}
                      </span>
                    </div>

                    <div className="mt-2 flex-1 flex flex-col justify-between">
                      <div>
                        <h4
                          onClick={() => onInspectBook(b)}
                          className="font-bold text-xs text-slate-900 line-clamp-2 hover:text-blue-600 cursor-pointer leading-snug"
                        >
                          {b.title}
                        </h4>
                        <p className="text-[10px] text-slate-500 mt-0.5 truncate">{b.author}</p>
                      </div>

                      <div className="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <div>
                          <p className="text-xs font-black text-rose-600">
                            {formatPrice(b.price)}
                          </p>
                        </div>
                        <button
                          onClick={() =>
                            onBuyBook({
                              id: b.id,
                              title: b.title,
                              authorName: b.author,
                              price: b.price,
                              ctaText: 'Mua Ngay',
                              ctaStyle: 'coral',
                            })
                          }
                          className="px-2.5 py-1.5 bg-rose-500 hover:bg-rose-600 text-white rounded-lg transition-transform active:scale-90 cursor-pointer shadow-xs text-xs font-bold flex items-center gap-1"
                        >
                          <ShoppingBag className="w-3.5 h-3.5" /> Mua
                        </button>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* TAB 3: VOUCHERS */}
          {activeTab === 'vouchers' && (
            <div className="p-3 sm:p-6 space-y-4">
              <h3 className="text-sm font-extrabold text-slate-900">
                 Kho M� Gim Gi� c Quyn Sub-site
              </h3>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                {storeData.vouchers.map((v) => {
                  const isClaimed = claimedVouchers[v.code];
                  return (
                    <div
                      key={v.code}
                      className="bg-white p-4 rounded-2xl border border-amber-200/80 shadow-xs flex justify-between items-center relative overflow-hidden"
                    >
                      <div className="space-y-1">
                        <span className="bg-amber-100 text-amber-800 text-[9px] font-extrabold px-2 py-0.5 rounded-full">
                          {v.badge}
                        </span>
                        <h4 className="text-sm font-black text-slate-900">{v.discount}</h4>
                        <p className="text-[11px] text-slate-500">{v.minOrder}</p>
                        <p className="text-[10px] font-mono text-blue-600 font-bold">M�: {v.code}</p>
                      </div>

                      <button
                        onClick={() => handleClaimVoucher(v.code)}
                        disabled={isClaimed}
                        className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                          isClaimed
                            ? 'bg-emerald-100 text-emerald-700 font-bold'
                            : 'bg-amber-500 hover:bg-amber-600 text-white shadow-xs'
                        }`}
                      >
                        {isClaimed ? ' � Lu' : 'Lu M�'}
                      </button>
                    </div>
                  );
                })}
              </div>
            </div>
          )}

          {/* TAB 4: ABOUT */}
          {activeTab === 'about' && (
            <div className="p-3 sm:p-6 space-y-4">
              <div className="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 className="text-sm font-black text-slate-900 flex items-center gap-2">
                  <Store className="w-4 h-4 text-blue-600" /> Th�ng Tin Ca H�ng & Domain BookPress
                </h3>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                  <div className="p-3 bg-slate-50 rounded-xl space-y-1">
                    <p className="text-slate-400 font-medium">T�n Ca H�ng</p>
                    <p className="font-bold text-slate-900">{storeData.storeName}</p>
                  </div>

                  <div className="p-3 bg-emerald-50/60 rounded-xl space-y-1 border border-emerald-100">
                    <p className="text-emerald-700 font-medium flex items-center gap-1">
                      <Globe className="w-3.5 h-3.5" /> Domain Ri�ng (BookPress Custom Domain)
                    </p>
                    <p className="font-mono font-bold text-emerald-900">{fullDomainUrl}</p>
                  </div>

                  <div className="p-3 bg-slate-50 rounded-xl space-y-1">
                    <p className="text-slate-400 font-medium flex items-center gap-1">
                      <Phone className="w-3.5 h-3.5" /> S in Thoi
                    </p>
                    <p className="font-bold text-slate-900">{storeData.phone}</p>
                  </div>

                  <div className="p-3 bg-slate-50 rounded-xl space-y-1">
                    <p className="text-slate-400 font-medium flex items-center gap-1">
                      <MapPin className="w-3.5 h-3.5" /> a Ch Kho H�ng
                    </p>
                    <p className="font-bold text-slate-900">{storeData.location}</p>
                  </div>
                </div>

                <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                  <span>Ng�y tham gia: {storeData.joinedDate}</span>
                  <span className="text-emerald-600 font-bold flex items-center gap-1">
                    <CheckCircle2 className="w-3.5 h-3.5" /> � x�c thc giy ph�p KKD
                  </span>
                </div>
              </div>
            </div>
          )}

        </div>

        {/* Footer info bar */}
        <div className="bg-slate-900 text-slate-400 text-[11px] px-4 py-2.5 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-2">
          <span>� 2026 {storeData.storeName}  Powered by BookPress Sub-Site Engine</span>
          <span className="flex items-center gap-1 text-slate-300">
            <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" /> B�o c�o vi phm / �ng g�p � kin
          </span>
        </div>

      </div>
    </div>
  );
};
