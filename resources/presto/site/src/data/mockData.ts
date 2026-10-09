import type { Post, StoryCategory, BookDetail, HotBook, UpcomingEvent, ActiveUser } from '../types'

export const INITIAL_STORIES: StoryCategory[] = [
  { id: 'story-1', title: 'Văn học', imageUrl: 'https://images.unsplash.com/photo-1507842229458-57754d9093a1?auto=format&fit=crop&q=80&w=150', filterKey: 'van-hoc' },
  { id: 'story-2', title: 'Kinh doanh', imageUrl: 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=150', filterKey: 'kinh-doanh' },
  { id: 'story-3', title: 'Tâm lý', imageUrl: 'https://images.unsplash.com/photo-1475483768296-6163e08872a1?auto=format&fit=crop&q=80&w=150', filterKey: 'tam-ly' },
  { id: 'story-4', title: 'Khoa học', imageUrl: 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&q=80&w=150', filterKey: 'khoa-hoc' },
  { id: 'story-5', title: 'Tiểu thuyết', imageUrl: 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&q=80&w=150', filterKey: 'tieu-thuyet' },
  { id: 'story-6', title: 'Kỹ năng', imageUrl: 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&q=80&w=150', filterKey: 'ky-nang' },
  { id: 'story-7', title: 'Thiếu nhi', imageUrl: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=150', filterKey: 'thieu-nhi' },
  { id: 'story-8', title: 'Lịch sử', imageUrl: 'https://images.unsplash.com/photo-1461360143403-4e489f7a2c6c?auto=format&fit=crop&q=80&w=150', filterKey: 'lich-su' },
]

export const INITIAL_POSTS: Post[] = [
  {
    id: 'post-1',
    author: {
      name: 'Thu Hà',
      avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
      badge: 'Top Reviewer',
    },
    timeAgo: '2 giờ trước',
    content: 'Vừa đọc xong cuốn "Atomic Habits" của James Clear. Thực sự là một cuốn sách đáng đọc về việc xây dựng thói quen!',
    bookInfo: {
      id: 'bk-atomic-habits',
      title: 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
      authorName: 'James Clear',
      price: 189000,
      originalPrice: 220000,
      ctaText: 'Xem chi tiết',
      ctaStyle: 'blue',
      rating: 4.8,
      category: 'Kỹ năng sống, Phát triển bản thân',
      publisher: 'NXB Thế Giới',
      pages: 350,
      description: 'Một cuốn cẩm nang toàn diện và thực tế về cách phá vỡ thói quen xấu và hình thành thói quen tốt mỗi ngày.',
    },
    actionType: 'buy_direct',
    stats: { likes: 256, commentsCount: 48, shares: 12, isLiked: false, isSaved: false },
    categoryTag: 'review',
  },
  {
    id: 'post-2',
    author: {
      name: 'Mai Phương',
      avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
    },
    timeAgo: '2 giờ trước',
    content: 'Cùng thảo luận về những thói quen nhỏ tạo nên sự thay đổi lớn trong cuốn sách bestseller của James Clear.',
    stats: { likes: 2500, commentsCount: 128, shares: 45, isLiked: false, isSaved: false },
    categoryTag: 'audio',
  },
  {
    id: 'post-3',
    author: {
      name: 'Sách & Cuộc Sống',
      avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
      verified: true,
    },
    timeAgo: '3 giờ trước',
    content: 'Cùng khám phá những bài học thú vị từ cuốn sách của Mark Manson về nghệ thuật sống hạnh phúc.',
    stats: { likes: 1800, commentsCount: 89, shares: 34, isLiked: false, isSaved: false },
    categoryTag: 'video',
  },
]

export const FEATURED_BOOKS: BookDetail[] = [
  {
    id: 'bk-dac-nhan-tam',
    title: 'Đắc Nhân Tâm',
    author: 'Dale Carnegie',
    coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
    price: 169000,
    originalPrice: 199000,
    rating: 5.0,
    reviewCount: 380,
    category: 'Kỹ năng sống',
    publisher: 'NXB Tổng Hợp',
    pages: 320,
    description: 'Cuốn sách nghệ thuật thu phục lòng người kinh điển nhất mọi thời đại.',
    condition: 'Sách mới 100%',
    sellerName: 'Nhà Sách Phương Nam',
    sellerAvatar: 'https://images.unsplash.com/photo-1560472354-b33ff0c44a43?auto=format&fit=crop&q=80&w=100',
  },
  {
    id: 'bk-tu-duy-phan-bien',
    title: 'Tư Duy Phản Biện',
    author: 'Richard Paul',
    coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
    price: 189000,
    originalPrice: 210000,
    rating: 4.8,
    reviewCount: 210,
    category: 'Tư duy, Kỹ năng',
    publisher: 'NXB Thế Giới',
    pages: 280,
    description: 'Rèn luyện thói quen tư duy sắc bén, phân tích đa chiều và độc lập.',
    condition: 'Sách mới 100%',
    sellerName: 'Nhà Sách Phương Nam',
    sellerAvatar: 'https://images.unsplash.com/photo-1560472354-b33ff0c44a43?auto=format&fit=crop&q=80&w=100',
  },
  {
    id: 'bk-nguoi-giau-co-babylon',
    title: 'Người Giàu Có Nhất Thành Babylon',
    author: 'George S. Clason',
    coverImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
    price: 149000,
    originalPrice: 179000,
    rating: 4.9,
    reviewCount: 310,
    category: 'Kinh doanh, Tài chính',
    publisher: 'NXB Trẻ',
    pages: 240,
    description: 'Bí quyết quản lý tài chính và làm giàu vượt thời gian.',
    condition: 'Sách mới 100%',
    sellerName: 'Nhà Sách Phương Nam',
    sellerAvatar: 'https://images.unsplash.com/photo-1560472354-b33ff0c44a43?auto=format&fit=crop&q=80&w=100',
  },
]

export const HOT_BOOKS: HotBook[] = [
  { id: 'hot-1', title: 'Sách hot 1', author: 'Tác giả 1', price: 199000, image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300' },
  { id: 'hot-2', title: 'Sách hot 2', author: 'Tác giả 2', price: 199000, image: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300' },
  { id: 'hot-3', title: 'Sách hot 3', author: 'Tác giả 3', price: 199000, image: 'https://images.unsplash.com/photo-1509021436665-8f07dbf5bf1d?auto=format&fit=crop&q=80&w=300' },
  { id: 'hot-4', title: 'Sách hot 4', author: 'Tác giả 4', price: 199000, image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300' },
  { id: 'hot-5', title: 'Sách hot 5', author: 'Tác giả 5', price: 199000, image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300' },
]

export const UPCOMING_EVENTS: UpcomingEvent[] = [
  { id: 'ev-1', title: 'Ra mắt sách "Khởi nghiệp 4.0"', date: '28 Th2, 2024' },
  { id: 'ev-2', title: 'Gặp gỡ tác giả Nguyễn Nhật Ánh', date: '28 Th2, 2024' },
  { id: 'ev-3', title: 'Workshop đọc sách hiệu quả', date: '28 Th2, 2024' },
]

export const ACTIVE_USERS: ActiveUser[] = [
  { id: 'u1', name: 'User 1', avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=150' },
  { id: 'u2', name: 'User 2', avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150' },
  { id: 'u3', name: 'User 3', avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150' },
  { id: 'u4', name: 'User 4', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150' },
  { id: 'u5', name: 'User 5', avatar: 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&q=80&w=150' },
  { id: 'u6', name: 'User 6', avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150' },
  { id: 'u7', name: 'User 7', avatar: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=150' },
  { id: 'u8', name: 'User 8', avatar: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150' },
]

export const POPULAR_CATEGORIES = [
  'Văn học',
  'Kinh doanh',
  'Tâm lý học',
  'Khoa học',
  'Tiểu thuyết',
  'Kỹ năng sống',
  'Thiếu nhi',
  'Lịch sử',
]

export const TRENDING_HASHTAGS = [
  '#SachMoiRaMat',
  '#ReviewSach',
  '#TacGiaTre',
  '#DocSachMoiNgay',
  '#KyNangSong',
]