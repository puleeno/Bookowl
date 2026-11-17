import React, { useState } from 'react';
import { useLocation, Outlet } from 'react-router-dom';
import { Gift, Home, Package, ShoppingBag, Clock, User, LogOut, ChevronDown, Menu, X, Boxes, LayoutDashboard } from 'lucide-react';
import { getPublicState, loginUrl, logoutUrl } from '../public/publicState';

function formatNumber(num: number): string {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}

interface PublicLayoutProps {
  children?: React.ReactNode;
}

export function PublicLayout({ children }: PublicLayoutProps) {
  const location = useLocation();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [userMenuOpen, setUserMenuOpen] = useState(false);

  const state = getPublicState();
  const pathParts = location.pathname.split('/').filter(Boolean);
  const slug = state?.slug || pathParts[1] || '';

  const royalty = state?.royalty || null;
  const user = state?.user || null;
  const customerPoints = state?.customerPoints || null;

  const navItems = [
    { path: `/owlroyalty/${slug}`, label: 'Trang chủ', icon: Home },
    { path: `/owlroyalty/${slug}/products`, label: 'Sản phẩm', icon: Boxes },
    { path: `/owlroyalty/${slug}/points`, label: 'Bảng điểm', icon: User, auth: true },
    { path: `/owlroyalty/${slug}/gifts`, label: 'Quà tặng', icon: Package },
    { path: `/owlroyalty/${slug}/redemptions`, label: 'Lịch sử đổi', icon: ShoppingBag, auth: true },
    { path: `/owlroyalty/${slug}/history`, label: 'Lịch sử giao dịch', icon: Clock, auth: true },
  ];

  return (
    <div className="min-h-screen bg-cream">
      <header className="bg-white border-b border-line sticky top-0 z-40">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex items-center justify-between h-16 gap-4">
            <div className="flex items-center gap-3 min-w-0">
              <button
                onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                className="lg:hidden p-2 text-muted hover:text-ink"
                aria-label="Mở menu"
              >
                {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
              </button>
              <a href={`/owlroyalty/${slug}`} className="flex items-center gap-2.5 min-w-0">
                <span className="w-9 h-9 rounded-full bg-forest text-white flex items-center justify-center shrink-0">
                  <Gift className="w-5 h-5" />
                </span>
                <span className="font-serif text-lg font-semibold text-ink truncate">
                  {royalty?.title || 'Royalty'}
                </span>
              </a>
            </div>

            <nav className="hidden lg:flex items-center gap-1">
              {navItems.map(item => {
                const isActive =
                  location.pathname === item.path ||
                  (item.path !== `/owlroyalty/${slug}` && location.pathname.startsWith(item.path + '/'));
                return (
                  <a
                    key={item.path}
                    href={item.path}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                      isActive ? 'bg-forest-soft text-forest' : 'text-muted hover:bg-sand hover:text-ink'
                    }`}
                  >
                    <span className="flex items-center gap-2">
                      <item.icon className="w-4 h-4" />
                      {item.label}
                    </span>
                  </a>
                );
              })}
            </nav>

            <div className="flex items-center gap-3 shrink-0">
              {/* Balance lives in the dropdown menu — no header chip. */}
              <div className="relative">
                <button
                  onClick={() => setUserMenuOpen(!userMenuOpen)}
                  className="flex items-center gap-2 p-1.5 pr-2.5 rounded-lg hover:bg-sand transition-colors"
                >
                  <span className="w-8 h-8 rounded-full bg-forest-soft text-forest flex items-center justify-center">
                    <User className="w-4 h-4" />
                  </span>
                  <span className="hidden lg:block text-sm font-medium text-ink max-w-[120px] truncate">
                    {user ? user.name || 'Tài khoản' : 'Tài khoản'}
                  </span>
                  <ChevronDown className="w-4 h-4 text-muted" />
                </button>

                {userMenuOpen && (
                  <>
                    <div className="fixed inset-0 z-40" onClick={() => setUserMenuOpen(false)} />
                    <div className="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-line py-1 z-50 animate-fade-in">
                      {user ? (
                        <>
                          <div className="px-4 py-3 border-b border-line">
                            <p className="text-sm font-semibold text-ink truncate">{user.name || 'Khách hàng'}</p>
                            <p className="text-xs text-muted truncate">{user.id}</p>
                            {customerPoints && (
                              <p className="text-xs font-semibold text-forest mt-1 tabular-nums">
                                {royalty?.currency_symbol} {formatNumber(customerPoints.current_points)}{' '}
                                {royalty?.currency_label}
                              </p>
                            )}
                          </div>
                          {state?.canManage && (
                            <a href={`/owlroyalty/${slug}/dashboard`} className="dropdown-item flex items-center gap-2">
                              <LayoutDashboard className="w-4 h-4" /> Dashboard
                            </a>
                          )}
                          <a href={`/owlroyalty/${slug}/points`} className="dropdown-item flex items-center gap-2">
                            <User className="w-4 h-4" /> Bảng điểm
                          </a>
                          <a href={`/owlroyalty/${slug}/redemptions`} className="dropdown-item flex items-center gap-2">
                            <ShoppingBag className="w-4 h-4" /> Lịch sử đổi
                          </a>
                          <a href={`/owlroyalty/${slug}/history`} className="dropdown-item flex items-center gap-2">
                            <Clock className="w-4 h-4" /> Lịch sử giao dịch
                          </a>
                          <hr className="my-1 border-line" />
                          <a
                            href={logoutUrl()}
                            className="dropdown-item dropdown-item-danger flex items-center gap-2"
                          >
                            <LogOut className="w-4 h-4" /> Đăng xuất
                          </a>
                        </>
                      ) : (
                        <>
                          <div className="px-4 py-3 border-b border-line text-center text-sm text-muted">
                            Đăng nhập để tích điểm & đổi quà
                          </div>
                          <div className="p-2">
                            <a
                              href={loginUrl()}
                              className="btn-primary w-full justify-center text-sm"
                            >
                              Đăng nhập
                            </a>
                          </div>
                        </>
                      )}
                    </div>
                  </>
                )}
              </div>
            </div>
          </div>
        </div>

        {mobileMenuOpen && (
          <div className="lg:hidden border-t border-line py-3 animate-slide-in bg-white">
            <nav className="flex flex-col gap-1 px-3">
              {navItems.map(item => (
                <a
                  key={item.path}
                  href={item.path}
                  onClick={() => setMobileMenuOpen(false)}
                  className={`px-4 py-3 rounded-lg text-sm font-medium transition-colors ${
                    location.pathname === item.path ? 'bg-forest-soft text-forest' : 'text-muted hover:bg-sand'
                  }`}
                >
                  <span className="flex items-center gap-3">
                    <item.icon className="w-5 h-5" />
                    {item.label}
                  </span>
                </a>
              ))}
            </nav>
          </div>
        )}
      </header>

      {/* Nested storefront routes render through the outlet; an explicitly
          passed children still wins (both entries render the same tree). */}
      <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">{children ?? <Outlet />}</main>
    </div>
  );
}
