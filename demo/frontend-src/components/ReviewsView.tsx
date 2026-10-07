import React, { useState } from 'react';
import { Search, Star, BookOpen, ShoppingBag, Eye, Sparkles } from 'lucide-react';
import { BookDetail, BookInfo } from '../types';

interface ReviewsViewProps {
  books: BookDetail[];
  onInspectBook: (book: BookDetail) => void;
  onBuyBook: (bookInfo: BookInfo) => void;
  onOpenAiAssistant: () => void;
}

export const ReviewsView: React.FC<ReviewsViewProps> = ({
  books,
  onInspectBook,
  onBuyBook,
  onOpenAiAssistant,
}) => {
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedGenre, setSelectedGenre] = useState('Tt c');

  const genres = ['Tt c', 'T�m l� hc', 'Vn hc phng T�y', 'K nng sng', 'Lch s & Khoa hc'];

  const filteredBooks = books.filter((b) => {
    const matchesGenre = selectedGenre === 'Tt c' || b.category.includes(selectedGenre);
    const matchesSearch =
      b.title.toLowerCase().includes(searchTerm.toLowerCase()) ||
      b.author.toLowerCase().includes(searchTerm.toLowerCase());
    return matchesGenre && matchesSearch;
  });

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  return (
    <div className="pb-24 px-3 pt-3 space-y-3">
      {/* Search Header */}
      <div className="relative">
        <Search className="w-4 h-4 text-gray-400 absolute left-3.5 top-3" />
        <input
          type="text"
          placeholder="T�m t�n s�ch, t�c gi hoc ch  review..."
          value={searchTerm}
          onChange={(e) => setSearchTerm(e.target.value)}
          className="w-full text-xs pl-9 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-xs"
        />
      </div>

      {/* Genre Pills */}
      <div className="flex space-x-1.5 overflow-x-auto scrollbar-none pb-1">
        {genres.map((g) => (
          <button
            key={g}
            onClick={() => setSelectedGenre(g)}
            className={`px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all ${
              selectedGenre === g
                ? 'bg-blue-600 text-white shadow-xs'
                : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'
            }`}
          >
            {g}
          </button>
        ))}
      </div>

      {/* AI Generator Banner */}
      <div
        onClick={onOpenAiAssistant}
        className="p-3 bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center justify-between cursor-pointer hover:bg-indigo-100/70 transition-colors"
      >
        <div className="flex items-center space-x-2.5">
          <Sparkles className="w-5 h-5 text-indigo-600 animate-spin" />
          <div>
            <h4 className="text-xs font-bold text-indigo-950">Cha bit chn s�ch n�o?</h4>
            <p className="text-[10px] text-indigo-700">Nh AI gi � theo t�m trng ca bn ngay</p>
          </div>
        </div>
        <span className="text-xs text-indigo-600 font-bold underline">Hi AI </span>
      </div>

      {/* Book Grid Catalog */}
      <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
        {filteredBooks.map((b) => (
          <div
            key={b.id}
            className="bg-white rounded-2xl border border-gray-100 p-2.5 shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow"
          >
            <div>
              <div
                onClick={() => onInspectBook(b)}
                className="relative overflow-hidden rounded-xl bg-gray-100 cursor-pointer group mb-2"
              >
                <img
                  src={b.coverImage}
                  alt={b.title}
                  className="w-full h-44 object-cover group-hover:scale-105 transition-transform duration-300"
                />
                <span className="absolute top-2 left-2 bg-black/60 backdrop-blur-xs text-white text-[9px] font-bold px-1.5 py-0.5 rounded-md">
                  {b.condition}
                </span>
              </div>

              <div className="flex items-center space-x-1 text-amber-500 text-[11px] font-bold">
                <Star className="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                <span>{b.rating}</span>
                <span className="text-gray-400 font-normal">({b.reviewCount})</span>
              </div>

              <h3
                onClick={() => onInspectBook(b)}
                className="font-bold text-gray-900 text-xs mt-1 leading-snug line-clamp-2 cursor-pointer hover:text-blue-600"
              >
                {b.title}
              </h3>
              <p className="text-[11px] text-gray-500 mt-0.5">{b.author}</p>
            </div>

            <div className="mt-3 pt-2 border-t border-gray-100">
              <div className="flex items-baseline space-x-1 mb-2">
                <span className="text-sm font-extrabold text-rose-600">
                  {formatPrice(b.price)}
                </span>
                {b.originalPrice && (
                  <span className="text-[10px] text-gray-400 line-through">
                    {formatPrice(b.originalPrice)}
                  </span>
                )}
              </div>

              <div className="grid grid-cols-2 gap-1.5 text-xs">
                <button
                  onClick={() => onInspectBook(b)}
                  className="py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-lg flex items-center justify-center gap-1 text-[11px]"
                >
                  <Eye className="w-3 h-3" /> c Th
                </button>
                <button
                  onClick={() =>
                    onBuyBook({
                      id: b.id,
                      title: b.title,
                      authorName: b.author,
                      price: b.price,
                      originalPrice: b.originalPrice,
                      ctaText: 't Ngay',
                      ctaStyle: 'coral',
                    })
                  }
                  className="py-1.5 bg-rose-500 hover:bg-rose-600 text-white font-bold rounded-lg flex items-center justify-center gap-1 text-[11px]"
                >
                  <ShoppingBag className="w-3 h-3" /> t Mua
                </button>
              </div>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};
