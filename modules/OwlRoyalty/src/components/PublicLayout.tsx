import React, { useState, useEffect } from 'react';
import { Outlet, useNavigate, useLocation } from 'react-router-dom';
import { Gift, Home, Package, ShoppingBag, Clock, User, LogOut, ChevronDown, ChevronUp, Menu, X } from 'lucide-react';

interface PublicLayoutProps {
  children: React.ReactNode;
}

export function PublicLayout({ children }: PublicLayoutProps) {
  const navigate = useNavigate();
  const location = useLocation();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [userMenuOpen, setUserMenuOpen] = useState(false);
  const [royalty, setRoyalty] = useState<any>(null);
  const [customer, setCustomer] = useState<any>(null);

  useEffect(() => {
    const pathParts = location.pathname.split('/').filter(Boolean);
    const slug = pathParts[1];
    if (slug) {
      fetch(`/owlroyalty/api/context/${slug}`)
        .then(r => r.json())
        .then(data => { if (data.royalty) setRoyalty(data.royalty); })
        .catch(() => {});
    }
  }, [location.pathname]);

  const pathParts = location.pathname.split('/').filter(Boolean);
  const slug = pathParts[1];
  const currentPage = pathParts[2] || 'home';

  const navItems = [
    { path: `/owlroyalty/${slug}`, label: 'Trang chủ', icon: Home },
    { path: `/owlroyalty/${slug}/dashboard`, label: 'Bảng điểm', icon: User, auth: true },
    { path: `/owlroyalty/${slug}/gifts`, label: 'Quà tặng', icon: Package },
    { path: `/owlroyalty/${slug}/redemptions`, label: 'Lịch sử đổi', icon: ShoppingBag, auth: true },
    { path: `/owlroyalty/${slug}/history`, label: 'Lịch sử giao dịch', icon: Clock, auth: true },
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      <header className="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-40">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex items-center justify-between h-16">
            <div className="flex items-center gap-4">
              <button onClick={() => setMobileMenuOpen(!mobileMenuOpen)} className="lg:hidden p-2 text-gray-500 hover:text-gray-700">
                {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
              </button>
              <Link to={`/owlroyalty/${slug}`} className="flex items-center gap-2">
                <Gift className="w-8 h-8 text-purple-600" />
                <span className="text-xl font-bold text-gray-900">{royalty?.title || 'Royalty'}</span>
              </Link>
            </div>

            <nav className="hidden lg:flex items-center gap-1">
              {navItems.map(item => {
                const isActive = location.pathname === item.path || (item.path !== `/owlroyalty/${slug}` && location.pathname.startsWith(item.path + '/'));
                return (
                  <Link
                    key={item.path}
                    to={item.path}
                    className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
                      isActive
                        ? 'bg-purple-50 text-purple-700'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'
                    }`}
                  >
                    <span className="flex items-center gap-2">
                      <item.icon className="w-4 h-4" />
                      {item.label}
                    </span>
                  </Link>
                );
              })}
            </nav>

            <div className="flex items-center gap-4">
              {royalty && customer && (
                <div className="hidden lg:flex items-center gap-3 px-3 py-1 bg-purple-50 rounded-lg">
                  <span className="text-sm text-purple-700 font-medium">
                    {royalty.currency_symbol} {formatNumber(customer.current_points)} {royalty.currency_label}
                  </span>
                </div>
              )}

              <div className="relative">
                <button
                  onClick={() => setUserMenuOpen(!userMenuOpen)}
                  className="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-100"
                >
                  <div className="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center">
                    <User className="w-5 h-5 text-purple-600" />
                  </div>
                  <span className="hidden lg:block text-sm font-medium text-gray-700">Tài khoản</span>
                  <ChevronDown className="w-4 h-4 text-gray-500" />
                </button>

                {userMenuOpen && (
                  <div className="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50 animate-fade-in">
                    {customer ? (
                      <>
                        <div className="px-4 py-3 border-b border-gray-100">
                          <p className="text-sm font-medium text-gray-900">{customer.customer_name || 'Khách hàng'}</p>
                          <p className="text-xs text-gray-500">{customer.customer_external_id}</p>
                          <p className="text-xs text-purple-600 mt-1">{royalty?.currency_symbol} {formatNumber(customer.current_points)} {royalty?.currency_label}</p>
                        </div>
                        <Link to={`/owlroyalty/${slug}/dashboard`} className="dropdown-item flex items-center gap-2">
                          <User className="w-4 h-4" /> Bảng điểm
                        </Link>
                        <Link to={`/owlroyalty/${slug}/redemptions`} className="dropdown-item flex items-center gap-2">
                          <ShoppingBag className="w-4 h-4" /> Lịch sử đổi
                        </Link>
                        <Link to={`/owlroyalty/${slug}/history`} className="dropdown-item flex items-center gap-2">
                          <Clock className="w-4 h-4" /> Lịch sử giao dịch
                        </Link>
                        <hr className="my-1 border-gray-100" />
                        <button className="dropdown-item dropdown-item-danger flex items-center gap-2 w-full text-left" onClick={() => { /* logout */ }}>
                          <LogOut className="w-4 h-4" /> Đăng xuất
                        </button>
                      </>
                    ) : (
                      <>
                        <div className="px-4 py-3 border-b border-gray-100 text-center text-sm text-gray-500">Chưa đăng nhập</div>
                        <button className="dropdown-item flex items-center gap-2 w-full justify-center bg-purple-600 text-white hover:bg-purple-700" onClick={() => { /* login */ }}>
                          <LogOut className="w-4 h-4" /> Đăng nhập
                        </button>
                      </>
                    )}
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>

        {mobileMenuOpen && (
          <div className="lg:hidden border-t border-gray-200 py-4 animate-slide-in">
            <nav className="flex flex-col gap-1">
              {navItems.map(item => (
                <Link
                  key={item.path}
                  to={item.path}
                  onClick={() => setMobileMenuOpen(false)}
                  className={`px-4 py-3 rounded-lg text-sm font-medium transition-colors ${
                    location.pathname === item.path ? 'bg-purple-50 text-purple-700' : 'text-gray-600 hover:bg-gray-100'
                  }`}
                >
                  <span className="flex items-center gap-3">
                    <item.icon className="w-5 h-5" />
                    {item.label}
                  </span>
                </Link>
              ))}
            </nav>
          </div>
        )}
      </header>

      <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {children}
      </main>
    </div>
  );
}

function formatNumber(num: number): string {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}

function Link({ to, children, className, onClick, ...props }: any) {
  return (
    <a href={to} className={className} onClick={e => { e.preventDefault(); window.history.pushState({}, '', to); onClick?.(e); }} {...props}>
      {children}
    </a>
  );
}