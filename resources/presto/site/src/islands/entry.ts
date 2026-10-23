import App from '../App.tsx';
import { render } from 'solid-js/web';
import { AudioPlayerIsland } from './AudioPlayerIsland.tsx';
import { PostActionsIsland } from './PostActionsIsland.tsx';
import { PomodoroTimerIsland } from './PomodoroTimerIsland.tsx';

const _islandRefs = {
  AudioPlayerIsland,
  PostActionsIsland,
  PomodoroTimerIsland,
};

export { AudioPlayerIsland, PostActionsIsland, PomodoroTimerIsland };

// Auto-mount the hybrid SSR/CSR app into the #csr-app container rendered
// by PHP SSR. If the container does not exist on the current page, this is a
// no-op and the page relies entirely on server-rendered HTML.
if (typeof document !== 'undefined') {
  const mount = () => {
    const container = document.getElementById('csr-app');
    if (container && !(container as any).__csrMounted) {
      (container as any).__csrMounted = true;
      render(App, container);
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }
}
