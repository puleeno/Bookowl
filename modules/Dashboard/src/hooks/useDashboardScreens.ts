import { useState, useEffect, useCallback } from 'react';
import { lazy, ComponentType } from 'react';

interface DashboardScreen {
  id: string;
  title: string;
  icon?: string;
  position?: number;
  component?: string | null;
  componentUrl?: string | null; // Full URL to the module's screen bundle
  source?: string;
  settings?: Record<string, unknown>;
}

interface ScreenComponentMap {
  [screenId: string]: ComponentType<any>;
}

export function useDashboardScreens() {
  const [screens, setScreens] = useState<DashboardScreen[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [componentMap, setComponentMap] = useState<ScreenComponentMap>({});

  const fetchScreens = useCallback(async () => {
    try {
      setLoading(true);
      const response = await fetch('/api/admin/dashboard/screens');
      const data = await response.json();
      
      if (data.success && data.data) {
        setScreens(data.data);
      } else {
        setError(data.error || 'Failed to fetch screens');
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unknown error');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchScreens();
  }, [fetchScreens]);

  const loadModuleComponent = useCallback(async (screenId: string): Promise<ComponentType<any> | null> => {
    if (componentMap[screenId]) {
      return componentMap[screenId];
    }

    const screen = screens.find(s => s.id === screenId);
    if (!screen) {
      return null;
    }

    // If screen has a componentUrl (module asset URL), load from there
    if (screen.componentUrl) {
      try {
        const module = await import(
          /* @vite-ignore */
          screen.componentUrl
        ).then((m) => ({ default: m.default || m[Object.keys(m)[0]] }));
        
        const component = module.default;
        setComponentMap(prev => ({ ...prev, [screenId]: component }));
        return component;
      } catch (err) {
        console.error(`Failed to load screen component for ${screenId} from ${screen.componentUrl}:`, err);
        return null;
      }
    }

    // Fallback: try local component path (for core dashboard screens)
    if (screen.component) {
      try {
        const module = await import(
          /* @vite-ignore */
          `../components/pages/${screen.component}`
        ).then((m) => ({ default: m.default || m[Object.keys(m)[0]] }));
        
        const component = module.default;
        setComponentMap(prev => ({ ...prev, [screenId]: component }));
        return component;
      } catch (err) {
        console.error(`Failed to load local screen component for ${screenId}:`, err);
        return null;
      }
    }

    return null;
  }, [screens, componentMap]);

  const getScreenComponent = useCallback((screenId: string): ComponentType<any> | null => {
    // Synchronous check - return cached or null (async loading happens via loadModuleComponent)
    return componentMap[screenId] || null;
  }, [componentMap]);

  const preloadScreen = useCallback(async (screenId: string) => {
    if (componentMap[screenId]) return;
    await loadModuleComponent(screenId);
  }, [loadModuleComponent, componentMap]);

  const preloadAllScreens = useCallback(async () => {
    await Promise.all(
      screens
        .filter(s => s.componentUrl || s.component)
        .map(s => preloadScreen(s.id))
    );
  }, [screens, preloadScreen]);

  return {
    screens,
    loading,
    error,
    getScreenComponent,
    loadModuleComponent,
    preloadScreen,
    preloadAllScreens,
    refetch: fetchScreens,
  };
}