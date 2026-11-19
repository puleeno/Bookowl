import { createSignal, createEffect, onMount } from 'solid-js';
import { PostActionsIsland } from '../islands/PostActionsIsland.tsx';
import { PomodoroTimerIsland } from '../islands/PomodoroTimerIsland.tsx';
import { AudioPlayerIsland } from '../islands/AudioPlayerIsland.tsx';
import { For, Show } from 'solid-js';
import { Home, Compass, Library, ShoppingBag, Users, FolderHeart, Plus, Quote, Star, BookOpen, Search, Sparkles, Globe, Store, Bell, ShoppingCart, BookOpen as BookOpenIcon, Palette, Clock, Play, Pause, Volume2, Share2, MessageCircle, Heart, Bookmark, Check, MoreHorizontal, Calendar, RotateCcw } from 'lucide-solid';
import type { Post, BookDetail, TabType } from '../types';

interface FeedIslandProps {
  initialPosts: Post[];
  initialBooks: BookDetail[];
  activeTab: TabType;
  onTabChange: (tab: TabType) => void;
  apiBase: string;
}

/** Raw posts already rendered by PHP SSR — CSR continues from here. */
function readFeedOffset(): number {
  if (typeof document === 'undefined') return 0;
  const raw = parseInt(document.getElementById('csr-app')?.getAttribute('data-feed-offset') ?? '', 10);
  return Number.isFinite(raw) && raw > 0 ? raw : 0;
}

export function FeedIsland(props: FeedIslandProps) {
  const [posts, setPosts] = createSignal<Post[]>(props.initialPosts);
  const [books, setBooks] = createSignal<BookDetail[]>(props.initialBooks);
  const [loading, setLoading] = createSignal(false);
  const [offset, setOffset] = createSignal<number>(readFeedOffset());
  const [hasMore, setHasMore] = createSignal(true);

  const PAGE_SIZE = 10;

  const fetchPosts = async () => {
    if (loading() || !hasMore()) return;
    setLoading(true);
    try {
      // offset = raw post count (blocks never advance pagination); the
      // server interleaves "Sách Mới & Nổi Bật" blocks on the same global
      // cadence as SSR (after every 4th post).
      const res = await fetch(`/api/feed?limit=${PAGE_SIZE}&offset=${offset()}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      const batch: Post[] = Array.isArray(data.posts) ? data.posts : [];
      const postCount = typeof data.postCount === 'number'
        ? data.postCount
        : batch.filter((p: any) => p?.type !== 'books_block').length;
      if (batch.length > 0) {
        setPosts(prev => [...prev, ...batch]);
      }
      setOffset(prev => prev + postCount);
      if (postCount < PAGE_SIZE) setHasMore(false);
    } catch (e) {
      console.error('Failed to fetch posts:', e);
      setHasMore(false);
    } finally {
      setLoading(false);
    }
  };

  const fetchBooks = async () => {
    try {
      const res = await fetch('/api/books/featured');
      const data = await res.json();
      if (data.books) setBooks(data.books);
    } catch (e) {
      console.error('Failed to fetch books:', e);
    }
  };

  // Infinite scroll
  let observer: IntersectionObserver | null = null;
  onMount(() => {
    const sentinel = document.getElementById('feed-sentinel');
    if (sentinel) {
      const observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting && !loading() && hasMore()) {
          fetchPosts();
        }
      }, { rootMargin: '200px' });
      observer.observe(sentinel);
      // Store observer for cleanup
      (window as any).__feedObserver = observer;
    }
    return () => {
      if ((window as any).__feedObserver) {
        (window as any).__feedObserver.disconnect();
      }
    };
  });

  return (
    <div class="space-y-4">
      {/* Post Creation Box */}
      <div class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs space-y-2.5 sm:space-y-3">
        <div class="flex items-center space-x-2.5 sm:space-x-3">
          <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120"
               alt="Current User" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover flex-shrink-0" />
          <button
            onClick={() => console.log('create post')}
            class="flex-1 text-left px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full bg-slate-100/80 hover:bg-slate-200/70 text-xs text-slate-400 font-medium transition-colors cursor-pointer truncate"
          >
            Bạn đang đọc gì hôm nay?
          </button>
        </div>
        <div class="pt-2 border-t border-slate-100 grid grid-cols-4 gap-1 text-[11px] sm:text-xs text-slate-600 font-semibold text-center">
          {[
            { icon: Plus, label: 'Thêm ảnh', iconClass: 'text-blue-600' },
            { icon: Quote, label: 'Quote', iconClass: 'text-amber-500' },
            { icon: Star, label: 'Review', iconClass: 'text-amber-500' },
            { icon: BookOpen, label: 'Link sách', iconClass: 'text-blue-600' },
          ].map(item => (
            <button
              class="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
              data-island="toast"
              data-toast={`${item.label} — đang phát triển`}
            >
              <span class="inline-flex flex-shrink-0">{item.icon}</span>
              <span class="truncate">{item.label}</span>
            </button>
          ))}
        </div>
      </div>

      {/* Posts Feed */}
      <div id="feed-posts" class="space-y-4">
        <For each={posts()}>
          {(post) => (post as any)?.type === 'books_block'
            ? <BooksBlock post={post} />
            : <PostCard post={post} />}
        </For>
        <div id="feed-sentinel" style={{ height: '20px' }} />
        {loading() && (
          <div class="text-center py-4 text-slate-500 text-sm">
            <span class="inline-flex items-center gap-2">
              <svg class="animate-spin h-5 w-5 text-blue-600" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
              </svg>
              Đang tải thêm bài viết...
            </span>
          </div>
        )}
        {!hasMore() && !loading() && (
          <div class="text-center py-4 text-slate-500 text-sm">Hết bài viết</div>
        )}
      </div>
    </div>
  );
}

/**
 * "Sách Mới & Nổi Bật" — interleaved 3-card book block. CSR mirror of
 * resources/views/frontend/partials/feed-books.php (FORMAT 3).
 */
function BooksBlock(props: { post: any }) {
  const post = props.post;
  const books = () => (Array.isArray(post?.books) ? post.books : []);
  const formatPrice = (n: number) => `${Number(n).toLocaleString('vi-VN')}đ`;

  return (
    <div class="space-y-3 pt-1">
      <h2 class="text-lg font-black text-slate-900 tracking-tight">{post?.title ?? 'Sách Mới & Nổi Bật'}</h2>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
        <For each={books()}>
          {(book) => {
            const href = () => (book.slug ? `/books/${book.slug}` : '');
            const coverClass = 'w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0';
            const coverImg = () => (
              <img src={book.image ?? ''} alt={book.title ?? ''} loading="lazy"
                   class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
            );
            return (
            <div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
              <Show
                when={href()}
                fallback={<div class={coverClass}>{coverImg()}</div>}
              >
                {(url) => <a href={url()} class={`${coverClass} block`}>{coverImg()}</a>}
              </Show>

              <div class="flex-1 flex flex-col justify-between min-w-0">
                <div class="space-y-1">
                  <h4 class="font-bold text-sm text-slate-900 leading-tight truncate">
                    <Show
                      when={href()}
                      fallback={book.title ?? ''}
                    >
                      {(url) => <a href={url()} class="hover:text-blue-600 transition-colors">{book.title ?? ''}</a>}
                    </Show>
                  </h4>
                  <p class="text-xs text-slate-500 font-medium">{book.author ?? ''}</p>
                  <div class="flex text-amber-400 text-xs">
                    {[1, 2, 3, 4, 5].map(() => <Star class="w-3 h-3 fill-amber-400 text-amber-400" />)}
                  </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                  <span class="font-bold text-blue-600 text-sm tabular-nums">{book.price ? formatPrice(book.price) : ''}</span>
                  <button type="button" data-island="toast" data-toast={`Mua ngay: ${book.title ?? ''}`}
                          class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer">
                    Mua Ngay
                  </button>
                </div>
              </div>
            </div>
            );
          }}
        </For>
      </div>
    </div>
  );
}

function PostCard(props: { post: any }) {
  const post = props.post;
  const author = post.author ?? {};
  const stats = post.stats ?? {};
  const bookCard = post.bookCard ?? null;
  const isLiked = !!(stats.isLiked);
  const isSaved = !!(stats.isSaved);

  return (
    <article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
          <img src={author.avatar ?? ''} alt={author.name ?? ''} loading="lazy"
               class="w-10 h-10 rounded-full object-cover border border-slate-200" />
          <div>
            <h4 class="font-bold text-sm text-slate-900 leading-tight">{author.name ?? ''}</h4>
            <p class="text-[11px] text-slate-400 mt-0.5">{post.timeAgo ?? ''}</p>
          </div>
        </div>
        <PostActionsIsland
          initialLiked={isLiked}
          initialSaved={isSaved}
          likeCount={stats.likes ?? 0}
          commentCount={stats.commentsCount ?? 0}
          shareCount={stats.shares ?? 0}
        />
      </div>

      <p class="text-sm text-slate-800 leading-relaxed font-normal whitespace-pre-line">
        {post.content ?? ''}
      </p>

      {bookCard && (
        <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
          <img src={bookCard.image ?? ''} alt={bookCard.title ?? ''} loading="lazy"
               class="w-16 h-20 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0" />
          <div class="space-y-1 flex-1 min-w-0">
            <h5 class="font-bold text-sm text-slate-900 leading-snug truncate">{bookCard.title ?? ''}</h5>
            <p class="text-xs text-slate-500 font-medium">{bookCard.author ?? ''}</p>
            <p class="text-xs font-bold text-rose-600">{bookCard.price ? bookCard.price ? bookCard.price.toLocaleString('vi-VN') + 'đ' : '' : ''}</p>
            <button type="button" class="mt-1 px-3 py-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all cursor-pointer"
                    data-island="toast" data-toast={`Mua ngay: ${bookCard.title}`}>
              Mua Ngay
            </button>
          </div>
        </div>
      )}

      <PostActionsIsland
        initialLiked={isLiked}
        initialSaved={isSaved}
        likeCount={stats.likes ?? 0}
        commentCount={stats.commentsCount ?? 0}
        shareCount={stats.shares ?? 0}
      />
    </article>
  );
}
