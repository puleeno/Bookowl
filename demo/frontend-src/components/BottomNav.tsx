import React from 'react';
import { Home, BookOpen, ShoppingBag, MessageSquare, User, Gavel } from 'lucide-react';
import { TabType } from '../types';

interface BottomNavProps {
  activeTab: TabType;
  onTabChange: (tab: TabType) => void;
  cartCount?: number;
  unreadMessagesCount?: number;
}

export const BottomNav: React.FC<BottomNavProps> = ({
  activeTab,
  onTabChange,
  cartCount = 0,
  unreadMessagesCount = 3,
}) => {
  const navItems = [
    {
      id: 'home' as TabType,
      label: 'Trang ch',
      icon: Home,
    },
    {
      id: 'reviews' as TabType,
      label: 'Review',
      icon: BookOpen,
    },
    {
      id: 'auction' as TabType,
      label: 'u gi�',
      icon: Gavel,
      badgeText: 'HOT',
    },
    {
      id: 'store' as TabType,
      label: 'Ca h�ng',
      icon: ShoppingBag,
      badge: cartCount > 0 ? cartCount : undefined,
    },
    {
      id: 'messages' as TabType,
      label: 'Tin nhn',
      icon: MessageSquare,
      badge: unreadMessagesCount > 0 ? unreadMessagesCount : undefined,
    },
    {
      id: 'profile' as TabType,
      label: 'C� nh�n',
      icon: User,
    },
  ];

  return (
    <nav className="md:hidden fixed bottom-0 left-0 right-0 w-full z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 pt-1.5 pb-2 px-1 flex items-center justify-around shadow-xl shadow-slate-900/10">
      {navItems.map((item) => {
        const Icon = item.icon;
        const isActive = activeTab === item.id;

        return (
          <button
            key={item.id}
            onClick={() => onTabChange(item.id)}
            className={`flex-1 min-h-[48px] flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all cursor-pointer relative active:scale-95 ${
              isActive
                ? 'text-blue-600 font-bold bg-blue-50/70'
                : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50'
            }`}
            id={`bottom-nav-${item.id}`}
          >
            <div className="relative">
              <Icon
                className={`w-5 h-5 transition-transform ${
                  isActive ? 'stroke-[2.5] stroke-blue-600 scale-110' : 'stroke-[1.8]'
                }`}
              />
              {item.badge !== undefined && (
                <span className="absolute -top-1 -right-2 bg-rose-500 text-white text-[9px] font-bold px-1 py-0.2 rounded-full border border-white shadow-2xs">
                  {item.badge}
                </span>
              )}
              {item.badgeText && (
                <span className="absolute -top-1.5 -right-3.5 bg-gradient-to-r from-amber-500 to-rose-500 text-white text-[8px] font-extrabold px-1 py-0.1 rounded-full animate-pulse border border-white shadow-2xs">
                  {item.badgeText}
                </span>
              )}
            </div>
            <span className={`text-[10px] mt-1 tracking-tight whitespace-nowrap ${isActive ? 'font-black text-blue-600' : 'font-medium'}`}>
              {item.label}
            </span>
          </button>
        );
      })}
    </nav>
  );
};
