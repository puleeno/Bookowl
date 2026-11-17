import { Routes, Route, Navigate } from 'react-router-dom';
import { OwlRoyaltyPublicPage } from './OwlRoyaltyPublicPage';
import { OwlRoyaltyPublicDashboard } from './OwlRoyaltyPublicDashboard';
import { OwlRoyaltyPublicGifts } from './OwlRoyaltyPublicGifts';
import { OwlRoyaltyPublicRedemptions } from './OwlRoyaltyPublicRedemptions';
import { OwlRoyaltyPublicHistory } from './OwlRoyaltyPublicHistory';
import { OwlRoyaltyPublicProducts } from './OwlRoyaltyPublicProducts';
import { PublicLayout } from '../components/PublicLayout';
import { getPublicState } from './publicState';

/** Unknown path inside the storefront → back to its home page. */
function RedirectToHome() {
  const state = getPublicState();
  const slug = state?.slug || '';
  return <Navigate to={slug ? `/owlroyalty/${slug}` : '/'} replace />;
}

/**
 * The storefront route tree — shared by the browser bundle (wrapped in
 * BrowserRouter + hydrateRoot) and the SSR bundle (wrapped in StaticRouter),
 * so the HTML the server serves comes from exactly the same components the
 * client hydrates.
 */
export function PublicRoutes({ apiBase }: { apiBase: string }) {
  return (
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
  );
}
