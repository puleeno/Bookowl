import { createSignal, For, Show, Switch, Match, lazy, Suspense, onMount, onCleanup, type Component } from 'solid-js';
import { LayoutDashboard, FileText, Puzzle, Settings, Palette, Plus, Globe, Bell, ExternalLink, Sparkles, X, Check, Upload, ImageIcon } from 'lucide-solid';
import { WPPost, WPPlugin, WPTheme, WPActivity, WPToast, AdminInitialState, AdminMenuItem, AdminMenuSection, AdminBarItem, DashboardWidgetDefinition } from './types';
import { fetchPosts, fetchPlugins, fetchThemes, fetchActivities, fetchStats, type DashboardStats } from './api';

const DashboardPage = lazy(() => import('./pages/DashboardPage'));
const PostsPage = lazy(() => import('./pages/PostsPage'));
const PostEditorPage = lazy(() => import('./pages/PostEditorPage'));
const PagesPage = lazy(() => import('./pages/PagesPage'));
const PluginsPage = lazy(() => import('./pages/PluginsPage'));
const ThemesPage = lazy(() => import('./pages/ThemesPage'));
const UsersPage = lazy(() => import('./pages/UsersPage'));
const MediaPage = lazy(() => import('./pages/MediaPage'));
const CommentsPage = lazy(() => import('./pages/CommentsPage'));
const ToolsPage = lazy(() => import('./pages/ToolsPage'));
const SettingsPage = lazy(() => import('./pages/SettingsPage'));
const GenericPage = lazy(() => import('./pages/GenericPage'));
const MediaUploadModal = lazy(() => import('./components/MediaUploadModal'));
const WritingSettingsPage = lazy(() => import('./pages/WritingSettingsPage'));
const ReadingSettingsPage = lazy(() => import('./pages/ReadingSettingsPage'));
const DiscussionSettingsPage = lazy(() => import('./pages/DiscussionSettingsPage'));
const MediaSettingsPage = lazy(() => import('./pages/MediaSettingsPage'));
const PermalinkSettingsPage = lazy(() => import('./pages/PermalinkSettingsPage'));
const PrivacySettingsPage = lazy(() => import('./pages/PrivacySettingsPage'));
const ImportPage = lazy(() => import('./pages/ImportPage'));
const ExportPage = lazy(() => import('./pages/ExportPage'));
const SiteHealthPage = lazy(() => import('./pages/SiteHealthPage'));
const SiteHealthInfoPage = lazy(() => import('./pages/SiteHealthInfoPage'));
const UserEditPage = lazy(() => import('./pages/UserEditPage'));
const PluginInstallPage = lazy(() => import('./pages/PluginInstallPage'));
const PluginEditorPage = lazy(() => import('./pages/PluginEditorPage'));
const CustomizePage = lazy(() => import('./pages/CustomizePage'));
const WidgetsPage = lazy(() => import('./pages/WidgetsPage'));
const NavMenusPage = lazy(() => import('./pages/NavMenusPage'));
const ThemeEditorPage = lazy(() => import('./pages/ThemeEditorPage'));
const ToastUIDemoPage = lazy(() => import('./pages/ToastUIDemoPage'));

declare global {
  interface Window {
    __INITIAL_DASHBOARD_STATE__?: AdminInitialState;
  }
}

const initialState = window.__INITIAL_DASHBOARD_STATE__;
const initialUser = initialState?.user ?? { id: '1', name: 'Administrator', role: 'admin', avatar: null };
const initialScreens = initialState?.screens ?? [
  { id: 'dashboard', title: 'Dashboard', position: 0 },
  { id: 'posts',     title: 'Posts',     position: 10 },
  { id: 'post-new',  title: 'New Post',  position: 11 },
  { id: 'post',      title: 'Edit Post', position: 12 },
  { id: 'themes',    title: 'Themes',    position: 15 },
  { id: 'plugins',   title: 'Plugins',   position: 20 },
  { id: 'settings',  title: 'Settings',  position: 30 },
  { id: 'toast-ui',  title: 'Toast UI',  position: 35 },
];
const initialMenuSections = initialState?.menuSections ?? [];
const initialAdminBar = initialState?.adminBar ?? {
  items: [
    { id: 'new-post',       label: 'New Post',       icon: 'Plus',  type: 'button' },
    { id: 'notifications',  label: 'Notifications',  icon: 'Bell',  type: 'notification', badge: 3 },
  ],
};
const initialScreenOptions = initialState?.screenOptions ?? [];

const ICON_MAP: Record<string, Component<{ size?: number }>> = {
  LayoutDashboard,
  FileText,
  Puzzle,
  Settings,
  Palette,
  Plus,
  Globe,
  Bell,
  ExternalLink,
  Sparkles,
  X,
  Check,
  ImageIcon,
};

function resolveIcon(name?: string): Component<{ size?: number }> {
  if (!name) return () => null;
  return ICON_MAP[name] ?? (() => null);
}

function hashToScreen(hash: string): string {
  const cleaned = hash.replace(/^#\/+/, '').replace(/\/+$/, '').split('?')[0];
  if (cleaned && initialScreens.some(s => s.id === cleaned)) return cleaned;
  // Also check module screens registered via __moduleScreens (e.g. bookpress-*)
  if (cleaned && typeof window !== 'undefined' && (window as any).__moduleScreens?.[cleaned]) return cleaned;
  const parts = cleaned.split('/');
  if (parts.length === 2 && parts[0] === 'post' && /^\d+$/.test(parts[1])) return 'post';
  return initialScreens[0]?.id ?? 'dashboard';
}

function hashToPostId(hash: string): number {
  const cleaned = hash.replace(/^#\/+/, '').replace(/\/+$/, '');
  const parts = cleaned.split('/');
  if (parts.length === 2 && parts[0] === 'post' && /^\d+$/.test(parts[1])) return parseInt(parts[1], 10);
  return 0;
}

export default function App() {
  const [screenId, setScreenId] = createSignal<string>(hashToScreen(window.location.hash));
  const [currentPostId, setCurrentPostId] = createSignal<number>(hashToPostId(window.location.hash));
  const [isMobileOpen, setIsMobileOpen] = createSignal(false);
  const [isMediaUploadOpen, setIsMediaUploadOpen] = createSignal(false);

  // Data fetched via CSR (sidebar/header come from SSR HTML)
  const [posts, setPosts] = createSignal<WPPost[]>([]);
  const [plugins, setPlugins] = createSignal<WPPlugin[]>([]);
  const [activities, setActivities] = createSignal<WPActivity[]>([]);
  const [themes, setThemes] = createSignal<WPTheme[]>([]);
  const [loading, setLoading] = createSignal(true);
  const [stats, setStats] = createSignal<DashboardStats>({ posts: { total: 0, published: 0, draft: 0 }, plugins: { total: 0, active: 0, inactive: 0 }, byPostType: [] });

  const [activatingTheme, setActivatingTheme] = createSignal<string | null>(null);
  const activeTheme = () => themes().find(t => t.is_active);

  const [toasts, setToasts] = createSignal<WPToast[]>([]);
  const [draftTitle, setDraftTitle] = createSignal('');
  const [draftContent, setDraftContent] = createSignal('');
  const [siteTitle, setSiteTitle] = createSignal(initialState?.page?.title ?? 'PrestoWorld');
  const [siteTagline, setSiteTagline] = createSignal('Digital marketplace platform');
  const [siteUrl, setSiteUrl] = createSignal<string>(typeof window !== 'undefined' ? window.location.origin : '/');
  const [adminEmail, setAdminEmail] = createSignal('admin@prestoworld.org');
  const [membershipOpen, setMembershipOpen] = createSignal(true);
  const [defaultRole, setDefaultRole] = createSignal('Subscriber');
  const [permalinkStructure, setPermalinkStructure] = createSignal('post-name');
  const [postSearch, setPostSearch] = createSignal('');
  const [postCategoryFilter, setPostCategoryFilter] = createSignal('All');
  const [pluginSearch, setPluginSearch] = createSignal('');
  const [pluginCategoryFilter, setPluginCategoryFilter] = createSignal('All');

  const [updatingPlugins, setUpdatingPlugins] = createSignal<Record<string, boolean>>({});
  const [isAddPostOpen, setIsAddPostOpen] = createSignal(false);
  const [newPostTitle, setNewPostTitle] = createSignal('');
  const [newPostCategory, setNewPostCategory] = createSignal('Development');
  const [newPostStatus, setNewPostStatus] = createSignal<'Published' | 'Draft'>('Published');
  const [newPostAuthor, setNewPostAuthor] = createSignal('admin');

  onMount(() => {
    const onHashChange = () => {
      setScreenId(hashToScreen(window.location.hash));
      setCurrentPostId(hashToPostId(window.location.hash));
      setIsMobileOpen(false);
    };
    window.addEventListener('hashchange', onHashChange);
    onCleanup(() => window.removeEventListener('hashchange', onHashChange));

    // CSR fetch for dynamic data (sidebar/header already SSR'd)
    Promise.all([
      fetchPosts().then(setPosts).catch(() => {}),
      fetchPlugins().then(setPlugins).catch(() => {}),
      fetchThemes().then(setThemes).catch(() => {}),
      fetchActivities().then(setActivities).catch(() => {}),
      fetchStats().then(setStats).catch(() => {}),
    ]).finally(() => setLoading(false));
  });

  const goTo = (screen: string, extra?: string) => {
    if (extra) {
      window.location.hash = `#/${screen}/${extra}`;
    } else {
      window.location.hash = screen === initialScreens[0]?.id ? '#' : `#/${screen}`;
    }
    setIsMobileOpen(false);
  };

  const activateTheme = (directory: string) => {
    setActivatingTheme(directory);
    fetch(`/api/admin/themes/activate`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ theme: directory }),
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setThemes(themes().map(t => ({ ...t, is_active: t.directory === directory })));
          addToast(`Theme "${data.name}" activated successfully`);
        } else {
          addToast(data.error || 'Failed to activate theme', 'error');
        }
      })
      .catch(() => addToast('Failed to activate theme', 'error'))
      .finally(() => setActivatingTheme(null));
  };

  const addToast = (message: string, type: 'success' | 'error' | 'info' = 'success') => {
    const id = Math.random().toString(36).substr(2, 9);
    setToasts([...toasts(), { id, message, type }]);
    setTimeout(() => {
      setToasts(toasts().filter(t => t.id !== id));
    }, 4000);
  };

  const handleSaveDraft = (e: Event) => {
    e.preventDefault();
    if (!draftTitle().trim()) {
      addToast('Draft title is required', 'error');
      return;
    }
    const newDraft: WPPost = {
      id: posts().length + 1,
      title: draftTitle(),
      author: initialUser.name,
      category: 'Uncategorized',
      status: 'Draft',
      date: new Date().toISOString().replace('T', ' ').substr(0, 16),
      commentsCount: 0
    };
    setPosts([newDraft, ...posts()]);
    const log: WPActivity = {
      id: activities().length + 1,
      text: `Saved quick draft: "${draftTitle()}"`,
      time: 'Just now',
      type: 'post'
    };
    setActivities([log, ...activities()]);
    addToast(`Quick draft "${draftTitle()}" saved successfully`);
    setDraftTitle('');
    setDraftContent('');
  };

  const handleAddPost = (e: Event) => {
    e.preventDefault();
    if (!newPostTitle().trim()) {
      addToast('Post title is required', 'error');
      return;
    }
    const newPostItem: WPPost = {
      id: posts().length + 1,
      title: newPostTitle(),
      author: newPostAuthor() || initialUser.name,
      category: newPostCategory(),
      status: newPostStatus(),
      date: new Date().toISOString().replace('T', ' ').substr(0, 16),
      commentsCount: 0
    };
    setPosts([newPostItem, ...posts()]);
    const log: WPActivity = {
      id: activities().length + 1,
      text: `Created new post: "${newPostTitle()}" (${newPostStatus()})`,
      time: 'Just now',
      type: 'post'
    };
    setActivities([log, ...activities()]);
    addToast(`Post "${newPostTitle}" created!`);
    setIsAddPostOpen(false);
    setNewPostTitle('');
    setNewPostCategory('Development');
    setNewPostStatus('Published');
  };

  const handleDeletePost = (id: number, title: string) => {
    setPosts(posts().filter(p => p.id !== id));
    addToast(`Post "${title}" deleted`, 'info');
  };

  const togglePostStatus = (id: number) => {
    setPosts(
      posts().map(p => {
        if (p.id === id) {
          const nextStatus = p.status === 'Published' ? 'Draft' : 'Published';
          addToast(`"${p.title}" status changed to ${nextStatus}`, 'success');
          return { ...p, status: nextStatus as 'Published' | 'Draft' };
        }
        return p;
      })
    );
  };

  const togglePlugin = (id: string, name: string) => {
    const plugin = plugins().find(p => p.id === id);
    if (!plugin) return;
    const nextState = !plugin.active;
    fetch('/api/admin/plugins/toggle', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ plugin: id, active: nextState }),
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setPlugins(plugins().map(pl => pl.id === id ? { ...pl, active: nextState } : pl));
          addToast(`Plugin "${name}" ${nextState ? 'activated' : 'deactivated'}`, nextState ? 'success' : 'info');
        } else {
          addToast(data.error || 'Failed to toggle plugin', 'error');
        }
      })
      .catch(() => addToast('Failed to toggle plugin', 'error'));
  };

  const updatePlugin = (id: string, name: string) => {
    if (updatingPlugins()[id]) return;
    const plugin = plugins().find(p => p.id === id);
    if (!plugin) return;
    setUpdatingPlugins({ ...updatingPlugins(), [id]: true });
    addToast(`Downloading updates for ${name}...`, 'info');
    fetch('/api/admin/plugins/update', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ slug: id, current_version: plugin.version }),
    })
      .then(res => res.json())
      .then(data => {
        if (data.success || data.latest_version) {
          const newVersion = data.latest_version || plugin.version;
          setPlugins(plugins().map(pl => {
            if (pl.id === id) {
              return { ...pl, version: newVersion, updateAvailable: false };
            }
            return pl;
          }));
          addToast(`Plugin "${name}" updated to v${newVersion}`, 'success');
          const log: WPActivity = {
            id: activities().length + 1,
            text: `Updated plugin: ${name}`,
            time: 'Just now',
            type: 'update'
          };
          setActivities([log, ...activities()]);
        } else {
          addToast(data.error || 'No update available', 'error');
        }
      })
      .catch(() => addToast('Failed to update plugin', 'error'))
      .finally(() => setUpdatingPlugins({ ...updatingPlugins(), [id]: false }));
  };

  const saveSettings = (e: Event) => {
    e.preventDefault();
    addToast('Saving configuration...', 'info');
    setTimeout(() => {
      addToast('Site configuration updated successfully', 'success');
    }, 800);
  };

  const mockInstallPlugin = (name: string, desc: string, cat: string) => {
    const slug = name.toLowerCase().replace(/\s+/g, '-');
    if (plugins().some(p => p.id === slug)) {
      addToast(`Plugin "${name}" is already installed`, 'error');
      return;
    }
    setUpdatingPlugins({ ...updatingPlugins(), [slug]: true });
    addToast(`Installing ${name} from directory...`, 'info');
    fetch('/api/admin/plugins/install', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ slug, version: '*' }),
    })
      .then(res => res.json())
      .then(data => {
        if (data.success || data.download_url) {
          const newPl: WPPlugin = {
            id: slug,
            name,
            desc,
            version: '1.0.0',
            author: 'Ecosystem Contributor',
            active: false,
            updateAvailable: false,
            category: cat
          };
          setPlugins([...plugins(), newPl]);
          addToast(`"${name}" is installed successfully! Click Activate to initialize.`, 'success');
          const log: WPActivity = {
            id: activities().length + 1,
            text: `Installed plugin: ${name}`,
            time: 'Just now',
            type: 'update'
          };
          setActivities([log, ...activities()]);
        } else {
          addToast(data.error || `Failed to install ${name}`, 'error');
        }
      })
      .catch(() => addToast(`Failed to install ${name}`, 'error'))
      .finally(() => setUpdatingPlugins({ ...updatingPlugins(), [slug]: false }));
  };

  const filteredPosts = () => {
    return posts().filter(p => {
      const matchesSearch = p.title.toLowerCase().includes(postSearch().toLowerCase()) || 
                            p.category.toLowerCase().includes(postSearch().toLowerCase()) ||
                            p.author.toLowerCase().includes(postSearch().toLowerCase());
      const matchesCat = postCategoryFilter() === 'All' || p.category === postCategoryFilter();
      return matchesSearch && matchesCat;
    });
  };

  const filteredPlugins = () => {
    return plugins().filter(pl => {
      const matchesSearch = pl.name.toLowerCase().includes(pluginSearch().toLowerCase()) || 
                            pl.desc.toLowerCase().includes(pluginSearch().toLowerCase());
      const matchesCat = pluginCategoryFilter() === 'All' || pl.category === pluginCategoryFilter();
      return matchesSearch && matchesCat;
    });
  };

  const publishedPostsCount = () => stats().posts.published;
  const activePluginsCount = () => stats().plugins.active;
  const updatePluginsCount = () => plugins().filter(p => p.updateAvailable).length;
  const totalComments = () => posts().reduce((sum, p) => sum + p.commentsCount, 0);

  // ── TOASTS (floating) ─────────────────────────────────────
  const toastsHtml = (
    <div class="wp-toast-container">
      <For each={toasts()}>
        {(toast) => (
          <div 
            class="wp-toast transition-all"
            classList={{
              'toast-success': toast.type === 'success',
              'toast-error': toast.type === 'error',
              'border-l-indigo-600': toast.type === 'info',
            }}
          >
            <div class="flex-grow flex items-center gap-2">
              <Switch>
                <Match when={toast.type === 'success'}>
                  <div class="flex items-center justify-center text-emerald-500 w-4 h-4 bg-emerald-55 rounded-full">
                    <Check size={12} strokeWidth={3} />
                  </div>
                </Match>
                <Match when={toast.type === 'error'}>
                  <div class="flex items-center justify-center text-rose-500 w-4 h-4 bg-rose-50 rounded-full">
                    <X size={12} strokeWidth={3} />
                  </div>
                </Match>
                <Match when={toast.type === 'info'}>
                  <div class="flex items-center justify-center text-indigo-500 w-4 h-4 bg-indigo-50 rounded-full">
                    <Sparkles size={11} />
                  </div>
                </Match>
              </Switch>
              <span>{toast.message}</span>
            </div>
            <button 
              onClick={() => setToasts(toasts().filter(t => t.id !== toast.id))} 
              class="text-slate-300 hover:text-slate-600 transition-colors p-1"
              aria-label="Close toast"
            >
              <X size={14} />
            </button>
          </div>
        )}
      </For>
    </div>
  );

  // ── MAIN CONTENT (CSR - only the page content area) ───────
  const content = (
    <Switch>
      <Match when={screenId() === 'dashboard'}>
        <DashboardPage
          publishedPostsCount={publishedPostsCount}
          totalComments={totalComments}
          activePluginsCount={activePluginsCount}
          totalPlugins={() => plugins().length}
          byPostType={() => stats().byPostType ?? []}
          draftTitle={draftTitle}
          setDraftTitle={setDraftTitle}
          draftContent={draftContent}
          setDraftContent={setDraftContent}
          handleSaveDraft={handleSaveDraft}
          activities={activities}
          addToast={addToast}
          onOpenMediaUpload={() => setIsMediaUploadOpen(true)}
        />
      </Match>
          <Match when={screenId() === 'posts'}>
            <PostsPage
              postSearch={postSearch}
              setPostSearch={setPostSearch}
              postCategoryFilter={postCategoryFilter}
              setPostCategoryFilter={setPostCategoryFilter}
              filteredPosts={filteredPosts}
              togglePostStatus={togglePostStatus}
              handleDeletePost={handleDeletePost}
              setIsAddPostOpen={setIsAddPostOpen}
              goTo={goTo}
            />
          </Match>
          <Match when={screenId() === 'post-new' || screenId() === 'post'}>
            <PostEditorPage screenId={screenId} postId={currentPostId} />
          </Match>
          <Match when={screenId() === 'edit-pages'}>
            <PagesPage />
          </Match>
          <Match when={screenId() === 'themes'}>
            <ThemesPage
              themes={themes}
              activeTheme={activeTheme}
              activating={activatingTheme()}
              onActivate={activateTheme}
            />
          </Match>
          <Match when={screenId() === 'plugins'}>
            <PluginsPage
              pluginSearch={pluginSearch}
              setPluginSearch={setPluginSearch}
              pluginCategoryFilter={pluginCategoryFilter}
              setPluginCategoryFilter={setPluginCategoryFilter}
              filteredPlugins={filteredPlugins}
              togglePlugin={togglePlugin}
              updatePlugin={updatePlugin}
              updatingPlugins={updatingPlugins}
              mockInstallPlugin={mockInstallPlugin}
            />
          </Match>
          <Match when={screenId() === 'settings'}>
            <SettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
              siteUrl={siteUrl}
              setSiteUrl={setSiteUrl}
              adminEmail={adminEmail}
              setAdminEmail={setAdminEmail}
              membershipOpen={membershipOpen}
              setMembershipOpen={setMembershipOpen}
              defaultRole={defaultRole}
              setDefaultRole={setDefaultRole}
              permalinkStructure={permalinkStructure}
              setPermalinkStructure={setPermalinkStructure}
              saveSettings={saveSettings}
            />
          </Match>
          <Match when={screenId() === 'options-writing'}>
            <WritingSettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'options-reading'}>
            <ReadingSettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'options-discussion'}>
            <DiscussionSettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'options-media'}>
            <MediaSettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'options-permalink'}>
            <PermalinkSettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'options-privacy'}>
            <PrivacySettingsPage
              siteTitle={siteTitle}
              setSiteTitle={setSiteTitle}
              siteTagline={siteTagline}
              setSiteTagline={setSiteTagline}
            />
          </Match>
          <Match when={screenId() === 'upload' || screenId() === 'media-new'}>
            <MediaPage onOpenUploadModal={() => setIsMediaUploadOpen(true)} />
          </Match>
          <Match when={screenId() === 'users' || screenId() === 'user-new' || screenId() === 'profile'}>
            <UsersPage />
          </Match>
          <Match when={screenId() === 'edit-comments'}>
            <CommentsPage />
          </Match>
          <Match when={screenId() === 'tools'}>
            <ToolsPage />
          </Match>
          <Match when={screenId() === 'import'}>
            <ImportPage />
          </Match>
          <Match when={screenId() === 'export'}>
            <ExportPage />
          </Match>
          <Match when={screenId() === 'site-health'}>
            <SiteHealthPage />
          </Match>
          <Match when={screenId() === 'site-health-info'}>
            <SiteHealthInfoPage />
          </Match>
          <Match when={screenId() === 'customize'}>
            <CustomizePage />
          </Match>
          <Match when={screenId() === 'widgets'}>
            <WidgetsPage />
          </Match>
          <Match when={screenId() === 'nav-menus'}>
            <NavMenusPage />
          </Match>
          <Match when={screenId() === 'theme-editor'}>
            <ThemeEditorPage />
          </Match>
          <Match when={screenId() === 'user-edit'}>
            <UserEditPage />
          </Match>
          <Match when={screenId() === 'plugin-install'}>
            <PluginInstallPage />
          </Match>
          <Match when={screenId() === 'plugin-editor'}>
            <PluginEditorPage />
          </Match>
          <Match when={screenId() === 'toast-ui'}>
            <ToastUIDemoPage />
          </Match>
          <Match when={true}>
            <GenericPage screenId={screenId} />
          </Match>
        </Switch>
      );

      // ── ADD POST MODAL ────────────────────────────────────────
  const addPostModal = (
    <Show when={isAddPostOpen()}>
      <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] z-100 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-md border border-slate-200 shadow-2xl overflow-hidden animate-slideIn">
          <div class="px-6 py-4 border-b border-slate-150 flex items-center justify-between bg-slate-50/50">
            <span class="font-bold text-sm tracking-tight text-slate-800 flex items-center gap-1.5">
              <Sparkles size={14} class="text-indigo-600" /> New Post
            </span>
            <button 
              onClick={() => setIsAddPostOpen(false)} 
              class="text-slate-400 hover:text-sla
te-705 p-1 bg-slate-100 hover:bg-slate-200/55 rounded-full transition-colors cursor-pointer"
              aria-label="Close dialog"
            >
              <X size={14} />
            </button>
          </div>
          <form onSubmit={handleAddPost} class="p-6 space-y-4">
            <div class="space-y-1.5">
              <label for="post-title" class="text-xs font-bold text-slate-450 uppercase tracking-wider text-slate-500">
                Post Title
              </label>
              <input
                id="post-title"
                type="text"
                placeholder="e.g. Getting Started with Your Marketplace"
                value={newPostTitle()}
                onInput={(e) => setNewPostTitle(e.currentTarget.value)}
                class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 focus:border-indigo-600 rounded-lg px-4 py-2.5 outline-none transition-all focus:bg-white"
                required
              />
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-1.5">
                <label for="post-cat" class="text-xs font-bold text-slate-450 uppercase tracking-wider text-slate-500">
                  Category
                </label>
                <select
                  id="post-cat"
                  value={newPostCategory()}
                  onChange={(e) => setNewPostCategory(e.target.value)}
                  class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 hover:bg-slate-100 px-3 py-2.5 rounded-lg outline-none cursor-pointer transition-colors"
                >
                  <option value="Development">Development</option>
                  <option value="Performance">Performance</option>
                  <option value="E-Commerce">E-Commerce</option>
                  <option value="Design">Design</option>
                  <option value="Security">Security</option>
                </select>
              </div>
              <div class="space-y-1.5">
                <label for="post-status" class="text-xs font-bold text-slate-450 uppercase tracking-wider text-slate-500">
                  Status
                </label>
                <select
                  id="post-status"
                  value={newPostStatus()}
                  onChange={(e) => setNewPostStatus(e.target.value as 'Published' | 'Draft')}
                  class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 hover:bg-slate-100 px-3 py-2.5 rounded-lg outline-none cursor-pointer transition-colors"
                >
                  <option value="Published">Publish Immediately</option>
                  <option value="Draft">Save as Draft</option>
                </select>
              </div>
            </div>
            <div class="space-y-1.5">
              <label for="post-author" class="text-xs font-bold text-slate-450 uppercase tracking-wider text-slate-500">
                Author
              </label>
              <input
                id="post-author"
                type="text"
                value={newPostAuthor()}
                onInput={(e) => setNewPostAuthor(e.currentTarget.value)}
                class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 focus:border-indigo-600 rounded-lg px-4 py-2.5 outline-none transition-all focus:bg-white"
                placeholder="admin"
              />
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 mt-4 h-11">
              <button
                type="button"
                onClick={() => setIsAddPostOpen(false)}
                class="text-xs font-semibold px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors cursor-pointer"
              >
                Cancel
              </button>
              <button
                type="submit"
                class="text-xs font-bold bg-[#3858e9] hover:bg-indigo-700 text-white px-5 py-2 rounded-lg transition-colors cursor-pointer"
              >
                Publish
              </button>
            </div>
          </form>
        </div>
      </div>
    </Show>
  );

  // ── MEDIA UPLOAD MODAL ────────────────────────────────────
  const mediaUploadModal = (
    <Suspense fallback={null}>
      <MediaUploadModal
        isOpen={isMediaUploadOpen()}
        onClose={() => setIsMediaUploadOpen(false)}
        onUploadComplete={() => {}}
      />
    </Suspense>
  );

  return (
    <div class="wp-admin-layout" data-screen-id={screenId()}>
      {toastsHtml}
      <Show when={loading()} fallback={
        <div class="flex items-center justify-center min-h-[400px]">
          <div class="flex flex-col items-center gap-3">
            <div class="w-8 h-8 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
            <span class="text-xs font-mono font-bold text-slate-400 tracking-widest uppercase">Loading</span>
          </div>
        </div>
      }>
        {content}
      </Show>
      {addPostModal}
      {mediaUploadModal}
    </div>
  );
}
