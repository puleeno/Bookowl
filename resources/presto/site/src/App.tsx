import { createSignal, onMount, onCleanup, Switch, Match } from 'solid-js';
import { FeedIsland } from './components/FeedIsland.tsx';
import {
  INITIAL_POSTS,
  FEATURED_BOOKS,
  POPULAR_CATEGORIES,
  TRENDING_HASHTAGS,
} from './data/mockData';
import type { Post, BookDetail, TabType } from './types';

/**
 * Hybrid SSR/CSR App — renders ONLY the dynamic content area.
 *
 * PHP SSR renders: Navbar, Header, Sidebar, Quick Stats, Greeting (the shell).
 * This SolidJS app mounts into #csr-app and renders:
 *   - Feed posts (CSR, with infinite scroll)
 *   - Client-side navigation between tabs (home, reviews, store, clubs, …)
 *
 * The SSR HTML serves as the initial fast paint; SolidJS hydrates and takes
 * over interactivity + navigation without full page reloads.
 */
export default function App() {
  const [activeTab, setActiveTab] = createSignal<TabType>('home');

  onMount(() => {
    const onHashChange = () => {
      const hash = window.location.hash.replace(/^#\//, '');
      const tabMap: Record<string, TabType> = {
        home: 'home', reviews: 'reviews', store: 'store',
        clubs: 'clubs', auction: 'auction', messages: 'messages', profile: 'profile',
      };
      if (hash && tabMap[hash]) {
        setActiveTab(tabMap[hash]);
      }
    };
    window.addEventListener('hashchange', onHashChange);
    onCleanup(() => window.removeEventListener('hashchange', onHashChange));

    // Handle initial hash
    const initial = window.location.hash.replace(/^#\//, '');
    const tabMap: Record<string, TabType> = {
      home: 'home', reviews: 'reviews', store: 'store',
      clubs: 'clubs', auction: 'auction', messages: 'messages', profile: 'profile',
    };
    if (initial && tabMap[initial]) {
      setActiveTab(tabMap[initial]);
    }
  });

  const goTo = (tab: TabType) => {
    setActiveTab(tab);
    window.location.hash = `#/${tab}`;
  };

  return (
    <div id="csr-app" class="space-y-4">
      <Switch>
        <Match when={activeTab() === 'home'}>
          <FeedIsland
            initialPosts={INITIAL_POSTS as Post[]}
            initialBooks={FEATURED_BOOKS as BookDetail[]}
            activeTab="home"
            onTabChange={goTo}
            apiBase="/api"
          />
        </Match>
        <Match when={true}>
          <div class="text-center py-12 text-slate-500">
            <h2 class="text-xl font-bold text-slate-900 mb-2">
              {String(activeTab()).charAt(0).toUpperCase() + String(activeTab()).slice(1)}
            </h2>
            <p>Trang này đang được phát triển</p>
          </div>
        </Match>
      </Switch>
    </div>
  );
}
