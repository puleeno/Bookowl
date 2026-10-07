import React, { useState } from 'react';
import {
  Gavel,
  Users,
  CheckCircle2,
  Heart,
  Share2,
  Clock,
  Search,
  Plus,
  Flame,
  Filter,
  SlidersHorizontal,
  ChevronDown,
  BookOpen
} from 'lucide-react';
import { AuctionItem } from '../types';

interface AuctionsViewProps {
  auctions: AuctionItem[];
  onSelectAuction: (auction: AuctionItem) => void;
  onOpenCreateAuction: () => void;
}

export const AuctionsView: React.FC<AuctionsViewProps> = ({
  auctions,
  onSelectAuction,
  onOpenCreateAuction,
}) => {
  const [activeTab, setActiveTab] = useState<'active' | 'upcoming' | 'ended' | 'my'>('active');
  const [sortBy, setSortBy] = useState<'ending_soon' | 'price_high' | 'most_bids' | 'newest'>('ending_soon');
  const [searchQuery, setSearchQuery] = useState('');
  const [isJoinedGroup, setIsJoinedGroup] = useState(true);
  const [likedAuctionIds, setLikedAuctionIds] = useState<Record<string, boolean>>({});

  const toggleLike = (id: string, e: React.MouseEvent) => {
    e.stopPropagation();
    setLikedAuctionIds((prev) => ({ ...prev, [id]: !prev[id] }));
  };

  // Filter auctions based on activeTab and searchQuery
  const filteredAuctions = auctions.filter((item) => {
    if (activeTab === 'active' && item.status !== 'active') return false;
    if (activeTab === 'upcoming' && item.status !== 'upcoming') return false;
    if (activeTab === 'ended' && item.status !== 'ended') return false;
    if (activeTab === 'my' && !item.id.includes('user')) return false;

    if (searchQuery.trim()) {
      const q = searchQuery.toLowerCase();
      return (
        item.title.toLowerCase().includes(q) ||
        item.author.toLowerCase().includes(q) ||
        item.seller.name.toLowerCase().includes(q)
      );
    }
    return true;
  });

  // Sort auctions
  const sortedAuctions = [...filteredAuctions].sort((a, b) => {
    if (sortBy === 'price_high') return b.currentPrice - a.currentPrice;
    if (sortBy === 'most_bids') return b.bidsCount - a.bidsCount;
    if (sortBy === 'ending_soon') return a.endTimeSeconds - b.endTimeSeconds;
    return 0;
  });

  return (
    <div className="pb-24 w-full min-h-screen bg-slate-50/50">
      {/* Top Banner - Nh�m u Gi� S�ch */}
      <div className="relative bg-white border-b border-slate-200 shadow-2xs overflow-hidden">
        {/* Library Cover Image */}
        <div className="h-28 w-full bg-gradient-to-r from-slate-900 to-indigo-900 relative overflow-hidden">
          <img
            src="https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&q=80&w=800"
            alt="Library Cover"
            className="w-full h-full object-cover opacity-40 mix-blend-overlay"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent" />
        </div>

        {/* Group Info Header */}
        <div className="px-3 pb-3 -mt-8 relative z-10 flex flex-col justify-between gap-2.5">
          <div className="flex items-end space-x-3">
            <div className="w-16 h-16 rounded-full border-3 border-white shadow-md overflow-hidden bg-white flex-shrink-0">
              <img
                src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=200"
                alt="Nh�m u Gi� S�ch"
                className="w-full h-full object-cover"
              />
            </div>
            <div className="pt-1 flex-1">
              <h1 className="text-base font-black text-slate-900 tracking-tight leading-tight">
                Nh�m u Gi� S�ch
              </h1>
              <div className="flex items-center gap-x-2 gap-y-1 text-[10px] text-slate-600 mt-0.5">
                <span className="flex items-center gap-0.5 font-semibold text-slate-700">
                  <Users className="w-3 h-3 text-blue-600" /> 15.2K Th�nh vi�n
                </span>
                <span className="flex items-center gap-0.5 font-semibold text-slate-700">
                  <Gavel className="w-3 h-3 text-rose-600" /> 56 Phi�n ang din ra
                </span>
              </div>
            </div>
          </div>

          {/* Header Action Buttons */}
          <div className="flex items-center gap-2 pt-0.5">
            <button
              onClick={() => setIsJoinedGroup(!isJoinedGroup)}
              className={`flex-1 py-1.5 text-[11px] font-bold rounded-xl transition-all shadow-2xs ${
                isJoinedGroup
                  ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                  : 'bg-blue-600 text-white hover:bg-blue-700 shadow-md'
              }`}
            >
              {isJoinedGroup ? ' � tham gia nh�m' : 'Tham gia nh�m'}
            </button>
            <button
              onClick={onOpenCreateAuction}
              className="flex-1 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-[11px] rounded-xl shadow-md flex items-center justify-center gap-1 transition-transform active:scale-95 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              To phi�n u gi�
            </button>
          </div>
        </div>
      </div>

      {/* Filter & Sub-Tabs Bar */}
      <div className="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200 px-3 py-2 flex items-center justify-between gap-1.5 overflow-x-auto shadow-2xs">
        {/* Navigation Tabs */}
        <div className="flex items-center space-x-1">
          {[
            { id: 'active', label: 'ang din ra', badge: auctions.filter(a => a.status === 'active').length },
            { id: 'upcoming', label: 'Sp bt u' },
            { id: 'ended', label: '� kt th�c' },
            { id: 'my', label: 'Phi�n ca t�i' },
          ].map((tab) => (
            <button
              key={tab.id}
              onClick={() => setActiveTab(tab.id as any)}
              className={`px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all whitespace-nowrap flex items-center gap-1 ${
                activeTab === tab.id
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:bg-slate-100'
              }`}
            >
              <span>{tab.label}</span>
              {tab.badge !== undefined && (
                <span
                  className={`text-[9px] px-1.5 py-0.2 rounded-full ${
                    activeTab === tab.id ? 'bg-white text-blue-600' : 'bg-slate-200 text-slate-700'
                  }`}
                >
                  {tab.badge}
                </span>
              )}
            </button>
          ))}
        </div>

        {/* Sort Dropdown */}
        <div className="flex items-center gap-1 flex-shrink-0">
          <div className="relative">
            <select
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value as any)}
              className="appearance-none bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-800 text-[11px] font-bold pl-2 pr-6 py-1 rounded-lg focus:outline-hidden cursor-pointer"
            >
              <option value="ending_soon">Sp kt th�c</option>
              <option value="price_high">Gi� cao nht</option>
              <option value="most_bids">Nhiu lt</option>
            </select>
            <ChevronDown className="w-3 h-3 text-slate-500 absolute right-1.5 top-2 pointer-events-none" />
          </div>
        </div>
      </div>

      {/* Search Input Bar */}
      <div className="p-3 pb-1">
        <div className="relative">
          <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5" />
          <input
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="T�m kim s�ch him, t�c gi..."
            className="w-full pl-8 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-2xs"
          />
        </div>
      </div>

      {/* Auction Grid Catalog */}
      <div className="p-3">
        {sortedAuctions.length === 0 ? (
          <div className="text-center py-10 bg-white rounded-2xl border border-slate-200 p-5 space-y-2.5">
            <BookOpen className="w-9 h-9 text-slate-300 mx-auto" />
            <h3 className="text-xs font-bold text-slate-800">Kh�ng t�m thy phi�n u gi� n�o</h3>
            <p className="text-[11px] text-slate-500">
              Th chuyn sang tab kh�c hoc bm "To phi�n u gi�"  ng s�ch him ca bn!
            </p>
            <button
              onClick={onOpenCreateAuction}
              className="mt-1 px-3 py-1.5 bg-rose-600 text-white font-bold text-xs rounded-xl shadow-xs hover:bg-rose-700"
            >
              + ng u gi� ngay
            </button>
          </div>
        ) : (
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2.5">
            {sortedAuctions.map((auction) => {
              const isLiked = likedAuctionIds[auction.id];
              return (
                <div
                  key={auction.id}
                  onClick={() => onSelectAuction(auction)}
                  className="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs hover:shadow-md transition-all group flex flex-col justify-between cursor-pointer"
                >
                  {/* Image Container with Actions */}
                  <div className="relative aspect-4/3 overflow-hidden bg-slate-100">
                    <img
                      src={auction.images[0]}
                      alt={auction.title}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                    />

                    {/* Top Right Floating Actions */}
                    <div className="absolute top-1.5 right-1.5 flex items-center space-x-1">
                      <button
                        onClick={(e) => toggleLike(auction.id, e)}
                        className={`w-6 h-6 rounded-full bg-white/80 backdrop-blur-xs flex items-center justify-center shadow-2xs transition-colors ${
                          isLiked ? 'text-rose-600 fill-rose-600' : 'text-slate-600 hover:text-rose-600'
                        }`}
                      >
                        <Heart className={`w-3.5 h-3.5 ${isLiked ? 'fill-rose-600' : ''}`} />
                      </button>
                      <button
                        onClick={(e) => {
                          e.stopPropagation();
                          navigator.clipboard.writeText(window.location.href);
                          alert('� chia s phi�n u gi�!');
                        }}
                        className="w-6 h-6 rounded-full bg-white/80 backdrop-blur-xs flex items-center justify-center shadow-2xs text-slate-600 hover:text-blue-600"
                      >
                        <Share2 className="w-3.5 h-3.5" />
                      </button>
                    </div>

                    {/* Condition Tag Badge */}
                    <span className="absolute bottom-1.5 left-1.5 bg-black/60 backdrop-blur-xs text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md">
                      {auction.conditionTag}
                    </span>
                  </div>

                  {/* Card Content Body */}
                  <div className="p-2.5 flex-1 flex flex-col justify-between space-y-1.5">
                    <div>
                      <h3 className="font-extrabold text-xs text-slate-900 line-clamp-2 leading-tight group-hover:text-blue-600 transition-colors">
                        {auction.title}
                      </h3>
                      <p className="text-[10px] text-slate-500 font-medium mt-0.5 truncate">
                        {auction.author}
                      </p>
                    </div>

                    {/* Price and Bids Info */}
                    <div className="pt-0.5">
                      <div className="flex flex-col">
                        <span className="text-xs font-black text-amber-600">
                          {auction.currentPrice.toLocaleString('vi-VN')} 
                        </span>
                        <span className="text-[10px] font-semibold text-rose-600 flex items-center gap-0.5 mt-0.5">
                          <Clock className="w-3 h-3 flex-shrink-0" />
                          {auction.endTimeSeconds > 0 ? 'C�n 2 gi' : auction.endTimeFormatted}
                        </span>
                      </div>

                      <div className="flex items-center justify-between text-[10px] text-slate-400 mt-1">
                        <span>{auction.bidsCount} lt</span>
                        <span>{auction.endTimeFormatted}</span>
                      </div>
                    </div>

                    {/* CTA Button */}
                    <button
                      onClick={(e) => {
                        e.stopPropagation();
                        onSelectAuction(auction);
                      }}
                      className="w-full mt-1 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-black text-[11px] rounded-lg shadow-2xs transition-colors active:scale-98 cursor-pointer text-center"
                    >
                      t gi� ngay
                    </button>
                  </div>
                </div>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
};
