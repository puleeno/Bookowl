import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import { BrowserRouter, Routes, Route, Navigate, Outlet } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { OwlRoyaltyDashboard } from './screens/OwlRoyaltyDashboard';
import { OwlRoyaltyGifts } from './screens/OwlRoyaltyGifts';
import { OwlRoyaltyLinkedSites } from './screens/OwlRoyaltyLinkedSites';
import { OwlRoyaltyProductCredits } from './screens/OwlRoyaltyProductCredits';
import { OwlRoyaltyRedemptions } from './screens/OwlRoyaltyRedemptions';
import { OwlRoyaltyCustomers } from './screens/OwlRoyaltyCustomers';
import { OwlRoyaltyTiers } from './screens/OwlRoyaltyTiers';
import { OwlRoyaltyStatsWidget } from './widgets/OwlRoyaltyStatsWidget';
import { OwlRoyaltyShortcutsWidget } from './widgets/OwlRoyaltyShortcutsWidget';
import { OwlRoyaltyTransactions } from './screens/OwlRoyaltyTransactions';
import { OwlRoyaltyBookPressScreen } from './screens/OwlRoyaltyBookPressScreen';
import { OwlRoyaltyPublicPage } from './public/OwlRoyaltyPublicPage';
import { OwlRoyaltyPublicDashboard } from './public/OwlRoyaltyPublicDashboard';
import { OwlRoyaltyPublicGifts } from './public/OwlRoyaltyPublicGifts';
import { OwlRoyaltyPublicRedemptions } from './public/OwlRoyaltyPublicRedemptions';
import { OwlRoyaltyPublicHistory } from './public/OwlRoyaltyPublicHistory';
import { OwlRoyaltyPublicProducts } from './public/OwlRoyaltyPublicProducts';
import { PublicLayout } from './components/PublicLayout';
import { ToastProvider } from './components/Toast';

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

// The host Dashboard SPA renders __moduleScreens components directly — outside
// this module's own <App>, so there is no ToastProvider (or router) around
// them. Screens call context hooks such as useToast() at the top level, which
// throws without a provider, so every registered screen is wrapped here.
function withScreenProviders<P extends object>(Screen: ComponentType<P>) {
  return function ScreenWithProviders(props: P) {
    return (
      <ToastProvider>
        <Screen {...props} />
      </ToastProvider>
    );
  };
}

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
              <Route path="/owlroyalty/:slug/products" element={<OwlRoyaltyPublicProducts apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/points" element={<OwlRoyaltyPublicDashboard apiBase={apiBase} />} />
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

// Export screens for dynamic import by dashboard SPA
export { OwlRoyaltyDashboard } from './screens/OwlRoyaltyDashboard';
export { OwlRoyaltyGifts } from './screens/OwlRoyaltyGifts';
export { OwlRoyaltyLinkedSites } from './screens/OwlRoyaltyLinkedSites';
export { OwlRoyaltyProductCredits } from './screens/OwlRoyaltyProductCredits';
export { OwlRoyaltyRedemptions } from './screens/OwlRoyaltyRedemptions';
export { OwlRoyaltyCustomers } from './screens/OwlRoyaltyCustomers';
export { OwlRoyaltyTransactions } from './screens/OwlRoyaltyTransactions';
export { OwlRoyaltyBookPressScreen } from './screens/OwlRoyaltyBookPressScreen';

// Default export for dynamic import compatibility (like Accounting module)
export default OwlRoyaltyBookPressScreen;

// Mount if container exists
const container = document.getElementById('owlroyalty-root');
if (container) {
  createRoot(container).render(<App />);
}

// Register screens with the dashboard SPA's module-screen registry
// Main dashboard screens (non-prefixed)
const w = window as any;
w.__moduleScreens = w.__moduleScreens || {};
w.__moduleScreens['owlroyalty-dashboard'] = withScreenProviders(OwlRoyaltyDashboard);
w.__moduleScreens['owlroyalty-gifts'] = withScreenProviders(OwlRoyaltyGifts);
w.__moduleScreens['owlroyalty-linked-sites'] = withScreenProviders(OwlRoyaltyLinkedSites);
w.__moduleScreens['owlroyalty-product-credits'] = withScreenProviders(OwlRoyaltyProductCredits);
w.__moduleScreens['owlroyalty-redemptions'] = withScreenProviders(OwlRoyaltyRedemptions);
w.__moduleScreens['owlroyalty-customers'] = withScreenProviders(OwlRoyaltyCustomers);
w.__moduleScreens['owlroyalty-transactions'] = withScreenProviders(OwlRoyaltyTransactions);

// BookPress subsite dashboard screens — path-style id so the sidebar URL reads
// /bookpress/{siteId}/dashboard/owlroyalty/sites
w.__moduleScreens['owlroyalty/sites'] = withScreenProviders(OwlRoyaltyBookPressScreen);
w.__moduleScreens['bookpress-owlroyalty'] = withScreenProviders(OwlRoyaltyBookPressScreen);

// OwlRoyalty site owner dashboard screens (owlroyaltysite- prefixed) - 7 detailed screens
w.__moduleScreens['owlroyaltysite-dashboard'] = withScreenProviders(OwlRoyaltyDashboard);
w.__moduleScreens['owlroyaltysite-gifts'] = withScreenProviders(OwlRoyaltyGifts);
w.__moduleScreens['owlroyaltysite-linked-sites'] = withScreenProviders(OwlRoyaltyLinkedSites);
w.__moduleScreens['owlroyaltysite-product-credits'] = withScreenProviders(OwlRoyaltyProductCredits);
w.__moduleScreens['owlroyaltysite-redemptions'] = withScreenProviders(OwlRoyaltyRedemptions);
w.__moduleScreens['owlroyaltysite-customers'] = withScreenProviders(OwlRoyaltyCustomers);
w.__moduleScreens['owlroyaltysite-tiers'] = withScreenProviders(OwlRoyaltyTiers);
w.__moduleScreens['owlroyaltysite-transactions'] = withScreenProviders(OwlRoyaltyTransactions);

// Overview widgets for the site-scoped console — rendered by the Dashboard
// SPA's OverviewPage from window.__moduleWidgets (see OverviewPage.tsx).
// NOT wrapped in providers: widget components must use plain fetch/hooks.
w.__moduleWidgets = w.__moduleWidgets || {};
w.__moduleWidgets['OwlRoyaltyStats'] = OwlRoyaltyStatsWidget;
w.__moduleWidgets['OwlRoyaltyShortcuts'] = OwlRoyaltyShortcutsWidget;
window.dispatchEvent(new Event('presto:module-widgets-registered'));