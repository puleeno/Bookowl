import React, { useState } from 'react';
import {
  Search,
  Bell,
  ShoppingCart,
  BookOpen,
  Store,
  MessageSquare,
  Sparkles,
  Command,
  Palette,
  Check,
} from 'lucide-react';
import { TabType } from '../types';

interface NavbarProps {
  activeTab?: TabType;
  onTabChange?: (tab: TabType) => void;
  cartCount?: number;
  unreadNotifications: number;
  unreadMessages?: number;
  onOpenNotifications: () => void;
  onOpenSearch: () => void;
  onOpenProfile: () => void;
  onOpenMessages?: () => void;
  onOpenSellerDashboard?: () => void;
  appLocation?: string;
  onLocationChange?: (loc: string) => void;
}

export type HeaderTheme = 'sapphire' | 'midnight' | 'royal_gradient';

export const Navbar: React.FC<NavbarProps> = ({
  activeTab,
  onTabChange,
  cartCount = 2,
  unreadNotifications = 3,
  unreadMessages = 3,
  onOpenNotifications,
  onOpenSearch,
  onOpenProfile,
  onOpenMessages,
  onOpenSellerDashboard,
  appLocation = 'BookOwl',
}) => {
  // Theme switcher for header: 'sapphire' (Deep Sapphire Navy) | 'midnight' (Dark Obsidian & Gold) | 'royal_gradient' (Royal Indigo Cyan)
  const [headerTheme, setHeaderTheme] = useState<HeaderTheme>('sapphire');
  const [showThemeMenu, setShowThemeMenu] = useState(false);

  // Dynamic theme classes
  const getThemeClasses = () => {
    switch (headerTheme) {
      case 'midnight':
        return {
          wrapper: 'bg-gradient-to-r from-neutral-950 via-stone-900 to-neutral-950 border-b border-amber-500/20',
          ambientGlow: 'bg-amber-500/10',
          bottomLine: 'bg-gradient-to-r from-transparent via-amber-400/50 to-transparent',
          logoBg: 'bg-gradient-to-tr from-amber-600 to-yellow-400 text-stone-950 shadow-amber-500/20',
          owlText: 'bg-gradient-to-r from-amber-300 to-yellow-200 bg-clip-text text-transparent',
          searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-stone-300 focus-within:ring-amber-400/50',
          searchIcon: 'text-amber-400',
          shortcutBadge: 'bg-white/15 text-amber-200',
          btnSeller: 'bg-gradient-to-r from-amber-600 via-amber-500 to-yellow-500 hover:from-amber-500 hover:to-yellow-400 text-stone-950 font-black shadow-amber-500/20',
          actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-stone-200 hover:text-white',
          avatarRing: 'ring-amber-400 shadow-amber-500/20',
        };
      case 'royal_gradient':
        return {
          wrapper: 'bg-gradient-to-r from-blue-900 via-indigo-900 to-purple-950 border-b border-cyan-400/20',
          ambientGlow: 'bg-cyan-500/15',
          bottomLine: 'bg-gradient-to-r from-transparent via-cyan-400/60 to-transparent',
          logoBg: 'bg-gradient-to-tr from-cyan-500 via-blue-600 to-purple-600 text-white shadow-cyan-500/30',
          owlText: 'bg-gradient-to-r from-cyan-300 via-teal-200 to-white bg-clip-text text-transparent',
          searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-blue-200 focus-within:ring-cyan-400/50',
          searchIcon: 'text-cyan-300',
          shortcutBadge: 'bg-white/15 text-cyan-200',
          btnSeller: 'bg-gradient-to-r from-cyan-500 via-blue-600 to-indigo-600 hover:from-cyan-400 hover:to-blue-500 text-white font-black shadow-cyan-500/30',
          actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white',
          avatarRing: 'ring-cyan-300 shadow-cyan-500/30',
        };
      case 'sapphire':
      default:
        return {
          wrapper: 'bg-gradient-to-r from-slate-950 via-slate-900 to-blue-950 border-b border-blue-500/25',
          ambientGlow: 'bg-blue-500/15',
          bottomLine: 'bg-gradient-to-r from-transparent via-blue-400/60 to-transparent',
          logoBg: 'bg-gradient-to-tr from-blue-600 via-indigo-500 to-cyan-400 text-white shadow-blue-500/30',
          owlText: 'bg-gradient-to-r from-cyan-300 via-sky-200 to-blue-200 bg-clip-text text-transparent',
          searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-blue-200/70 focus-within:ring-cyan-400/50',
          searchIcon: 'text-cyan-300',
          shortcutBadge: 'bg-white/15 text-blue-200',
          btnSeller: 'bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white font-bold shadow-blue-600/30',
          actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white',
          avatarRing: 'ring-cyan-400 shadow-cyan-500/25',
        };
    }
  };

  const themeClasses = getThemeClasses();

  return (
    <header className={`sticky top-0 z-30 ${themeClasses.wrapper} px-3 sm:px-6 lg:px-8 py-2.5 sm:py-3.5 flex items-center justify-between shadow-xl shadow-black/10 gap-2 sm:gap-3 relative transition-all duration-300 overflow-hidden`}>
      {/* Top Ambient Radiant Light Blur */}
      <div className={`absolute -top-12 left-1/4 w-[450px] h-32 ${themeClasses.ambientGlow} blur-3xl pointer-events-none rounded-full transition-colors duration-500`} />
      
      {/* Bottom Glowing Accent Line */}
      <div className={`absolute bottom-0 left-0 right-0 h-[1.5px] ${themeClasses.bottomLine} pointer-events-none`} />

      {/* Brand Title: Gradient Book Logo + BookOwl + Sparkling Slogan */}
      <div
        onClick={() => onTabChange?.('home')}
        className="flex items-center space-x-2 sm:space-x-3 cursor-pointer flex-shrink-0 group z-10"
        title="V Trang ch BookOwl"
        id="btn-brand-bookowl"
      >
        <div className="flex items-center space-x-2 sm:space-x-2.5">
          <div className={`w-8 h-8 sm:w-9 sm:h-9 rounded-xl ${themeClasses.logoBg} flex items-center justify-center shadow-lg ring-1 ring-white/20 group-hover:scale-105 transition-all duration-300 relative overflow-hidden`}>
            {/* Wise Owl & Book Visual */}
            <BookOpen className="w-4 h-4 sm:w-5 sm:h-5 text-white" />
            <span className="absolute -top-1 -right-1 w-2.5 h-2.5 bg-amber-400 rounded-full border border-slate-900" title="BookOwl Vision" />
          </div>
          <div className="flex items-baseline">
            <span className="text-lg sm:text-xl font-black text-white tracking-tight leading-none">
              Book
            </span>
            <span className={`text-lg sm:text-xl font-black ${themeClasses.owlText} tracking-tight leading-none ml-0.5`}>
              Owl
            </span>
          </div>
        </div>

        {/* Slogan with soft separator & Sparkle */}
        <div className="hidden xl:flex items-center space-x-1.5 pl-3 border-l border-white/15 text-xs text-blue-200/80 font-medium">
          <Sparkles className="w-3.5 h-3.5 text-cyan-300 animate-pulse flex-shrink-0" />
          <span>Kh�m ph� tri thc qua tng trang s�ch</span>
        </div>
      </div>

      {/* Center: Frosted Glass Capsule Search */}
      <div className="flex-1 max-w-xl mx-1 sm:mx-4 md:mx-6 z-10 min-w-0">
        <div
          onClick={onOpenSearch}
          className={`relative flex items-center rounded-full ${themeClasses.searchInput} backdrop-blur-md px-3 sm:px-4 py-1.5 sm:py-2 border shadow-inner ring-1 ring-white/10 transition-all cursor-pointer group`}
        >
          <Search className={`w-3.5 h-3.5 sm:w-4 sm:h-4 mr-2 ${themeClasses.searchIcon} flex-shrink-0 transition-transform group-hover:scale-110`} />
          <input
            type="text"
            readOnly
            placeholder="T�m s�ch, t�c gi, ISBN..."
            className="w-full bg-transparent text-xs text-white placeholder-blue-200/70 focus:outline-hidden cursor-pointer truncate"
          />
          <div className="hidden sm:flex items-center gap-1 flex-shrink-0 ml-1">
            <span className={`text-[10px] font-mono font-bold px-2 py-0.5 rounded-md ${themeClasses.shortcutBadge} shadow-2xs`}>
              K
            </span>
          </div>
        </div>
      </div>

      {/* Right: Actions (Theme Selector, K�nh Shop, Notification, Cart, Avatar) */}
      <div className="flex items-center space-x-1 sm:space-x-2 flex-shrink-0 z-10">
        {/* Header Theme Switcher Palette Dropdown (hidden on mobile to save space) */}
        <div className="relative hidden sm:block">
          <button
            onClick={() => setShowThemeMenu(!showThemeMenu)}
            className={`p-2.5 rounded-full ${themeClasses.actionBtn} backdrop-blur-md transition-all hover:scale-105 active:scale-95 cursor-pointer`}
            title="i m�u giao din Header"
          >
            <Palette className="w-4 h-4" />
          </button>

          {showThemeMenu && (
            <div className="absolute right-0 mt-2 w-52 rounded-2xl bg-slate-900/95 border border-white/15 backdrop-blur-xl shadow-2xl p-2 z-50 animate-in fade-in zoom-in-95 space-y-1 text-xs font-semibold text-white">
              <p className="px-2.5 py-1 text-[10px] uppercase font-bold text-slate-400 tracking-wider">
                M�u sc Header:
              </p>
              <button
                onClick={() => {
                  setHeaderTheme('sapphire');
                  setShowThemeMenu(false);
                }}
                className={`w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors ${
                  headerTheme === 'sapphire' ? 'bg-blue-600 text-white' : 'hover:bg-white/10 text-slate-200'
                }`}
              >
                <div className="flex items-center gap-2">
                  <span className="w-3 h-3 rounded-full bg-blue-500 shadow-xs" />
                  <span>Sapphire Navy</span>
                </div>
                {headerTheme === 'sapphire' && <Check className="w-3.5 h-3.5" />}
              </button>

              <button
                onClick={() => {
                  setHeaderTheme('midnight');
                  setShowThemeMenu(false);
                }}
                className={`w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors ${
                  headerTheme === 'midnight' ? 'bg-amber-600 text-stone-950 font-bold' : 'hover:bg-white/10 text-slate-200'
                }`}
              >
                <div className="flex items-center gap-2">
                  <span className="w-3 h-3 rounded-full bg-amber-400 shadow-xs" />
                  <span>Midnight & Gold</span>
                </div>
                {headerTheme === 'midnight' && <Check className="w-3.5 h-3.5 text-stone-950" />}
              </button>

              <button
                onClick={() => {
                  setHeaderTheme('royal_gradient');
                  setShowThemeMenu(false);
                }}
                className={`w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors ${
                  headerTheme === 'royal_gradient' ? 'bg-indigo-600 text-white' : 'hover:bg-white/10 text-slate-200'
                }`}
              >
                <div className="flex items-center gap-2">
                  <span className="w-3 h-3 rounded-full bg-cyan-400 shadow-xs" />
                  <span>Royal Indigo Cyan</span>
                </div>
                {headerTheme === 'royal_gradient' && <Check className="w-3.5 h-3.5" />}
              </button>
            </div>
          )}
        </div>

        {/* K�nh Shop Button (Glowing Gradient Capsule) */}
        {onOpenSellerDashboard && (
          <button
            onClick={onOpenSellerDashboard}
            className={`hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-xl ${themeClasses.btnSeller} text-xs font-bold transition-all shadow-md active:scale-95 cursor-pointer`}
            title="K�nh Qun Tr Ca H�ng BookOwl"
          >
            <Store className="w-3.5 h-3.5 flex-shrink-0" />
            <span>K�nh Shop</span>
          </button>
        )}

        {/* Notifications Icon with crimson red badge */}
        <button
          onClick={onOpenNotifications}
          className={`p-2 sm:p-2.5 rounded-full ${themeClasses.actionBtn} backdrop-blur-md transition-all hover:scale-105 active:scale-95 relative cursor-pointer`}
          title="Th�ng b�o"
          id="btn-notifications-header"
        >
          <Bell className="w-4 h-4" />
          <span className="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center ring-2 ring-slate-950 shadow-md shadow-rose-500/50">
            {unreadNotifications > 0 ? unreadNotifications : 3}
          </span>
        </button>

        {/* Shopping Cart Icon with crimson red badge */}
        <button
          onClick={() => onTabChange?.('store')}
          className={`p-2 sm:p-2.5 rounded-full ${themeClasses.actionBtn} backdrop-blur-md transition-all hover:scale-105 active:scale-95 relative cursor-pointer`}
          title="Gi h�ng"
          id="btn-cart-header"
        >
          <ShoppingCart className="w-4 h-4" />
          <span className="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center ring-2 ring-slate-950 shadow-md shadow-rose-500/50">
            {cartCount > 0 ? cartCount : 2}
          </span>
        </button>

        {/* User Profile Avatar with luminous glowing ring */}
        <button
          onClick={onOpenProfile}
          className={`relative focus:outline-hidden ring-2 ${themeClasses.avatarRing} rounded-full p-0.5 transition-all hover:scale-105 cursor-pointer ml-0.5 shadow-md`}
          title="Minh Anh - Trang c� nh�n"
          id="btn-profile-avatar-header"
        >
          <img
            src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120"
            alt="Minh Anh Avatar"
            className="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover"
          />
        </button>
      </div>
    </header>
  );
};
