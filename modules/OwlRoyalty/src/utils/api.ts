

export async function apiRequest(url: string, options: RequestInit = {}) {
  const response = await fetch(url, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...options.headers,
    },
    credentials: 'include',
  });

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(data.error || `Request failed with status ${response.status}`);
  }

  return data;
}

export function buildQueryParams(params: Record<string, any>): string {
  const searchParams = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      if (Array.isArray(value)) {
        value.forEach(v => searchParams.append(key, String(v)));
      } else {
        searchParams.set(key, String(value));
      }
    }
  });
  return searchParams.toString();
}

/**
 * API base of the OwlRoyalty screens.
 *
 * The BookPress sub-site shell injects a site-scoped namespace through
 * window.__OWLROYALTY_API_BASE__, otherwise the global namespace is used.
 * Screens mounted by the host Dashboard SPA receive no apiBase prop, so this
 * default keeps their requests on a real endpoint instead of a relative
 * "undefined/..." URL.
 */
export function defaultApiBase(): string {
  return (window as any).__OWLROYALTY_API_BASE__ || '/owlroyalty/api';
}
