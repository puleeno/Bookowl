import React, { useState } from 'react';
import { X, Upload, Plus, Image as ImageIcon, AlertCircle } from 'lucide-react';
import { AuctionItem } from '../types';

interface CreateAuctionModalProps {
  isOpen: boolean;
  onClose: () => void;
  onCreateAuction: (newAuction: AuctionItem) => void;
}

export const CreateAuctionModal: React.FC<CreateAuctionModalProps> = ({
  isOpen,
  onClose,
  onCreateAuction,
}) => {
  const [title, setTitle] = useState('');
  const [author, setAuthor] = useState('');
  const [publisher, setPublisher] = useState('');
  const [isbn, setIsbn] = useState('');
  const [conditionTag, setConditionTag] = useState('Su tm him');
  const [description, setDescription] = useState('');
  const [startingPrice, setStartingPrice] = useState('1000000');
  const [minBidStep, setMinBidStep] = useState('100000');
  const [durationHours, setDurationHours] = useState('24');
  const [imageUrls, setImageUrls] = useState<string[]>([
    'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=800',
  ]);
  const [newImageUrl, setNewImageUrl] = useState('');

  if (!isOpen) return null;

  const handleAddImage = () => {
    if (newImageUrl.trim()) {
      setImageUrls([...imageUrls, newImageUrl.trim()]);
      setNewImageUrl('');
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!title || !author) {
      alert('Vui l�ng in ti�u  s�ch v� t�c gi!');
      return;
    }

    const startP = Number(startingPrice) || 500000;
    const stepP = Number(minBidStep) || 50000;
    const hours = Number(durationHours) || 24;

    const newAuction: AuctionItem = {
      id: `auc-user-${Date.now()}`,
      title: title.trim(),
      author: author.trim(),
      publisher: publisher.trim() || 'NXB Tr',
      isbn: isbn.trim() || undefined,
      conditionTag,
      description: description.trim() || 'S�ch qu� him c lu gi cn thn, b�a cng mi 98%.',
      images: imageUrls.length > 0 ? imageUrls : [
        'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=800'
      ],
      currentPrice: startP,
      startingPrice: startP,
      minBidStep: stepP,
      activeBiddersCount: 1,
      bidsCount: 0,
      endTimeSeconds: hours * 3600,
      endTimeFormatted: `Kt th�c sau ${hours} gi`,
      status: 'active',
      seller: {
        name: 'Phan Vn Ho�ng (Bn)',
        avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
        rating: 5.0,
        location: 'TP. H Ch� Minh',
        phone: '0988 123 456',
      },
      bidHistory: [],
      comments: [],
    };

    onCreateAuction(newAuction);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
      <div className="bg-white w-full max-w-md rounded-2xl p-4 sm:p-5 shadow-2xl relative space-y-4 max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
          <h2 className="text-lg font-black text-slate-900 flex items-center gap-2">
            <Plus className="w-5 h-5 text-rose-600" />
            To Phi�n u Gi� S�ch Him
          </h2>
          <button onClick={onClose} className="p-1 text-slate-400 hover:text-slate-600 rounded-full">
            <X className="w-5 h-5" />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="space-y-3.5 text-xs">
          <div>
            <label className="block font-bold text-slate-800 mb-1">T�n s�ch / B s�ch *</label>
            <input
              type="text"
              required
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              placeholder="V� d: B s�ch Harry Potter B�a Cng Gii Hn 1997"
              className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50 font-medium"
            />
          </div>

          <div className="grid grid-cols-2 gap-2">
            <div>
              <label className="block font-bold text-slate-800 mb-1">T�c gi *</label>
              <input
                type="text"
                required
                value={author}
                onChange={(e) => setAuthor(e.target.value)}
                placeholder="V� d: J.K. Rowling"
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50"
              />
            </div>
            <div>
              <label className="block font-bold text-slate-800 mb-1">Nh� xut bn</label>
              <input
                type="text"
                value={publisher}
                onChange={(e) => setPublisher(e.target.value)}
                placeholder="V� d: NXB Tr"
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2">
            <div>
              <label className="block font-bold text-slate-800 mb-1">T�nh trng s�ch</label>
              <select
                value={conditionTag}
                onChange={(e) => setConditionTag(e.target.value)}
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50 font-bold"
              >
                <option value="Nh mi (100%)">Nh mi (100%)</option>
                <option value="Su tm him">Su tm him</option>
                <option value="Likenew 98%">Likenew 98%</option>
                <option value="C xa him c�">C xa him c�</option>
              </select>
            </div>
            <div>
              <label className="block font-bold text-slate-800 mb-1">Thi gian u gi�</label>
              <select
                value={durationHours}
                onChange={(e) => setDurationHours(e.target.value)}
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50 font-bold"
              >
                <option value="12">12 Gi</option>
                <option value="24">24 Gi (1 ng�y)</option>
                <option value="48">48 Gi (2 ng�y)</option>
                <option value="72">72 Gi (3 ng�y)</option>
              </select>
            </div>
          </div>

          <div className="grid grid-cols-2 gap-2">
            <div>
              <label className="block font-bold text-slate-800 mb-1">Gi� khi im (VN)</label>
              <input
                type="number"
                min="100000"
                step="50000"
                value={startingPrice}
                onChange={(e) => setStartingPrice(e.target.value)}
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50 font-bold text-rose-600"
              />
            </div>
            <div>
              <label className="block font-bold text-slate-800 mb-1">Bc gi� ti thiu (VN)</label>
              <input
                type="number"
                min="10000"
                step="10000"
                value={minBidStep}
                onChange={(e) => setMinBidStep(e.target.value)}
                className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50 font-bold"
              />
            </div>
          </div>

          <div>
            <label className="block font-bold text-slate-800 mb-1">M� t chi tit s�ch</label>
            <textarea
              rows={3}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="M� t v xut x, h�nh thc, nm xut bn, c�c chi tit c bit..."
              className="w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50"
            />
          </div>

          {/* Image URLs input */}
          <div>
            <label className="block font-bold text-slate-800 mb-1">H�nh nh s�ch (URL)</label>
            <div className="flex gap-2 mb-2">
              <input
                type="text"
                value={newImageUrl}
                onChange={(e) => setNewImageUrl(e.target.value)}
                placeholder="D�n link nh Unsplash hoc nh c�ng khai..."
                className="flex-1 px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 bg-slate-50"
              />
              <button
                type="button"
                onClick={handleAddImage}
                className="px-3 py-2 bg-slate-800 text-white font-bold rounded-xl hover:bg-slate-900"
              >
                Th�m
              </button>
            </div>
            <div className="flex gap-2 overflow-x-auto py-1">
              {imageUrls.map((img, i) => (
                <div key={i} className="relative w-14 h-14 rounded-lg overflow-hidden border border-slate-200 flex-shrink-0">
                  <img src={img} alt={`Preview ${i}`} className="w-full h-full object-cover" />
                </div>
              ))}
            </div>
          </div>

          <div className="pt-2 flex gap-2">
            <button
              type="button"
              onClick={onClose}
              className="flex-1 py-2.5 border border-slate-300 font-bold text-slate-700 rounded-xl hover:bg-slate-50"
            >
              Hy
            </button>
            <button
              type="submit"
              className="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-black rounded-xl shadow-md transition-transform active:scale-95"
            >
              ng phi�n u gi�
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
