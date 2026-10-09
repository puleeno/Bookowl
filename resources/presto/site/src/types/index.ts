export type TabType = 'home' | 'reviews' | 'store' | 'clubs' | 'auction' | 'messages' | 'profile'

export interface Author {
  name: string
  avatar: string
  verified?: boolean
  badge?: string
}

export interface BookInfo {
  id?: string
  title: string
  authorName: string
  price: number
  originalPrice?: number
  unit?: string
  deliveryTime?: string
  ctaText: string
  ctaStyle: 'pink' | 'blue' | 'coral' | 'outline'
  stockStatus?: string
  rating?: number
  pages?: number
  category?: string
  publisher?: string
  description?: string
}

export interface CommentItem {
  id: string
  userName: string
  userAvatar: string
  text: string
  timeAgo: string
}

export interface Post {
  id: string
  author: Author
  timeAgo: string
  content: string
  imageUrl?: string
  bookInfo?: BookInfo
  actionType?: 'buy_direct' | 'buy_marketplace' | 'follow_club' | 'read_sample' | 'discussion'
  stats: {
    likes: number
    commentsCount: number
    shares: number
    isSaved: boolean
    isLiked: boolean
  }
  comments?: CommentItem[]
  categoryTag?: string
  isFollowingClub?: boolean
  bookCard?: {
    title: string
    author: string
    image: string
    price: number
  }
}

export interface StoryCategory {
  id: string
  title: string
  imageUrl: string
  isAddButton?: boolean
  badge?: string
  filterKey: string
}

export interface BookDetail {
  id: string
  title: string
  author: string
  coverImage: string
  price: number
  originalPrice?: number
  rating: number
  reviewCount: number
  category: string
  publisher: string
  pages: number
  description: string
  sampleChapterText?: string
  condition: 'Sách mới 100%' | '98% Likenew' | 'Sách cũ sưu tầm'
  sellerName: string
  sellerAvatar: string
  galleryImages?: string[]
  isbn?: string
  dimensions?: string
  weightGrams?: number
  coverType?: string
  publicationYear?: number
  translator?: string
  distributor?: string
  stockCount?: number
  soldCount?: number
  keyTakeaways?: string[]
  tableOfContents?: string[]
}

export interface HotBook {
  id: string
  title: string
  author: string
  price: number
  image: string
}

export interface UpcomingEvent {
  id: string
  title: string
  date: string
}

export interface ActiveUser {
  id: string
  name: string
  avatar: string
}