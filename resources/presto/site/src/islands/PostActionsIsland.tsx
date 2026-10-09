import { createSignal } from 'solid-js'

interface PostActionsIslandProps {
  postId: string
  initialLikeCount: number
  initialCommentCount: number
  initialShareCount: number
  initialLiked: boolean
  initialSaved: boolean
}

export function PostActionsIsland(props: PostActionsIslandProps) {
  const { 
    postId, 
    initialLikeCount, 
    initialCommentCount, 
    initialShareCount, 
    initialLiked, 
    initialSaved 
  } = props
  
  const [likeCount, setLikeCount] = createSignal(initialLikeCount)
  const [commentCount, setCommentCount] = createSignal(initialCommentCount)
  const [shareCount, setShareCount] = createSignal(initialShareCount)
  const [liked, setLiked] = createSignal(initialLiked)
  const [saved, setSaved] = createSignal(initialSaved)
  
  const handleToggleLike = () => {
    setLiked(!liked())
    setLikeCount(prev => (liked() ? prev - 1 : prev + 1))
  }
  
  const handleToggleSave = () => {
    setSaved(!saved())
    // In a real app, we'd call an API to save/unsave
    alert(saved() ? 'Đã bỏ lưu bài viết' : 'Đã lưu bài viết vào danh sách cá nhân')
  }
  
  const handleCommentsClick = () => {
    // In a real app, we'd open comments drawer
    alert('Opening comments...')
  }
  
  const handleShareClick = () => {
    navigator.clipboard?.writeText(window.location.href)
    alert('Đã sao chép liên kết bài viết!')
  }
  
  return (
    <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
      <div className="flex items-center space-x-6">
        <button
          onClick={handleToggleLike}
          className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
            liked() ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
          }`}
        >
          <heart className={`w-4 h-4 ${liked() ? 'fill-rose-600' : ''}`} />
          <span>{likeCount()}</span>
        </button>
        
        <button
          onClick={handleCommentsClick}
          className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
        >
          <messagecircle className="w-4 h-4" />
          <span>{commentCount()}</span>
        </button>
        
        <button
          onClick={handleShareClick}
          className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
        >
          <share2 className="w-4 h-4" />
          <span>{shareCount()}</span>
        </button>
      </div>
      
      <button
        onClick={handleToggleSave}
        className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
          saved() ? 'text-blue-600 font-bold' : 'hover:text-blue-600'
        }`}
      >
        <span className={`w-4 h-4 ${saved() ? 'fill-blue-600' : ''}`}>
          {saved() ? <bookmark className="fill-current" /> : <bookmark className="stroke-current" />}
        </span>
        <span>Lưu</span>
      </button>
    </div>
  )
}

// Icon components
function heart() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l7.78-7.78 5.5-5.5 5.5 5.5z" /></svg>
}

function messagecircle() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7.87 15.11a6.5 6.5 0 00-1.76 3.46l1.6-.62a4 4 0 003.58-3.63M14 6.5a5.5 5.5 0 11-11 0z" /></svg>
}

function share2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 12v.5a2.5 2.5 0 002.5 2.5H9" /></svg>
}

function bookmark() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 11H5a2 2 0 00-2 2v1a2 2 0 002 2h14a2 2 0 002-2v-1a2 2 0 00-2-2zM19 13v6a2 2 0 00-2 2H5a2 2 0 00-2-2v-6z" /></svg>
}