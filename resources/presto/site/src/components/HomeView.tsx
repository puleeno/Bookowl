import { createSignal, createMemo, createEffect, onMount } from 'solid-js'
import { POST_TYPES } from './PostTypes'
import type { 
  Post, 
  StoryCategory, 
  BookDetail, 
  HotBook, 
  UpcomingEvent, 
  ActiveUser,
  TabType
} from '../types'
import { fetchFeed } from '../graphql/client'

interface HomeViewProps {
  stories?: StoryCategory[]
  posts: Post[]
  activeCategory: string
  onSelectCategory: (cat: string) => void
  onCreatePostClick: () => void
  onOpenAiAssistant: () => void
  onLikeToggle: (postId: string) => void
  onSaveToggle: (postId: string) => void
  onOpenComments: (post: Post) => void
  onBuyClick: (post: Post) => void
  onShareClick: (post: Post) => void
  onTabChange?: (tab: TabType) => void
  onInspectBook?: (book: BookDetail) => void
  onOpenSellerDashboard?: () => void
}

export function HomeView(props: HomeViewProps) {
  // Initialize reactive signals from props
  const [posts, setPosts] = createSignal<Post[]>([])
  const [activeNav, setActiveNav] = createSignal<'home' | 'explore' | 'bookshelf' | 'orders' | 'following' | 'collections'>('home')
  const [activeCategory, setActiveCategoryLocal] = createSignal<string>(props.activeCategory)
  
  // Load posts from GraphQL if none provided
  onMount(async () => {
    if (!props.posts || props.posts.length === 0) {
      try {
        const feed = await fetchFeed(10)
        if (Array.isArray(feed)) {
          const mapped: Post[] = feed.map((item: any, idx: number) => ({
            id: String(item.id || `post-${Date.now()}-${idx}`),
            author: {
              name: item.author?.name || 'BookOwl',
              avatar: item.author?.avatar || '',
              badge: item.author?.badge || undefined,
              verified: !!item.author?.verified,
            },
            timeAgo: item.timeAgo || '',
            content: item.content || '',
            bookInfo: item.bookCard
              ? {
                  id: `bk-${idx}`,
                  title: item.bookCard.title,
                  authorName: item.bookCard.author || '',
                  price: Number(item.bookCard.price) || 0,
                  ctaText: 'Xem chi tiết',
                  ctaStyle: 'blue',
                  rating: 0,
                  category: '',
                  publisher: '',
                  pages: 0,
                  description: '',
                }
              : undefined,
            actionType: item.bookCard ? 'buy_direct' : undefined,
            stats: {
              likes: Number(item.stats?.likes) || 0,
              commentsCount: Number(item.stats?.commentsCount) || 0,
              shares: Number(item.stats?.shares) || 0,
              isLiked: !!item.stats?.isLiked,
              isSaved: !!item.stats?.isSaved,
            },
            categoryTag: 'review',
          }))
          setPosts(mapped)
        }
      } catch (e) {
        setPosts([])
      }
    } else {
      setPosts(props.posts)
    }
  })
  
  // Local states for interactive components
  const [pomodoroSeconds, setPomodoroSeconds] = createSignal<number>(25 * 60)
  const [isPomodoroRunning, setIsPomodoroRunning] = createSignal<boolean>(false)
  
  // Post-specific states (for demonstration - in real app these would be part of post data)
  const [thuHaLiked, setThuHaLiked] = createSignal<boolean>(false)
  const [thuHaLikeCount, setThuHaLikeCount] = createSignal<number>(256)
  const [thuHaSaved, setThuHaSaved] = createSignal<boolean>(false)
  
  // Audio player state
  const [isPlayingAudio, setIsPlayingAudio] = createSignal<boolean>(false)
  const [audioProgress, setAudioProgress] = createSignal<number>(32)
  const [audioLiked, setAudioLiked] = createSignal<boolean>(false)
  const [audioLikeCount, setAudioLikeCount] = createSignal<number>(2500)
  
  // Video state
  const [isSubscribed, setIsSubscribed] = createSignal<boolean>(false)
  
  // Toast state
  const [homeToast, setHomeToast] = createSignal<string | null>(null)
  
  // Computed values
  const formatTimer = (totalSecs: number) => {
    const mins = Math.floor(totalSecs / 60)
    const secs = totalSecs % 60
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
  }

  // Effects for timers and intervals
  onMount(() => {
    // Pomodoro timer effect
    let interval: any = null
    const updatePomodoro = () => {
      if (isPomodoroRunning() && pomodoroSeconds() > 0) {
        setPomodoroSeconds(prev => prev - 1)
      } else if (pomodoroSeconds() === 0) {
        setIsPomodoroRunning(false)
      }
    }
    
    if (isPomodoroRunning()) {
      interval = setInterval(updatePomodoro, 1000)
    }
    
    return () => {
      if (interval) clearInterval(interval)
    }
  })
  
  createEffect(() => {
    // Audio progress effect
    let audioTimer: any = null
    if (isPlayingAudio()) {
      audioTimer = setInterval(() => {
        setAudioProgress(prev => (prev >= 100 ? 0 : prev + 1))
      }, 1000)
    } else if (audioTimer) {
      clearInterval(audioTimer)
    }
    return () => {
      if (audioTimer) clearInterval(audioTimer)
    }
  })
  
  const showHomeToast = (msg: string) => {
    setHomeToast(msg)
    setTimeout(() => setHomeToast(null), 3000)
  }

  // Format 1: Audio post handlers
  const handleToggleAudioPlay = () => {
    setIsPlayingAudio(!isPlayingAudio())
  }
  
  const handleToggleAudioLike = () => {
    setAudioLiked(!audioLiked())
    setAudioLikeCount(prev => (audioLiked() ? prev - 1 : prev + 1))
  }
  
  const handleAudioProgressClick = (e: MouseEvent) => {
    const target = e.currentTarget as HTMLElement
    const rect = target.getBoundingClientRect()
    const clickX = e.clientX - rect.left
    setAudioProgress(Math.round((clickX / rect.width) * 100))
  }
  
  const handleAudioShareClick = () => {
    showHomeToast('Đã sao chép liên kết audio podcast!')
  }
  
  const handleAudioCommentsClick = () => {
    props.onOpenComments?.({
      id: 'audio-post-1',
      author: {
        name: 'Mai Phương',
        avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
      },
      timeAgo: '2 giờ trước',
      content: 'Sách Hay Tuần Này: Atomic Habits',
      stats: { likes: 2500, commentsCount: 128, shares: 45, isLiked: false, isSaved: false },
    })
  }
  
  // Format 2: Video post handlers
  const handleVideoPlayClick = () => {
    showHomeToast('Đang phát video review: "Nghệ Thuật Tinh Tế Của Việc Đếch Quan Tâm"')
  }
  
  const handleToggleSubscribe = () => {
    setIsSubscribed(!isSubscribed())
  }
  
  // Format 1: Thu Hà post handlers
  const handleToggleThuHaLike = () => {
    setThuHaLiked(!thuHaLiked())
    setThuHaLikeCount(prev => (thuHaLiked() ? prev - 1 : prev + 1))
  }
  
  const handleToggleThuHaSave = () => {
    setThuHaSaved(!thuHaSaved())
    props.onSaveToggle?.('post-1')
  }
  
  const handleThuHaCommentsClick = () => {
    props.onOpenComments?.(posts()[0])
  }
  
  const handleThuHaShareClick = () => {
    showHomeToast('Đã sao chép liên kết bài viết!')
  }
  
  const handleThuHaInspectBook = () => {
    props.onInspectBook?.({
      id: 'bk-atomic-habits',
      title: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
      author: 'James Clear',
      coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
      price: 189000,
      rating: 4.8,
      reviewCount: 420,
      category: 'Kỹ năng sống, Phát triển bản thân',
      publisher: 'NXB Thế Giới',
      pages: 350,
      description: 'Một cuốn cẩm nang toàn diện và thực tế về cách phá vỡ thói quen xấu và hình thành thói quen tốt mỗi ngày.',
      sellerName: 'Nhà Sách Phương Nam',
    })
  }
  
  // Pomodoro controls
  const handlePomodoroToggle = () => {
    setIsPomodoroRunning(!isPomodoroRunning())
  }
  
  // Navigation handlers
  const handleNavClick = (nav: 'home' | 'explore' | 'bookshelf' | 'orders' | 'following' | 'collections') => {
    setActiveNav(nav)
    const tabMap: Record<string, TabType> = {
      home: 'home',
      explore: 'reviews',
      bookshelf: 'profile',
      orders: 'profile',
      following: 'clubs',
      collections: 'clubs'
    }
    props.onTabChange?.(tabMap[nav])
  }

  return (
    <div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
      {/* Toast Alert */}
      {homeToast() && (
        <div class="fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 animate-in slide-in-from-top-2">
          <span class="w-4 h-4 text-emerald-400 flex-shrink-0">✓</span>
          <span>{homeToast()}</span>
        </div>
      )}

      {/* 3-COLUMN DESKTOP LAYOUT */}
      <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">
        {/* LEFT COLUMN */}
        <aside className="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 pr-1 sticky top-20">
          {/* Main Navigation */}
          <nav className="space-y-1">
            {[
              { key: 'home', label: 'Trang chủ', icon: 'Home', tab: 'home' },
              { key: 'explore', label: 'Khám phá', icon: 'Compass', tab: 'reviews' },
              { key: 'bookshelf', label: 'Tủ sách của tôi', icon: 'Library', tab: 'profile' },
              { key: 'orders', label: 'Đơn hàng', icon: 'ShoppingBag', tab: 'profile' },
              { key: 'following', label: 'Theo dõi', icon: 'Users', tab: 'clubs' },
              { key: 'collections', label: 'Bộ sưu tập', icon: 'FolderHeart', tab: 'clubs' },
            ].map(item => (
              <button
                key={item.key}
                onClick={() => handleNavClick(item.key as any)}
                className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-bold text-sm transition-all cursor-pointer ${
                  activeNav() === item.key
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                }`}
              >
                <span className={`w-5 h-5 flex-shrink-0`}>
                  {item.icon === 'Home' && <Home />}
                  {item.icon === 'Compass' && <Compass />}
                  {item.icon === 'Library' && <LibraryIcon />}
                  {item.icon === 'ShoppingBag' && <ShoppingBagIcon />}
                  {item.icon === 'Users' && <UsersIcon />}
                  {item.icon === 'FolderHeart' && <FolderHeartIcon />}
                </span>
                <span>{item.label}</span>
              </button>
            ))}
          </nav>
          
          {/* Popular Categories */}
          <div className="pt-2">
            <h3 className="text-sm font-bold text-slate-900 mb-3 px-4">Thể loại phổ biến</h3>
            <div className="space-y-1">
              {[
                'Văn học',
                'Kinh doanh',
                'Tâm lý học',
                'Khoa học',
                'Tiểu thuyết',
                'Kỹ năng sống',
                'Thiếu nhi',
                'Lịch sử',
              ].map(cat => (
                <button
                  key={cat}
                  onClick={() => props.onSelectCategory(cat)}
                  className={`w-full text-left px-4 py-2 rounded-xl text-sm transition-colors cursor-pointer ${
                    activeCategory() === cat
                      ? 'text-blue-600 font-bold bg-blue-50'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
                  }`}
                >
                  {cat}
                </button>
              ))}
            </div>
          </div>
          
          {/* Trending Hashtags */}
          <div className="pt-2">
            <h3 className="text-sm font-bold text-slate-900 mb-3 px-4">Trending</h3>
            <div className="space-y-2 px-4">
              {[
                '#SachMoiRaMat',
                '#ReviewSach',
                '#TacGiaTre',
                '#DocSachMoiNgay',
                '#KyNangSong',
              ].map(tag => (
                <div
                  key={tag}
                  onClick={() => props.onSelectCategory(tag.replace('#', ''))}
                  className="text-sm font-medium text-slate-700 hover:text-blue-600 cursor-pointer transition-colors flex items-center space-x-1"
                >
                  <span className="text-blue-600 font-bold">#</span>
                  <span>{tag.replace('#', '')}</span>
                </div>
              ))}
            </div>
          </div>
        </aside>
        
        {/* MIDDLE COLUMN */}
        <main className="col-span-1 lg:col-span-6 xl:col-span-6 space-y-4">
          {/* Greeting */}
          <div>
            <h1 className="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
              Chào buổi sáng, Minh Anh!
            </h1>
          </div>
          
          {/* Quick Stat Cards */}
          <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
            {/* Bookshelf */}
            <div
              onClick={() => props.onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <LibraryIcon className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">Tủ sách</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">15 cuốn</p>
              </div>
            </div>
            
            {/* Reviews */}
            <div
              onClick={() => props.onTabChange?.('reviews')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <Star className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">Đánh giá</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">3 mới</p>
              </div>
            </div>
            
            {/* Orders */}
            <div
              onClick={() => props.onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <ShoppingBagIcon className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">Đơn hàng</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">1 đang giao</p>
              </div>
            </div>
            
            {/* Currently Reading */}
            <div
              onClick={() => props.onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <BookOpen className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">Đang đọc</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">2 cuốn</p>
              </div>
            </div>
          </div>
          
          {/* Mobile Quick Chips */}
          <div className="lg:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1 -mx-1 px-1">
            <button
              onClick={() => props.onSelectCategory('all')}
              className={`px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 active:scale-95 ${
                activeCategory() === 'all'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'
              }`}
            >
              Tất cả
            </button>
            {[
              'Văn học',
              'Kinh doanh',
              'Tâm lý học',
              'Khoa học',
              'Tiểu thuyết',
              'Kỹ năng sống',
              'Thiếu nhi',
              'Lịch sử',
            ].map(cat => (
              <button
                key={cat}
                onClick={() => props.onSelectCategory(cat)}
                className={`px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 active:scale-95 ${
                  activeCategory() === cat
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'
                }`}
              >
                {cat}
              </button>
            ))}
            {[
              '#SachMoiRaMat',
              '#ReviewSach',
              '#TacGiaTre',
              '#DocSachMoiNgay',
              '#KyNangSong',
            ].map(tag => (
              <button
                key={tag}
                onClick={() => props.onSelectCategory(tag.replace('#', ''))}
                className="px-2.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 bg-blue-50/80 text-blue-700 border border-blue-200 hover:bg-blue-100 flex items-center gap-1 active:scale-95"
              >
                <span className="text-blue-500 font-bold">#</span>
                <span>{tag.replace('#', '')}</span>
              </button>
            ))}
          </div>
          
          {/* Active Users / Stories */}
          <div className="flex items-center gap-2.5 sm:gap-4 overflow-x-auto no-scrollbar py-2 -mx-1 px-1">
            {[
              { id: 'u1', name: 'User 1', avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=150' },
              { id: 'u2', name: 'User 2', avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150' },
              { id: 'u3', name: 'User 3', avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150' },
              { id: 'u4', name: 'User 4', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150' },
              { id: 'u5', name: 'User 5', avatar: 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&q=80&w=150' },
              { id: 'u6', name: 'User 6', avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150' },
              { id: 'u7', name: 'User 7', avatar: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=150' },
              { id: 'u8', name: 'User 8', avatar: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150' },
            ].map(usr => (
              <div
                key={usr.id}
                onClick={props.onCreatePostClick}
                className="flex flex-col items-center space-y-1.5 flex-shrink-0 cursor-pointer group"
              >
                <div className="relative p-0.5 rounded-full ring-2 ring-blue-500 hover:scale-105 transition-transform">
                  <img
                    src={usr.avatar}
                    alt={usr.name}
                    className="w-11 h-11 sm:w-12 sm:h-12 rounded-full object-cover"
                  />
                </div>
                <span className="text-[10px] sm:text-[11px] font-medium text-slate-700 group-hover:text-blue-600">
                  {usr.name}
                </span>
              </div>
            ))}
          </div>
          
          {/* Post Creation Box */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs space-y-2.5 sm:space-y-3">
            <div className="flex items-center space-x-2.5 sm:space-x-3">
              <img
                src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120"
                alt="Minh Anh"
                className="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover flex-shrink-0"
              />
              <button
                onClick={props.onCreatePostClick}
                className="flex-1 text-left px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full bg-slate-100/80 hover:bg-slate-200/70 text-xs text-slate-400 font-medium transition-colors cursor-pointer truncate"
              >
                Bạn đang đọc gì hôm nay?
              </button>
            </div>
            
            <div className="pt-2 border-t border-slate-100 grid grid-cols-4 gap-1 text-[11px] sm:text-xs text-slate-600 font-semibold text-center">
              {[
                { icon: <Plus />, label: 'Thêm ảnh' },
                { icon: <Quote />, label: 'Quote' },
                { icon: <Star />, label: 'Review' },
                { icon: <BookOpen />, label: 'Link sách' },
              ].map(item => (
                <button
                  onClick={props.onCreatePostClick}
                  className="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
                >
                  {item.icon}
                  <span className="truncate">{item.label}</span>
                </button>
              ))}
            </div>
          </div>
          
          {/* FEED POST 1: Thu Hà's Atomic Habits Review */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
            {/* Header */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-3">
                <img
                  src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150"
                  alt="Thu Hà"
                  className="w-10 h-10 rounded-full object-cover"
                />
                <div>
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">Thu Hà</h4>
                  <p className="text-[11px] text-slate-400 mt-0.5">2 giờ trước</p>
                </div>
              </div>
              <button
                onClick={handleToggleThuHaSave}
                className="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors"
                title="Lưu bài viết"
              >
                <span className={`w-5 h-5 ${thuHaSaved() ? 'fill-blue-600 text-blue-600' : ''}`}>
                  {thuHaSaved() ? <Bookmark className="fill-current" /> : <Bookmark className="stroke-current" />}
                </span>
              </button>
            </div>
            
            {/* Post text */}
            <p className="text-sm text-slate-800 leading-relaxed font-normal">
              Vừa đọc xong cuốn "Atomic Habits" của James Clear. Thực sự là một cuốn sách đáng đọc về
              việc xây dựng thói quen!
            </p>
            
            {/* Embedded Book Card */}
            <div className="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
              <img
                src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300"
                alt="Atomic Habits"
                className="w-16 h-20 sm:w-20 sm:h-24 object-cover rounded-xl shadow-2xs flex-shrink-0"
              />
              <div className="space-y-1.5 flex-1 min-w-0">
                <h5 className="font-bold text-sm text-slate-900 leading-snug">Atomic Habits</h5>
                <p className="text-xs text-slate-500 font-medium">James Clear</p>
                <div className="flex items-center space-x-1 text-xs">
                  <div className="flex text-amber-400">
                    {[1, 2, 3, 4, 5].map(i => (
                      <Star key={i} className="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                    ))}
                  </div>
                  <span className="text-xs font-bold text-slate-700 ml-1">4.5</span>
                </div>
                <button
                  onClick={handleThuHaInspectBook}
                  className="mt-1 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg shadow-xs transition-all cursor-pointer inline-block"
                >
                  Xem chi tiết
                </button>
              </div>
            </div>
            
            {/* Interaction Bar */}
            <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
              <div className="flex items-center space-x-6">
                <button
                  onClick={handleToggleThuHaLike}
                  className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                    thuHaLiked() ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
                  }`}
                >
                  <Heart className={`w-4 h-4 ${thuHaLiked() ? 'fill-rose-600' : ''}`} />
                  <span>{thuHaLikeCount()}</span>
                </button>
                
                <button
                  onClick={handleThuHaCommentsClick}
                  className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                >
                  <MessageCircle className="w-4 h-4" />
                  <span>48</span>
                </button>
                
                <button
                  onClick={handleThuHaShareClick}
                  className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                >
                  <Share2 className="w-4 h-4" />
                  <span>12</span>
                </button>
              </div>
              
              <button
                onClick={handleToggleThuHaSave}
                className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                  thuHaSaved() ? 'text-blue-600 font-bold' : 'hover:text-blue-600'
                }`}
              >
                <span className={`w-4 h-4 ${thuHaSaved() ? 'fill-blue-600' : ''}`}>
                  {thuHaSaved() ? <Bookmark className="fill-current" /> : <Bookmark className="stroke-current" />}
                </span>
                <span>Lưu</span>
              </button>
            </div>
          </article>
          
          {/* QUOTE BANNER */}
          <div className="bg-blue-600 rounded-2xl p-6 sm:p-7 text-white shadow-sm space-y-3">
            <p className="text-base sm:text-lg font-medium italic leading-relaxed text-blue-50">
              "Đọc sách hay cũng giống như trò chuyện với những bộ óc tinh túy nhất của những thế kỷ đã
              trôi qua."
            </p>
            <p className="text-right text-xs sm:text-sm font-semibold text-blue-200">
              - Descartes
            </p>
          </div>
          
          {/* FORMAT 1: AUDIO / PODCAST FEED ITEM */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3.5">
            {/* Header */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-3">
                <img
                  src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150"
                  alt="Mai Phương"
                  className="w-10 h-10 rounded-full object-cover"
                />
                <div>
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">Mai Phương</h4>
                  <p className="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <Clock className="w-3 h-3 text-slate-400" />
                    <span>2 giờ trước</span>
                  </p>
                </div>
              </div>
              <button
                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition-colors cursor-pointer"
              >
                <MoreHorizontal className="w-5 h-5" />
              </button>
            </div>
            
            {/* Audio Player */}
            <div className="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-3.5">
              <button
                onClick={handleToggleAudioPlay}
                className="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white flex items-center justify-center shadow-xs transition-all flex-shrink-0 cursor-pointer"
                title={isPlayingAudio() ? 'Tạm dừng audio' : 'Nghe audio tóm tắt'}
              >
                {isPlayingAudio() ? (
                  <Pause className="w-4 h-4 fill-white" />
                ) : (
                  <Play className="w-4 h-4 fill-white ml-0.5" />
                )}
              </button>
              
              <div className="flex-1 space-y-1">
                <div
                  onClick={handleAudioProgressClick}
                  className="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative cursor-pointer"
                >
                  <div
                    className="bg-blue-600 h-full rounded-full transition-all duration-300"
                    style={{ width: `${audioProgress()}%` }}
                  />
                </div>
              </div>
              
              <div className="flex items-center space-x-1.5 text-xs text-slate-500 font-mono font-medium flex-shrink-0">
                <Volume2 className="w-4 h-4 text-slate-400" />
                <span>
                  {isPlayingAudio() ? `01:25` : `00:00`} / 45:00
                </span>
              </div>
            </div>
            
            {/* Post Content */}
            <div className="space-y-1">
              <h3 className="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                Sách Hay Tuần Này: Atomic Habits
              </h3>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Cùng thảo luận về những thói quen nhỏ tạo nên sự thay đổi lớn trong cuốn sách bestseller của James Clear.
              </p>
            </div>
            
            {/* Interaction Footer */}
            <div className="pt-2 border-t border-slate-100 flex items-center space-x-6 text-xs text-slate-500 font-semibold">
              <button
                onClick={handleToggleAudioLike}
                className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                  audioLiked() ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
                }`}
              >
                <Heart className={`w-4 h-4 ${audioLiked() ? 'fill-rose-600' : ''}`} />
                <span>${((audioLikeCount() / 1000).toFixed(1))}K</span>
              </button>
              
              <button
                onClick={handleAudioCommentsClick}
                className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                <span>128</span>
              </button>
              
              <button
                onClick={handleAudioShareClick}
                className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
              >
                <Share2 className="w-4 h-4" />
                <span>45</span>
              </button>
            </div>
          </article>
          
          {/* FORMAT 2: VIDEO REVIEW FEED ITEM */}
          <article className="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-2xs space-y-4">
            {/* Video Thumbnail */}
            <div
              onClick={handleVideoPlayClick}
              className="relative aspect-[16/10] sm:aspect-[16/9] w-full bg-slate-900 group cursor-pointer overflow-hidden"
            >
              <img
                src="https://images.unsplash.com/photo-1507842229458-57754d9093a1?auto=format&fit=crop&q=80&w=1000"
                alt="Video Review Sách"
                className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-95"
              />
              <div className="absolute inset-0 flex items-center justify-center">
                <div className="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-white/80 hover:bg-white text-slate-800 flex items-center justify-center shadow-2xl backdrop-blur-xs transition-all group-hover:scale-110">
                  <Play className="w-6 h-6 sm:w-7 sm:h-7 fill-slate-800 ml-1 text-slate-800" />
                </div>
              </div>
            </div>
            
            <div className="p-5 pt-0 space-y-3">
              {/* Author & Channel Bar */}
              <div className="flex items-center justify-between">
                <div className="flex items-center space-x-3">
                  <img
                    src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150"
                    alt="Sách & Cuộc Sống"
                    className="w-10 h-10 rounded-full object-cover"
                  />
                  <div>
                    <h4 className="font-bold text-sm text-slate-900 leading-tight">Sách & Cuộc Sống</h4>
                    <p className="text-[11px] text-slate-400 mt-0.5">15K lượt xem • 3 giờ trước</p>
                  </div>
                </div>
                
                <div className="flex items-center space-x-2">
                  <span className="text-[10px] font-bold text-blue-600 border border-blue-200 bg-blue-50 px-1.5 py-0.5 rounded-md">
                    HD
                  </span>
                  <button
                    onClick={handleToggleSubscribe}
                    className={`px-3.5 py-1.5 rounded-full text-xs font-bold transition-all cursor-pointer flex items-center gap-1 ${
                      isSubscribed()
                        ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                        : 'bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-xs'
                    }`}
                  >
                    {isSubscribed() ? (
                      <>
                        <Check className="w-3.5 h-3.5 text-emerald-600" />
                        <span>Đã đăng ký</span>
                      </>
                    ) : (
                      <span>Đăng ký</span>
                    )}
                  </button>
                </div>
              </div>
              
              {/* Video Title & Description */}
              <div className="space-y-1">
                <h3 className="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                  Review Sách: Nghệ Thuật Tinh Tế Của Việc Đếch Quan Tâm
                </h3>
                <p className="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                  Cùng khám phá những bài học thú vị từ cuốn sách của Mark Manson về nghệ thuật sống hạnh phúc.
                </p>
              </div>
            </div>
          </article>
          
          {/* FORMAT 3: SÁCH MỚI & NỔI BẬT */}
          <div className="space-y-3 pt-1">
            <h2 className="text-lg font-black text-slate-900 tracking-tight">Sách Mới & Nổi Bật</h2>
            
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
              {/* Card 1: Đắc Nhân Tâm */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                  <img
                    src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400"
                    alt="Đắc Nhân Tâm"
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>
                
                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">Đắc Nhân Tâm</h4>
                    <p className="text-xs text-slate-500 font-medium">Dale Carnegie</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map(i => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>
                  
                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">169.000đ</span>
                    <button
                   onClick={() => props.onInspectBook?.({
                     id: 'bk-dac-nhan-tam',
                     title: 'Đắc Nhân Tâm',
                     author: 'Dale Carnegie',
                     coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                     price: 169000,
                     rating: 5.0,
                     reviewCount: 380,
                     category: 'Kỹ năng sống',
                     publisher: 'NXB Tổng Hợp',
                     pages: 320,
                     description: 'Cuốn sách nghệ thuật thu phục lòng người kinh điển nhất mọi thời đại.',
                     sellerName: 'Nhà Sách Phương Nam',
                   } as any)}
                   className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                 >
                   Mua Ngay
                 </button>
                  </div>
                </div>
              </div>
              
              {/* Card 2: Tư Duy Phản Biện */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                  <img
                    src="https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400"
                    alt="Tư Duy Phản Biện"
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>
                
                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">Tư Duy Phản Biện</h4>
                    <p className="text-xs text-slate-500 font-medium">Richard Paul</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map(i => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>
                  
                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">189.000đ</span>
                    <button
                   onClick={() => props.onInspectBook?.({
                     id: 'bk-tu-duy-phan-bien',
                     title: 'Tư Duy Phản Biện',
                     author: 'Richard Paul',
                     coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
                     price: 189000,
                     rating: 4.8,
                     reviewCount: 210,
                     category: 'Tư duy, Kỹ năng',
                     publisher: 'NXB Thế Giới',
                     pages: 280,
                     description: 'Rèn luyện thói quen tư duy sắc bén, phân tích đa chiều và độc lập.',
                     sellerName: 'Nhà Sách Phương Nam',
                   } as any)}
                   className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                 >
                   Mua Ngay
                 </button>
                  </div>
                </div>
              </div>
              
              {/* Card 3: Người Giàu Có Nhất Thành Babylon */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                 <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                   <img
                     src="https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400"
                     alt="Người Giàu Có Nhất Thành Babylon"
                     className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                   />
                 </div>
                
                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">
                      Người Giàu Có Nhất Thành Babylon
                    </h4>
                    <p className="text-xs text-slate-500 font-medium">George S. Clason</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map(i => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>
                  
                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">149.000đ</span>
                    <button
                   onClick={() => props.onInspectBook?.({
                     id: 'bk-nguoi-giau-co-babylon',
                     title: 'Người Giàu Có Nhất Thành Babylon',
                     author: 'George S. Clason',
                     coverImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
                     price: 149000,
                     rating: 4.9,
                     reviewCount: 310,
                     category: 'Kinh doanh, Tài chính',
                     publisher: 'NXB Trẻ',
                     pages: 240,
                     description: 'Bí quyết quản lý tài chính và làm giàu vượt thời gian.',
                     sellerName: 'Nhà Sách Phương Nam',
                   } as any)}
                   className="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                 >
                   Mua Ngay
                 </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          {/* FORMAT 4: NXB KIM ĐỒNG SPONSORED */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
            {/* Header */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-2.5">
                <div className="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-xs shadow-xs">
                  KD
                </div>
                <div className="flex items-center space-x-1.5">
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">NXB Kim Đồng</h4>
                  <CheckCircle2 className="w-4 h-4 text-blue-600 fill-blue-600 text-white" />
                </div>
              </div>
              
              <span className="bg-amber-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider shadow-2xs">
                Quảng Cáo
              </span>
            </div>
            
            {/* Large Open Book Banner */}
            <div className="rounded-xl overflow-hidden aspect-[16/9] w-full bg-slate-100 border border-slate-200">
              <img
                src="https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&q=80&w=900"
                alt="Khám Phá Bộ Sách Thiếu Nhi Mới Nhất"
                className="w-full h-full object-cover hover:scale-105 transition-transform duration-500"
              />
            </div>
            
            {/* Ad Content */}
            <div className="space-y-1.5">
              <h3 className="font-bold text-base text-slate-900 leading-snug">
                Khám Phá Bộ Sách Thiếu Nhi Mới Nhất
              </h3>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Tặng ngay voucher 50.000đ cho đơn hàng từ 299.000đ. Áp dụng cho tất cả sách thiếu nhi.
              </p>
            </div>
            
            {/* Buttons */}
            <div className="flex items-center gap-2 pt-1">
              <button
                onClick={() => props.onTabChange?.('store')}
                className="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
              >
                Mua Ngay
              </button>
              <button
                onClick={() => console.log('Learn more')}
                className="px-4 py-1.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition-all cursor-pointer"
              >
                Tìm Hiểu Thêm
              </button>
            </div>
          </article>
        </main>
        
        {/* RIGHT COLUMN */}
        <aside className="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 pl-1 sticky top-20">
          {/* Pomodoro Timer */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div className="flex items-center justify-between mb-3">
              <h3 className="text-sm font-bold text-slate-900">Timer Đọc Sách</h3>
              <button
                onClick={handlePomodoroToggle}
                className="p-1 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors"
              >
                {isPomodoroRunning() ? <Pause className="w-4 h-4" /> : <Play className="w-4 h-4" />}
              </button>
            </div>
            
            <div className="text-center mb-4">
              <div className="flex items-center justify-center space-x-2">
                <div className="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center">
                  <Timer className="w-6 h-6 text-blue-600" />
                </div>
                <span className="text-2xl font-bold text-slate-900">{formatTimer(pomodoroSeconds())}</span>
              </div>
              <p className="text-xs text-slate-500 mt-1">
                {isPomodoroRunning() ? 'Đang đếm ngược...' : 'Nhấn để bắt đầu'}
              </p>
            </div>
            
            <div className="mt-4 space-y-2 text-xs text-slate-600">
              <div className="flex items-center">
                <Clock className="w-4 h-4 text-slate-400" />
                <span className="ml-1">25 phút</span>
              </div>
              <div className="flex items-center">
                <CircleIcon className="w-4 h-4 text-slate-400" />
                <span className="ml-1">Chế độ làm việc</span>
              </div>
            </div>
          </div>
          
          {/* Hot Books */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-4">
            <div className="flex items-center justify-between mb-3">
              <h3 className="text-sm font-bold text-slate-900">Sách Hot</h3>
              <div className="flex items-center space-x-2 text-xs text-slate-500">
                <Filter className="w-4 h-4 text-slate-400" />
                <span>Lọc theo: Mới nhất</span>
              </div>
            </div>
            
            <div className="space-y-2">
              {[
                { id: 'hot-1', title: 'Sách hot 1', author: 'Tác giả 1', price: 199000, image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300' },
                { id: 'hot-2', title: 'Sách hot 2', author: 'Tác giả 2', price: 199000, image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300' },
                { id: 'hot-3', title: 'Sách hot 3', author: 'Tác giả 3', price: 199000, image: 'https://images.unsplash.com/photo-1509021436665-8f07dbf5bf1d?auto=format&fit=crop&q=80&w=300' },
                { id: 'hot-4', title: 'Sách hot 4', author: 'Tác giả 4', price: 199000, image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300' },
                { id: 'hot-5', title: 'Sách hot 5', author: 'Tác giả 5', price: 199000, image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300' },
              ].map(book => (
                <div
                  key={book.id}
                  className="flex items-center space-x-3 py-2 border-b border-slate-100 last:border-b-0"
                >
                  <img
                    src={book.image}
                    alt={book.title}
                    className="w-12 h-16 rounded-lg object-cover flex-shrink-0"
                  />
                  <div className="flex-1 min-w-0">
                    <h4 className="font-bold text-sm text-slate-900 leading-snug">{book.title}</h4>
                    <p className="text-xs text-slate-500 font-medium">{book.author}</p>
                    <div className="flex items-center mt-1">
                      <span className="font-bold text-blue-600 text-xs tabular-nums">
                        {book.price.toLocaleString('vi-VN')}đ
                      </span>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
          
          {/* Upcoming Events */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-4">
            <h3 className="text-sm font-bold text-slate-900 mb-3">Sự kiện sắp tới</h3>
            <div className="space-y-2">
              {UPCOMING_EVENTS.map(event => (
                <div
                  key={event.id}
                  className="flex items-center space-x-3 py-2 border-b border-slate-100 last:border-b-0"
                >
                  <div className="flex-1">
                    <p className="font-medium text-slate-900">{event.title}</p>
                  </div>
                  <span className="text-xs text-slate-500">{event.date}</span>
                </div>
              ))}
            </div>
          </div>
          
          {/* Seller Dashboard Button */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-4">
            <button
              onClick={props.onOpenSellerDashboard}
              className="w-full flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
            >
              <BarChart2 className="w-4 h-4 mr-2" />
              Bảng điều khiển người bán
            </button>
          </div>
        </aside>
      </div>
    </div>
  )
}

// Icon components (simplified versions)
function LibraryIcon() {
  return <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
}

function ShoppingBagIcon() {
  return <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 2l3.36 10.17a1 1 0 001.31.54h6.36a1 1 0 001.31-.54L18 2M6 2L2 7l5 5 11-5-5-5-5 5Z" /></svg>
}

function UsersIcon() {
  return <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 6a2 2 0 11-4 0 2 2 0 004 0zm0 0v9m0 0h.01M12 6a2 2 0 110 4 2 2 0 000-4zm0 0v9m0 0h.01M18 6a2 2 0 11-4 0 2 2 0 004 0zm0 0v9m0 0h.01M3 17h18" /></svg>
}

function FolderHeartIcon() {
  return <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 20l-9-9m18 0l-9 9M9 9h10m-4 4a2 2 0 11-4 0 2 2 0 004 0" /></svg>
}

function Timer() {
  return <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3" /></svg>
}

function CircleIcon() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 2a10 10 0 100 20 12A10 10 0 0012 2zm0 20a8 8 0 010-16z" /></svg>
}

function Filter() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 7h18M3 12h18M3 17h18" /></svg>
}

function BarChart2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 17v-6m3 6V4m3 6H9m12 0h-9" /></svg>
}

function CheckCircle2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.945a11.955 11.955 0 01-5.618 4.016" /></svg>
}

function Share2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 12v.5a2.5 2.5 0 002.5 2.5H9" /></svg>
}

function MoreHorizontal() {
  return <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c0 1.105-0.895 2-2 2s-2-.895-2-2 0-1.105.895-2 2 2 .895-2 2-2zm0 12c0 1.105-0.895 2-2 2s-2-.895-2-2 0-1.105.895-2 2 2 .895-2 2-2zm0-12c0 1.105-0.895 2-2 2s-2-.895-2-2 0-1.105.895-2 2 2 .895-2 2-2z" /></svg>
}

function Volume2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15.54 8.46a5 5 0 010 7.08M5 9h14M5 5h6.5a1.5 1.5 0 010 3H5a2 2 0 010-4z" /></svg>
}

function Pause() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6v6m4-6v6" /></svg>
}

function Play() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 4l11 7-11 7V4z" /></svg>
}

function Check() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" /></svg>
}

function Heart() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l7.78-7.78 5.5-5.5 5.5 5.5z" /></svg>
}

function MessageCircle() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7.87 15.11a6.5 6.5 0 00-1.76 3.46l1.6-.62a4 4 0 003.58-3.63M14 6.5a5.5 5.5 0 11-11 0z" /></svg>
}

function Star() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.956 1.653l1.503-.294a1 1 0 001.229 1.053l1.916 2.193a1 1 0 00-1.404.778l-.415 2.84a1 1 0 001.275.85l2.367-1.416a1 1 0 00.565-1.732l-2.367 1.416a1 1 0 001.275-.85l.415-2.84a1 1 0 00-1.404-.778l1.916-2.193a1 1 0 001.229-1.053l1.503.294a1 1 0 00.956-1.653L11.049 2.927z" /></svg>
}

function Bookmark() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 11H5a2 2 0 00-2 2v1a2 2 0 002 2h14a2 2 0 002-2v-1a2 2 0 00-2-2zM19 13v6a2 2 0 00-2 2H5a2 2 0 00-2-2v-6z" /></svg>
}

function Plus() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 5v14M5 12h14" /></svg>
}

function Quote() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M10 13a2 2 0 100-4 2 2 0 104-4zm0-8a2 2 0 100-4 2 2 0 104-4z" /></svg>
}