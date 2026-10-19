import { useState, useEffect, useCallback } from 'react';
import { lazy, ComponentType } from 'react';

interface DashboardScreen {
  id: string;
  title: string;
  icon?: string;
  position?: number;
  component?: string | null;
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

  const getScreenComponent = useCallback((screenId: string): ComponentType<any> | null => {
    // Return cached component if available
    if (componentMap[screenId]) {
      return componentMap[screenId];
    }

    // Find screen definition
    const screen = screens.find(s => s.id === screenId);
    if (!screen || !screen.component) {
      return null;
    }

    // Dynamic import using Vite's import()
    // The component path should be relative to the components/pages directory
    const componentPath = screen.component;
    
    try {
      const module = await import(
        /* @vite-ignore */
        `../components/pages/${componentPath}`
      ).then((m) => ({ default: m.default || m[Object.keys(m)[0]] }));
      
      const component = module.default;
      setComponentMap(prev => ({ ...prev, [screenId]: component }));
      return component;
    } catch (err) {
      console.error(`Failed to load screen component for ${screenId}:`, err);
      return null;
    }
  }, [screens, componentMap]);

  const preloadScreen = useCallback(async (screenId: string) => {
    if (componentMap[screenId]) return;
    
    const screen = screens.find(s => s.id === screenId);
    if (!screen || !screen.component) return;

    try {
      const module = await import(
        /* @vite-ignore */
        `../components/pages/${screen.component}`
      ).then((m) => ({ default: m.default || m[Object.keys(m)[0]] }));
      
      setComponentMap(prev => ({ ...prev, [screenId]: module.default }));
    } catch (err) {
      console.error(`Failed to preload screen ${screenId}:`, err);
    }
  }, [screens, componentMap]);

  const preloadAllScreens = useCallback(async () => {
    await Promise.all(
      screens
        .filter(s => s.component)
        .map(s => preloadScreen(s.id))
    );
  }, [screens, preloadScreen]);

  return {
    screens,
    loading,
    error,
    getScreenComponent,
    preloadScreen,
    preloadAllScreens,
    refetch: fetchScreens,
  };
}