import { createSignal, onMount } from 'solid-js'
import { Search, Bell, MessageCircle, User, Menu, X, BookOpen, Store, Users, FolderHeart, Plus } from 'lucide-solid'

interface NavbarProps {
  activeTab: string
  onTabChange: (tab: string) => void
  unreadNotifications: number
  unreadMessages: number
  onOpenNotifications: () => void
  onOpenSearch: () => void
  onOpenProfile: () => void
  onOpenMessages: () => void
}

export function Navbar(props: NavbarProps) {
  const [isScrolled, setIsScrolled] = createSignal(false)
  const [isSearchOpen, setIsSearchOpen] = createSignal(false)

  onMount(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 10)
    }
    window.addEventListener('scroll', handleScroll)
    return () => window.removeEventListener('scroll', handleScroll)
  })

  return (
    <header class={`fixed top-0 left-0 right-0 z-40 transition-all duration-200 ${
      isScrolled() ? 'bg-white/95 backdrop-blur-sm shadow-sm border-b border-slate-100' : 'bg-transparent'
    }`}>
      <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6">
        <div class="flex items-center justify-between h-14 sm:h-16">
          {/* Left: Logo & Desktop Nav */}
          <div class="flex items-center gap-6">
            <button
              onClick={() => props.onTabChange('home')}
              class="flex items-center gap-2 text-slate-900 font-black text-xl hover:opacity-80 transition-opacity"
              aria-label="BookOwl Home"
            >
              <BookOpen class="w-7 h-7 text-blue-600" />
              <span class="hidden sm:block">BookOwl</span>
            </button>

            {/* Desktop Navigation */}
            <nav class="hidden lg:flex items-center gap-1" aria-label="Main navigation">
              {[
                { key: 'home', label: 'Trang chủ', icon: HomeIcon },
                { key: 'reviews', label: 'Khám phá', icon: CompassIcon },
                { key: 'store', label: 'Cửa hàng', icon: Store },
                { key: 'clubs', label: 'Câu lạc bộ', icon: Users },
                { key: 'auction', label: 'Đấu giá', icon: GavelIcon },
              ].map((item) => (
                <button
                  key={item.key}
                  onClick={() => props.onTabChange(item.key)}
                  class={`flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium transition-all ${
                    props.activeTab === item.key
                      ? 'bg-blue-50 text-blue-600'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                  }`}
                >
                  <item.icon class="w-4 h-4" />
                  <span>{item.label}</span>
                </button>
              ))}
            </nav>
          </div>

          {/* Center: Search (Mobile) */}
          <div class="flex-1 lg:hidden mx-4">
            <button
              onClick={() => setIsSearchOpen(true)}
              class="w-full flex items-center gap-2 px-3 py-2 bg-slate-100 rounded-xl text-sm text-slate-500 hover:bg-slate-200 transition-colors"
            >
              <Search class="w-4 h-4" />
              <span>Tìm kiếm sách, tác giả...</span>
            </button>
          </div>

          {/* Right: Actions */}
          <div class="flex items-center gap-1.5">
            {/* Search (Desktop) */}
            <div class="hidden lg:block relative">
              <button
                onClick={props.onOpenSearch}
                class="flex items-center gap-2 px-4 py-2 bg-slate-100 rounded-xl text-sm text-slate-500 hover:bg-slate-200 transition-colors"
              >
                <Search class="w-4 h-4" />
                <span class="hidden xl:block">Tìm kiếm sách...</span>
              </button>
            </div>

            {/* Notifications */}
            <button
              onClick={props.onOpenNotifications}
              class="relative p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors"
              aria-label="Thông báo"
            >
              <Bell class="w-5 h-5" />
              {props.unreadNotifications > 0 && (
                <span class="absolute -top-1 -right-1 w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                  {props.unreadNotifications > 9 ? '9+' : props.unreadNotifications}
                </span>
              )}
            </button>

            {/* Messages */}
            <button
              onClick={props.onOpenMessages}
              class="relative p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors"
              aria-label="Tin nhắn"
            >
              <MessageCircle class="w-5 h-5" />
              {props.unreadMessages > 0 && (
                <span class="absolute -top-1 -right-1 w-5 h-5 bg-blue-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                  {props.unreadMessages > 9 ? '9+' : props.unreadMessages}
                </span>
              )}
            </button>

            {/* Profile */}
            <button
              onClick={props.onOpenProfile}
              class="p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors"
              aria-label="Hồ sơ"
            >
              <User class="w-5 h-5" />
            </button>
          </div>
        </div>

        {/* Mobile Search Overlay */}
        {isSearchOpen() && (
          <div class="lg:hidden fixed inset-0 z-50 bg-white animate-in slide-in-from-top-2">
            <div class="p-4">
              <div class="relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400" />
                <input
                  type="text"
                  placeholder="Tìm kiếm sách, tác giả, từ khóa..."
                  class="w-full pl-10 pr-4 py-3 bg-slate-100 rounded-xl text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500/20"
                  autoFocus
                />
              </div>
              <div class="mt-4 flex gap-2">
                <button
                  onClick={() => setIsSearchOpen(false)}
                  class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition-colors"
                >
                  Hủy
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    </header>
  )
}

// Icon components
function HomeIcon() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
}

function CompassIcon() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 19l-2-2m0 0v-6m0 0l2-2m-2 2h12m-2 2l2 2m-2-2v6m0 0l-2 2" /></svg>
}

function GavelIcon() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
}