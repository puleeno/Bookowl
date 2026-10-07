import React, { useState } from 'react';
import { X, Send, Heart } from 'lucide-react';
import { Post, CommentItem } from '../types';

interface CommentsDrawerProps {
  isOpen: boolean;
  post: Post | null;
  onClose: () => void;
  onAddComment: (postId: string, commentText: string) => void;
}

export const CommentsDrawer: React.FC<CommentsDrawerProps> = ({
  isOpen,
  post,
  onClose,
  onAddComment,
}) => {
  const [newComment, setNewComment] = useState('');

  if (!isOpen || !post) return null;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newComment.trim()) return;
    onAddComment(post.id, newComment.trim());
    setNewComment('');
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center">
      <div className="bg-white w-full max-w-md rounded-t-2xl sm:rounded-2xl max-h-[80vh] flex flex-col shadow-2xl overflow-hidden animate-in slide-in-from-bottom duration-200">
        {/* Header */}
        <div className="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50/80">
          <h3 className="text-sm font-bold text-gray-900">
            B�nh lun ({post.comments.length})
          </h3>
          <button
            onClick={onClose}
            className="p-1 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-200 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Comments List */}
        <div className="p-4 overflow-y-auto space-y-3.5 flex-1 max-h-[50vh]">
          {post.comments.length === 0 ? (
            <div className="text-center py-8 text-gray-400 text-xs">
              Cha c� b�nh lun n�o. H�y l� ngi u ti�n  li � kin!
            </div>
          ) : (
            post.comments.map((comment) => (
              <div key={comment.id} className="flex space-x-2.5 items-start">
                <img
                  src={comment.userAvatar}
                  alt={comment.userName}
                  className="w-8 h-8 rounded-full object-cover flex-shrink-0"
                />
                <div className="flex-1 bg-gray-100 p-2.5 rounded-2xl rounded-tl-none">
                  <div className="flex items-center justify-between">
                    <span className="font-bold text-xs text-gray-900">
                      {comment.userName}
                    </span>
                    <span className="text-[10px] text-gray-400">
                      {comment.timeAgo}
                    </span>
                  </div>
                  <p className="text-xs text-gray-800 mt-1 leading-snug">
                    {comment.text}
                  </p>
                </div>
              </div>
            ))
          )}
        </div>

        {/* Comment Input Form */}
        <form
          onSubmit={handleSubmit}
          className="p-3 border-t border-gray-100 bg-white flex items-center space-x-2"
        >
          <img
            src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=100"
            alt="My Avatar"
            className="w-8 h-8 rounded-full object-cover flex-shrink-0"
          />
          <input
            type="text"
            placeholder="Vit b�nh lun ca bn..."
            value={newComment}
            onChange={(e) => setNewComment(e.target.value)}
            className="flex-1 text-xs px-3 py-2 bg-gray-100 border border-transparent rounded-full focus:outline-none focus:bg-white focus:border-blue-500 transition-all"
          />
          <button
            type="submit"
            disabled={!newComment.trim()}
            className="p-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white rounded-full transition-colors shadow-xs"
          >
            <Send className="w-4 h-4" />
          </button>
        </form>
      </div>
    </div>
  );
};
