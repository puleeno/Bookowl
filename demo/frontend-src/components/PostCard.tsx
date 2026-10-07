import React, { useState } from 'react';
import { MoreVertical, Heart, MessageCircle, Share2, Bookmark, CheckCircle2, ShieldCheck } from 'lucide-react';
import { Post } from '../types';

interface PostCardProps {
  post: Post;
  onLikeToggle: (postId: string) => void;
  onSaveToggle: (postId: string) => void;
  onOpenComments: (post: Post) => void;
  onBuyClick: (post: Post) => void;
  onFollowClubToggle?: (postId: string) => void;
  onShareClick: (post: Post) => void;
}

export const PostCard: React.FC<PostCardProps> = ({
  post,
  onLikeToggle,
  onSaveToggle,
  onOpenComments,
  onBuyClick,
  onFollowClubToggle,
  onShareClick,
}) => {
  const [isFollowing, setIsFollowing] = useState(post.isFollowingClub || false);

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  const handleFollowClick = () => {
    setIsFollowing(!isFollowing);
    if (onFollowClubToggle) {
      onFollowClubToggle(post.id);
    }
  };

  return (
    <article className="bg-white border-b border-gray-100 mb-2.5 pb-3">
      {/* Post Header */}
      <div className="px-4 py-3 flex items-center justify-between">
        <div className="flex items-center space-x-3">
          <div className="relative">
            <img
              src={post.author.avatar}
              alt={post.author.name}
              className="w-10 h-10 rounded-full object-cover border border-gray-200"
            />
            {post.author.verified && (
              <CheckCircle2 className="w-4 h-4 text-blue-500 fill-blue-500 text-white absolute -bottom-0.5 -right-0.5 bg-white rounded-full" />
            )}
          </div>

          <div>
            <div className="flex items-center space-x-1.5">
              <h3 className="font-bold text-gray-900 text-sm leading-snug">
                {post.author.name}
              </h3>
              {post.author.badge && (
                <span className="text-[10px] bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded-full font-medium flex items-center gap-0.5">
                  <ShieldCheck className="w-3 h-3" />
                  {post.author.badge}
                </span>
              )}
            </div>
            <p className="text-xs text-gray-400 mt-0.5">{post.timeAgo}</p>
          </div>
        </div>

        <button
          className="p-1.5 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100 transition-colors"
          title="T�y chn"
        >
          <MoreVertical className="w-5 h-5" />
        </button>
      </div>

      {/* Post Text Description */}
      <p className="px-4 text-sm text-gray-800 leading-relaxed mb-3 whitespace-pre-line">
        {post.content}
      </p>

      {/* Post Media Image */}
      {post.imageUrl && (
        <div className="w-full bg-gray-100 overflow-hidden relative">
          <img
            src={post.imageUrl}
            alt="Book Content"
            className="w-full max-h-[420px] object-cover transition-transform duration-300 hover:scale-[1.01]"
            loading="lazy"
          />
        </div>
      )}

      {/* Price & Action Section (Matching screenshot layout) */}
      {post.bookInfo && (
        <div className="px-4 py-3 bg-gray-50/60 border-y border-gray-100/80">
          {post.actionType === 'follow_club' ? (
            <div className="w-full">
              <button
                onClick={handleFollowClick}
                className={`w-full py-2.5 rounded-full font-semibold text-sm transition-all shadow-xs ${
                  isFollowing
                    ? 'bg-gray-200 text-gray-700 hover:bg-gray-300'
                    : 'bg-rose-500 hover:bg-rose-600 text-white shadow-rose-200'
                }`}
                id={`btn-follow-${post.id}`}
              >
                {isFollowing ? ' � Theo D�i CLB' : 'Follow CLB c S�ch'}
              </button>
            </div>
          ) : (
            <div className="flex items-center justify-between">
              <div>
                <div className="flex items-baseline space-x-1.5">
                  <span className="text-lg font-bold text-gray-900">
                    {formatPrice(post.bookInfo.price)}
                    {post.bookInfo.unit || ''}
                  </span>
                  {post.bookInfo.originalPrice && (
                    <span className="text-xs text-gray-400 line-through">
                      {formatPrice(post.bookInfo.originalPrice)}
                    </span>
                  )}
                </div>
                {post.bookInfo.deliveryTime && (
                  <p className="text-xs text-gray-500 mt-0.5">
                    {post.bookInfo.deliveryTime}
                  </p>
                )}
              </div>

              <button
                onClick={() => onBuyClick(post)}
                className={`px-5 py-2 rounded-full font-semibold text-sm transition-all shadow-xs active:scale-95 ${
                  post.bookInfo.ctaStyle === 'coral'
                    ? 'bg-rose-500 hover:bg-rose-600 text-white shadow-rose-200'
                    : post.bookInfo.ctaStyle === 'blue'
                    ? 'bg-blue-600 hover:bg-blue-700 text-white shadow-blue-200'
                    : 'bg-gray-900 hover:bg-black text-white'
                }`}
                id={`btn-action-${post.id}`}
              >
                {post.bookInfo.ctaText}
              </button>
            </div>
          )}
        </div>
      )}

      {/* Engagement Footer: Likes, Comments, Shares, Bookmarks */}
      <div className="px-4 pt-3 flex items-center justify-between text-gray-600 text-xs font-medium">
        <div className="flex items-center space-x-6">
          <button
            onClick={() => onLikeToggle(post.id)}
            className={`flex items-center space-x-1.5 transition-colors ${
              post.stats.isLiked ? 'text-rose-500 font-bold' : 'hover:text-rose-500'
            }`}
            id={`btn-like-${post.id}`}
          >
            <Heart
              className={`w-5 h-5 ${
                post.stats.isLiked ? 'fill-rose-500 stroke-rose-500' : 'stroke-gray-600'
              }`}
            />
            <span>{post.stats.likes}</span>
          </button>

          <button
            onClick={() => onOpenComments(post)}
            className="flex items-center space-x-1.5 hover:text-blue-600 transition-colors"
            id={`btn-comment-${post.id}`}
          >
            <MessageCircle className="w-5 h-5 stroke-gray-600" />
            <span>{post.stats.commentsCount}</span>
          </button>

          <button
            onClick={() => onShareClick(post)}
            className="flex items-center space-x-1.5 hover:text-green-600 transition-colors"
            id={`btn-share-${post.id}`}
          >
            <Share2 className="w-5 h-5 stroke-gray-600" />
            <span>{post.stats.shares}</span>
          </button>
        </div>

        <button
          onClick={() => onSaveToggle(post.id)}
          className={`p-1 transition-colors ${
            post.stats.isSaved ? 'text-amber-500' : 'text-gray-600 hover:text-amber-500'
          }`}
          title="Lu b�i vit"
          id={`btn-save-${post.id}`}
        >
          <Bookmark
            className={`w-5 h-5 ${
              post.stats.isSaved ? 'fill-amber-500 stroke-amber-500' : 'stroke-gray-600'
            }`}
          />
        </button>
      </div>
    </article>
  );
};
