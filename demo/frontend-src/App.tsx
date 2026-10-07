import React, { useState } from 'react';
import { Navbar } from './components/Navbar';
import { BottomNav } from './components/BottomNav';
import { HomeView } from './components/HomeView';
import { ReviewsView } from './components/ReviewsView';
import { StoreView } from './components/StoreView';
import { ClubsView } from './components/ClubsView';
import { ProfileView } from './components/ProfileView';
import { AuctionsView } from './components/AuctionsView';

import { CreatePostModal } from './components/CreatePostModal';
import { BuyBookModal } from './components/BuyBookModal';
import { CommentsDrawer } from './components/CommentsDrawer';
import { BookDetailModal } from './components/BookDetailModal';
import { AiAssistantModal } from './components/AiAssistantModal';
import { NotificationsModal } from './components/NotificationsModal';
import { SearchModal } from './components/SearchModal';
import { AuctionDetailModal } from './components/AuctionDetailModal';
import { CreateAuctionModal } from './components/CreateAuctionModal';
import { SellerDashboardModal } from './components/SellerDashboardModal';
import { SellerCenterPage } from './components/SellerCenterPage';
import { BookPressSubsiteModal, DEFAULT_BOOKPRESS_STORE } from './components/BookPressSubsiteModal';
import { ChatOrderCenter } from './components/ChatOrderCenter';

import {
  INITIAL_POSTS,
  INITIAL_STORIES,
  FEATURED_BOOKS,
  INITIAL_NOTIFICATIONS,
  INITIAL_AUCTIONS,
} from './data/mockData';
import { INITIAL_CHAT_CONVERSATIONS } from './data/chatData';
import { Post, BookInfo, BookDetail, OrderItem, AppNotification, AuctionItem, TabType, OrderChatConversation } from './types';

export default function App() {
  const [activeTab, setActiveTab] = useState<TabType>('home');
  const [activeCategory, setActiveCategory] = useState<string>('all');

  // State Collections
  const [posts, setPosts] = useState<Post[]>(INITIAL_POSTS);
  const [books, setBooks] = useState<BookDetail[]>(FEATURED_BOOKS);
  const [notifications, setNotifications] = useState<AppNotification[]>(INITIAL_NOTIFICATIONS);
  const [auctions, setAuctions] = useState<AuctionItem[]>(INITIAL_AUCTIONS);
  const [chatConversations, setChatConversations] = useState<OrderChatConversation[]>(INITIAL_CHAT_CONVERSATIONS);
  const [orders, setOrders] = useState<OrderItem[]>([
    {
      id: 'ORD-882910',
      bookTitle: 'i Dng en - Nhng C�u Chuyn V Trm Cm',
      bookImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
      price: 125000,
      quantity: 1,
      sellerName: 'Qu�n S�ch Tri Thc',
      status: 'ang giao h�ng',
      date: '07/08/2026',
      recipientName: 'Phan Vn Ho�ng',
      phone: '0988 123 456',
      address: 'S 123 ng S�ch, BookOwl, TP.HCM',
      paymentMethod: 'COD',
    },
  ]);

  // Modal States
  const [isCreatePostOpen, setIsCreatePostOpen] = useState(false);
  const [selectedBookForBuy, setSelectedBookForBuy] = useState<BookInfo | null>(null);
  const [isBuyModalOpen, setIsBuyModalOpen] = useState(false);
  const [selectedPostForComments, setSelectedPostForComments] = useState<Post | null>(null);
  const [isCommentsOpen, setIsCommentsOpen] = useState(false);
  const [selectedBookDetail, setSelectedBookDetail] = useState<BookDetail | null>(null);
  const [isBookDetailOpen, setIsBookDetailOpen] = useState(false);
  const [isAiAssistantOpen, setIsAiAssistantOpen] = useState(false);
  const [isNotificationsOpen, setIsNotificationsOpen] = useState(false);
  const [isSearchOpen, setIsSearchOpen] = useState(false);

  // Auction Modal States
  const [selectedAuctionForDetail, setSelectedAuctionForDetail] = useState<AuctionItem | null>(null);
  const [isCreateAuctionOpen, setIsCreateAuctionOpen] = useState(false);

  // Subsite View: 'main' (BookOwl website) | 'seller_center' (BookOwl Seller Center Sub-site)
  const [currentView, setCurrentView] = useState<'main' | 'seller_center'>('main');

  // Seller Dashboard State
  const [isSellerDashboardOpen, setIsSellerDashboardOpen] = useState(false);
  const [isBookPressOpen, setIsBookPressOpen] = useState(false);
  const [currentBookPressStore, setCurrentBookPressStore] = useState(DEFAULT_BOOKPRESS_STORE);

  const handleOpenBookPressSubsite = (sellerName?: string) => {
    if (sellerName) {
      const cleanSlug = sellerName.toLowerCase().replace(/[^a-z0-9]/g, '');
      setCurrentBookPressStore({
        ...DEFAULT_BOOKPRESS_STORE,
        storeName: `${sellerName} (BookPress)`,
        slug: cleanSlug,
        customDomain: `${cleanSlug}books.vn`,
      });
    }
    setIsBookPressOpen(true);
  };

  const handleAddBookFromDashboard = (newBook: BookDetail) => {
    setBooks((prev) => [newBook, ...prev]);
    showToast(`� ng s�ch "${newBook.title}" l�n BookOwl Store!`);
  };

  // Toast message
  const [toastMessage, setToastMessage] = useState<string | null>(null);

  const showToast = (msg: string) => {
    setToastMessage(msg);
    setTimeout(() => {
      setToastMessage(null);
    }, 2500);
  };

  // Handlers for Post Interactions
  const handleLikeToggle = (postId: string) => {
    setPosts((prev) =>
      prev.map((p) => {
        if (p.id === postId) {
          const isLiked = !p.stats.isLiked;
          return {
            ...p,
            stats: {
              ...p.stats,
              isLiked,
              likes: isLiked ? p.stats.likes + 1 : p.stats.likes - 1,
            },
          };
        }
        return p;
      })
    );
  };

  const handleSaveToggle = (postId: string) => {
    setPosts((prev) =>
      prev.map((p) => {
        if (p.id === postId) {
          const isSaved = !p.stats.isSaved;
          showToast(isSaved ? '� lu b�i vit v�o danh s�ch c� nh�n' : '� b lu b�i vit');
          return {
            ...p,
            stats: { ...p.stats, isSaved },
          };
        }
        return p;
      })
    );
  };

  const handleOpenComments = (post: Post) => {
    setSelectedPostForComments(post);
    setIsCommentsOpen(true);
  };

  const handleAddComment = (postId: string, commentText: string) => {
    const newCommentObj = {
      id: 'c-' + Date.now(),
      userName: 'Phan Vn Ho�ng',
      userAvatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=100',
      text: commentText,
      timeAgo: 'Va xong',
    };

    setPosts((prev) =>
      prev.map((p) => {
        if (p.id === postId) {
          return {
            ...p,
            comments: [...p.comments, newCommentObj],
            stats: { ...p.stats, commentsCount: p.stats.commentsCount + 1 },
          };
        }
        return p;
      })
    );

    if (selectedPostForComments && selectedPostForComments.id === postId) {
      setSelectedPostForComments((prev) =>
        prev
          ? {
              ...prev,
              comments: [...prev.comments, newCommentObj],
              stats: { ...prev.stats, commentsCount: prev.stats.commentsCount + 1 },
            }
          : null
      );
    }

    showToast('� gi b�nh lun!');
  };

  const handleBuyClick = (post: Post) => {
    if (post.bookInfo) {
      setSelectedBookForBuy(post.bookInfo);
      setIsBuyModalOpen(true);
    }
  };

  const handleBuyFromInfo = (bookInfo: BookInfo) => {
    setSelectedBookForBuy(bookInfo);
    setIsBuyModalOpen(true);
  };

  const handleUpdateConversation = (updated: OrderChatConversation) => {
    setChatConversations((prev) =>
      prev.map((c) => (c.id === updated.id ? updated : c))
    );
  };

  const handleConfirmOrder = (newOrder: OrderItem) => {
    setOrders((prev) => [newOrder, ...prev]);

    // Automatically create new Chat Order Conversation
    const newChat: OrderChatConversation = {
      id: `chat-${Date.now()}`,
      customer: {
        id: `cust-${Date.now()}`,
        name: newOrder.recipientName || 'Kh�ch h�ng',
        avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
        phone: newOrder.phone || '0912345678',
        email: 'khachhang@bookhub.vn',
        address: newOrder.address || 'TP. H Ch� Minh',
        isOnline: true,
      },
      order: {
        id: `#${newOrder.id}`,
        bookTitle: newOrder.bookTitle,
        bookImage: newOrder.bookImage,
        quantity: newOrder.quantity,
        price: newOrder.price,
        shippingFee: 25000,
        status: 'Ch x l�',
        date: newOrder.date,
        paymentMethod: newOrder.paymentMethod,
      },
      unreadCount: 1,
      lastMessage: `Ch�o shop, m�nh va t th�nh c�ng cun s�ch ${newOrder.bookTitle}!`,
      lastMessageTime: 'Va xong',
      messages: [
        {
          id: `msg-${Date.now()}-1`,
          sender: 'customer',
          text: `Ch�o shop, m�nh va t th�nh c�ng cun s�ch "${newOrder.bookTitle}"! Nh shop g�i k gi�p m�nh nh�.`,
          timestamp: 'Va xong',
        },
      ],
    };

    setChatConversations((prev) => [newChat, ...prev]);

    showToast('� t mua s�ch th�nh c�ng! Bn c� th chat trc tip vi Shop.');
    // Add order notification
    setNotifications((prev) => [
      {
        id: 'n-' + Date.now(),
        title: '� nhn n h�ng mua s�ch mi! ',
        message: `n h�ng "${newOrder.bookTitle}" � t th�nh c�ng.`,
        timeAgo: 'Va xong',
        read: false,
        avatar: newOrder.bookImage,
        type: 'order',
      },
      ...prev,
    ]);
  };

  const handleShareClick = (post: Post) => {
    setPosts((prev) =>
      prev.map((p) =>
        p.id === post.id ? { ...p, stats: { ...p.stats, shares: p.stats.shares + 1 } } : p
      )
    );
    showToast('� sao ch�p li�n kt chia s!');
  };

  const handleCreatePostSubmit = (newPostData: Partial<Post>) => {
    const createdPost: Post = {
      id: 'post-' + Date.now(),
      author: newPostData.author || {
        name: 'Phan Vn Ho�ng',
        avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
      },
      timeAgo: 'Va xong',
      content: newPostData.content || '',
      imageUrl: newPostData.imageUrl || '',
      categoryTag: newPostData.categoryTag || 'review',
      bookInfo: newPostData.bookInfo,
      actionType: newPostData.actionType || 'buy_direct',
      stats: {
        likes: 1,
        commentsCount: 0,
        shares: 0,
        isSaved: false,
        isLiked: true,
      },
      comments: [],
    };

    setPosts((prev) => [createdPost, ...prev]);
    showToast('ng b�i th�nh c�ng l�n cng ng!');
  };

  const handleInspectBook = (book: BookDetail) => {
    setSelectedBookDetail(book);
    setIsBookDetailOpen(true);
  };

  // Auction Handlers
  const handlePlaceBid = (auctionId: string, amount: number) => {
    setAuctions((prev) =>
      prev.map((auc) => {
        if (auc.id === auctionId) {
          const newBidHistoryItem = {
            id: 'bh-' + Date.now(),
            bidderName: 'Phan Vn Ho�ng (Bn)',
            bidderAvatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100',
            timeAgo: 'Va xong',
            amount,
            isValid: true,
          };
          const updated = {
            ...auc,
            currentPrice: amount,
            bidsCount: auc.bidsCount + 1,
            activeBiddersCount: auc.activeBiddersCount + 1,
            bidHistory: [newBidHistoryItem, ...auc.bidHistory],
          };
          if (selectedAuctionForDetail?.id === auctionId) {
            setSelectedAuctionForDetail(updated);
          }
          return updated;
        }
        return auc;
      })
    );
    showToast(`t gi� ${amount.toLocaleString('vi-VN')} VN th�nh c�ng!`);
  };

  const handleAddAuctionComment = (auctionId: string, commentText: string) => {
    setAuctions((prev) =>
      prev.map((auc) => {
        if (auc.id === auctionId) {
          const newComment = {
            id: 'ac-' + Date.now(),
            userName: 'Phan Vn Ho�ng',
            userAvatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=100',
            text: commentText,
            timeAgo: 'Va xong',
            likes: 0,
          };
          const updated = {
            ...auc,
            comments: [newComment, ...auc.comments],
          };
          if (selectedAuctionForDetail?.id === auctionId) {
            setSelectedAuctionForDetail(updated);
          }
          return updated;
        }
        return auc;
      })
    );
    showToast('� ng b�nh lun!');
  };

  const handleCreateAuction = (newAuction: AuctionItem) => {
    setAuctions((prev) => [newAuction, ...prev]);
    showToast('ng phi�n u gi� mi th�nh c�ng!');
  };

  const unreadNotificationsCount = notifications.filter((n) => !n.read).length;
  const unreadMessagesCount = chatConversations.reduce((acc, c) => acc + c.unreadCount, 0);

  const handleMarkAllRead = () => {
    setNotifications((prev) => prev.map((n) => ({ ...n, read: true })));
    showToast('� �nh du c tt c th�ng b�o');
  };

  const savedPosts = posts.filter((p) => p.stats.isSaved);

  if (currentView === 'seller_center') {
    return (
      <div className="min-h-screen bg-slate-100 flex flex-col">
        <SellerCenterPage
          onBackToBookHub={() => setCurrentView('main')}
          onAddBook={handleAddBookFromDashboard}
          onAddAuction={handleCreateAuction}
          onOpenBookPressSubsite={() => handleOpenBookPressSubsite('Nh� S�ch Phng Nam')}
          existingBooksCount={books.length}
          books={books}
          chatConversations={chatConversations}
          onUpdateConversation={handleUpdateConversation}
        />

        <BookPressSubsiteModal
          isOpen={isBookPressOpen}
          onClose={() => setIsBookPressOpen(false)}
          storeData={currentBookPressStore}
          books={books}
          onBuyBook={handleBuyFromInfo}
          onInspectBook={handleInspectBook}
          onOpenChatWithSeller={() => {
            setIsBookPressOpen(false);
            setActiveTab('messages');
          }}
        />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-100 flex flex-col font-sans transition-colors">
      {/* Full-bleed Container Frame matching Seller Center without outer rounded frame or margins */}
      <div className="w-full bg-slate-50/50 min-h-screen flex flex-col rounded-none shadow-none border-0 overflow-x-hidden">
        {/* Top Navbar */}
        <Navbar
          activeTab={activeTab}
          onTabChange={setActiveTab}
          unreadNotifications={unreadNotificationsCount}
          unreadMessages={unreadMessagesCount}
          onOpenNotifications={() => setIsNotificationsOpen(true)}
          onOpenSearch={() => setIsSearchOpen(true)}
          onOpenProfile={() => setActiveTab('profile')}
          onOpenMessages={() => setActiveTab('messages')}
          onOpenSellerDashboard={() => setCurrentView('seller_center')}
          appLocation="BookOwl"
        />

        {/* Dynamic Main Body Content */}
        <main className={`flex-1 ${activeTab === 'messages' ? 'overflow-hidden pb-16 md:pb-0' : 'overflow-y-auto pb-20 md:pb-6'} bg-slate-50/50`}>
          {activeTab === 'home' && (
            <HomeView
              stories={INITIAL_STORIES}
              posts={posts}
              activeCategory={activeCategory}
              onSelectCategory={setActiveCategory}
              onCreatePostClick={() => setIsCreatePostOpen(true)}
              onOpenAiAssistant={() => setIsAiAssistantOpen(true)}
              onLikeToggle={handleLikeToggle}
              onSaveToggle={handleSaveToggle}
              onOpenComments={handleOpenComments}
              onBuyClick={handleBuyClick}
              onShareClick={handleShareClick}
              onTabChange={setActiveTab}
              onInspectBook={handleInspectBook}
              onOpenSellerDashboard={() => setCurrentView('seller_center')}
            />
          )}

          {activeTab === 'reviews' && (
            <ReviewsView
              books={books}
              onInspectBook={handleInspectBook}
              onBuyBook={handleBuyFromInfo}
              onOpenAiAssistant={() => setIsAiAssistantOpen(true)}
            />
          )}

          {activeTab === 'store' && (
            <StoreView
              books={books}
              onBuyBook={handleBuyFromInfo}
              onInspectBook={handleInspectBook}
              onOpenSellerDashboard={() => setCurrentView('seller_center')}
              onOpenBookPressSubsite={handleOpenBookPressSubsite}
            />
          )}

          {activeTab === 'clubs' && (
            <ClubsView
              savedPosts={savedPosts}
              onLikeToggle={handleLikeToggle}
              onSaveToggle={handleSaveToggle}
              onOpenComments={handleOpenComments}
              onBuyClick={handleBuyClick}
              onShareClick={handleShareClick}
            />
          )}

          {activeTab === 'auction' && (
            <AuctionsView
              auctions={auctions}
              onSelectAuction={(auction) => setSelectedAuctionForDetail(auction)}
              onOpenCreateAuction={() => setIsCreateAuctionOpen(true)}
            />
          )}

          {activeTab === 'messages' && (
            <div className="p-1 sm:p-2 md:p-3 h-full">
              <ChatOrderCenter
                conversations={chatConversations}
                onUpdateConversation={handleUpdateConversation}
              />
            </div>
          )}

          {activeTab === 'profile' && (
            <ProfileView
              orders={orders}
              savedCount={savedPosts.length}
              onOpenAiAssistant={() => setIsAiAssistantOpen(true)}
              onOpenSellerDashboard={() => setCurrentView('seller_center')}
              onOpenBookPressSubsite={handleOpenBookPressSubsite}
            />
          )}
        </main>

        {/* Bottom Navigation Bar */}
        <BottomNav
          activeTab={activeTab}
          onTabChange={setActiveTab}
          unreadMessagesCount={unreadMessagesCount}
        />

        {/* Toast Alert */}
        {toastMessage && (
          <div className="fixed bottom-16 left-1/2 -translate-x-1/2 z-50 bg-gray-900/90 text-white text-xs font-semibold px-4 py-2 rounded-full shadow-lg backdrop-blur-xs animate-in fade-in slide-in-from-bottom-2">
            {toastMessage}
          </div>
        )}

        {/* Modals & Overlays */}
        <CreatePostModal
          isOpen={isCreatePostOpen}
          onClose={() => setIsCreatePostOpen(false)}
          onSubmitPost={handleCreatePostSubmit}
        />

        <BuyBookModal
          isOpen={isBuyModalOpen}
          book={selectedBookForBuy}
          onClose={() => {
            setIsBuyModalOpen(false);
            setSelectedBookForBuy(null);
          }}
          onConfirmOrder={handleConfirmOrder}
        />

        <CommentsDrawer
          isOpen={isCommentsOpen}
          post={selectedPostForComments}
          onClose={() => {
            setIsCommentsOpen(false);
            setSelectedPostForComments(null);
          }}
          onAddComment={handleAddComment}
        />

        <BookDetailModal
          isOpen={isBookDetailOpen}
          book={selectedBookDetail}
          onClose={() => {
            setIsBookDetailOpen(false);
            setSelectedBookDetail(null);
          }}
          onBuyBook={handleBuyFromInfo}
          onOpenBookPressSubsite={handleOpenBookPressSubsite}
        />

        <AiAssistantModal
          isOpen={isAiAssistantOpen}
          onClose={() => setIsAiAssistantOpen(false)}
        />

        <NotificationsModal
          isOpen={isNotificationsOpen}
          notifications={notifications}
          onClose={() => setIsNotificationsOpen(false)}
          onMarkAllRead={handleMarkAllRead}
        />

        <SearchModal
          isOpen={isSearchOpen}
          onClose={() => setIsSearchOpen(false)}
          posts={posts}
          books={books}
          onSelectPost={(post) => {
            setSelectedPostForComments(post);
            setIsCommentsOpen(true);
          }}
          onSelectBook={(book) => handleInspectBook(book)}
        />

        <AuctionDetailModal
          auction={selectedAuctionForDetail}
          onClose={() => setSelectedAuctionForDetail(null)}
          onPlaceBid={handlePlaceBid}
          onAddComment={handleAddAuctionComment}
        />

        <CreateAuctionModal
          isOpen={isCreateAuctionOpen}
          onClose={() => setIsCreateAuctionOpen(false)}
          onCreateAuction={handleCreateAuction}
        />

        <SellerDashboardModal
          isOpen={isSellerDashboardOpen}
          onClose={() => setIsSellerDashboardOpen(false)}
          onAddBook={handleAddBookFromDashboard}
          onAddAuction={handleCreateAuction}
          onOpenChatCenter={() => setActiveTab('messages')}
          onOpenBookPressSubsite={() => handleOpenBookPressSubsite('Nh� S�ch Phng Nam')}
          existingBooksCount={books.length}
          books={books}
        />

        <BookPressSubsiteModal
          isOpen={isBookPressOpen}
          onClose={() => setIsBookPressOpen(false)}
          storeData={currentBookPressStore}
          books={books}
          onBuyBook={handleBuyFromInfo}
          onInspectBook={handleInspectBook}
          onOpenChatWithSeller={() => {
            setIsBookPressOpen(false);
            setActiveTab('messages');
          }}
        />
      </div>
    </div>
  );
}
