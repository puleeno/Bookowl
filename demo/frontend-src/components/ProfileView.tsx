import React, { useState } from 'react';
import { User, ShoppingBag, BookOpen, Heart, Settings, Truck, Package, ShieldCheck, Store, ChevronRight, Globe, ExternalLink } from 'lucide-react';
import { OrderItem } from '../types';

interface ProfileViewProps {
  orders: OrderItem[];
  savedCount: number;
  onOpenAiAssistant: () => void;
  onOpenSellerDashboard?: () => void;
  onOpenBookPressSubsite?: (sellerName?: string) => void;
}

export const ProfileView: React.FC<ProfileViewProps> = ({
  orders,
  savedCount,
  onOpenAiAssistant,
  onOpenSellerDashboard,
  onOpenBookPressSubsite,
}) => {
  const [activeSubTab, setActiveSubTab] = useState<'orders' | 'bookshelf'>('orders');

  const myBookshelf = [
    {
      title: 'i Dng en',
      author: 'ng Ho�ng Giang',
      cover: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200',
      progress: '� c xong 100%',
    },
    {
      title: 'Sapiens Lc S Lo�i Ngi',
      author: 'Yuval Noah Harari',
      cover: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=200',
      progress: 'ang c (Trang 240/560)',
    },
    {
      title: 'Hiu V Tr�i Tim',
      author: 'Thy Minh Nim',
      cover: 'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&q=80&w=200',
      progress: '� c xong 100%',
    },
  ];

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  return (
    <div className="pb-24 px-3 pt-3 space-y-3">
      {/* User Info Header Card */}
      <div className="bg-white p-4 rounded-2xl border border-gray-100 shadow-xs relative overflow-hidden">
        <div className="flex items-center space-x-3">
          <img
            src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=200"
            alt="User Profile"
            className="w-16 h-16 rounded-full object-cover ring-2 ring-blue-500/40 p-0.5"
          />
          <div className="flex-1 min-w-0">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-extrabold text-gray-900">Phan Vn Ho�ng</h2>
              <button className="p-1.5 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100">
                <Settings className="w-4 h-4" />
              </button>
            </div>
            <p className="text-xs text-gray-500 mt-0.5">BookOwl Community  c gi th�n thit</p>
            <span className="inline-block bg-blue-50 text-blue-600 text-[10px] font-bold px-2 py-0.5 rounded-full mt-1">
               Th�nh vi�n Kim Cng
            </span>
          </div>
        </div>

        {/* Stats Row */}
        <div className="grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-gray-100 text-center">
          <div>
            <span className="block text-base font-extrabold text-gray-900">28</span>
            <span className="text-[10px] text-gray-400 font-medium">Cun � c</span>
          </div>
          <div>
            <span className="block text-base font-extrabold text-blue-600">{orders.length}</span>
            <span className="text-[10px] text-gray-400 font-medium">n mua s�ch</span>
          </div>
          <div>
            <span className="block text-base font-extrabold text-rose-500">{savedCount}</span>
            <span className="text-[10px] text-gray-400 font-medium">B�i � lu</span>
          </div>
        </div>
      </div>

      {/* BookOwl Seller Center Shortcut Card */}
      {onOpenSellerDashboard && (
        <div
          onClick={onOpenSellerDashboard}
          className="p-3 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 text-white rounded-2xl shadow-xs flex items-center justify-between cursor-pointer hover:opacity-95 transition-all active:scale-98"
        >
          <div className="flex items-center space-x-3">
            <div className="p-2.5 bg-white/20 rounded-xl">
              <Store className="w-5 h-5 text-white" />
            </div>
            <div>
              <h3 className="text-xs font-black tracking-tight">K�nh Ch Ca H�ng BookOwl</h3>
              <p className="text-[10px] text-blue-100 mt-0.5">
                ng s�ch trc tip t Dashboard, qun l� kho & b�n h�ng
              </p>
            </div>
          </div>
          <ChevronRight className="w-5 h-5 text-white/80" />
        </div>
      )}

      {/* Sub Tabs */}
      <div className="flex border-b border-gray-200 bg-white p-1 rounded-xl text-xs font-bold shadow-xs">
        <button
          onClick={() => setActiveSubTab('orders')}
          className={`flex-1 py-2 rounded-lg transition-all flex items-center justify-center gap-1.5 ${
            activeSubTab === 'orders'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
          <Package className="w-4 h-4" /> n H�ng Ca T�i ({orders.length})
        </button>
        <button
          onClick={() => setActiveSubTab('bookshelf')}
          className={`flex-1 py-2 rounded-lg transition-all flex items-center justify-center gap-1.5 ${
            activeSubTab === 'bookshelf'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
          <BookOpen className="w-4 h-4" /> T S�ch C� Nh�n
        </button>
      </div>

      {activeSubTab === 'orders' ? (
        <div className="space-y-2.5">
          {orders.length === 0 ? (
            <div className="py-12 text-center text-gray-400 text-xs">
              Bn cha mua n h�ng n�o. H�y chn mt cun s�ch y�u th�ch  t h�ng nh�!
            </div>
          ) : (
            orders.map((ord) => (
              <div
                key={ord.id}
                className="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-xs space-y-2"
              >
                <div className="flex items-center justify-between border-b border-gray-100 pb-2 text-xs">
                  <span className="font-mono font-bold text-gray-700">{ord.id}</span>
                  <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-600 flex items-center gap-1">
                    <Truck className="w-3 h-3" /> {ord.status}
                  </span>
                </div>

                <div className="flex space-x-3 items-center">
                  <img
                    src={ord.bookImage}
                    alt={ord.bookTitle}
                    className="w-12 h-16 object-cover rounded-lg shadow-xs flex-shrink-0"
                  />
                  <div className="flex-1 min-w-0">
                    <h4 className="font-bold text-xs text-gray-900 truncate">{ord.bookTitle}</h4>
                    <p className="text-[11px] text-gray-500 mt-0.5 flex items-center gap-1">
                      <span>Nh� b�n:</span>
                      <button
                        onClick={() => onOpenBookPressSubsite?.(ord.sellerName)}
                        className="text-blue-600 font-bold hover:underline flex items-center gap-0.5 cursor-pointer"
                        title="Xem trang BookPress Sub-site ca nh� b�n n�y"
                      >
                        <span>{ord.sellerName}</span>
                        <Globe className="w-3 h-3 text-emerald-500 flex-shrink-0" />
                      </button>
                    </p>
                    <p className="text-[10px] text-gray-400 mt-0.5">
                      S lng: {ord.quantity}  Thanh to�n: {ord.paymentMethod}
                    </p>
                  </div>
                  <div className="text-right">
                    <span className="text-xs font-bold text-rose-600">
                      {formatPrice(ord.price * ord.quantity)}
                    </span>
                    <span className="block text-[9px] text-gray-400 mt-1">{ord.date}</span>
                  </div>
                </div>

                <div className="text-[11px] text-gray-600 pt-2 border-t border-gray-50 flex justify-between items-center">
                  <span>Giao ti: <strong>{ord.address}</strong></span>
                  <button className="text-blue-600 font-bold hover:underline text-[10px]">
                    Chi tit
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      ) : (
        <div className="grid grid-cols-2 gap-3">
          {myBookshelf.map((b, i) => (
            <div key={i} className="bg-white p-2.5 rounded-2xl border border-gray-100 shadow-xs">
              <img
                src={b.cover}
                alt={b.title}
                className="w-full h-36 object-cover rounded-xl mb-2"
              />
              <h4 className="font-bold text-xs text-gray-900 line-clamp-1">{b.title}</h4>
              <p className="text-[10px] text-gray-500">{b.author}</p>
              <span className="inline-block mt-2 text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">
                {b.progress}
              </span>
            </div>
          ))}
        </div>
      )}
    </div>
  );
};
