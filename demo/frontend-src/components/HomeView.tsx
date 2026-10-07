import React, { useState, useEffect } from 'react';
import {
  Home,
  Compass,
  BookOpen,
  ShoppingBag,
  Users,
  FolderHeart,
  Star,
  Clock,
  Play,
  Pause,
  RotateCcw,
  Calendar,
  Heart,
  MessageCircle,
  Share2,
  Bookmark,
  Plus,
  Image as ImageIcon,
  Quote,
  Sparkles,
  Check,
  ChevronRight,
  Library,
  Store,
  ExternalLink,
  MoreHorizontal,
  Volume2,
  CheckCircle2,
} from 'lucide-react';
import { Post, StoryCategory, TabType, BookDetail } from '../types';

interface HomeViewProps {
  stories?: StoryCategory[];
  posts: Post[];
  activeCategory: string;
  onSelectCategory: (cat: string) => void;
  onCreatePostClick: () => void;
  onOpenAiAssistant: () => void;
  onLikeToggle: (postId: string) => void;
  onSaveToggle: (postId: string) => void;
  onOpenComments: (post: Post) => void;
  onBuyClick: (post: Post) => void;
  onShareClick: (post: Post) => void;
  onTabChange?: (tab: TabType) => void;
  onInspectBook?: (book: BookDetail) => void;
  onOpenSellerDashboard?: () => void;
}

export const HomeView: React.FC<HomeViewProps> = ({
  posts,
  activeCategory,
  onSelectCategory,
  onCreatePostClick,
  onOpenAiAssistant,
  onLikeToggle,
  onSaveToggle,
  onOpenComments,
  onBuyClick,
  onShareClick,
  onTabChange,
  onInspectBook,
  onOpenSellerDashboard,
}) => {
  // Navigation active tab on left sidebar
  const [activeNav, setActiveNav] = useState<'home' | 'explore' | 'bookshelf' | 'orders' | 'following' | 'collections'>('home');

  // Categories list matching screenshot
  const POPULAR_CATEGORIES = [
    'Vn hc',
    'Kinh doanh',
    'T�m l� hc',
    'Khoa hc',
    'Tiu thuyt',
    'K nng sng',
    'Thiu nhi',
    'Lch s',
  ];

  // Trending Hashtags matching screenshot
  const TRENDING_HASHTAGS = [
    '#SachMoiRaMat',
    '#ReviewSach',
    '#TacGiaTre',
    '#DocSachMoiNgay',
    '#KyNangSong',
  ];

  // 8 Active Users / Stories from screenshot
  const ACTIVE_USERS = [
    { id: 'u1', name: 'User 1', avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=150' },
    { id: 'u2', name: 'User 2', avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150' },
    { id: 'u3', name: 'User 3', avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150' },
    { id: 'u4', name: 'User 4', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150' },
    { id: 'u5', name: 'User 5', avatar: 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&q=80&w=150' },
    { id: 'u6', name: 'User 6', avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150' },
    { id: 'u7', name: 'User 7', avatar: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=150' },
    { id: 'u8', name: 'User 8', avatar: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150' },
  ];

  // Featured Hot Books matching screenshot (Right Sidebar Widget 2)
  const HOT_BOOKS = [
    {
      id: 'hot-1',
      title: 'S�ch hot 1',
      author: 'T�c gi 1',
      price: 199000,
      image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
    },
    {
      id: 'hot-2',
      title: 'S�ch hot 2',
      author: 'T�c gi 2',
      price: 199000,
      image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300',
    },
    {
      id: 'hot-3',
      title: 'S�ch hot 3',
      author: 'T�c gi 3',
      price: 199000,
      image: 'https://images.unsplash.com/photo-1509021436665-8f07dbf5bf1d?auto=format&fit=crop&q=80&w=300',
    },
    {
      id: 'hot-4',
      title: 'S�ch hot 4',
      author: 'T�c gi 4',
      price: 199000,
      image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
    },
    {
      id: 'hot-5',
      title: 'S�ch hot 5',
      author: 'T�c gi 5',
      price: 199000,
      image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300',
    },
  ];

  // Upcoming Events matching screenshot (Right Sidebar Widget 3)
  const UPCOMING_EVENTS = [
    { id: 'ev-1', title: 'Ra mt s�ch "Khi nghip 4.0"', date: '28 Th2, 2024' },
    { id: 'ev-2', title: 'Gp g t�c gi Nguyn Nht �nh', date: '28 Th2, 2024' },
    { id: 'ev-3', title: 'Workshop c s�ch hiu qu', date: '28 Th2, 2024' },
  ];

  // Pomodoro Interactive Timer State (Right Sidebar Widget 1)
  const [pomodoroSeconds, setPomodoroSeconds] = useState(25 * 60);
  const [isPomodoroRunning, setIsPomodoroRunning] = useState(false);

  useEffect(() => {
    let interval: any = null;
    if (isPomodoroRunning && pomodoroSeconds > 0) {
      interval = setInterval(() => {
        setPomodoroSeconds((prev) => prev - 1);
      }, 1000);
    } else if (pomodoroSeconds === 0) {
      setIsPomodoroRunning(false);
    }
    return () => clearInterval(interval);
  }, [isPomodoroRunning, pomodoroSeconds]);

  const formatTimer = (totalSecs: number) => {
    const mins = Math.floor(totalSecs / 60);
    const secs = totalSecs % 60;
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  };

  // State for Thu H�'s Atomic Habits post (post 1 from screenshot)
  const [thuHaLiked, setThuHaLiked] = useState(false);
  const [thuHaLikeCount, setThuHaLikeCount] = useState(256);
  const [thuHaSaved, setThuHaSaved] = useState(false);

  // States for the 4 feed formats from uploaded image
  // Format 1: Audio player state (Mai Phng)
  const [isPlayingAudio, setIsPlayingAudio] = useState(false);
  const [audioProgress, setAudioProgress] = useState(32);
  const [audioLiked, setAudioLiked] = useState(false);
  const [audioLikeCount, setAudioLikeCount] = useState(2500);

  // Format 2: Video state (S�ch & Cuc Sng)
  const [isSubscribed, setIsSubscribed] = useState(false);
  const [homeToast, setHomeToast] = useState<string | null>(null);

  const showHomeToast = (msg: string) => {
    setHomeToast(msg);
    setTimeout(() => setHomeToast(null), 3000);
  };

  useEffect(() => {
    let audioTimer: any = null;
    if (isPlayingAudio) {
      audioTimer = setInterval(() => {
        setAudioProgress((prev) => (prev >= 100 ? 0 : prev + 1));
      }, 1000);
    }
    return () => clearInterval(audioTimer);
  }, [isPlayingAudio]);

  const handleToggleThuHaLike = () => {
    if (thuHaLiked) {
      setThuHaLiked(false);
      setThuHaLikeCount((prev) => prev - 1);
    } else {
      setThuHaLiked(true);
      setThuHaLikeCount((prev) => prev + 1);
    }
  };

  return (
    <div className="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
      {/* Toast Alert */}
      {homeToast && (
        <div className="fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 animate-in slide-in-from-top-2">
          <CheckCircle2 className="w-4 h-4 text-emerald-400 flex-shrink-0" />
          <span>{homeToast}</span>
        </div>
      )}

      {/* 3-COLUMN DESKTOP LAYOUT matching Seller Center container padding, margin, and borders */}
      <div className="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">
        
        {/* =========================================================================
            LEFT COLUMN (Sidebar Navigation, Categories & Trending) - ~3 cols
           ========================================================================= */}
        <aside className="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 pr-1 sticky top-20">
          {/* Main Navigation List */}
          <nav className="space-y-1">
            <button
              onClick={() => {
                setActiveNav('home');
                onTabChange?.('home');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-bold text-sm transition-all cursor-pointer ${
                activeNav === 'home'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <Home className="w-5 h-5 flex-shrink-0" />
              <span>Trang ch</span>
            </button>

            <button
              onClick={() => {
                setActiveNav('explore');
                onTabChange?.('reviews');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-medium text-sm transition-all cursor-pointer ${
                activeNav === 'explore'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <Compass className="w-5 h-5 flex-shrink-0" />
              <span>Kh�m ph�</span>
            </button>

            <button
              onClick={() => {
                setActiveNav('bookshelf');
                onTabChange?.('profile');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-medium text-sm transition-all cursor-pointer ${
                activeNav === 'bookshelf'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <Library className="w-5 h-5 flex-shrink-0" />
              <span>T s�ch ca t�i</span>
            </button>

            <button
              onClick={() => {
                setActiveNav('orders');
                onTabChange?.('profile');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-medium text-sm transition-all cursor-pointer ${
                activeNav === 'orders'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <ShoppingBag className="w-5 h-5 flex-shrink-0" />
              <span>n h�ng</span>
            </button>

            <button
              onClick={() => {
                setActiveNav('following');
                onTabChange?.('clubs');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-medium text-sm transition-all cursor-pointer ${
                activeNav === 'following'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <Users className="w-5 h-5 flex-shrink-0" />
              <span>Theo d�i</span>
            </button>

            <button
              onClick={() => {
                setActiveNav('collections');
                onTabChange?.('clubs');
              }}
              className={`w-full flex items-center space-x-3 px-4 py-3 rounded-xl font-medium text-sm transition-all cursor-pointer ${
                activeNav === 'collections'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              }`}
            >
              <FolderHeart className="w-5 h-5 flex-shrink-0" />
              <span>B su tp</span>
            </button>
          </nav>

          {/* Section: Th loi ph bin */}
          <div className="pt-2">
            <h3 className="text-sm font-bold text-slate-900 mb-3 px-4">
              Th loi ph bin
            </h3>
            <div className="space-y-1">
              {POPULAR_CATEGORIES.map((cat) => (
                <button
                  key={cat}
                  onClick={() => onSelectCategory(cat)}
                  className={`w-full text-left px-4 py-2 rounded-xl text-sm transition-colors cursor-pointer ${
                    activeCategory === cat
                      ? 'text-blue-600 font-bold bg-blue-50'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
                  }`}
                >
                  {cat}
                </button>
              ))}
            </div>
          </div>

          {/* Section: Trending */}
          <div className="pt-2">
            <h3 className="text-sm font-bold text-slate-900 mb-3 px-4">Trending</h3>
            <div className="space-y-2 px-4">
              {TRENDING_HASHTAGS.map((tag) => (
                <div
                  key={tag}
                  onClick={() => onSelectCategory(tag.replace('#', ''))}
                  className="text-sm font-medium text-slate-700 hover:text-blue-600 cursor-pointer transition-colors flex items-center space-x-1"
                >
                  <span className="text-blue-600 font-bold">#</span>
                  <span>{tag.replace('#', '')}</span>
                </div>
              ))}
            </div>
          </div>
        </aside>

        {/* =========================================================================
            MIDDLE COLUMN (Main Feed, Greetings, Stats, Stories, Post Box, Posts) - ~6 cols
           ========================================================================= */}
        <main className="col-span-1 lg:col-span-6 xl:col-span-6 space-y-4">
          {/* Greeting Title from Screenshot */}
          <div>
            <h1 className="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
              Ch�o bui s�ng, Minh Anh!
            </h1>
          </div>

          {/* 4 Quick Stat Cards */}
          <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
            {/* 1. T s�ch */}
            <div
              onClick={() => onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <Library className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">T s�ch</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">15 cun</p>
              </div>
            </div>

            {/* 2. �nh gi� */}
            <div
              onClick={() => onTabChange?.('reviews')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <Star className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">�nh gi�</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">3 mi</p>
              </div>
            </div>

            {/* 3. n h�ng */}
            <div
              onClick={() => onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <ShoppingBag className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">n h�ng</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">1 ang giao</p>
              </div>
            </div>

            {/* 4. ang c */}
            <div
              onClick={() => onTabChange?.('profile')}
              className="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98"
            >
              <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <BookOpen className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
              </div>
              <div>
                <p className="text-[11px] sm:text-xs text-slate-500 font-medium">ang c</p>
                <p className="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">2 cun</p>
              </div>
            </div>
          </div>

          {/* Mobile Quick Category & Trending Chips (Visible on mobile/tablet when left sidebar is hidden) */}
          <div className="lg:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1 -mx-1 px-1">
            <button
              onClick={() => onSelectCategory('all')}
              className={`px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 active:scale-95 ${
                activeCategory === 'all'
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'
              }`}
            >
              Tt c
            </button>
            {POPULAR_CATEGORIES.map((cat) => (
              <button
                key={cat}
                onClick={() => onSelectCategory(cat)}
                className={`px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 active:scale-95 ${
                  activeCategory === cat
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'
                }`}
              >
                {cat}
              </button>
            ))}
            {TRENDING_HASHTAGS.map((tag) => (
              <button
                key={tag}
                onClick={() => onSelectCategory(tag.replace('#', ''))}
                className="px-2.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 bg-blue-50/80 text-blue-700 border border-blue-200 hover:bg-blue-100 flex items-center gap-1 active:scale-95"
              >
                <span className="text-blue-500 font-bold">#</span>
                <span>{tag.replace('#', '')}</span>
              </button>
            ))}
          </div>

          {/* Active Users / Stories Row (User 1 ... User 8) */}
          <div className="flex items-center gap-2.5 sm:gap-4 overflow-x-auto no-scrollbar py-2 -mx-1 px-1">
            {ACTIVE_USERS.map((usr) => (
              <div
                key={usr.id}
                onClick={onCreatePostClick}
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
                onClick={onCreatePostClick}
                className="flex-1 text-left px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full bg-slate-100/80 hover:bg-slate-200/70 text-xs text-slate-400 font-medium transition-colors cursor-pointer truncate"
              >
                Bn ang c g� h�m nay?
              </button>
            </div>

            <div className="pt-2 border-t border-slate-100 grid grid-cols-4 gap-1 text-[11px] sm:text-xs text-slate-600 font-semibold text-center">
              <button
                onClick={onCreatePostClick}
                className="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-blue-600" />
                <span className="truncate">Th�m nh</span>
              </button>
              <button
                onClick={onCreatePostClick}
                className="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
              >
                <Quote className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-500" />
                <span className="truncate">Quote</span>
              </button>
              <button
                onClick={onCreatePostClick}
                className="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
              >
                <Star className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-500" />
                <span className="truncate">Review</span>
              </button>
              <button
                onClick={onCreatePostClick}
                className="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer"
              >
                <BookOpen className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-blue-600" />
                <span className="truncate">Link s�ch</span>
              </button>
            </div>
          </div>

          {/* FEED POST 1: Thu H�'s Atomic Habits Review (EXACT MATCH TO SCREENSHOT) */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
            {/* Header: Author + Time + Bookmark */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-3">
                <img
                  src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150"
                  alt="Thu H�"
                  className="w-10 h-10 rounded-full object-cover"
                />
                <div>
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">Thu H�</h4>
                  <p className="text-[11px] text-slate-400 mt-0.5">2 gi trc</p>
                </div>
              </div>

              <button
                onClick={() => setThuHaSaved(!thuHaSaved)}
                className="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors"
                title="Lu b�i vit"
              >
                <Bookmark
                  className={`w-5 h-5 ${thuHaSaved ? 'fill-blue-600 text-blue-600' : ''}`}
                />
              </button>
            </div>

            {/* Post text */}
            <p className="text-sm text-slate-800 leading-relaxed font-normal">
              Va c xong cun "Atomic Habits" ca James Clear. Thc s l� mt cun s�ch �ng c v
              vic x�y dng th�i quen!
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
                    {[1, 2, 3, 4, 5].map((i) => (
                      <Star key={i} className="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                    ))}
                  </div>
                  <span className="text-xs font-bold text-slate-700 ml-1">4.5</span>
                </div>
                <button
                  onClick={() =>
                    onInspectBook?.({
                      id: 'bk-atomic-habits',
                      title: 'Atomic Habits - Thay i T� Hon Hiu Qu Bt Ng',
                      author: 'James Clear',
                      coverImage:
                        'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                      price: 189000,
                      rating: 4.8,
                      reviewCount: 420,
                      category: 'K nng sng, Ph�t trin bn th�n',
                      publisher: 'NXB Th Gii',
                      pages: 350,
                      description:
                        'Mt cun cm nang to�n din v� thc t v c�ch ph� v th�i quen xu v� h�nh th�nh th�i quen tt mi ng�y.',
                      sellerName: 'Nh� S�ch Phng Nam',
                    })
                  }
                  className="mt-1 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg shadow-xs transition-all cursor-pointer inline-block"
                >
                  Xem chi tit
                </button>
              </div>
            </div>

            {/* Interaction Bar */}
            <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
              <div className="flex items-center space-x-6">
                <button
                  onClick={handleToggleThuHaLike}
                  className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                    thuHaLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
                  }`}
                >
                  <Heart className={`w-4 h-4 ${thuHaLiked ? 'fill-rose-600' : ''}`} />
                  <span>{thuHaLikeCount}</span>
                </button>

                <button
                  onClick={() => {
                    const samplePost: Post = {
                      id: 'post-atomic-habits',
                      author: {
                        name: 'Thu H�',
                        avatar:
                          'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
                        badge: 'Top Reviewer',
                      },
                      timeAgo: '2 gi trc',
                      content:
                        'Va c xong cun "Atomic Habits" ca James Clear. Thc s l� mt cun s�ch �ng c v vic x�y dng th�i quen!',
                      stats: { likes: 256, commentsCount: 48, shares: 12, isLiked: false, isSaved: false },
                    };
                    onOpenComments(samplePost);
                  }}
                  className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                >
                  <MessageCircle className="w-4 h-4" />
                  <span>48</span>
                </button>

                <button
                  onClick={() => {
                    navigator.clipboard?.writeText(window.location.href);
                    showHomeToast('� sao ch�p li�n kt b�i vit!');
                  }}
                  className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                >
                  <Share2 className="w-4 h-4" />
                  <span>12</span>
                </button>
              </div>

              <button
                onClick={() => setThuHaSaved(!thuHaSaved)}
                className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                  thuHaSaved ? 'text-blue-600 font-bold' : 'hover:text-blue-600'
                }`}
              >
                <Bookmark className={`w-4 h-4 ${thuHaSaved ? 'fill-blue-600' : ''}`} />
                <span>Lu</span>
              </button>
            </div>
          </article>

          {/* QUOTE BANNER (EXACT MATCH TO SCREENSHOT) */}
          <div className="bg-blue-600 rounded-2xl p-6 sm:p-7 text-white shadow-sm space-y-3">
            <p className="text-base sm:text-lg font-medium italic leading-relaxed text-blue-50">
              "c s�ch hay cng ging nh tr� chuyn vi nhng b �c tinh t�y nht ca nhng th k �
              tr�i qua."
            </p>
            <p className="text-right text-xs sm:text-sm font-semibold text-blue-200">
              - Descartes
            </p>
          </div>

          {/* =========================================================================
              FEED ITEMS: 4 NEW FORMATS FROM USER REQUEST
             ========================================================================= */}

          {/* FORMAT 1: AUDIO / PODCAST FEED ITEM (Mai Phng) */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3.5">
            {/* Header: Mai Phng, 2 gi trc, three dots menu */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-3">
                <img
                  src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150"
                  alt="Mai Phng"
                  className="w-10 h-10 rounded-full object-cover"
                />
                <div>
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">Mai Phng</h4>
                  <p className="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <Clock className="w-3 h-3 text-slate-400" />
                    <span>2 gi trc</span>
                  </p>
                </div>
              </div>
              <button className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition-colors cursor-pointer">
                <MoreHorizontal className="w-5 h-5" />
              </button>
            </div>

            {/* Audio Player Bar */}
            <div className="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-3.5">
              <button
                onClick={() => setIsPlayingAudio(!isPlayingAudio)}
                className="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white flex items-center justify-center shadow-xs transition-all flex-shrink-0 cursor-pointer"
                title={isPlayingAudio ? 'Tm dng audio' : 'Nghe audio t�m tt'}
              >
                {isPlayingAudio ? (
                  <Pause className="w-4 h-4 fill-white" />
                ) : (
                  <Play className="w-4 h-4 fill-white ml-0.5" />
                )}
              </button>

              <div className="flex-1 space-y-1">
                <div
                  onClick={(e) => {
                    const rect = e.currentTarget.getBoundingClientRect();
                    const clickX = e.clientX - rect.left;
                    setAudioProgress(Math.round((clickX / rect.width) * 100));
                  }}
                  className="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative cursor-pointer"
                >
                  <div
                    className="bg-blue-600 h-full rounded-full transition-all duration-300"
                    style={{ width: `${audioProgress}%` }}
                  />
                </div>
              </div>

              <div className="flex items-center space-x-1.5 text-xs text-slate-500 font-mono font-medium flex-shrink-0">
                <Volume2 className="w-4 h-4 text-slate-400" />
                <span>{isPlayingAudio ? '01:25' : '00:00'} / 45:00</span>
              </div>
            </div>

            {/* Post Content */}
            <div className="space-y-1">
              <h3 className="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                S�ch Hay Tun N�y: Atomic Habits
              </h3>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                C�ng tho lun v nhng th�i quen nh to n�n s thay i ln trong cun s�ch bestseller ca James Clear.
              </p>
            </div>

            {/* Interaction Footer: Heart 2.5K, Comment 128, Share 45 */}
            <div className="pt-2 border-t border-slate-100 flex items-center space-x-6 text-xs text-slate-500 font-semibold">
              <button
                onClick={() => {
                  setAudioLiked(!audioLiked);
                  setAudioLikeCount((prev) => (audioLiked ? prev - 1 : prev + 1));
                }}
                className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                  audioLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
                }`}
              >
                <Heart className={`w-4 h-4 ${audioLiked ? 'fill-rose-600' : ''}`} />
                <span>{(audioLikeCount / 1000).toFixed(1)}K</span>
              </button>

              <button
                onClick={() => {
                  onOpenComments?.({
                    id: 'audio-post-1',
                    author: {
                      name: 'Mai Phng',
                      avatar:
                        'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
                    },
                    timeAgo: '2 gi trc',
                    content: 'S�ch Hay Tun N�y: Atomic Habits',
                    stats: { likes: 2500, commentsCount: 128, shares: 45, isLiked: false, isSaved: false },
                  });
                }}
                className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                <span>128</span>
              </button>

              <button
                onClick={() => {
                  navigator.clipboard?.writeText(window.location.href);
                  showHomeToast('� sao ch�p li�n kt audio podcast!');
                }}
                className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
              >
                <Share2 className="w-4 h-4" />
                <span>45</span>
              </button>
            </div>
          </article>

          {/* FORMAT 2: VIDEO REVIEW FEED ITEM (S�ch & Cuc Sng) */}
          <article className="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-2xs space-y-4">
            {/* Video Thumbnail with Flying Book in Library */}
            <div
              onClick={() => showHomeToast('ang ph�t video review: "Ngh Thut Tinh T Ca Vic ch Quan T�m"')}
              className="relative aspect-[16/10] sm:aspect-[16/9] w-full bg-slate-900 group cursor-pointer overflow-hidden"
            >
              <img
                src="https://images.unsplash.com/photo-1507842229458-57754d9093a1?auto=format&fit=crop&q=80&w=1000"
                alt="Video Review S�ch"
                className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-95"
              />
              {/* Centered Large Play Button matching screenshot */}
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
                    alt="S�ch & Cuc Sng"
                    className="w-10 h-10 rounded-full object-cover"
                  />
                  <div>
                    <h4 className="font-bold text-sm text-slate-900 leading-tight">S�ch & Cuc Sng</h4>
                    <p className="text-[11px] text-slate-400 mt-0.5">15K lt xem  3 gi trc</p>
                  </div>
                </div>

                <div className="flex items-center space-x-2">
                  <span className="text-[10px] font-bold text-blue-600 border border-blue-200 bg-blue-50 px-1.5 py-0.5 rounded-md">
                    HD
                  </span>
                  <button
                    onClick={() => setIsSubscribed(!isSubscribed)}
                    className={`px-3.5 py-1.5 rounded-full text-xs font-bold transition-all cursor-pointer flex items-center gap-1 ${
                      isSubscribed
                        ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                        : 'bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-xs'
                    }`}
                  >
                    {isSubscribed ? (
                      <>
                        <Check className="w-3.5 h-3.5 text-emerald-600" />
                        <span>� ng k�</span>
                      </>
                    ) : (
                      <span>ng k�</span>
                    )}
                  </button>
                </div>
              </div>

              {/* Video Title & Description */}
              <div className="space-y-1">
                <h3 className="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                  Review S�ch: Ngh Thut Tinh T Ca Vic ch Quan T�m
                </h3>
                <p className="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                  C�ng kh�m ph� nhng b�i hc th� v t cun s�ch ca Mark Manson v ngh thut sng hnh ph�c.
                </p>
              </div>
            </div>
          </article>

          {/* FORMAT 3: S�CH MI & NI BT (3-CARD GRID MATCHING SCREENSHOT) */}
          <div className="space-y-3 pt-1">
            <h2 className="text-lg font-black text-slate-900 tracking-tight">S�ch Mi & Ni Bt</h2>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
              {/* Card 1: c Nh�n T�m */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                  <img
                    src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400"
                    alt="c Nh�n T�m"
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>

                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">c Nh�n T�m</h4>
                    <p className="text-xs text-slate-500 font-medium">Dale Carnegie</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map((i) => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>

                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">169.000</span>
                    <button
                      onClick={() =>
                        onInspectBook?.({
                          id: 'bk-dac-nhan-tam',
                          title: 'c Nh�n T�m',
                          author: 'Dale Carnegie',
                          coverImage:
                            'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                          price: 169000,
                          rating: 5.0,
                          reviewCount: 380,
                          category: 'K nng sng',
                          publisher: 'NXB Tng Hp',
                          pages: 320,
                          description: 'Cun s�ch ngh thut thu phc l�ng ngi kinh in nht mi thi i.',
                          sellerName: 'Nh� S�ch Phng Nam',
                        })
                      }
                      className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                    >
                      Mua Ngay
                    </button>
                  </div>
                </div>
              </div>

              {/* Card 2: T Duy Phn Bin */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                  <img
                    src="https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400"
                    alt="T Duy Phn Bin"
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>

                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">T Duy Phn Bin</h4>
                    <p className="text-xs text-slate-500 font-medium">Richard Paul</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map((i) => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>

                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">189.000</span>
                    <button
                      onClick={() =>
                        onInspectBook?.({
                          id: 'bk-tu-duy-phan-bien',
                          title: 'T Duy Phn Bin',
                          author: 'Richard Paul',
                          coverImage:
                            'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
                          price: 189000,
                          rating: 4.8,
                          reviewCount: 210,
                          category: 'T duy, K nng',
                          publisher: 'NXB Th Gii',
                          pages: 280,
                          description: 'R�n luyn th�i quen t duy sc b�n, ph�n t�ch a chiu v� c lp.',
                          sellerName: 'Nh� S�ch Phng Nam',
                        })
                      }
                      className="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                    >
                      Mua Ngay
                    </button>
                  </div>
                </div>
              </div>

              {/* Card 3: Ngi Gi�u C� Nht Th�nh Babylon */}
              <div className="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">
                <div className="w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0">
                  <img
                    src="https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400"
                    alt="Ngi Gi�u C� Nht Th�nh Babylon"
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>

                <div className="flex-1 flex flex-col justify-between min-w-0">
                  <div className="space-y-1">
                    <h4 className="font-bold text-sm text-slate-900 leading-tight truncate">
                      Ngi Gi�u C� Nht Th�nh Babylon
                    </h4>
                    <p className="text-xs text-slate-500 font-medium">George S. Clason</p>
                    <div className="flex text-amber-400 text-xs">
                      {[1, 2, 3, 4, 5].map((i) => (
                        <Star key={i} className="w-3 h-3 fill-amber-400 text-amber-400" />
                      ))}
                    </div>
                  </div>

                  <div className="flex items-center justify-between pt-2">
                    <span className="font-bold text-blue-600 text-sm tabular-nums">149.000</span>
                    <button
                      onClick={() =>
                        onInspectBook?.({
                          id: 'bk-nguoi-giau-co-babylon',
                          title: 'Ngi Gi�u C� Nht Th�nh Babylon',
                          author: 'George S. Clason',
                          coverImage:
                            'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
                          price: 149000,
                          rating: 4.9,
                          reviewCount: 310,
                          category: 'Kinh doanh, T�i ch�nh',
                          publisher: 'NXB Tr',
                          pages: 240,
                          description: 'B� quyt qun l� t�i ch�nh v� l�m gi�u vt thi gian.',
                          sellerName: 'Nh� S�ch Phng Nam',
                        })
                      }
                      className="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
                    >
                      Mua Ngay
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          {/* FORMAT 4: NXB KIM NG SPONSORED / AD CARD (QUNG C�O) */}
          <article className="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
            {/* Header: NXB Kim ng + Verified + "Qung C�o" Badge */}
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-2.5">
                <div className="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-xs shadow-xs">
                  KD
                </div>
                <div className="flex items-center space-x-1.5">
                  <h4 className="font-bold text-sm text-slate-900 leading-tight">NXB Kim ng</h4>
                  <CheckCircle2 className="w-4 h-4 text-blue-600 fill-blue-600 text-white" />
                </div>
              </div>

              <span className="bg-amber-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider shadow-2xs">
                Qung C�o
              </span>
            </div>

            {/* Large Open Book Banner Image */}
            <div className="rounded-xl overflow-hidden aspect-[16/9] w-full bg-slate-100 border border-slate-200">
              <img
                src="https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&q=80&w=900"
                alt="Kh�m Ph� B S�ch Thiu Nhi Mi Nht"
                className="w-full h-full object-cover hover:scale-105 transition-transform duration-500"
              />
            </div>

            {/* Ad Content */}
            <div className="space-y-1.5">
              <h3 className="font-bold text-base text-slate-900 leading-snug">
                Kh�m Ph� B S�ch Thiu Nhi Mi Nht
              </h3>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Tng ngay voucher 50.000 cho n h�ng t 299.000. �p dng cho tt c s�ch thiu nhi.
              </p>
            </div>

            {/* Buttons: Mua Ngay + T�m Hiu Th�m */}
            <div className="flex items-center gap-2 pt-1">
              <button
                onClick={() => onTabChange?.('store')}
                className="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer"
              >
                Mua Ngay
              </button>
              <button
                onClick={() => onTabChange?.('store')}
                className="px-4 py-1.5 border border-blue-600 text-blue-600 hover:bg-blue-50 active:scale-95 font-bold text-xs rounded-xl transition-all cursor-pointer"
              >
                T�m Hiu Th�m
              </button>
            </div>
          </article>

          {/* Additional Community Posts from State */}
          {posts.slice(0, 3).map((post) => (
            <article
              key={post.id}
              className="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4"
            >
              <div className="flex items-center justify-between">
                <div className="flex items-center space-x-3">
                  <img
                    src={post.author.avatar}
                    alt={post.author.name}
                    className="w-10 h-10 rounded-full object-cover border border-slate-200"
                  />
                  <div>
                    <h4 className="font-bold text-sm text-slate-900 leading-tight">
                      {post.author.name}
                    </h4>
                    <p className="text-[11px] text-slate-400 mt-0.5">{post.timeAgo}</p>
                  </div>
                </div>

                <button
                  onClick={() => onSaveToggle(post.id)}
                  className="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors"
                >
                  <Bookmark
                    className={`w-5 h-5 ${post.stats.isSaved ? 'fill-blue-600 text-blue-600' : ''}`}
                  />
                </button>
              </div>

              <p className="text-sm text-slate-800 leading-relaxed font-normal whitespace-pre-line">
                {post.content}
              </p>

              {post.bookCard && (
                <div className="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
                  <img
                    src={post.bookCard.image}
                    alt={post.bookCard.title}
                    className="w-16 h-20 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0"
                  />
                  <div className="space-y-1 flex-1 min-w-0">
                    <h5 className="font-bold text-sm text-slate-900 leading-snug truncate">
                      {post.bookCard.title}
                    </h5>
                    <p className="text-xs text-slate-500 font-medium">{post.bookCard.author}</p>
                    <p className="text-xs font-bold text-rose-600">
                      {post.bookCard.price.toLocaleString('vi-VN')}
                    </p>
                    <button
                      onClick={() => onBuyClick(post)}
                      className="mt-1 px-3 py-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all cursor-pointer"
                    >
                      Mua ngay
                    </button>
                  </div>
                </div>
              )}

              <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
                <div className="flex items-center space-x-6">
                  <button
                    onClick={() => onLikeToggle(post.id)}
                    className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                      post.stats.isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
                    }`}
                  >
                    <Heart className={`w-4 h-4 ${post.stats.isLiked ? 'fill-rose-600' : ''}`} />
                    <span>{post.stats.likes}</span>
                  </button>

                  <button
                    onClick={() => onOpenComments(post)}
                    className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                  >
                    <MessageCircle className="w-4 h-4" />
                    <span>{post.stats.commentsCount}</span>
                  </button>

                  <button
                    onClick={() => onShareClick(post)}
                    className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                  >
                    <Share2 className="w-4 h-4" />
                    <span>{post.stats.shares}</span>
                  </button>
                </div>

                <button
                  onClick={() => onSaveToggle(post.id)}
                  className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
                    post.stats.isSaved ? 'text-blue-600 font-bold' : 'hover:text-blue-600'
                  }`}
                >
                  <Bookmark className={`w-4 h-4 ${post.stats.isSaved ? 'fill-blue-600' : ''}`} />
                  <span>Lu</span>
                </button>
              </div>
            </article>
          ))}
        </main>

        {/* =========================================================================
            RIGHT COLUMN (Pomodoro Timer, S�ch ang hot, S kin sp din ra) - ~3 cols
           ========================================================================= */}
        <aside className="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 sticky top-20 pl-1">
          {/* WIDGET 1: Pomodoro Timer matching screenshot */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-3.5 shadow-2xs">
            <h3 className="font-bold text-xs text-slate-900 uppercase tracking-wider">Pomodoro Timer</h3>

            <div className="text-center py-2 space-y-3">
              <span className="text-4xl font-black text-slate-900 tracking-tight tabular-nums block">
                {formatTimer(pomodoroSeconds)}
              </span>

              {/* Controls: Play, Pause, Reset */}
              <div className="flex items-center justify-center space-x-2 pt-1">
                <button
                  onClick={() => setIsPomodoroRunning(true)}
                  className={`w-8 h-8 rounded-full flex items-center justify-center transition-all cursor-pointer ${
                    isPomodoroRunning
                      ? 'bg-blue-700 text-white shadow-xs'
                      : 'bg-blue-600 hover:bg-blue-700 text-white shadow-2xs'
                  }`}
                  title="Bt u m gi"
                >
                  <Play className="w-3.5 h-3.5 fill-white ml-0.5" />
                </button>

                <button
                  onClick={() => setIsPomodoroRunning(false)}
                  className="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all cursor-pointer shadow-2xs border border-slate-200"
                  title="Tm dng"
                >
                  <Pause className="w-3.5 h-3.5 fill-slate-700" />
                </button>

                <button
                  onClick={() => {
                    setIsPomodoroRunning(false);
                    setPomodoroSeconds(25 * 60);
                  }}
                  className="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all cursor-pointer shadow-2xs border border-slate-200"
                  title="t li 25 ph�t"
                >
                  <RotateCcw className="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <div className="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600 font-medium">
              <span className="flex items-center gap-1.5">
                <Clock className="w-3.5 h-3.5 text-slate-400" /> H�m nay
              </span>
              <span className="font-bold text-slate-800">2 gi 30 ph�t</span>
            </div>
          </div>

          {/* WIDGET 2: S�ch ang hot matching screenshot */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
            <h3 className="font-bold text-xs text-slate-900 uppercase tracking-wider">S�ch ang hot</h3>
            <div className="space-y-2.5">
              {HOT_BOOKS.map((bk) => (
                <div
                  key={bk.id}
                  onClick={() =>
                    onInspectBook?.({
                      id: bk.id,
                      title: bk.title,
                      author: bk.author,
                      coverImage: bk.image,
                      price: bk.price,
                      rating: 4.9,
                      reviewCount: 128,
                      category: 'S�ch Hot B�n Chy',
                      publisher: 'NXB Tr',
                      pages: 320,
                      description: `${bk.title} - T�c phm b�n chy nht tun tr�n BookOwl.`,
                      sellerName: 'Nh� S�ch Phng Nam',
                    })
                  }
                  className="flex items-center space-x-3 cursor-pointer group hover:bg-slate-50 p-1.5 rounded-xl transition-colors border border-transparent hover:border-slate-100"
                >
                  <img
                    src={bk.image}
                    alt={bk.title}
                    className="w-10 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs flex-shrink-0 group-hover:scale-105 transition-transform"
                  />
                  <div className="min-w-0 flex-1 space-y-0.5">
                    <h4 className="font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                      {bk.title}
                    </h4>
                    <p className="text-[11px] text-slate-500 truncate">{bk.author}</p>
                    <p className="text-xs font-bold text-blue-600 tabular-nums">
                      {bk.price.toLocaleString('vi-VN')}
                    </p>
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* WIDGET 3: S kin sp din ra matching screenshot */}
          <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
            <h3 className="font-bold text-xs text-slate-900 uppercase tracking-wider">S kin sp din ra</h3>
            <div className="space-y-2.5">
              {UPCOMING_EVENTS.map((ev) => (
                <div
                  key={ev.id}
                  className="flex items-start space-x-3 cursor-pointer group hover:bg-slate-50 p-1.5 rounded-xl transition-colors border border-transparent hover:border-slate-100"
                >
                  <div className="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <Calendar className="w-3.5 h-3.5" />
                  </div>
                  <div className="min-w-0 flex-1">
                    <h4 className="font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors leading-snug">
                      {ev.title}
                    </h4>
                    <p className="text-[11px] text-slate-400 mt-0.5">{ev.date}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </aside>

      </div>
    </div>
  );
};
