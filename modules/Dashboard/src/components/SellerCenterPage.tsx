import React, { useState, useMemo, useEffect, useCallback, lazy, Suspense } from 'react';
import type { ComponentType } from 'react';
import type { InitialState, SubsystemNavItem } from '../types';
import { resolveSubsystemIcon } from '../nav/subsystemIcons';
import { screenFromPath, pathForScreen, pushScreen, replaceScreen, isKnownScreen } from '../router';
import { SellerCenterHeader } from './SellerCenterHeader';
import { SellerCenterSidebar } from './SellerCenterSidebar';
import { getScreenComponent, GenericScreen } from '../screens';

const MarketingPage = lazy(() =>
  import('./pages/MarketingPage').then((m) => ({ default: m.MarketingPage })),
);

interface SellerCenterPageProps {
  initialState: InitialState;
  onBackToMain: () => void;
}

const ScreenLoader = () => (
  <div className="flex items-center justify-center h-64 text-slate-400 text-xs font-bold animate-pulse">
    Đang tải chức năng…
  </div>
);

export const SellerCenterPage: React.FC<SellerCenterPageProps> = ({
  initialState,
  onBackToMain,
}) => {
  const [activeTab, setActiveTab] = useState<string>(initialState.page.screenId || 'overview');
  const [marketingSubTab, setMarketingSubTab] = useState<'bookpress' | 'promotions' | 'events'>('bookpress');
  const [showMobileMoreMenu, setShowMobileMoreMenu] = useState(false);

  // Module screens loaded on demand via each screen's componentUrl
  // (see SpaController::dashboardScreens → getModuleComponentUrl).
  const [moduleComponents, setModuleComponents] = useState<Record<string, ComponentType<any>>>({});
  const [moduleFailed, setModuleFailed] = useState<Record<string, boolean>>({});

  const loadModuleScreen = useCallback(
    async (screenId: string): Promise<ComponentType<any> | null> => {
      const screen = initialState.screens.find((s) => s.id === screenId);
      if (!screen?.componentUrl) return null;
      try {
        const mod: any = await import(/* @vite-ignore */ screen.componentUrl);
        // Module bundles (IIFE, react-family external) publish their
        // screen-id map on window.__moduleScreens at eval time; ES-module
        // builds expose it as `default` on the namespace instead.
        const published = (window as any).__moduleScreens?.[screenId];
        const raw =
          (mod?.default && typeof mod.default === 'object' ? mod.default : null) ??
          (window as any).EcommerceScreens ??
          mod;
        const map = raw?.default && typeof raw.default === 'object' ? raw.default : raw;
        const component =
          published ??
          (typeof map === 'object' ? map[screenId] : undefined) ??
          (typeof raw === 'object' ? raw[screenId] : undefined) ??
          (typeof mod?.default === 'function' ? mod.default : undefined);
        if (typeof component === 'function') {
          setModuleComponents((prev) => ({ ...prev, [screenId]: component }));
          return component;
        }
        console.error(
          `Module bundle loaded but screen "${screenId}" is not exported (url: ${screen.componentUrl}, keys: ` +
            `${Object.keys((window as any).__moduleScreens ?? {}).join(',') || 'none'})`,
        );
      } catch (err) {
        console.error(`Failed to load module screen "${screenId}" from ${screen.componentUrl}:`, err);
      }
      setModuleFailed((prev) => ({ ...prev, [screenId]: true }));
      return null;
    },
    [initialState.screens],
  );

  useEffect(() => {
    if (getScreenComponent(activeTab)) return;
    if (moduleComponents[activeTab] || moduleFailed[activeTab]) return;
    const screen = initialState.screens.find((s) => s.id === activeTab);
    if (screen?.componentUrl) {
      void loadModuleScreen(activeTab);
    }
  }, [activeTab, initialState.screens, moduleComponents, moduleFailed, loadModuleScreen]);

  const merchantNav = useMemo(
    () =>
      (initialState.subsystems ?? []).map((sub: SubsystemNavItem) => ({
        id: sub.screenId ?? sub.id,
        label: sub.label,
        subLabel: sub.subLabel ?? '',
        icon: resolveSubsystemIcon(sub.icon),
        items: (sub.items ?? []).map((child) => ({
          id: child.screenId ?? child.id,
          label: child.label,
          icon: resolveSubsystemIcon(child.icon),
        })),
      })),
    [initialState.subsystems],
  );

  // Route table built from backend state: subsystems + registered screens + menu items
  const knownScreens = useMemo(() => {
    const ids = new Set<string>();
    ids.add('overview');
    for (const sub of initialState.subsystems ?? []) {
      const id = sub.screenId ?? sub.id;
      if (id) ids.add(id);
    }
    for (const screen of initialState.screens) {
      if (screen.id) ids.add(screen.id);
    }
    const collect = (items?: { id?: string; screenId?: string; items?: unknown[] }[]) => {
      for (const item of items ?? []) {
        const id = item.screenId ?? item.id;
        if (id) ids.add(id);
        collect(item.items as { id?: string; screenId?: string; items?: unknown[] }[] | undefined);
      }
    };
    for (const section of initialState.menuSections) {
      collect(section.items);
    }
    return ids;
  }, [initialState]);

  const navigateTo = (tabId: string) => {
    // inventory-movements moved into the inventory screen's PNK tab
    if (tabId === 'inventory-movements') {
      setActiveTab('inventory');
      const url = `${pathForScreen('inventory')}?tab=pnk`;
      if (window.location.pathname + window.location.search !== url) {
        window.history.pushState(null, '', url);
      }
      return;
    }
    if (!isKnownScreen(tabId, knownScreens)) {
      setActiveTab('overview');
      replaceScreen('overview');
      return;
    }
    setActiveTab(tabId);
    pushScreen(tabId);
  };

  // Browser back/forward navigation
  useEffect(() => {
    const onPopState = () => {
      const screenId = screenFromPath(window.location.pathname);
      if (screenId !== null && !isKnownScreen(screenId, knownScreens)) {
        setActiveTab('overview');
        replaceScreen('overview');
        return;
      }
      setActiveTab(screenId ?? 'overview');
    };

    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  }, [knownScreens]);

  // Redirect direct loads of unknown screens back to the overview
  useEffect(() => {
    const screenId = screenFromPath(window.location.pathname);
    if (screenId !== null && !isKnownScreen(screenId, knownScreens)) {
      setActiveTab('overview');
      replaceScreen('overview');
    }
  }, [knownScreens]);

  // Redirect direct loads of /dashboard/inventory-movements into the inventory screen's PNK tab
  useEffect(() => {
    const screenId = screenFromPath(window.location.pathname);
    if (screenId === 'inventory-movements') {
      const url = `${pathForScreen('inventory')}?tab=pnk`;
      if (window.location.pathname + window.location.search !== url) {
        replaceScreen('inventory');
        window.history.replaceState(null, '', url);
      }
      setActiveTab('inventory');
    }
  }, [knownScreens]);

  const isTabActive = (tabId: string) => {
    if (tabId === 'marketing') {
      return activeTab === 'marketing' || activeTab === 'bookpress' || activeTab === 'promotions' || activeTab === 'events';
    }
    return activeTab === tabId;
  };

  const handleSelectNavTab = (tabId: string) => {
    if (tabId === 'marketing') {
      navigateTo('marketing');
      if (activeTab !== 'bookpress' && activeTab !== 'promotions' && activeTab !== 'events') {
        setMarketingSubTab('bookpress');
      }
      return;
    }
    navigateTo(tabId);
  };

  const handleSelectScreen = (screenId: string) => {
    navigateTo(screenId);
  };

  const handleMobileMoreClick = (tabId: string) => {
    handleSelectNavTab(tabId);
    setShowMobileMoreMenu(false);
  };

  const renderPageContent = () => {
    if (
      activeTab === 'marketing' ||
      activeTab === 'bookpress' ||
      activeTab === 'promotions' ||
      activeTab === 'events'
    ) {
      return (
        <MarketingPage
          subTab={activeTab === 'marketing' ? marketingSubTab : (activeTab as 'bookpress' | 'promotions' | 'events')}
          onSubTabChange={setMarketingSubTab}
        />
      );
    }

    const screen = initialState.screens.find((s) => s.id === activeTab);
    const LocalComponent = getScreenComponent(activeTab);
    const ModuleComponent = moduleComponents[activeTab];
    const Component = LocalComponent ?? ModuleComponent;

    if (!Component) {
      // Module screen with a componentUrl: show the loader while it streams in.
      if (screen?.componentUrl && !moduleFailed[activeTab]) {
        return <ScreenLoader />;
      }
      return (
        <GenericScreen
          screenId={activeTab}
          title={screen?.title ?? activeTab}
          widgets={initialState.widgets}
          screens={initialState.screens}
          menuSections={initialState.menuSections}
          user={initialState.user}
          settings={screen?.settings}
          onNavigate={navigateTo}
        />
      );
    }

    return (
      <Component
        screenId={activeTab}
        title={screen?.title ?? activeTab}
        widgets={initialState.widgets}
        screens={initialState.screens}
        menuSections={initialState.menuSections}
        user={initialState.user}
        settings={screen?.settings}
        onNavigate={navigateTo}
      />
    );
  };

  return (
    <div className="min-h-screen bg-slate-100 flex flex-col font-sans transition-colors animate-in fade-in duration-200 overflow-x-hidden">
      <SellerCenterHeader
        onBackToMain={onBackToMain}
        activeTab={activeTab}
        onTabChange={handleSelectNavTab}
        user={initialState.user}
        pageTitle={initialState.page.title}
      />

      <div className="flex-1 flex flex-col md:flex-row overflow-hidden">
        <SellerCenterSidebar
          activeTab={activeTab}
          onTabChange={handleSelectNavTab}
          navItems={merchantNav}
          isTabActive={isTabActive}
          coreSections={initialState.menuSections}
          onSelectScreen={handleSelectScreen}
          showMobileMoreMenu={showMobileMoreMenu}
          setShowMobileMoreMenu={setShowMobileMoreMenu}
          onBackToMain={onBackToMain}
          mobileMoreClick={handleMobileMoreClick}
        />

        <main className="flex-1 overflow-y-auto p-3 sm:p-4 md:p-6 pb-24 md:pb-6 bg-slate-50/50">
          <Suspense fallback={<ScreenLoader />}>{renderPageContent()}</Suspense>
        </main>
      </div>
    </div>
  );
};
