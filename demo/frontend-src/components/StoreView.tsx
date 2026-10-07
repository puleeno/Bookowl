import React, { useState } from 'react';
import { ShoppingBag, Filter, ShieldCheck, Truck, Sparkles, Tag, Store, PlusCircle, Globe } from 'lucide-react';
import { BookDetail, BookInfo } from '../types';

interface StoreViewProps {
  books: BookDetail[];
  onBuyBook: (bookInfo: BookInfo) => void;
  onInspectBook: (book: BookDetail) => void;
  onOpenSellerDashboard?: () => void;
  onOpenBookPressSubsite?: (sellerName?: string) => void;
}

export const StoreView: React.FC<StoreViewProps> = ({
  books,
  onBuyBook,
  onInspectBook,
  onOpenSellerDashboard,
  onOpenBookPressSubsite,
}) => {
  const [storeFilter, setStoreFilter] = useState<'all' | 'new' | 'used'>('all');

  const filteredBooks = books.filter((b) => {
    if (storeFilter === 'new') return b.condition.includes('mi');
    if (storeFilter === 'used') return !b.condition.includes('mi');
    return true;
  });

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  return (
    <div className="pb-24 px-3 pt-3 space-y-3">
      {/* Store Guarantee & Seller Dashboard Banner */}
      <div className="p-3 bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 text-white rounded-2xl flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 shadow-md">
        <div className="flex items-center space-x-3">
          <div className="p-2 bg-white/20 rounded-xl flex-shrink-0">
            <ShieldCheck className="w-6 h-6 text-emerald-300" />
          </div>
          <div>
            <h3 className="text-xs font-black tracking-tight">Ch S�ch & Nh� S�ch BookOwl</h3>
            <p className="text-[10px] text-blue-100 mt-0.5">
              100% S�ch chn lc  Kim tra h�ng trc khi thanh to�n
            </p>
          </div>
        </div>

        {onOpenSellerDashboard && (
          <button
            onClick={onOpenSellerDashboard}
            className="px-3.5 py-2 bg-white text-blue-700 hover:bg-blue-50 font-black text-xs rounded-xl shadow-xs transition-transform active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
          >
            <Store className="w-4 h-4 text-blue-600" />
            <span>K�nh Ch Shop</span>
            <span className="bg-rose-500 text-white text-[9px] font-extrabold px-1.5 py-0.2 rounded-full">
              ng S�ch
            </span>
          </button>
        )}
      </div>

      {/* Filter Tabs */}
      <div className="flex border-b border-gray-200 bg-white p-1 rounded-xl gap-1 text-xs font-bold overflow-x-auto no-scrollbar">
        <button
          onClick={() => setStoreFilter('all')}
          className={`flex-1 min-w-[100px] py-2 px-2.5 rounded-lg transition-all whitespace-nowrap text-center ${
            storeFilter === 'all'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
           Tt C S�ch
        </button>
        <button
          onClick={() => setStoreFilter('new')}
          className={`flex-1 min-w-[110px] py-2 px-2.5 rounded-lg transition-all whitespace-nowrap text-center ${
            storeFilter === 'new'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
           S�ch Mi 100%
        </button>
        <button
          onClick={() => setStoreFilter('used')}
          className={`flex-1 min-w-[120px] py-2 px-2.5 rounded-lg transition-all whitespace-nowrap text-center ${
            storeFilter === 'used'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
           Ch S�ch C
        </button>
      </div>

      {/* Items List */}
      <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 space-y-0">
        {filteredBooks.map((b) => (
          <div
            key={b.id}
            className="bg-white p-2.5 sm:p-3 rounded-2xl border border-gray-100 shadow-xs flex space-x-3 items-center hover:border-blue-200 transition-colors"
          >
            <img
              src={b.coverImage}
              alt={b.title}
              onClick={() => onInspectBook(b)}
              className="w-16 sm:w-20 h-24 sm:h-28 object-cover rounded-xl shadow-xs flex-shrink-0 cursor-pointer"
            />

            <div className="flex-1 min-w-0">
              <span className="text-[9px] font-bold bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full inline-block">
                {b.condition}
              </span>
              <h3
                onClick={() => onInspectBook(b)}
                className="font-bold text-gray-900 text-xs sm:text-sm mt-1 line-clamp-2 leading-snug cursor-pointer hover:text-blue-600"
              >
                {b.title}
              </h3>
              <p className="text-[11px] text-gray-500 mt-0.5 truncate">T�c gi: {b.author}</p>
              <div className="flex items-center gap-1 mt-1 flex-wrap">
                <button
                  onClick={() => onOpenBookPressSubsite?.(b.sellerName)}
                  className="text-[10px] text-blue-600 font-bold truncate hover:underline flex items-center gap-1 cursor-pointer"
                  title="Gh� thm trang BookPress sub-site ca h�ng"
                >
                  <Globe className="w-3 h-3 text-emerald-500 flex-shrink-0" />
                  <span>B�n bi: {b.sellerName}</span>
                </button>
                <span className="text-[8px] font-mono bg-emerald-100 text-emerald-800 px-1 py-0.2 rounded-md font-bold">
                  BookPress
                </span>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-1 mt-2.5">
                <div>
                  <span className="text-xs sm:text-sm font-extrabold text-rose-600">
                    {formatPrice(b.price)}
                  </span>
                  {b.originalPrice && (
                    <span className="text-[10px] text-gray-400 line-through ml-1">
                      {formatPrice(b.originalPrice)}
                    </span>
                  )}
                </div>

                <button
                  onClick={() =>
                    onBuyBook({
                      id: b.id,
                      title: b.title,
                      authorName: b.author,
                      price: b.price,
                      originalPrice: b.originalPrice,
                      ctaText: 'Mua Ngay',
                      ctaStyle: 'coral',
                    })
                  }
                  className="px-3.5 sm:px-4 py-1.5 bg-rose-500 hover:bg-rose-600 active:scale-95 text-white font-bold text-xs rounded-full shadow-xs transition-all flex items-center gap-1 cursor-pointer"
                >
                  <ShoppingBag className="w-3.5 h-3.5" /> Mua Ngay
                </button>
              </div>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};
