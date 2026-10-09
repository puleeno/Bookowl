import { createSignal, onMount } from 'solid-js'
import { Switch, Match } from 'solid-js'
import HomePage from './pages/HomePage'
import './styles/index.css'

function App() {
  const [activeTab, setActiveTab] = createSignal<'home' | 'reviews' | 'store' | 'clubs' | 'auction' | 'messages' | 'profile'>('home')

  return (
    <div class="min-h-screen bg-slate-50/50 flex flex-col">
      <Switch>
        <Match when={activeTab() === 'home'}>
          <HomePage 
            activeTab={activeTab()}
            onTabChange={setActiveTab}
          />
        </Match>
        <Match when={activeTab() === 'reviews'}>
          <div class="p-8 text-center text-slate-500">Reviews Page - Coming Soon</div>
        </Match>
        <Match when={activeTab() === 'store'}>
          <div class="p-8 text-center text-slate-500">Store Page - Coming Soon</div>
        </Match>
        <Match when={activeTab() === 'clubs'}>
          <div class="p-8 text-center text-slate-500">Clubs Page - Coming Soon</div>
        </Match>
        <Match when={activeTab() === 'auction'}>
          <div class="p-8 text-center text-slate-500">Auction Page - Coming Soon</div>
        </Match>
        <Match when={activeTab() === 'messages'}>
          <div class="p-8 text-center text-slate-500">Messages Page - Coming Soon</div>
        </Match>
        <Match when={activeTab() === 'profile'}>
          <div class="p-8 text-center text-slate-500">Profile Page - Coming Soon</div>
        </Match>
      </Switch>
    </div>
  )
}

export default App