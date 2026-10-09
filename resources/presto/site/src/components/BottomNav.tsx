import { Home, Compass, Store, Users, Gavel, MessageCircle, User } from 'lucide-solid'

interface BottomNavProps {
  activeTab: string
  onTabChange: (tab: string) => void
  unreadMessagesCount: number
}

export function BottomNav(props: BottomNavProps) {
  const tabs = [
    { key: 'home', label: 'Trang chủ', icon: Home },
    { key: 'reviews', label: 'Khám phá', icon: Compass },
    { key: 'store', label: 'Cửa hàng', icon: Store },
    { key: 'clubs', label: 'Câu lạc bộ', icon: Users },
    { key: 'auction', label: 'Đấu giá', icon: Gavel },
    { key: 'messages', label: 'Tin nhắn', icon: MessageCircle, badge: props.unreadMessagesCount },
    { key: 'profile', label: 'Hồ sơ', icon: User },
  ]

  return (
    <nav class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-sm border-t border-slate-100 md:hidden" aria-label="Bottom navigation">
      <div class="grid grid-cols-7">
        {tabs.map((tab) => (
          <button
            key={tab.key}
            onClick={() => props.onTabChange(tab.key)}
            class={`relative flex flex-col items-center justify-center py-2 px-1 gap-1 transition-all ${
              props.activeTab === tab.key
                ? 'text-blue-600'
                : 'text-slate-500 hover:text-slate-700'
            }`}
            aria-label={tab.label}
            aria-current={props.activeTab === tab.key ? 'page' : undefined}
          >
            <tab.icon class="w-6 h-6" />
            <span class="text-[10px] font-medium">{tab.label}</span>
            {tab.badge && tab.badge > 0 && (
              <span class="absolute -top-1 -right-1 w-4 h-4 bg-blue-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center">
                {tab.badge > 9 ? '9+' : tab.badge}
              </span>
            )}
          </button>
        ))}
      </div>
    </nav>
  )
}