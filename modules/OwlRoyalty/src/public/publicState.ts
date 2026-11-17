/**
 * State injected by the server-rendered shell (RoyaltyPublicController) as
 * window.__OWLROYALTY_PUBLIC__. Every storefront page reads identity and
 * royalty branding from here instead of re-fetching, so the first paint needs
 * no round-trip and guests render without a 401 dance.
 *
 * The same object is handed to the server-side renderer (Node renderToString)
 * through globalThis, so the HTML the shell serves and the client's first
 * render read identical values — that parity is what makes hydrateRoot safe.
 */

export interface PublicRoyalty {
  title: string;
  description: string;
  currency_label: string;
  currency_symbol: string;
  points_per_currency: number;
  min_redemption_points: number;
}

export interface PublicUser {
  id: string;
  name: string;
}

/** Per-page snapshot the shell computed in-process (same handlers as the APIs). */
export interface PublicInitialData {
  /** Home: featured gifts (sliced) + featured products. */
  gifts?: any[];
  products?: any[];
  /** Products page: list envelope + the search/pagination key it was built for. */
  total?: number;
  sites?: number;
  offset?: number;
  keyword?: string;
  /** Gifts page: full /customer/gifts payload. */
  royalty?: any;
  customer_points?: any;
  /** Auth pages: 'guest' | 'no-points' | 'ready' (+ payload when ready). */
  view?: 'guest' | 'no-points' | 'ready';
  data?: any;
  [key: string]: any;
}

export interface PublicState {
  slug: string;
  apiUrl: string;
  royalty: PublicRoyalty;
  user: PublicUser | null;
  customerPoints: Record<string, any> | null;
  /** Full request path (+query) — used for login redirects during SSR. */
  pathname?: string;
  /** Server clock in ms at render time — keeps relative-time text identical
   *  between the served HTML and the client's first render. */
  now?: number;
  initialData?: PublicInitialData | null;
}

/** window on the client, globalThis during server rendering. */
function runtime(): any {
  return typeof window !== 'undefined' ? window : globalThis;
}

export function getPublicState(): PublicState | null {
  const state = runtime().__OWLROYALTY_PUBLIC__;
  return state && state.slug ? (state as PublicState) : null;
}

/** The request path the shell was rendered for (SSR-safe location). */
export function currentPathname(): string {
  if (typeof window !== 'undefined') {
    return window.location.pathname + window.location.search;
  }
  return getPublicState()?.pathname || '/';
}

/**
 * Deterministic "now" for text like "2 giờ trước": during hydration both
 * sides must compute the same string, so prefer the server-issued clock.
 */
export function publicNow(): number {
  const now = getPublicState()?.now;
  return typeof now === 'number' ? now : Date.now();
}

/** Server-injected page snapshot (null when the shell fell back to CSR). */
export function getInitialData(): PublicInitialData | null {
  return getPublicState()?.initialData ?? null;
}

/** Platform login, returning to the current storefront page afterwards. */
export function loginUrl(): string {
  return '/login?redirect=' + encodeURIComponent(currentPathname());
}

export function logoutUrl(): string {
  return '/logout';
}
