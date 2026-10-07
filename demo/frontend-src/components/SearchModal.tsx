import React, { useState } from 'react';
import { X, Search, BookOpen, User, Tag } from 'lucide-react';
import { Post, BookDetail } from '../types';

interface SearchModalProps {
  isOpen: boolean;
  onClose: () => void;
  posts: Post[];
  books: BookDetail[];
  onSelectPost: (post: Post) => void;
  onSelectBook: (book: BookDetail) => void;
}

export const SearchModal: React.FC<SearchModalProps> = ({
  isOpen,
  onClose,
  posts,
  books,
  onSelectPost,
  onSelectBook,
}) => {
  const [searchTerm, setSearchTerm] = useState('');

  if (!isOpen) return null;

  const matchedPosts = posts.filter(
    (p) =>
      p.content.toLowerCase().includes(searchTerm.toLowerCase()) ||
      p.author.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      (p.bookInfo && p.bookInfo.title.toLowerCase().includes(searchTerm.toLowerCase()))
  );

  const matchedBooks = books.filter(
    (b) =>
      b.title.toLowerCase().includes(searchTerm.toLowerCase()) ||
      b.author.toLowerCase().includes(searchTerm.toLowerCase())
  );

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-start justify-center pt-10 p-3">
      <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95">
        {/* Search Header */}
        <div className="p-3 border-b border-gray-100 flex items-center space-x-2 bg-gray-50">
          <Search className="w-5 h-5 text-gray-400" />
          <input
            type="text"
            autoFocus
            placeholder="T�m kim s�ch, review, t�c gi hoc nh� s�ch..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="flex-1 text-xs py-2 bg-transparent focus:outline-none text-gray-900"
          />
          <button
            onClick={onClose}
            className="p-1 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-200"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Results */}
        <div className="p-3 overflow-y-auto space-y-4 flex-1">
          {searchTerm.trim() === '' ? (
            <div className="text-center py-10 text-gray-400 text-xs">
              <Search className="w-10 h-10 mx-auto text-gray-300 mb-2" />
              Nhp t kh�a  t�m kim b�i vit, s�ch hay hoc t�c gi
            </div>
          ) : (
            <>
              {/* Matched Books */}
              {matchedBooks.length > 0 && (
                <div>
                  <h4 className="text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">
                    S�ch Ni Bt ({matchedBooks.length})
                  </h4>
                  <div className="space-y-2">
                    {matchedBooks.map((b) => (
                      <div
                        key={b.id}
                        onClick={() => {
                          onSelectBook(b);
                          onClose();
                        }}
                        className="flex space-x-2.5 p-2 bg-gray-50 hover:bg-blue-50 rounded-xl cursor-pointer transition-colors"
                      >
                        <img
                          src={b.coverImage}
                          alt={b.title}
                          className="w-10 h-14 object-cover rounded-md"
                        />
                        <div>
                          <h5 className="font-bold text-xs text-gray-900 leading-tight">
                            {b.title}
                          </h5>
                          <p className="text-[11px] text-gray-500 mt-0.5">{b.author}</p>
                          <span className="text-xs font-bold text-rose-600 mt-1 block">
                            {b.price.toLocaleString('vi-VN')}
                          </span>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {/* Matched Posts */}
              {matchedPosts.length > 0 && (
                <div>
                  <h4 className="text-xs font-bold text-gray-500 mb-2 uppercase tracking-wider">
                    B�i Vit Cng ng ({matchedPosts.length})
                  </h4>
                  <div className="space-y-2">
                    {matchedPosts.map((p) => (
                      <div
                        key={p.id}
                        onClick={() => {
                          onSelectPost(p);
                          onClose();
                        }}
                        className="p-2.5 bg-gray-50 hover:bg-blue-50 rounded-xl cursor-pointer transition-colors"
                      >
                        <div className="flex items-center space-x-2">
                          <img
                            src={p.author.avatar}
                            alt={p.author.name}
                            className="w-5 h-5 rounded-full object-cover"
                          />
                          <span className="font-bold text-xs text-gray-900">{p.author.name}</span>
                        </div>
                        <p className="text-xs text-gray-700 mt-1 line-clamp-2 leading-snug">
                          {p.content}
                        </p>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {matchedBooks.length === 0 && matchedPosts.length === 0 && (
                <div className="text-center py-8 text-xs text-gray-400">
                  Kh�ng t�m thy kt qu ph� hp vi "{searchTerm}".
                </div>
              )}
            </>
          )}
        </div>
      </div>
    </div>
  );
};
