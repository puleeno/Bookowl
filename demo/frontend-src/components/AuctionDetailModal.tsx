import React, { useState, useEffect } from 'react';
import {
  ArrowLeft,
  Share2,
  Bookmark,
  MoreVertical,
  Clock,
  Star,
  MapPin,
  MessageCircle,
  Heart,
  Send,
  ShieldCheck,
  CheckCircle2,
  AlertCircle,
  X,
  Plus,
  Minus,
  Zap,
  TrendingUp,
} from 'lucide-react';
import { AuctionItem, BidHistoryItem, AuctionComment } from '../types';

const getRoundMilestones = (currentPrice: number, minBidStep: number) => {
  const minValid = currentPrice + minBidStep;
  
  let step = 100000;
  if (minValid >= 10000000) step = 2000000;
  else if (minValid >= 5000000) step = 1000000;
  else if (minValid >= 1000000) step = 500000;
  else if (minValid >= 200000) step = 100000;
  else step = 50000;

  let firstRound = Math.ceil(minValid / step) * step;
  if (firstRound < minValid) firstRound += step;

  const results = [firstRound, firstRound + step, firstRound + step * 2];
  return Array.from(new Set(results)).filter((val) => val >= minValid);
};

interface AuctionDetailModalProps {
  auction: AuctionItem | null;
  onClose: () => void;
  onPlaceBid: (auctionId: string, amount: number) => void;
  onAddComment: (auctionId: string, commentText: string) => void;
}

export const AuctionDetailModal: React.FC<AuctionDetailModalProps> = ({
  auction,
  onClose,
  onPlaceBid,
  onAddComment,
}) => {
  const [selectedImageIndex, setSelectedImageIndex] = useState(0);
  const [bidAmount, setBidAmount] = useState<number>(
    auction ? auction.currentPrice + auction.minBidStep : 0
  );
  const [commentText, setCommentText] = useState('');
  const [isSaved, setIsSaved] = useState(false);
  const [showSuccessToast, setShowSuccessToast] = useState<string | null>(null);
  const [contactModalOpen, setContactModalOpen] = useState(false);

  // Timer simulation
  const [timeLeft, setTimeLeft] = useState(auction ? auction.endTimeSeconds : 0);

  useEffect(() => {
    if (auction) {
      setBidAmount(auction.currentPrice + auction.minBidStep);
      setTimeLeft(auction.endTimeSeconds);
    }
  }, [auction]);

  useEffect(() => {
    if (timeLeft <= 0) return;
    const interval = setInterval(() => {
      setTimeLeft((prev) => Math.max(0, prev - 1));
    }, 1000);
    return () => clearInterval(interval);
  }, [timeLeft]);

  if (!auction) return null;

  const formatTimer = (totalSecs: number) => {
    if (totalSecs <= 0) return '� kt th�c';
    const hours = Math.floor(totalSecs / 3600);
    const mins = Math.floor((totalSecs % 3600) / 60);
    const secs = totalSecs % 60;
    return `${hours.toString().padStart(2, '0')}:${mins
      .toString()
      .padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  };

  const handleBidSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (bidAmount <= auction.currentPrice) {
      alert(`Gi� t phi ln hn gi� hin ti (${auction.currentPrice.toLocaleString('vi-VN')} VN)!`);
      return;
    }
    onPlaceBid(auction.id, bidAmount);
    setShowSuccessToast(`t gi� ${bidAmount.toLocaleString('vi-VN')} VN th�nh c�ng!`);
    setTimeout(() => setShowSuccessToast(null), 3500);
  };

  const handleCommentSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!commentText.trim()) return;
    onAddComment(auction.id, commentText.trim());
    setCommentText('');
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-0 sm:p-3 overflow-y-auto animate-fadeIn">
      <div className="bg-white w-full max-w-md min-h-screen sm:min-h-0 sm:max-h-[90vh] sm:rounded-2xl overflow-y-auto shadow-2xl flex flex-col relative">
        {/* Top Header */}
        <div className="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between">
          <div className="flex items-center space-x-3">
            <button
              onClick={onClose}
              className="p-1.5 hover:bg-slate-100 rounded-full transition-colors"
              title="Quay li"
            >
              <ArrowLeft className="w-5 h-5 text-slate-700" />
            </button>
            <span className="bg-emerald-500 text-white text-xs font-bold px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
              <span className="w-2 h-2 rounded-full bg-white animate-ping" />
              {auction.status === 'active' ? 'ang din ra' : auction.status === 'upcoming' ? 'Sp bt u' : '� kt th�c'}
            </span>
          </div>

          <div className="flex items-center space-x-1">
            <button
              onClick={() => setIsSaved(!isSaved)}
              className={`p-2 rounded-full transition-colors ${
                isSaved ? 'text-amber-500 bg-amber-50' : 'text-slate-600 hover:bg-slate-100'
              }`}
            >
              <Bookmark className="w-5 h-5 fill-current" />
            </button>
            <button
              onClick={() => {
                navigator.clipboard.writeText(window.location.href);
                setShowSuccessToast('� sao ch�p li�n kt phi�n u gi�!');
                setTimeout(() => setShowSuccessToast(null), 3000);
              }}
              className="p-2 text-slate-600 hover:bg-slate-100 rounded-full transition-colors"
            >
              <Share2 className="w-5 h-5" />
            </button>
            <button onClick={onClose} className="p-2 text-slate-400 hover:text-slate-600 rounded-full">
              <X className="w-5 h-5" />
            </button>
          </div>
        </div>

        {/* Breadcrumb Navigation */}
        <div className="px-4 py-2 bg-slate-50 border-b border-slate-100 text-xs text-slate-500 flex items-center space-x-1.5">
          <span className="hover:text-blue-600 cursor-pointer">Trang ch</span>
          <span>&gt;</span>
          <span className="hover:text-blue-600 cursor-pointer">u gi�</span>
          <span>&gt;</span>
          <span className="text-slate-900 font-semibold truncate max-w-[200px] md:max-w-md">
            Chi tit u gi�
          </span>
        </div>

        {/* Success Toast */}
        {showSuccessToast && (
          <div className="sticky top-12 z-30 bg-emerald-600 text-white px-4 py-2.5 text-xs font-bold text-center flex items-center justify-center gap-2 shadow-md animate-bounce">
            <CheckCircle2 className="w-4 h-4" />
            <span>{showSuccessToast}</span>
          </div>
        )}

        {/* Main Content Area */}
        <div className="p-4 flex flex-col space-y-4">
          {/* Top Section: Image Gallery */}
          <div className="flex flex-col space-y-2.5">
            <div className="relative rounded-2xl overflow-hidden bg-slate-100 aspect-4/3 md:aspect-square border border-slate-200 shadow-xs group">
              <img
                src={auction.images[selectedImageIndex] || auction.images[0]}
                alt={auction.title}
                className="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
              />
              <span className="absolute top-3 left-3 bg-black/60 backdrop-blur-md text-white text-[11px] font-bold px-2.5 py-1 rounded-lg">
                {auction.conditionTag}
              </span>
            </div>

            {/* Gallery Thumbnails */}
            {auction.images.length > 1 && (
              <div className="grid grid-cols-4 gap-2">
                {auction.images.map((img, idx) => (
                  <button
                    key={idx}
                    onClick={() => setSelectedImageIndex(idx)}
                    className={`rounded-xl overflow-hidden border-2 aspect-square transition-all ${
                      selectedImageIndex === idx
                        ? 'border-blue-600 scale-95 shadow-md'
                        : 'border-slate-200 opacity-70 hover:opacity-100'
                    }`}
                  >
                    <img src={img} alt={`Thumb ${idx}`} className="w-full h-full object-cover" />
                  </button>
                ))}
              </div>
            )}
          </div>

          {/* Section: Book Info & Bidding Panel */}
          <div className="flex flex-col space-y-4">
            <div>
              <h1 className="text-xl md:text-2xl font-black text-slate-900 leading-snug tracking-tight">
                {auction.title}
              </h1>

              <div className="mt-2 space-y-1 text-xs text-slate-600">
                <p>T�c gi: <span className="font-semibold text-slate-900">{auction.author}</span></p>
                <p>Nh� xut bn: <span className="font-semibold text-slate-900">{auction.publisher}</span></p>
                {auction.isbn && <p>ISBN: <span className="font-mono text-slate-800">{auction.isbn}</span></p>}
                <div className="pt-1">
                  <span className="inline-block bg-emerald-100 text-emerald-800 text-[11px] font-bold px-2.5 py-0.5 rounded-md">
                    {auction.conditionTag}
                  </span>
                </div>
              </div>

              <p className="mt-3 text-xs md:text-sm text-slate-600 leading-relaxed line-clamp-3">
                {auction.description}
              </p>
            </div>

            {/* Bidding Control Card */}
            <div className="bg-slate-50 border border-slate-200 rounded-2xl p-4 md:p-5 shadow-xs space-y-4">
              <div>
                <p className="text-2xl md:text-3xl font-black text-rose-600 tracking-tight">
                  {auction.currentPrice.toLocaleString('vi-VN')} VN
                </p>
                <p className="text-xs text-slate-500 font-medium mt-0.5">
                  {auction.activeBiddersCount} ngi ang u gi� ({auction.bidsCount} lt t)
                </p>
              </div>

              {/* Countdown Timer */}
              <div className="flex items-center space-x-2 text-rose-600 font-extrabold text-lg bg-rose-50 border border-rose-100 px-3 py-2 rounded-xl">
                <Clock className="w-5 h-5 animate-spin" />
                <span className="font-mono">{formatTimer(timeLeft)}</span>
                <span className="text-xs font-semibold text-slate-500 ml-auto">
                  {auction.endTimeFormatted}
                </span>
              </div>

              {/* Price Limits info */}
              <div className="text-[11px] text-slate-500 space-y-0.5 border-t border-slate-200/80 pt-2">
                <p>Gi� khi im: <span className="font-bold text-slate-800">{auction.startingPrice.toLocaleString('vi-VN')} VN</span></p>
                <p>Bc gi� ti thiu: <span className="font-bold text-rose-600">+{auction.minBidStep.toLocaleString('vi-VN')} VN</span></p>
              </div>

              {/* Bid Form with Stepper & Quick Preset Chips */}
              <form onSubmit={handleBidSubmit} className="space-y-3 pt-1">
                {/* Stepper Input (+ / - controls) */}
                <div className="space-y-1">
                  <label className="block text-[11px] font-bold text-slate-700">
                    Mc gi� t tip theo:
                  </label>
                  <div className="flex items-center space-x-2">
                    <button
                      type="button"
                      onClick={() => setBidAmount((prev) => Math.max(auction.currentPrice + auction.minBidStep, prev - auction.minBidStep))}
                      disabled={bidAmount <= auction.currentPrice + auction.minBidStep}
                      className="w-10 h-10 rounded-xl bg-slate-200 hover:bg-slate-300 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center font-bold text-slate-800 transition-all cursor-pointer flex-shrink-0"
                      title={`Tr 1 bc gi� (-${auction.minBidStep.toLocaleString('vi-VN')})`}
                    >
                      <Minus className="w-5 h-5" />
                    </button>

                    <div className="relative flex-1">
                      <input
                        type="number"
                        step={auction.minBidStep}
                        min={auction.currentPrice + auction.minBidStep}
                        value={bidAmount}
                        onChange={(e) => setBidAmount(Number(e.target.value))}
                        className="w-full pl-3 pr-10 py-2 bg-white border border-slate-300 rounded-xl text-base font-black text-rose-600 text-center focus:outline-hidden focus:ring-2 focus:ring-rose-500 shadow-2xs"
                      />
                      <span className="absolute right-3 top-2.5 text-xs font-bold text-slate-400 pointer-events-none">
                        
                      </span>
                    </div>

                    <button
                      type="button"
                      onClick={() => setBidAmount((prev) => prev + auction.minBidStep)}
                      className="w-10 h-10 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white flex items-center justify-center font-bold transition-all shadow-xs cursor-pointer flex-shrink-0"
                      title={`Cng 1 bc gi� (+${auction.minBidStep.toLocaleString('vi-VN')})`}
                    >
                      <Plus className="w-5 h-5" />
                    </button>
                  </div>
                </div>

                {/* Quick Step Increment Chips */}
                <div className="space-y-1">
                  <div className="flex items-center justify-between text-[11px] font-bold text-slate-600">
                    <span className="flex items-center gap-1">
                      <Zap className="w-3.5 h-3.5 text-amber-500" />
                      Cng nhanh bc gi�:
                    </span>
                    <span className="text-[10px] text-slate-400 font-normal">
                      Bc gi�: +{auction.minBidStep.toLocaleString('vi-VN')}
                    </span>
                  </div>
                  <div className="grid grid-cols-3 gap-1.5">
                    {[
                      { label: `+1 bc (+${(auction.minBidStep / 1000 >= 1000 ? (auction.minBidStep / 1000000) + 'M' : (auction.minBidStep / 1000) + 'k')})`, stepMult: 1 },
                      { label: `+2 bc (+${((auction.minBidStep * 2) / 1000 >= 1000 ? ((auction.minBidStep * 2) / 1000000) + 'M' : ((auction.minBidStep * 2) / 1000) + 'k')})`, stepMult: 2 },
                      { label: `+5 bc (+${((auction.minBidStep * 5) / 1000 >= 1000 ? ((auction.minBidStep * 5) / 1000000) + 'M' : ((auction.minBidStep * 5) / 1000) + 'k')})`, stepMult: 5 },
                    ].map((item, idx) => {
                      const targetValue = auction.currentPrice + auction.minBidStep * item.stepMult;
                      const isSelected = bidAmount === targetValue;
                      return (
                        <button
                          key={idx}
                          type="button"
                          onClick={() => setBidAmount(targetValue)}
                          className={`py-1.5 px-2 rounded-lg text-[11px] font-bold border transition-all cursor-pointer ${
                            isSelected
                              ? 'bg-rose-50 border-rose-500 text-rose-700 shadow-2xs ring-1 ring-rose-500'
                              : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100 hover:border-slate-300'
                          }`}
                        >
                          {item.label}
                        </button>
                      );
                    })}
                  </div>
                </div>

                {/* Round Milestone Targets (Mc tr�n s) */}
                <div className="space-y-1">
                  <div className="text-[11px] font-bold text-slate-600 flex items-center gap-1">
                    <TrendingUp className="w-3.5 h-3.5 text-blue-600" />
                    C�c mc tr�n s p:
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {getRoundMilestones(auction.currentPrice, auction.minBidStep).map((targetAmount, idx) => {
                      const isSelected = bidAmount === targetAmount;
                      const formattedText = targetAmount >= 1000000
                        ? `${(targetAmount / 1000000).toFixed(targetAmount % 1000000 === 0 ? 0 : 1)} triu`
                        : `${(targetAmount / 1000).toFixed(0)}k`;
                      return (
                        <button
                          key={idx}
                          type="button"
                          onClick={() => setBidAmount(targetAmount)}
                          className={`py-1 px-2.5 rounded-full text-[11px] font-extrabold border transition-all cursor-pointer ${
                            isSelected
                              ? 'bg-blue-600 border-blue-600 text-white shadow-2xs'
                              : 'bg-white border-slate-200 text-slate-700 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-700'
                          }`}
                        >
                          Mc {formattedText} 
                        </button>
                      );
                    })}
                  </div>
                </div>

                {/* Confirm Bid Button */}
                <button
                  type="submit"
                  className="w-full mt-2 py-3 bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 hover:to-rose-800 text-white font-black text-sm rounded-xl shadow-md active:scale-98 transition-all flex items-center justify-center gap-2 cursor-pointer"
                >
                  <Zap className="w-4 h-4 fill-white" />
                  t gi� {bidAmount.toLocaleString('vi-VN')} VN
                </button>
              </form>
            </div>

            {/* Seller Profile Card */}
            <div className="border border-slate-200 rounded-2xl p-3.5 flex items-center justify-between bg-white shadow-2xs">
              <div className="flex items-center space-x-3">
                <img
                  src={auction.seller.avatar}
                  alt={auction.seller.name}
                  className="w-11 h-11 rounded-full object-cover border border-slate-200"
                />
                <div>
                  <div className="flex items-center space-x-1">
                    <h4 className="font-bold text-sm text-slate-900">{auction.seller.name}</h4>
                    <ShieldCheck className="w-4 h-4 text-blue-600 fill-blue-50" />
                  </div>
                  <div className="flex items-center text-amber-500 text-xs">
                    {''.repeat(Math.floor(auction.seller.rating))}
                    <span className="text-slate-500 text-[11px] ml-1">({auction.seller.rating})</span>
                  </div>
                  <p className="text-[11px] text-slate-400 flex items-center gap-0.5 mt-0.5">
                    <MapPin className="w-3 h-3" /> {auction.seller.location}
                  </p>
                </div>
              </div>

              <button
                onClick={() => setContactModalOpen(true)}
                className="px-3 py-1.5 border border-slate-300 hover:border-blue-600 hover:text-blue-600 text-slate-700 font-bold text-xs rounded-xl transition-colors"
              >
                Li�n h ngi b�n
              </button>
            </div>
          </div>
        </div>

        {/* Bottom Tabs: Bid History & Comments */}
        <div className="border-t border-slate-200 px-4 md:p-6 bg-white space-y-6">
          {/* Section: Lch s u gi� */}
          <div>
            <h3 className="text-base font-extrabold text-slate-900 mb-3 flex items-center gap-2">
              <Clock className="w-4 h-4 text-blue-600" />
              Lch s u gi� ({auction.bidHistory.length})
            </h3>

            {auction.bidHistory.length === 0 ? (
              <p className="text-xs text-slate-500 bg-slate-50 p-4 rounded-xl text-center">
                Cha c� lt u gi� n�o. H�y l� ngi u ti�n t gi�!
              </p>
            ) : (
              <div className="space-y-2">
                {auction.bidHistory.map((bid) => (
                  <div
                    key={bid.id}
                    className="flex items-center justify-between p-3 rounded-xl border border-slate-100 bg-slate-50/70 hover:bg-slate-50 transition-colors"
                  >
                    <div className="flex items-center space-x-3">
                      <img
                        src={bid.bidderAvatar}
                        alt={bid.bidderName}
                        className="w-9 h-9 rounded-full object-cover border border-slate-200"
                      />
                      <div>
                        <p className="text-xs font-bold text-slate-900">{bid.bidderName}</p>
                        <p className="text-[10px] text-slate-400">{bid.timeAgo}</p>
                      </div>
                    </div>

                    <div className="text-right">
                      <p className="text-sm font-black text-rose-600">
                        {bid.amount.toLocaleString('vi-VN')} VN
                      </p>
                      <span className="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-md">
                        Hp l
                      </span>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Section: B�nh lun */}
          <div className="border-t border-slate-100 pt-5">
            <h3 className="text-base font-extrabold text-slate-900 mb-3 flex items-center gap-2">
              <MessageCircle className="w-4 h-4 text-blue-600" />
              B�nh lun ({auction.comments.length})
            </h3>

            {/* Comment Form */}
            <form onSubmit={handleCommentSubmit} className="flex gap-2 mb-4">
              <input
                type="text"
                value={commentText}
                onChange={(e) => setCommentText(e.target.value)}
                placeholder="Vit b�nh lun hoc t c�u hi cho ch s�ch..."
                className="flex-1 px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500 bg-slate-50"
              />
              <button
                type="submit"
                disabled={!commentText.trim()}
                className="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold text-xs rounded-xl transition-colors flex items-center gap-1 cursor-pointer"
              >
                <Send className="w-3.5 h-3.5" />
                Gi
              </button>
            </form>

            {/* Comment list */}
            <div className="space-y-3">
              {auction.comments.map((comment) => (
                <div key={comment.id} className="p-3 bg-slate-50 rounded-xl space-y-1.5 border border-slate-100">
                  <div className="flex items-center space-x-2">
                    <img
                      src={comment.userAvatar}
                      alt={comment.userName}
                      className="w-7 h-7 rounded-full object-cover"
                    />
                    <span className="text-xs font-bold text-slate-900">{comment.userName}</span>
                    <span className="text-[10px] text-slate-400 ml-auto">{comment.timeAgo}</span>
                  </div>
                  <p className="text-xs text-slate-700 pl-9">{comment.text}</p>
                  <div className="pl-9 flex items-center space-x-3 text-[11px] text-slate-500 font-semibold pt-0.5">
                    <button className="hover:text-blue-600 flex items-center gap-1">
                      <Heart className="w-3 h-3" /> Th�ch ({comment.likes})
                    </button>
                    <button className="hover:text-blue-600">Tr li</button>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>

      {/* Seller Contact Modal */}
      {contactModalOpen && (
        <div className="fixed inset-0 z-60 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl max-w-sm w-full p-5 space-y-4 shadow-2xl relative animate-scaleUp">
            <button
              onClick={() => setContactModalOpen(false)}
              className="absolute top-3 right-3 text-slate-400 hover:text-slate-600 p-1"
            >
              <X className="w-5 h-5" />
            </button>

            <div className="text-center space-y-2">
              <img
                src={auction.seller.avatar}
                alt={auction.seller.name}
                className="w-16 h-16 rounded-full mx-auto object-cover border-2 border-blue-500 shadow-sm"
              />
              <h3 className="font-black text-slate-900 text-lg">{auction.seller.name}</h3>
              <p className="text-xs text-slate-500">{auction.seller.location}</p>
            </div>

            <div className="space-y-2 pt-2">
              <a
                href={`tel:${auction.seller.phone || '0988123456'}`}
                className="w-full py-2.5 bg-emerald-600 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 hover:bg-emerald-700 transition-colors"
              >
                Gi in: {auction.seller.phone || '0912 345 678'}
              </a>
              <button
                onClick={() => {
                  setContactModalOpen(false);
                }}
                className="w-full py-2.5 border border-blue-600 text-blue-600 font-bold text-xs rounded-xl flex items-center justify-center gap-2 hover:bg-blue-50 transition-colors"
              >
                Nhn tin qua BookOwl Chat
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
