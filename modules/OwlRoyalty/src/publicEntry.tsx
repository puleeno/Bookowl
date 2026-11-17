import { createRoot, hydrateRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { PublicRoutes } from './public/publicRoutes';
import { ToastProvider } from './components/Toast';

import './styles/global.css';

/**
 * Standalone storefront entry — loaded by the public shell
 * (RoyaltyPublicController) on /owlroyalty/{slug}[…].
 *
 * Separate from src/index.tsx (the admin/dashboard bundle): that one
 * externalises react/react-query and relies on globals the dashboard SPA
 * sets up, which don't exist on public pages. This bundle carries its own
 * React so the storefront renders standalone.
 *
 * Hybrid render: the shell server-renders the page into #owlroyalty-root
 * (Node renderToString spawned from PHP). When that markup is present we
 * hydrate it — React adopts the server DOM without re-rendering — otherwise
 * (SSR unavailable/failed) we fall back to a plain client render.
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

function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ToastProvider>
        <BrowserRouter>
          <PublicRoutes apiBase={apiBase} />
        </BrowserRouter>
      </ToastProvider>
    </QueryClientProvider>
  );
}

const container = document.getElementById('owlroyalty-root');
if (container) {
  if (container.hasChildNodes()) {
    hydrateRoot(container, <App />);
  } else {
    createRoot(container).render(<App />);
  }
}

export { App as PublicApp };
