/**
 * Public (clean) URL helpers for BookPress dashboard screens.
 *
 * The browser never sees the internal /bookpress/{siteId} routing prefix:
 * on a tenant host every URL is root-relative (/api/…, /dashboard, /cart),
 * while on bookowl.org the injected state carries the site's canonical
 * absolute origin (https://sachcugiare.vn or https://{siteId}.bookowl.org).
 */
export function bpSiteState(): any {
  return (typeof window !== 'undefined' && (window as any).__BOOKPRESS_SITE__) || {};
}

/** Base URL of the site's clean API namespace (`/api` or `https://tenant/api`). */
export function bpApiBase(): string {
  const state = bpSiteState();
  const fromState = state?.apiUrl;
  if (typeof fromState === 'string' && fromState !== '') {
    return fromState.replace(/\/+$/, '');
  }
  return '/api';
}

/** Build a clean API URL, e.g. bpApiUrl('/catalog/products'). */
export function bpApiUrl(path: string): string {
  return bpApiBase() + (path ? '/' + path.replace(/^\/+/, '') : '');
}

/**
 * Absolute public API URL, required by external OAuth providers and webhooks
 * (Nhanh.vn returnLink, Facebook Valid OAuth Redirect URIs).
 */
export function bpAbsoluteApiUrl(path: string): string {
  const base = typeof window !== 'undefined' && window.location.origin
    ? window.location.origin
    : 'http://localhost';
  return new URL(bpApiUrl(path), base).toString();
}

/** Canonical public origin of the sub-site (never the internal prefix). */
export function bpOrigin(): string {
  const state = bpSiteState();
  const fromState = state?.storefrontUrl;
  if (typeof fromState === 'string' && /^https?:\/\//i.test(fromState)) {
    return fromState.replace(/\/+$/, '');
  }
  return typeof window !== 'undefined' ? window.location.origin : '';
}

/** Build a clean storefront URL, e.g. bpStorefrontUrl('/product/abc'). */
export function bpStorefrontUrl(path = ''): string {
  const base = bpOrigin();
  return base + (path ? '/' + path.replace(/^\/+/, '') : '');
}
