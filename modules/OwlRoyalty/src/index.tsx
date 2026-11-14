import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate, Outlet } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { OwlRoyaltyDashboard } from './screens/OwlRoyaltyDashboard';
import { OwlRoyaltyGifts } from './screens/OwlRoyaltyGifts';
import { OwlRoyaltyLinkedSites } from './screens/OwlRoyaltyLinkedSites';
import { OwlRoyaltyProductCredits } from './screens/OwlRoyaltyProductCredits';
import { OwlRoyaltyRedemptions } from './screens/OwlRoyaltyRedemptions';
import { OwlRoyaltyCustomers } from './screens/OwlRoyaltyCustomers';
import { OwlRoyaltyTransactions } from './screens/OwlRoyaltyTransactions';
import { OwlRoyaltyBookPressScreen } from './screens/OwlRoyaltyBookPressScreen';
import { OwlRoyaltyPublicPage } from './public/OwlRoyaltyPublicPage';
import { OwlRoyaltyPublicDashboard } from './public/OwlRoyaltyPublicDashboard';
import { OwlRoyaltyPublicGifts } from './public/OwlRoyaltyPublicGifts';
import { OwlRoyaltyPublicRedemptions } from './public/OwlRoyaltyPublicRedemptions';
import { OwlRoyaltyPublicHistory } from './public/OwlRoyaltyPublicHistory';
import { PublicLayout } from './components/PublicLayout';
import { ToastProvider } from './components/Toast';
import { registerModuleMenu, createMenuSection, createMenuGroup, createMenuItem } from '@prestoworld/menu-registry';
import './styles/global.css';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30000,
      refetchOnWindowFocus: false,
      retry: 1,
    },
  },
});

const apiBase = (window as any).__OWLROYALTY_API_BASE__ || '/owlroyalty/api';

function AdminLayout() {
  return (
    <div className="min-h-screen bg-gray-50">
      <header className="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-40">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex items-center justify-between h-16">
            <div className="flex items-center gap-4">
              <div className="w-8 h-8 bg-purple-600 rounded-lg flex items-center justify-center">
                <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                </svg>
              </div>
              <span className="text-xl font-bold text-gray-900">OwlRoyalty</span>
            </div>
            <nav className="hidden lg:flex items-center gap-4">
              <a href="#/owlroyalty-dashboard" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Dashboard</a>
              <a href="#/owlroyalty-gifts" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Quà tặng</a>
              <a href="#/owlroyalty-linked-sites" className="text-gray-600 hover:text-gray-900 text-sm font-medium">BookPress</a>
              <a href="#/owlroyalty-product-credits" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Tích điểm SP</a>
              <a href="#/owlroyalty-redemptions" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Đổi quà</a>
              <a href="#/owlroyalty-customers" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Khách hàng</a>
              <a href="#/owlroyalty-transactions" className="text-gray-600 hover:text-gray-900 text-sm font-medium">Giao dịch</a>
            </nav>
          </div>
        </div>
      </header>
      <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <Outlet />
      </main>
    </div>
  );
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ToastProvider>
        <BrowserRouter>
          <Routes>
            {/* Admin Dashboard Routes (main dashboard) */}
            <Route element={<AdminLayout />}>
              <Route path="/owlroyalty-dashboard" element={<OwlRoyaltyDashboard apiBase={apiBase} />} />
              <Route path="/owlroyalty-gifts" element={<OwlRoyaltyGifts apiBase={apiBase} />} />
              <Route path="/owlroyalty-linked-sites" element={<OwlRoyaltyLinkedSites apiBase={apiBase} />} />
              <Route path="/owlroyalty-product-credits" element={<OwlRoyaltyProductCredits apiBase={apiBase} />} />
              <Route path="/owlroyalty-redemptions" element={<OwlRoyaltyRedemptions apiBase={apiBase} />} />
              <Route path="/owlroyalty-customers" element={<OwlRoyaltyCustomers apiBase={apiBase} />} />
              <Route path="/owlroyalty-transactions" element={<OwlRoyaltyTransactions apiBase={apiBase} />} />
            </Route>

            {/* BookPress Subsite Dashboard Routes (same components, different URL prefix) */}
            <Route element={<AdminLayout />}>
              <Route path="/bookpress-owlroyalty-dashboard" element={<OwlRoyaltyDashboard apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-gifts" element={<OwlRoyaltyGifts apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-linked-sites" element={<OwlRoyaltyLinkedSites apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-product-credits" element={<OwlRoyaltyProductCredits apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-redemptions" element={<OwlRoyaltyRedemptions apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-customers" element={<OwlRoyaltyCustomers apiBase={apiBase} />} />
              <Route path="/bookpress-owlroyalty-transactions" element={<OwlRoyaltyTransactions apiBase={apiBase} />} />
            </Route>

            {/* Public Customer-Facing Routes */}
            <Route element={<PublicLayout />}>
              <Route path="/owlroyalty/:slug" element={<OwlRoyaltyPublicPage apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/dashboard" element={<OwlRoyaltyPublicDashboard apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/gifts" element={<OwlRoyaltyPublicGifts apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/redemptions" element={<OwlRoyaltyPublicRedemptions apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/history" element={<OwlRoyaltyPublicHistory apiBase={apiBase} />} />
            </Route>

            <Route path="*" element={<Navigate to="/owlroyalty-dashboard" replace />} />
          </Routes>
        </BrowserRouter>
      </ToastProvider>
    </QueryClientProvider>
  );
}

// Mount if container exists
const container = document.getElementById('owlroyalty-root');
if (container) {
  createRoot(container).render(<App />);
}

// Register screens with the dashboard SPA's module-screen registry for BookPress sub-site dashboard
const w = window as any;
w.__moduleScreens = w.__moduleScreens || {};
w.__moduleScreens['bookpress-owlroyalty'] = OwlRoyaltyBookPressScreen;
w.__moduleScreens['bookpress-owlroyalty-dashboard'] = OwlRoyaltyDashboard;
w.__moduleScreens['bookpress-owlroyalty-gifts'] = OwlRoyaltyGifts;
w.__moduleScreens['bookpress-owlroyalty-linked-sites'] = OwlRoyaltyLinkedSites;
w.__moduleScreens['bookpress-owlroyalty-product-credits'] = OwlRoyaltyProductCredits;
w.__moduleScreens['bookpress-owlroyalty-redemptions'] = OwlRoyaltyRedemptions;
w.__moduleScreens['bookpress-owlroyalty-customers'] = OwlRoyaltyCustomers;
w.__moduleScreens['bookpress-owlroyalty-transactions'] = OwlRoyaltyTransactions;

// Register OwlRoyalty menus for the Seller Center dashboard (Level 1 & 2)
registerModuleMenu({
  sections: [
    createMenuSection({
      id: 'marketing',
      title: 'Marketing',
      priority: 80,
      groups: [
        createMenuGroup({
          id: 'owlroyalty',
          label: 'Tích Điểm & Đổi Quà',
          icon: 'Gift',
          screenId: 'owlroyalty-dashboard',
          priority: 70,
          items: [
            createMenuItem({
              id: 'owlroyalty-dashboard',
              screenId: 'owlroyalty-dashboard',
              label: 'Tổng quan Royalty',
              icon: 'Gift',
              url: '#/owlroyalty-dashboard',
              priority: 71,
            }),
            createMenuItem({
              id: 'owlroyalty-gifts',
              screenId: 'owlroyalty-gifts',
              label: 'Quà Tặng & Đổi Quà',
              icon: 'Package',
              url: '#/owlroyalty-gifts',
              priority: 72,
            }),
            createMenuItem({
              id: 'owlroyalty-linked-sites',
              screenId: 'owlroyalty-linked-sites',
              label: 'BookPress Liên Kết',
              icon: 'Link',
              url: '#/owlroyalty-linked-sites',
              priority: 73,
            }),
            createMenuItem({
              id: 'owlroyalty-product-credits',
              screenId: 'owlroyalty-product-credits',
              label: 'Cấu Hình Tích Điểm Sản Phẩm',
              icon: 'Settings',
              url: '#/owlroyalty-product-credits',
              priority: 74,
            }),
            createMenuItem({
              id: 'owlroyalty-redemptions',
              screenId: 'owlroyalty-redemptions',
              label: 'Quản Lý Đổi Quà',
              icon: 'ShoppingBag',
              url: '#/owlroyalty-redemptions',
              priority: 75,
            }),
            createMenuItem({
              id: 'owlroyalty-customers',
              screenId: 'owlroyalty-customers',
              label: 'Khách Hàng & Điểm',
              icon: 'Users',
              url: '#/owlroyalty-customers',
              priority: 76,
            }),
            createMenuItem({
              id: 'owlroyalty-transactions',
              screenId: 'owlroyalty-transactions',
              label: 'Lịch Sử Giao Dịch',
              icon: 'Activity',
              url: '#/owlroyalty-transactions',
              priority: 77,
            }),
          ],
        }),
      ],
    }),
  ],
});