import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { OwlRoyaltyDashboard } from './screens/OwlRoyaltyDashboard';
import { OwlRoyaltyGifts } from './screens/OwlRoyaltyGifts';
import { OwlRoyaltyLinkedSites } from './screens/OwlRoyaltyLinkedSites';
import { OwlRoyaltyProductCredits } from './screens/OwlRoyaltyProductCredits';
import { OwlRoyaltyRedemptions } from './screens/OwlRoyaltyRedemptions';
import { OwlRoyaltyCustomers } from './screens/OwlRoyaltyCustomers';
import { OwlRoyaltyTransactions } from './screens/OwlRoyaltyTransactions';
import { OwlRoyaltyPublicPage } from './public/OwlRoyaltyPublicPage';
import { OwlRoyaltyPublicDashboard } from './public/OwlRoyaltyPublicDashboard';
import { OwlRoyaltyPublicGifts } from './public/OwlRoyaltyPublicGifts';
import { OwlRoyaltyPublicRedemptions } from './public/OwlRoyaltyPublicRedemptions';
import { OwlRoyaltyPublicHistory } from './public/OwlRoyaltyPublicHistory';
import { AdminLayout } from '../Dashboard/src/components/AdminLayout';
import { PublicLayout } from './components/PublicLayout';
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

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <BrowserRouter>
        <Routes>
          {/* Admin Dashboard Routes */}
          <Route element={<AdminLayout />}>
            <Route path="/owlroyalty-dashboard" element={<OwlRoyaltyDashboard apiBase={apiBase} />} />
            <Route path="/owlroyalty-gifts" element={<OwlRoyaltyGifts apiBase={apiBase} />} />
            <Route path="/owlroyalty-linked-sites" element={<OwlRoyaltyLinkedSites apiBase={apiBase} />} />
            <Route path="/owlroyalty-product-credits" element={<OwlRoyaltyProductCredits apiBase={apiBase} />} />
            <Route path="/owlroyalty-redemptions" element={<OwlRoyaltyRedemptions apiBase={apiBase} />} />
            <Route path="/owlroyalty-customers" element={<OwlRoyaltyCustomers apiBase={apiBase} />} />
            <Route path="/owlroyalty-transactions" element={<OwlRoyaltyTransactions apiBase={apiBase} />} />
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
    </QueryClientProvider>
  );
}

// Mount if container exists
const container = document.getElementById('owlroyalty-root');
if (container) {
  createRoot(container).render(<App />);
}