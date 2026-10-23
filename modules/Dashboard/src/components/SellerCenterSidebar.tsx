import React from 'react';
import {
  ArrowLeft,
  Layers,
  Sparkles,
  ChevronRight,
  X,
  Circle,
  FileText,
  Image,
  File,
  MessageSquare,
  Palette,
  Puzzle,
  User,
  Wrench,
  Settings,
  LayoutDashboard,
  Activity,
  Download,
  Upload,
  Link,
  Shield,
  Edit,
  BookOpen,
  Tags,
  Plus,
  Code,
  Menu,
  Blocks,
  Globe,
} from 'lucide-react';
import type { MenuSection } from '../types';

interface NavItem {
  id: string;
  label: string;
  subLabel: string;
  icon: React.ComponentType<{ className?: string }>;
  items?: { id: string; label: string; icon: React.ComponentType<{ className?: string }> }[];
}

interface CoreItem {
  id: string;
  label: string;
  icon?: string;
  screenId?: string;
  url?: string;
  items?: CoreItem[];
}

interface SellerCenterSidebarProps {
  activeTab: string;
  onTabChange: (tab: string) => void;
  navItems: NavItem[];
  isTabActive: (tabId: string) => boolean;
  coreSections?: MenuSection[];
  onSelectScreen: (screenId: string) => void;
  showMobileMoreMenu: boolean;
  setShowMobileMoreMenu: (show: boolean) => void;
  onBackToMain: () => void;
  mobileMoreClick: (tabId: string) => void;
}

const coreIcons: Record<string, React.ComponentType<{ className?: string }>> = {
  FileText,
  Image,
  File,
  MessageSquare,
  Palette,
  Puzzle,
  User,
  Wrench,
  Settings,
  LayoutDashboard,
  Activity,
  Download,
  Upload,
  Link,
  Shield,
  Edit,
  BookOpen,
  Tags,
  Plus,
  Code,
  Menu,
  Blocks,
  Globe,
  Circle,
};

const resolveIcon = (name?: string): React.ComponentType<{ className?: string }> =>
  (name && coreIcons[name]) || Circle;

export const SellerCenterSidebar: React.FC<SellerCenterSidebarProps> = ({
  onTabChange,
  navItems,
  isTabActive,
  coreSections = [],
  onSelectScreen,
  showMobileMoreMenu,
  setShowMobileMoreMenu,
  onBackToMain,
  mobileMoreClick,
}) => {
  const [flyout, setFlyout] = React.useState<{ id: string; top: number; left: number } | null>(null);
  const [expandedNav, setExpandedNav] = React.useState<Record<string, boolean>>({});
  const closeTimer = React.useRef<number | null>(null);
  const toggleNav = (id: string) =>
    setExpandedNav((prev) => ({ ...prev, [id]: !(prev[id] ?? false) }));
  const overflowActive = navItems.slice(4).some((item) => isTabActive(item.id));

  const menuSections = React.useMemo(() => {
    const sections: MenuSection[] = [];
    for (const section of coreSections) {
      if (section.id === 'overview') continue;
      if (section.id === 'content') {
        for (const item of section.items ?? []) {
          const id = item.screenId ?? item.id;
          sections.push({
            id,
            title: item.label,
            priority: item.priority ?? section.priority,
            icon: item.icon ?? section.icon,
            screenId: item.screenId,
            items: item.items?.length ? item.items : [item],
          });
        }
        continue;
      }
      sections.push(section);
    }
    return sections;
  }, [coreSections]);

  const openFlyout = (section: MenuSection, e: React.MouseEvent) => {
    if (closeTimer.current) {
      window.clearTimeout(closeTimer.current);
      closeTimer.current = null;
    }
    const rect = e.currentTarget.getBoundingClientRect();
    setFlyout({ id: section.id, top: rect.top, left: rect.right });
  };

  const keepFlyoutOpen = () => {
    if (closeTimer.current) {
      window.clearTimeout(closeTimer.current);
      closeTimer.current = null;
    }
  };

  const scheduleCloseFlyout = () => {
    if (closeTimer.current) window.clearTimeout(closeTimer.current);
    closeTimer.current = window.setTimeout(() => {
      setFlyout(null);
      closeTimer.current = null;
    }, 140);
  };

  return (
    <>
      <div className="md:hidden bg-white border-b border-slate-200 px-2 py-1.5 shadow-2xs flex-shrink-0 z-20">
        <div className="grid grid-cols-5 gap-1">
          {navItems.slice(0, 4).map((item) => (
            <button
              key={item.id}
              onClick={() => onTabChange(item.id)}
              className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10.5px] font-bold transition-all cursor-pointer ${
                isTabActive(item.id)
                  ? 'bg-blue-600 text-white shadow-xs'
                  : 'text-slate-600 hover:bg-slate-100'
              }`}
            >
              <item.icon className="w-4 h-4 mb-0.5" />
              <span className="truncate max-w-full">{item.label}</span>
            </button>
          ))}
          <button
            onClick={() => setShowMobileMoreMenu(true)}
            className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10.5px] font-bold transition-all cursor-pointer ${
              overflowActive || showMobileMoreMenu
                ? 'bg-blue-600 text-white shadow-xs'
                : 'text-slate-600 hover:bg-slate-100'
            }`}
          >
            <Menu className="w-4 h-4 mb-0.5" />
            <span className="truncate max-w-full">Khác</span>
          </button>
        </div>
      </div>

      {showMobileMoreMenu && (
        <div className="md:hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex flex-col justify-end animate-in fade-in">
          <div className="bg-white rounded-t-3xl max-h-[85vh] overflow-y-auto p-4 sm:p-5 shadow-2xl space-y-4 animate-in slide-in-from-bottom duration-200">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2">
                <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
                  <Layers className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="font-black text-sm text-slate-900">Danh Mục Phân Hệ</h3>
                  <p className="text-[10px] text-slate-400">Tối ưu gọn gàng - Không bị ẩn chức năng</p>
                </div>
              </div>
              <button
                onClick={() => setShowMobileMoreMenu(false)}
                className="p-1.5 text-slate-400 hover:text-slate-600 rounded-full cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="grid grid-cols-1 gap-2">
              {navItems.map((item) => {
                const isCurrent = isTabActive(item.id) || (item.items ?? []).some((child) => isTabActive(child.id));
                return (
                  <div key={item.id} className="space-y-1">
                    <button
                      onClick={() => mobileMoreClick(item.id)}
                      className={`w-full flex items-center gap-3 p-3 rounded-2xl border text-left text-xs font-bold transition-all cursor-pointer ${
                        isCurrent
                          ? 'bg-blue-50 border-blue-300 text-blue-700 shadow-2xs ring-1 ring-blue-500/20'
                          : 'bg-slate-50 hover:bg-slate-100 border-slate-200/80 text-slate-700'
                      }`}
                    >
                      <div
                        className={`p-2 rounded-xl ${
                          isCurrent ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 shadow-2xs'
                        }`}
                      >
                        <item.icon className="w-4 h-4" />
                      </div>
                      <div className="min-w-0 flex-1">
                        <div className="flex items-center justify-between">
                          <p className="truncate text-xs font-extrabold">{item.label}</p>
                        </div>
                        <p className="text-[10px] text-slate-500 font-normal truncate mt-0.5">
                          {item.subLabel}
                        </p>
                      </div>
                    </button>
                    {(item.items ?? []).length > 0 && (
                      <div className="ml-6 pl-3 border-l border-slate-200 space-y-0.5">
                        {(item.items ?? []).map((child) => (
                          <button
                            key={child.id}
                            onClick={() => mobileMoreClick(child.id)}
                            className={`w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-left text-[11.5px] font-semibold cursor-pointer ${
                              isTabActive(child.id)
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-600 hover:bg-slate-100'
                            }`}
                          >
                            <child.icon className="w-3.5 h-3.5 flex-shrink-0" />
                            <span className="truncate">{child.label}</span>
                          </button>
                        ))}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>

            <div className="pt-2 border-t border-slate-100">
              <button
                onClick={() => {
                  setShowMobileMoreMenu(false);
                  onBackToMain();
                }}
                className="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl flex items-center justify-center gap-1.5 cursor-pointer text-xs"
              >
                <ArrowLeft className="w-3.5 h-3.5" /> Chuyển sang Trang Chủ
              </button>
            </div>
          </div>
        </div>
      )}

      <aside className="hidden md:flex md:w-60 flex-shrink-0 border-r border-slate-200/90 bg-white flex-col h-[calc(100vh-53px)] shadow-2xs">
        <div className="px-3.5 pt-3 pb-1.5 flex items-center justify-between text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
          <span>Danh Mục Phân Hệ</span>
          <span className="text-[9px] bg-blue-50 text-blue-700 px-1.5 py-0.2 rounded-full font-extrabold border border-blue-200/60">
            {navItems.length} Phân Hệ
          </span>
        </div>

        <nav className="flex-1 px-2.5 py-1 space-y-1 overflow-y-auto no-scrollbar">
          {navItems.map((item) => {
            const childActive = (item.items ?? []).some((child) => isTabActive(child.id));
            const isActive = isTabActive(item.id) || childActive;
            const hasChildren = (item.items ?? []).length > 0;
            const isExpanded = expandedNav[item.id] ?? childActive;
            return (
              <div key={item.id}>
                <button
                  onClick={() => {
                    onTabChange(item.id);
                    if (hasChildren) toggleNav(item.id);
                  }}
                  className={`w-full flex items-center space-x-2.5 px-3 py-2.5 rounded-xl text-left transition-all cursor-pointer ${
                    isActive
                      ? 'bg-blue-600 text-white shadow-xs ring-1 ring-blue-700/20'
                      : 'text-slate-700 hover:text-slate-900 hover:bg-slate-100/90'
                  }`}
                >
                  <item.icon className={`w-4 h-4 flex-shrink-0 ${isActive ? 'text-white' : 'text-slate-500'}`} />
                  <div className="min-w-0 flex-1">
                    <p className="text-xs font-bold truncate leading-tight">{item.label}</p>
                    <p className="text-[9.5px] truncate mt-0.5 leading-tight">{item.subLabel}</p>
                  </div>
                  {hasChildren && (
                    <ChevronRight
                      className={`w-3.5 h-3.5 flex-shrink-0 transition-transform ${isExpanded ? 'rotate-90' : ''} ${
                        isActive ? 'text-white/80' : 'text-slate-400'
                      }`}
                    />
                  )}
                </button>
                {hasChildren && isExpanded && (
                  <div className="mt-0.5 ml-3 pl-2.5 border-l border-slate-200 space-y-0.5">
                    {(item.items ?? []).map((child) => {
                      const childIsActive = isTabActive(child.id);
                      return (
                        <button
                          key={child.id}
                          onClick={() => onTabChange(child.id)}
                          className={`w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left transition-all cursor-pointer ${
                            childIsActive
                              ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200/70'
                              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/90'
                          }`}
                        >
                          <child.icon
                            className={`w-3.5 h-3.5 flex-shrink-0 ${childIsActive ? 'text-blue-600' : 'text-slate-400'}`}
                          />
                          <span className="text-[11.5px] font-semibold truncate">{child.label}</span>
                        </button>
                      );
                    })}
                  </div>
                )}
              </div>
            );
          })}

          {menuSections.length > 0 && (
            <div className="pt-3 mt-2 border-t border-slate-200/80">
              <div className="px-1.5 pb-1.5 flex items-center justify-between text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                <span>Quản Lý Nội Dung</span>
                <span className="text-[9px] bg-slate-100 text-slate-600 px-1.5 py-0.2 rounded-full font-extrabold border border-slate-200/60">
                  {menuSections.length} Nhóm
                </span>
              </div>

              {menuSections.map((section) => {
                const Icon = resolveIcon(section.icon);
                const hasActive = (section.items ?? []).some((item: CoreItem) => {
                  if ((item.screenId ?? item.id) !== '' && isTabActive(item.screenId ?? item.id)) {
                    return true;
                  }
                  return (item.items ?? []).some((sub) => {
                    const subId = sub.screenId ?? sub.id;
                    return subId !== '' && isTabActive(subId);
                  });
                });
                const isOpen = flyout?.id === section.id;
                return (
                  <button
                    key={section.id}
                    type="button"
                    onMouseEnter={(e) => openFlyout(section, e)}
                    onMouseLeave={scheduleCloseFlyout}
                    onClick={(e) => openFlyout(section, e)}
                    className={`w-full flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-left transition-all cursor-pointer ${
                      isOpen || hasActive
                        ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200/70'
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/90'
                    }`}
                  >
                    <Icon className={`w-3.5 h-3.5 flex-shrink-0 ${isOpen || hasActive ? 'text-blue-600' : 'text-slate-400'}`} />
                    <span className="text-xs font-medium truncate flex-1">{section.title}</span>
                    <ChevronRight className="w-3.5 h-3.5 flex-shrink-0 text-slate-300" />
                  </button>
                );
              })}
            </div>
          )}
        </nav>

        {flyout && (() => {
          const section = menuSections.find((s) => s.id === flyout.id);
          if (!section) return null;
          const Icon = resolveIcon(section.icon);
          return (
            <div
              style={{ top: flyout.top, left: flyout.left }}
              onMouseEnter={keepFlyoutOpen}
              onMouseLeave={scheduleCloseFlyout}
              className="fixed z-50 ml-1 w-56 max-h-[70vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl no-scrollbar"
            >
              <div className="flex items-center gap-2 px-2 py-1.5 mb-1 border-b border-slate-100">
                <Icon className="w-3.5 h-3.5 text-slate-400" />
                <span className="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 truncate">
                  {section.title}
                </span>
              </div>

              <div className="space-y-0.5">
                {(section.items ?? []).map((item: CoreItem) => {
                  const ItemIcon = resolveIcon(item.icon ?? section.icon);
                  const itemId = item.screenId ?? item.id;
                  const isActive = itemId !== '' && isTabActive(itemId);
                  const subItems = item.items ?? [];
                  return (
                    <div key={item.id}>
                      <button
                        onClick={() => {
                          setFlyout(null);
                          onSelectScreen(itemId);
                        }}
                        className={`w-full flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-left transition-all cursor-pointer ${
                          isActive
                            ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200/70'
                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/90'
                        }`}
                      >
                        <ItemIcon className={`w-3.5 h-3.5 flex-shrink-0 ${isActive ? 'text-blue-600' : 'text-slate-400'}`} />
                        <span className="text-xs font-medium truncate">{item.label}</span>
                        {subItems.length > 0 && (
                          <ChevronRight className="w-3 h-3 flex-shrink-0 text-slate-300 ml-auto" />
                        )}
                      </button>
                      {subItems.length > 0 && (
                        <div className="ml-3 mt-0.5 space-y-0.5 border-l border-slate-100 pl-1.5">
                          {subItems.map((sub: CoreItem) => {
                            const SubIcon = resolveIcon(sub.icon ?? item.icon ?? section.icon);
                            const subId = sub.screenId ?? sub.id;
                            const isSubActive = subId !== '' && isTabActive(subId);
                            return (
                              <button
                                key={sub.id}
                                onClick={() => {
                                  setFlyout(null);
                                  onSelectScreen(subId);
                                }}
                                className={`w-full flex items-center space-x-2 px-2 py-1 rounded-md text-left transition-all cursor-pointer ${
                                  isSubActive
                                    ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200/70'
                                    : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100/90'
                                }`}
                              >
                                <SubIcon className={`w-3 h-3 flex-shrink-0 ${isSubActive ? 'text-blue-600' : 'text-slate-400'}`} />
                                <span className="text-[11px] font-medium truncate">{sub.label}</span>
                              </button>
                            );
                          })}
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>
            </div>
          );
        })()}

        <div className="p-2.5 border-t border-slate-100 space-y-1.5 bg-slate-50/50 flex-shrink-0">
          <div className="p-2 rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100/80 flex items-center justify-between shadow-2xs">
            <div className="flex items-center space-x-2">
              <div className="w-6 h-6 rounded-lg bg-blue-600 text-white flex items-center justify-center shadow-xs">
                <Sparkles className="w-3.5 h-3.5" />
              </div>
              <div>
                <p className="text-[11px] font-extrabold text-slate-900 leading-tight">PrestoWorld Pro</p>
                <p className="text-[9.5px] text-slate-500">Nâng cấp để mở khóa tính năng</p>
              </div>
            </div>
            <button className="text-[10px] font-bold text-blue-700 hover:underline cursor-pointer">
              Nâng Cấp →
            </button>
          </div>

          <button
            onClick={onBackToMain}
            className="w-full py-1.5 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs"
          >
            <ArrowLeft className="w-3.5 h-3.5" /> Về Trang Chủ
          </button>
        </div>
      </aside>
    </>
  );
};