/**
 * State injected by the server-rendered shell (RoyaltyPublicController) as
 * window.__OWLROYALTY_PUBLIC__. Every storefront page reads identity and
 * royalty branding from here instead of re-fetching, so the first paint needs
 * no round-trip and guests render without a 401 dance.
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

export interface PublicState {
  slug: string;
  apiUrl: string;
  royalty: PublicRoyalty;
  user: PublicUser | null;
  customerPoints: Record<string, any> | null;
}

export function getPublicState(): PublicState | null {
  const state = (window as any).__OWLROYALTY_PUBLIC__;
  return state && state.slug ? (state as PublicState) : null;
}

/** Platform login, returning to the current storefront page afterwards. */
export function loginUrl(): string {
  const returnTo = window.location.pathname + window.location.search;
  return '/login?redirect=' + encodeURIComponent(returnTo);
}

export function logoutUrl(): string {
  return '/logout';
}
