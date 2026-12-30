export const DASHBOARD_BASE = '/dashboard';

const MARKETING_SUB_TABS = ['marketing', 'bookpress', 'promotions', 'events'];

const SCREEN_SEGMENT = /^[a-z0-9-]+$/i;

function dashboardBaseForPath(pathname: string): string {
  const siteDashboard =
    // Sub-site dashboards use the clean /dashboard on tenant hosts; on the
    // main host they use the canonical absolute origin (absolute URLs are
    // handled by window.location.origin comparisons elsewhere).
    pathname.match(/^(\/owlroyalty\/[^/]+\/(?:manage\/)?dashboard)(?:\/|$)/) ??
    // OwlRoyalty owner console: /owlroyalty/{slug}/dashboard (+ legacy alias
    // /owlroyalty/{slug}/manage/dashboard). Without this the console fell back
    // to '/dashboard', so every menu click pushed the MAIN dashboard URL.
    pathname.match(/^(\/owlroyalty\/[^/]+\/(?:manage\/)?dashboard)(?:\/|$)/);
  return siteDashboard?.[1] ?? DASHBOARD_BASE;
}

/** Extract the screen id from a dashboard path (`/dashboard/orders` → `orders`). */
export function screenFromPath(pathname: string, known?: Set<string>): string | null {
  const path = pathname.replace(/\/+$/, '') || '/';
  const base = dashboardBaseForPath(path);
  if (path === base) {
    if (base === DASHBOARD_BASE) return null;
    // OwlRoyalty console lands on the server-chosen screen (page.screenId —
    // 'overview'), so a bare base resolves to nothing here; only BookPress has
    // a built-in landing id.
    if (base.startsWith('/owlroyalty/')) return null;
    return 'bookpress-site-dashboard';
  }

  const prefix = base + '/';
  if (!path.startsWith(prefix)) {
    return null;
  }

  const rest = path.slice(prefix.length);
  // Path-style screen ids ("owlroyalty/sites") keep every segment, but only
  // when the whole remainder is a registered screen — otherwise fall back to
  // the first segment so unknown deep links behave like before.
  if (known?.has(rest)) {
    return rest;
  }

  const segment = rest.split('/')[0] ?? '';
  return SCREEN_SEGMENT.test(segment) ? segment : 'overview';
}

/** Path for a screen id (`overview` maps to the bare `/dashboard`). */
export function pathForScreen(screenId: string): string {
  const currentPath = typeof window === 'undefined' ? DASHBOARD_BASE : window.location.pathname;
  const base = dashboardBaseForPath(currentPath);
  if (screenId === '' || screenId === 'overview' || (base !== DASHBOARD_BASE && screenId === 'bookpress-site-dashboard')) {
    return base;
  }
  return `${base}/${screenId}`;
}

/** True when the id corresponds to a route the dashboard can render. */
export function isKnownScreen(screenId: string, known: Set<string>): boolean {
  return known.has(screenId) || MARKETING_SUB_TABS.includes(screenId);
}

/** Push the screen path onto the history stack (no reload). */
export function pushScreen(screenId: string): void {
  const path = pathForScreen(screenId);
  if (window.location.pathname !== path) {
    window.history.pushState(null, '', path);
  }
}

/** Replace the current history entry (used for redirecting unknown routes). */
export function replaceScreen(screenId: string): void {
  const path = pathForScreen(screenId);
  if (window.location.pathname !== path) {
    window.history.replaceState(null, '', path);
  }
}
