import { renderToString } from 'react-dom/server';
import { StaticRouter } from 'react-router-dom/server';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { PublicRoutes } from './public/publicRoutes';
import { ToastProvider } from './components/Toast';

/**
 * Server-side renderer for the storefront — built by vite.config.ssr.ts into
 * modules/OwlRoyalty/dist-ssr/render.mjs and executed by Node
 * (scripts/ssr-render.mjs), which RoyaltyPublicController spawns per page
 * request to inline HTML into #owlroyalty-root.
 *
 * The state object is the exact JSON the shell also injects as
 * window.__OWLROYALTY_PUBLIC__, so what renderToString produces here is what
 * hydrateRoot will see on the client — same data, same components, same
 * markup.
 */
export function render(location: string, state: unknown): string {
  (globalThis as any).__OWLROYALTY_PUBLIC__ = state;

  const apiBase = (state as any)?.apiUrl || '/owlroyalty/api';

  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 30000,
        refetchOnWindowFocus: false,
        retry: 1,
      },
    },
  });

  return renderToString(
    <QueryClientProvider client={queryClient}>
      <ToastProvider>
        <StaticRouter location={location}>
          <PublicRoutes apiBase={apiBase} />
        </StaticRouter>
      </ToastProvider>
    </QueryClientProvider>,
  );
}
