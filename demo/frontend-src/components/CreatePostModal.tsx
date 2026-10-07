import React, { useState } from 'react';
import { X, Image as ImageIcon, Sparkles, BookOpen, Tag, Send } from 'lucide-react';
import { Post } from '../types';

interface CreatePostModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmitPost: (newPost: Partial<Post>) => void;
}

export const CreatePostModal: React.FC<CreatePostModalProps> = ({
  isOpen,
  onClose,
  onSubmitPost,
}) => {
  const [postType, setPostType] = useState<'review' | 'sale' | 'club'>('review');
  const [content, setContent] = useState('');
  const [bookTitle, setBookTitle] = useState('');
  const [authorName, setAuthorName] = useState('');
  const [price, setPrice] = useState<number | ''>('');
  const [imageUrl, setImageUrl] = useState('');
  const [isGeneratingAi, setIsGeneratingAi] = useState(false);

  if (!isOpen) return null;

  const handleGenerateAiReview = async () => {
    if (!bookTitle) {
      alert('Vui l�ng nhp t�n cun s�ch trc khi nh AI h tr!');
      return;
    }
    setIsGeneratingAi(true);
    try {
      const res = await fetch('/api/ai-book-assistant', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          prompt: `H�y vit b�i review truyn cm hng cho cun s�ch "${bookTitle}" ${
            authorName ? 'ca t�c gi ' + authorName : ''
          }`,
          type: 'review_generator',
        }),
      });
      const data = await res.json();
      if (data.result) {
        setContent(data.result);
      } else if (data.error) {
        alert('Li AI: ' + data.error);
      }
    } catch (err) {
      alert('Kh�ng th kt ni vi Tr l� AI.');
    } finally {
      setIsGeneratingAi(false);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!content.trim()) return;

    const sampleImages = [
      'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=800',
      'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=800',
      'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&q=80&w=800',
    ];

    const finalImage = imageUrl || sampleImages[Math.floor(Math.random() * sampleImages.length)];

    const createdPost: Partial<Post> = {
      author: {
        name: 'Bn (Ngi D�ng)',
        avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
        badge: postType === 'sale' ? 'Ngi b�n c� nh�n' : 'Th�nh vi�n cng ng',
      },
      timeAgo: 'Va xong',
      content: content,
      imageUrl: finalImage,
      categoryTag: postType === 'sale' ? 'sachcu' : postType === 'club' ? 'clb' : 'review',
      bookInfo: bookTitle
        ? {
            title: bookTitle,
            authorName: authorName || 'ang cp nht',
            price: Number(price) || 95000,
            unit: '',
            deliveryTime: postType === 'sale' ? 'S�ch c giao ngay' : 't trc tip',
            ctaText: postType === 'sale' ? 'Mua Ngay' : 't Ngay',
            ctaStyle: postType === 'sale' ? 'blue' : 'coral',
          }
        : undefined,
      actionType: postType === 'sale' ? 'buy_marketplace' : 'buy_direct',
      stats: {
        likes: 1,
        commentsCount: 0,
        shares: 0,
        isSaved: false,
        isLiked: true,
      },
      comments: [],
    };

    onSubmitPost(createdPost);
    // Reset form
    setContent('');
    setBookTitle('');
    setAuthorName('');
    setPrice('');
    setImageUrl('');
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div className="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95">
        {/* Header */}
        <div className="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
          <h2 className="text-base font-bold text-gray-900 flex items-center gap-2">
            <BookOpen className="w-5 h-5 text-blue-600" />
            To b�i vit mi
          </h2>
          <button
            onClick={onClose}
            className="p-1 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-200 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Post Type Selector Tabs */}
        <div className="flex border-b border-gray-100 bg-gray-50 px-4 py-2 gap-2 text-xs font-semibold">
          <button
            type="button"
            onClick={() => setPostType('review')}
            className={`flex-1 py-2 rounded-lg transition-all ${
              postType === 'review'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'bg-white text-gray-600 border border-gray-200'
            }`}
          >
             Review S�ch
          </button>
          <button
            type="button"
            onClick={() => setPostType('sale')}
            className={`flex-1 py-2 rounded-lg transition-all ${
              postType === 'sale'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'bg-white text-gray-600 border border-gray-200'
            }`}
          >
             B�n S�ch C
          </button>
          <button
            type="button"
            onClick={() => setPostType('club')}
            className={`flex-1 py-2 rounded-lg transition-all ${
              postType === 'club'
                ? 'bg-blue-600 text-white shadow-xs'
                : 'bg-white text-gray-600 border border-gray-200'
            }`}
          >
             CLB / Giao Lu
          </button>
        </div>

        <form onSubmit={handleSubmit} className="p-5 overflow-y-auto space-y-4">
          {/* Optional Book Info Fields */}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-gray-700 mb-1">
                T�n s�ch
              </label>
              <input
                type="text"
                placeholder="VD: i Dng en"
                value={bookTitle}
                onChange={(e) => setBookTitle(e.target.value)}
                className="w-full text-xs px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-gray-700 mb-1">
                T�c gi
              </label>
              <input
                type="text"
                placeholder="VD: ng Ho�ng Giang"
                value={authorName}
                onChange={(e) => setAuthorName(e.target.value)}
                className="w-full text-xs px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
          </div>

          {postType === 'sale' && (
            <div>
              <label className="block text-xs font-semibold text-gray-700 mb-1">
                Gi� b�n thanh l� (VN)
              </label>
              <input
                type="number"
                placeholder="VD: 85000"
                value={price}
                onChange={(e) => setPrice(e.target.value ? Number(e.target.value) : '')}
                className="w-full text-xs px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
          )}

          {/* AI Assistance Button */}
          <div className="flex justify-between items-center bg-indigo-50/80 p-2.5 rounded-xl border border-indigo-100">
            <span className="text-xs text-indigo-900 font-medium flex items-center gap-1.5">
              <Sparkles className="w-4 h-4 text-indigo-600 animate-spin" />
              Cn � tng? Nh AI vit b�i review!
            </span>
            <button
              type="button"
              onClick={handleGenerateAiReview}
              disabled={isGeneratingAi}
              className="text-xs bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1"
            >
              {isGeneratingAi ? 'ang vit...' : 'To vi AI'}
            </button>
          </div>

          {/* Content Area */}
          <div>
            <label className="block text-xs font-semibold text-gray-700 mb-1">
              Ni dung b�i vit
            </label>
            <textarea
              rows={4}
              required
              placeholder="Chia s cm nhn ca bn v cun s�ch, on tr�ch y�u th�ch hoc t�nh trng s�ch mun nhng li..."
              value={content}
              onChange={(e) => setContent(e.target.value)}
              className="w-full text-sm p-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
            />
          </div>

          {/* Image URL Input or Preset selection */}
          <div>
            <label className="block text-xs font-semibold text-gray-700 mb-1">
              Link h�nh nh s�ch (Kh�ng bt buc)
            </label>
            <div className="flex items-center space-x-2">
              <input
                type="url"
                placeholder="https://..."
                value={imageUrl}
                onChange={(e) => setImageUrl(e.target.value)}
                className="w-full text-xs px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
          </div>

          {/* Submit Button */}
          <div className="pt-2 flex justify-end space-x-2">
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
            >
              Hy
            </button>
            <button
              type="submit"
              className="px-5 py-2 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-all shadow-md flex items-center gap-1.5"
            >
              <Send className="w-3.5 h-3.5" />
              ng B�i Ngay
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
