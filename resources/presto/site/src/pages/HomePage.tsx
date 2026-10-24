import { createSignal, createMemo, onMount } from 'solid-js'
import { Navbar } from '../components/Navbar'
import { BottomNav } from '../components/BottomNav'
import { HomeView } from '../components/HomeView'
import {
  INITIAL_POSTS,
  INITIAL_STORIES,
  FEATURED_BOOKS,
  HOT_BOOKS,
  UPCOMING_EVENTS,
  ACTIVE_USERS,
  POPULAR_CATEGORIES,
  TRENDING_HASHTAGS,
} from '../data/mockData'
import type { Post, BookDetail, TabType } from '../types'
import { fetchFeed } from '../graphql/client'

export default function HomePage(props: {
  activeTab: TabType
  onTabChange: (tab: TabType) => void
}) {
  const { activeTab, onTabChange } = props
  const [posts, setPosts] = createSignal<Post[]>(INITIAL_POSTS)
  const [books] = createSignal<BookDetail[]>(FEATURED_BOOKS)
  const [notifications] = createSignal<any[]>([])
  const [chatConversations] = createSignal<any[]>([])
  const [loadingFeed, setLoadingFeed] = createSignal(false)

  onMount(async () => {
    try {
      setLoadingFeed(true)
      const feed = await fetchFeed(10)
      if (Array.isArray(feed) && feed.length > 0) {
        const mapped: Post[] = feed.map((item: any) => ({
          id: String(item.id || `post-${Date.now()}-${Math.random()}`),
          author: {
            name: item.author?.name || 'BookOwl',
            avatar: item.author?.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
            badge: item.author?.badge || undefined,
            verified: item.author?.verified || false,
          },
          timeAgo: item.timeAgo || '',
          content: item.content || '',
          bookInfo: item.bookCard
            ? {
                id: 'bk-graphql',
                title: item.bookCard.title,
                authorName: item.bookCard.author,
                price: Number(item.bookCard.price) || 0,
                ctaText: 'Xem chi tiết',
                ctaStyle: 'blue',
                rating: 4.5,
                category: '',
                publisher: '',
                pages: 0,
                description: '',
              }
            : undefined,
          actionType: item.bookCard ? 'buy_direct' : undefined,
          stats: {
            likes: Number(item.stats?.likes) || 0,
            commentsCount: Number(item.stats?.commentsCount) || 0,
            shares: Number(item.stats?.shares) || 0,
            isLiked: !!item.stats?.isLiked,
            isSaved: !!item.stats?.isSaved,
          },
          categoryTag: 'review',
        }))
        setPosts(mapped)
      }
    } catch (e) {
      // Fallback to mock data on error
    } finally {
      setLoadingFeed(false)
    }
  })

  const unreadNotificationsCount = createMemo(() =>
    notifications().filter((n) => !n.read).length
  )

  const unreadMessagesCount = createMemo(() =>
    chatConversations().reduce((acc, c) => acc + (c.unreadCount || 0), 0)
  )

  const savedPosts = createMemo(() => posts().filter((p) => p.stats.isSaved))

  const handleLikeToggle = (postId: string) => {
    setPosts((prev) =>
      prev.map((p) => {
        if (p.id === postId) {
          const isLiked = !p.stats.isLiked
          return {
            ...p,
            stats: {
              ...p.stats,
              isLiked,
              likes: isLiked ? p.stats.likes + 1 : p.stats.likes - 1,
            },
          }
        }
        return p
      })
    )
  }

  const handleSaveToggle = (postId: string) => {
    setPosts((prev) =>
      prev.map((p) => {
        if (p.id === postId) {
          const isSaved = !p.stats.isSaved
          return {
            ...p,
            stats: { ...p.stats, isSaved },
          }
        }
        return p
      })
    )
  }

  const handleOpenComments = (post: Post) => {
    console.log('Open comments for:', post.id)
  }

  const handleBuyClick = (post: Post) => {
    console.log('Buy book:', post.bookInfo?.title)
  }

  const handleShareClick = (post: Post) => {
    setPosts((prev) =>
      prev.map((p) =>
        p.id === post.id ? { ...p, stats: { ...p.stats, shares: p.stats.shares + 1 } } : p
      )
    )
  }

  const handleInspectBook = (book: BookDetail) => {
    console.log('Inspect book:', book.title)
  }

  return (
    <div class="min-h-screen bg-slate-50/50 flex flex-col">
      <Navbar
        activeTab={activeTab}
        onTabChange={onTabChange}
        unreadNotifications={unreadNotificationsCount()}
        unreadMessages={unreadMessagesCount()}
        onOpenNotifications={() => console.log('Open notifications')}
        onOpenSearch={() => console.log('Open search')}
        onOpenProfile={() => onTabChange('profile')}
        onOpenMessages={() => onTabChange('messages')}
      />

      <main class="flex-1 overflow-y-auto pb-20 md:pb-6 bg-slate-50/50">
        {activeTab === 'home' && (
          <HomeView
            stories={INITIAL_STORIES}
            posts={posts()}
            activeCategory="all"
            onSelectCategory={(cat) => console.log(`Category selected: ${cat}`)}
            onCreatePostClick={() => console.log('Create post')}
            onOpenAiAssistant={() => console.log('Open AI')}
            onLikeToggle={handleLikeToggle}
            onSaveToggle={handleSaveToggle}
            onOpenComments={handleOpenComments}
            onBuyClick={handleBuyClick}
            onShareClick={handleShareClick}
            onTabChange={onTabChange}
            onInspectBook={handleInspectBook}
          />
        )}

        {activeTab !== 'home' && (
          <div class="max-w-7xl mx-auto px-4 py-12 text-center">
            <h2 class="text-2xl font-bold text-slate-900 mb-4">
              {activeTab.charAt(0).toUpperCase() + activeTab.slice(1)} Page
            </h2>
            <p class="text-slate-500">Coming soon...</p>
          </div>
        )}
      </main>

      <BottomNav
        activeTab={activeTab}
        onTabChange={onTabChange}
        unreadMessagesCount={unreadMessagesCount()}
      />
    </div>
  )
}