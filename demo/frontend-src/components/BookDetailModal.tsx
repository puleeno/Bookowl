import React, { useState } from 'react';
import { X, Star, BookOpen, ShoppingBag, ShieldCheck, Share2, Globe, ExternalLink, Store, Copy, Check, ChevronDown, ChevronUp } from 'lucide-react';
import { BookDetail, BookInfo } from '../types';
import { AiAudioPlayer } from './AiAudioPlayer';

interface BookDetailModalProps {
  isOpen: boolean;
  book: BookDetail | null;
  onClose: () => void;
  onBuyBook: (bookInfo: BookInfo) => void;
  onOpenBookPressSubsite?: (sellerName?: string) => void;
}

export const BookDetailModal: React.FC<BookDetailModalProps> = ({
  isOpen,
  book,
  onClose,
  onBuyBook,
  onOpenBookPressSubsite,
}) => {
  const [activeTab, setActiveTab] = useState<'synopsis' | 'sample'>('synopsis');
  const [showSellerProfile, setShowSellerProfile] = useState(false);
  const [copiedLink, setCopiedLink] = useState<'profile' | 'bookpress' | null>(null);

  if (!isOpen || !book) return null;

  const handleCopy = (text: string, type: 'profile' | 'bookpress') => {
    navigator.clipboard.writeText(text);
    setCopiedLink(type);
    setTimeout(() => setCopiedLink(null), 2000);
  };

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  const handleBuyClick = () => {
    const bookInfo: BookInfo = {
      id: book.id,
      title: book.title,
      authorName: book.author,
      price: book.price,
      originalPrice: book.originalPrice,
      publisher: book.publisher,
      ctaText: 't Ngay',
      ctaStyle: 'coral',
    };
    onClose();
    onBuyBook(bookInfo);
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3">
      <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95">
        {/* Header */}
        <div className="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50/80">
          <span className="text-xs font-bold text-gray-500 uppercase tracking-wider">
            Chi Tit S�ch
          </span>
          <button
            onClick={onClose}
            className="p-1 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-200 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Scrollable Content */}
        <div className="p-4 overflow-y-auto space-y-4">
          {/* Main Book Card Banner */}
          <div className="flex space-x-4 items-start">
            <img
              src={book.coverImage}
              alt={book.title}
              className="w-24 h-36 object-cover rounded-xl shadow-md border border-gray-100 flex-shrink-0"
            />
            <div className="flex-1 min-w-0">
              <span className="inline-block bg-blue-50 text-blue-600 text-[10px] font-bold px-2 py-0.5 rounded-full mb-1">
                {book.category}
              </span>
              <h2 className="text-base font-extrabold text-gray-900 leading-snug line-clamp-2">
                {book.title}
              </h2>
              <p className="text-xs text-gray-600 font-medium mt-1">
                T�c gi: <span className="text-gray-900 font-bold">{book.author}</span>
              </p>

              <div className="flex items-center space-x-2 mt-2 text-xs">
                <div className="flex items-center text-amber-500 font-bold">
                  <Star className="w-4 h-4 fill-amber-400 text-amber-400 mr-1" />
                  {book.rating}
                </div>
                <span className="text-gray-300"></span>
                <span className="text-gray-500 text-[11px]">{book.reviewCount} �nh gi�</span>
              </div>

              <div className="mt-3 flex items-baseline space-x-2">
                <span className="text-lg font-extrabold text-rose-600">
                  {formatPrice(book.price)}
                </span>
                {book.originalPrice && (
                  <span className="text-xs text-gray-400 line-through">
                    {formatPrice(book.originalPrice)}
                  </span>
                )}
              </div>
            </div>
          </div>

          {/* AI Audio Summary Mini Player */}
          <AiAudioPlayer
            bookTitle={book.title}
            author={book.author}
            summaryText={book.description}
            coverImage={book.coverImage}
          />

          {/* Publisher & Pages Specs */}
          <div className="grid grid-cols-3 gap-2 bg-gray-50 p-2.5 rounded-xl border border-gray-100 text-center text-xs">
            <div>
              <span className="text-[10px] text-gray-400 block">Nh� xut bn</span>
              <span className="font-bold text-gray-800 text-[11px] truncate block">
                {book.publisher}
              </span>
            </div>
            <div>
              <span className="text-[10px] text-gray-400 block">S trang</span>
              <span className="font-bold text-gray-800 text-[11px] block">{book.pages} trang</span>
            </div>
            <div>
              <span className="text-[10px] text-gray-400 block">T�nh trng</span>
              <span className="font-bold text-emerald-600 text-[11px] block">{book.condition}</span>
            </div>
          </div>

          {/* Seller Tag */}
          <div className="space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-blue-50/50 rounded-xl border border-blue-100/80">
              <div
                onClick={() => setShowSellerProfile(!showSellerProfile)}
                className="flex items-center space-x-2 min-w-0 cursor-pointer hover:opacity-85 transition-opacity"
                title="Click xem profile ca h�ng & link BookPress"
              >
                <img
                  src={book.sellerAvatar}
                  alt={book.sellerName}
                  className="w-7 h-7 rounded-full object-cover flex-shrink-0 border border-blue-200"
                />
                <div className="truncate">
                  <div className="flex items-center gap-1">
                    <span className="text-xs font-bold text-gray-900 block truncate">{book.sellerName}</span>
                    {showSellerProfile ? (
                      <ChevronUp className="w-3 h-3 text-slate-400" />
                    ) : (
                      <ChevronDown className="w-3 h-3 text-slate-400" />
                    )}
                  </div>
                  <span className="text-[10px] text-blue-600 font-semibold flex items-center gap-1">
                    <ShieldCheck className="w-3 h-3 text-emerald-500" /> Gian h�ng ch�nh h�ng � Xem Profile
                  </span>
                </div>
              </div>

              <button
                onClick={() => {
                  onClose();
                  onOpenBookPressSubsite?.(book.sellerName);
                }}
                className="px-2.5 py-1 bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-extrabold rounded-lg shadow-xs flex items-center gap-1 cursor-pointer transition-all active:scale-95"
                title="Gh� thm website BookPress ca gian h�ng n�y"
              >
                <Globe className="w-3 h-3 text-emerald-600" />
                <span>Gh� Sub-site</span>
              </button>
            </div>

            {/* Seller Profile Links Card Popup */}
            {showSellerProfile && (
              <div className="p-3 bg-white rounded-xl border border-blue-200 shadow-sm space-y-2 animate-in fade-in duration-150">
                <div className="flex items-center justify-between text-xs font-bold text-slate-900 border-b border-slate-100 pb-1.5">
                  <span className="flex items-center gap-1.5">
                    <Store className="w-3.5 h-3.5 text-blue-600" /> Li�n Kt Ca H�ng & BookPress
                  </span>
                  <span className="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.2 rounded-md">
                    Verified
                  </span>
                </div>

                {/* 1. BookOwl Store Profile Link */}
                <div className="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold text-slate-600">Link Profile Gian H�ng:</span>
                    <button
                      onClick={() =>
                        handleCopy(`https://bookowl.vn/store/@${book.sellerName.toLowerCase().replace(/\s+/g, '')}`, 'profile')
                      }
                      className="text-[10px] font-bold text-blue-600 hover:text-blue-700 flex items-center gap-0.5 cursor-pointer"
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
                  <p className="font-mono text-[10px] text-slate-700 truncate select-all">
                    https://bookowl.vn/store/@{book.sellerName.toLowerCase().replace(/\s+/g, '')}
                  </p>
                </div>

                {/* 2. BookPress Sub-site Link */}
                <div className="p-2 rounded-lg bg-emerald-50/50 border border-emerald-200/80 text-xs space-y-1">
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-bold text-emerald-800">Link BookPress Sub-site:</span>
                    <button
                      onClick={() =>
                        handleCopy(`https://${book.sellerName.toLowerCase().replace(/\s+/g, '')}books.vn`, 'bookpress')
                      }
                      className="text-[10px] font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-0.5 cursor-pointer"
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
                  <p className="font-mono text-[10px] text-emerald-900 truncate select-all">
                    https://{book.sellerName.toLowerCase().replace(/\s+/g, '')}books.vn
                  </p>
                </div>
              </div>
            )}
          </div>

          {/* Toggle Tabs: Synopsis vs Sample Chapter */}
          <div className="flex border-b border-gray-200">
            <button
              onClick={() => setActiveTab('synopsis')}
              className={`flex-1 py-2 text-xs font-bold transition-all border-b-2 ${
                activeTab === 'synopsis'
                  ? 'border-blue-600 text-blue-600'
                  : 'border-transparent text-gray-400 hover:text-gray-600'
              }`}
            >
              Ni Dung S�ch
            </button>
            <button
              onClick={() => setActiveTab('sample')}
              className={`flex-1 py-2 text-xs font-bold transition-all border-b-2 ${
                activeTab === 'sample'
                  ? 'border-blue-600 text-blue-600'
                  : 'border-transparent text-gray-400 hover:text-gray-600'
              }`}
            >
               c Th on Tr�ch
            </button>
          </div>

          {/* Tab Content */}
          {activeTab === 'synopsis' ? (
            <p className="text-xs text-gray-700 leading-relaxed whitespace-pre-line">
              {book.description}
            </p>
          ) : (
            <div className="bg-amber-50/60 p-3 rounded-xl border border-amber-100 text-xs text-gray-800 leading-relaxed font-serif whitespace-pre-line italic">
              {book.sampleChapterText || 'on c th ang c cp nht th�m...'}
            </div>
          )}
        </div>

        {/* Footer Action */}
        <div className="p-3 border-t border-gray-100 bg-white flex space-x-2">
          <button
            onClick={handleBuyClick}
            className="flex-1 py-3 bg-rose-500 hover:bg-rose-600 active:scale-[0.99] text-white font-bold text-xs rounded-xl shadow-md transition-all flex items-center justify-center gap-1.5"
          >
            <ShoppingBag className="w-4 h-4" />
            t Mua Ngay ({formatPrice(book.price)})
          </button>
        </div>
      </div>
    </div>
  );
};
