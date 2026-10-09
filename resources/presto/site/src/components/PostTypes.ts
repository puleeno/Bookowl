export const POST_TYPES = {
  REGULAR: 'regular',
  AUDIO: 'audio',
  VIDEO: 'video',
  BOOK_GRID: 'book_grid',
  SPONSORED: 'sponsored'
} as const;

export type PostType = typeof POST_TYPES[keyof typeof POST_TYPES];