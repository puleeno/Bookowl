import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { OwlRoyaltyPublicPage } from './public/OwlRoyaltyPublicPage';
import { OwlRoyaltyPublicDashboard } from './public/OwlRoyaltyPublicDashboard';
import { OwlRoyaltyPublicGifts } from './public/OwlRoyaltyPublicGifts';
import { OwlRoyaltyPublicRedemptions } from './public/OwlRoyaltyPublicRedemptions';
import { OwlRoyaltyPublicHistory } from './public/OwlRoyaltyPublicHistory';
import { OwlRoyaltyPublicProducts } from './public/OwlRoyaltyPublicProducts';
import { PublicLayout } from './components/PublicLayout';
import { ToastProvider } from './components/Toast';
import { getPublicState } from './public/publicState';

import './styles/global.css';

/**
 * Standalone storefront entry — loaded by the public shell
 * (RoyaltyPublicController) on /owlroyalty/{slug}[…].
 *
 * Separate from src/index.tsx (the admin/dashboard bundle): that one
 * externalises react/react-query and relies on globals the dashboard SPA
 * sets up, which don't exist on public pages. This bundle carries its own
 * React so the storefront renders standalone.
 */

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30000,
      refetchOnWindowFocus: false,
      retry: 1,
    },
  },
});

const apiBase = (window as any).__OWLROYALTY_PUBLIC__?.apiUrl || '/owlroyalty/api';

/** Unknown path inside the storefront → back to its home page. */
function RedirectToHome() {
  const state = getPublicState();
  const slug = state?.slug || '';
  return <Navigate to={slug ? `/owlroyalty/${slug}` : '/'} replace />;
}

export function PublicApp() {
  return (
    <QueryClientProvider client={queryClient}>
      <ToastProvider>
        <BrowserRouter>
          <Routes>
            <Route element={<PublicLayout />}>
              <Route path="/owlroyalty/:slug" element={<OwlRoyaltyPublicPage apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/products" element={<OwlRoyaltyPublicProducts apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/dashboard" element={<OwlRoyaltyPublicDashboard apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/gifts" element={<OwlRoyaltyPublicGifts apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/redemptions" element={<OwlRoyaltyPublicRedemptions apiBase={apiBase} />} />
              <Route path="/owlroyalty/:slug/history" element={<OwlRoyaltyPublicHistory apiBase={apiBase} />} />
            </Route>
            <Route path="*" element={<RedirectToHome />} />
          </Routes>
        </BrowserRouter>
      </ToastProvider>
    </QueryClientProvider>
  );
}

const container = document.getElementById('owlroyalty-root');
if (container) {
  createRoot(container).render(<PublicApp />);
}
