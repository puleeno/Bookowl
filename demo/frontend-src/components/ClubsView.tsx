import React, { useState } from 'react';
import { Users, Bookmark, Heart, Calendar, ArrowRight, CheckCircle2 } from 'lucide-react';
import { PostCard } from './PostCard';
import { Post } from '../types';

interface ClubsViewProps {
  savedPosts: Post[];
  onLikeToggle: (postId: string) => void;
  onSaveToggle: (postId: string) => void;
  onOpenComments: (post: Post) => void;
  onBuyClick: (post: Post) => void;
  onShareClick: (post: Post) => void;
}

export const ClubsView: React.FC<ClubsViewProps> = ({
  savedPosts,
  onLikeToggle,
  onSaveToggle,
  onOpenComments,
  onBuyClick,
  onShareClick,
}) => {
  const [activeSubTab, setActiveSubTab] = useState<'clubs' | 'saved'>('clubs');

  const [clubs, setClubs] = useState([
    {
      id: 'club-1',
      name: 'CLB c S�ch Nh� Nam BookHub',
      members: 1420,
      avatar: 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=200',
      description: 'C�ng tho lun s�ch hay h�ng tun & t chc offline giao lu t�c gi.',
      isJoined: true,
    },
    {
      id: 'club-2',
      name: 'CLB S�ch Cha L�nh & T�m L�',
      members: 890,
      avatar: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200',
      description: 'Kh�ng gian chia s cm nhn, kt ni nhng t�m hn y�u s�ch.',
      isJoined: false,
    },
    {
      id: 'club-3',
      name: 'CLB S�ch C & Trao i c Bn',
      members: 2100,
      avatar: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=200',
      description: 'Giao lu, trao i, thanh l� s�ch c gi� sinh vi�n to�n quc.',
      isJoined: false,
    },
  ]);

  const toggleJoinClub = (id: string) => {
    setClubs(
      clubs.map((c) => (c.id === id ? { ...c, isJoined: !c.isJoined } : c))
    );
  };

  return (
    <div className="pb-24 px-3 pt-3 space-y-3">
      {/* Sub tabs */}
      <div className="flex border-b border-gray-200 bg-white p-1 rounded-xl text-xs font-bold shadow-xs">
        <button
          onClick={() => setActiveSubTab('clubs')}
          className={`flex-1 py-2 rounded-lg transition-all flex items-center justify-center gap-1.5 ${
            activeSubTab === 'clubs'
              ? 'bg-rose-500 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
          <Users className="w-4 h-4" /> CLB c S�ch
        </button>
        <button
          onClick={() => setActiveSubTab('saved')}
          className={`flex-1 py-2 rounded-lg transition-all flex items-center justify-center gap-1.5 ${
            activeSubTab === 'saved'
              ? 'bg-rose-500 text-white shadow-xs'
              : 'text-gray-600 hover:bg-gray-100'
          }`}
        >
          <Bookmark className="w-4 h-4" /> B�i Vit � Lu ({savedPosts.length})
        </button>
      </div>

      {activeSubTab === 'clubs' ? (
        <div className="space-y-3">
          {/* Upcoming Event Highlight */}
          <div className="p-3.5 bg-gradient-to-br from-rose-500 via-pink-600 to-purple-600 text-white rounded-2xl shadow-md">
            <span className="inline-block bg-white/20 text-white text-[10px] font-bold px-2 py-0.5 rounded-full mb-1 backdrop-blur-xs">
               S Kin �ng Ch� �
            </span>
            <h3 className="font-bold text-sm">Giao lu t�c gi & Tho lun s�ch "Hiu V Tr�i Tim"</h3>
            <p className="text-[11px] text-pink-100 mt-1 flex items-center gap-1">
              <Calendar className="w-3.5 h-3.5" /> Ch Nht tun n�y  09:00 AM  BookHub Reading Space
            </p>
            <button className="mt-3 px-4 py-1.5 bg-white text-rose-600 font-extrabold text-xs rounded-full shadow-xs hover:bg-rose-50 transition-colors">
              ng k� tham gia min ph�
            </button>
          </div>

          {/* Clubs List */}
          <h4 className="font-bold text-xs text-gray-800 px-1">Danh s�ch C�u Lc B c S�ch</h4>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 space-y-0">
            {clubs.map((c) => (
              <div
                key={c.id}
                className="p-3 bg-white rounded-2xl border border-gray-100 shadow-xs flex items-center space-x-3"
              >
                <img
                  src={c.avatar}
                  alt={c.name}
                  className="w-12 h-12 rounded-2xl object-cover flex-shrink-0 border border-gray-200"
                />
                <div className="flex-1 min-w-0">
                  <h4 className="font-bold text-xs text-gray-900 truncate">{c.name}</h4>
                  <p className="text-[10px] text-gray-500 mt-0.5 flex items-center gap-1">
                    <Users className="w-3 h-3 text-blue-500" /> {c.members} th�nh vi�n
                  </p>
                  <p className="text-[11px] text-gray-600 mt-1 line-clamp-1">{c.description}</p>
                </div>
                <button
                  onClick={() => toggleJoinClub(c.id)}
                  className={`px-3.5 py-1.5 rounded-full text-xs font-bold transition-all flex-shrink-0 ${
                    c.isJoined
                      ? 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                      : 'bg-rose-500 hover:bg-rose-600 text-white shadow-xs'
                  }`}
                >
                  {c.isJoined ? '� Tham Gia' : '+ Tham Gia'}
                </button>
              </div>
            ))}
          </div>
        </div>
      ) : (
        <div className="space-y-2">
          {savedPosts.length === 0 ? (
            <div className="py-12 text-center text-gray-400 text-xs">
              Bn cha lu b�i vit hoc cun s�ch n�o. Nhn biu tng   b�i vit  lu li!
            </div>
          ) : (
            savedPosts.map((post) => (
              <PostCard
                key={post.id}
                post={post}
                onLikeToggle={onLikeToggle}
                onSaveToggle={onSaveToggle}
                onOpenComments={onOpenComments}
                onBuyClick={onBuyClick}
                onShareClick={onShareClick}
              />
            ))
          )}
        </div>
      )}
    </div>
  );
};
