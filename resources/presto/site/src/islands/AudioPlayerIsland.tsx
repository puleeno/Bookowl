import { createSignal } from 'solid-js'

interface AudioPlayerIslandProps {
  postId: string
  initialPlaying?: boolean
  initialProgress?: number
  initialLikeCount?: number
  initialLiked?: boolean
}

export function AudioPlayerIsland(props: AudioPlayerIslandProps) {
  const { postId, initialPlaying = false, initialProgress = 0, initialLikeCount = 0, initialLiked = false } = props
  
  const [isPlaying, setIsPlaying] = createSignal(initialPlaying)
  const [progress, setProgress] = createSignal(initialProgress)
  const [likeCount, setLikeCount] = createSignal(initialLikeCount)
  const [liked, setLiked] = createSignal(initialLiked)
  
  // Audio progress timer
  let audioTimer: any = null
  
  // Start/stop audio progress timer when playing state changes
  // In a real implementation, we'd use createEffect here, but for simplicity:
  const handleTogglePlay = () => {
    setIsPlaying(!isPlaying())
    if (isPlaying()) {
      // Start timer
      audioTimer = setInterval(() => {
        setProgress(prev => (prev >= 100 ? 0 : prev + 1))
      }, 1000)
    } else {
      // Stop timer
      if (audioTimer) clearInterval(audioTimer)
    }
  }
  
  const handleProgressClick = (e: MouseEvent) => {
    const target = e.currentTarget as HTMLElement
    const rect = target.getBoundingClientRect()
    const clickX = e.clientX - rect.left
    setProgress(Math.round((clickX / rect.width) * 100))
  }
  
  const handleToggleLike = () => {
    setLiked(!liked())
    setLikeCount(prev => (liked() ? prev - 1 : prev + 1))
  }
  
  const handleShareClick = () => {
    navigator.clipboard?.writeText(window.location.href)
    // In a real app, we'd show a toast
    alert('Đã sao chép liên kết audio podcast!')
  }
  
  const handleCommentsClick = () => {
    // In a real app, we'd open comments drawer
    alert('Opening comments...')
  }
  
  // Cleanup timer on unmount
  // In a real SolidJS app, we'd use onCleanup
  
  return (
    <div className="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-3.5">
      <button
        onClick={handleTogglePlay}
        className="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white flex items-center justify-center shadow-xs transition-all flex-shrink-0 cursor-pointer"
        title={isPlaying() ? 'Tạm dừng audio' : 'Nghe audio tóm tắt'}
      >
        {isPlaying() ? (
          <pause className="w-4 h-4 fill-white" />
        ) : (
          <play className="w-4 h-4 fill-white ml-0.5" />
        )}
      </button>
      
      <div className="flex-1 space-y-1">
        <div
          onClick={handleProgressClick}
          className="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative cursor-pointer"
        >
          <div
            className="bg-blue-600 h-full rounded-full transition-all duration-300"
            style={{ width: `${progress()}%` }}
          />
        </div>
      </div>
      
      <div className="flex items-center space-x-1.5 text-xs text-slate-500 font-mono font-medium flex-shrink-0">
        <volume2 className="w-4 h-4 text-slate-400" />
        <span>
          {isPlaying() ? `01:25` : `00:00`} / 45:00
        </span>
      </div>
      
      <div className="flex items-center space-x-6 text-xs text-slate-500 font-semibold">
        <button
          onClick={handleToggleLike}
          className={`flex items-center space-x-1.5 cursor-pointer transition-colors ${
            liked() ? 'text-rose-600 font-bold' : 'hover:text-rose-500'
          }`}
        >
          <heart className={`w-4 h-4 ${liked() ? 'fill-rose-600' : ''}`} />
          <span>${(likeCount() / 1000).toFixed(1)}K</span>
        </button>
        
        <button
          onClick={handleCommentsClick}
          className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
        >
          <messagecircle className="w-4 h-4" />
          <span>128</span>
        </button>
        
        <button
          onClick={handleShareClick}
          className="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
        >
          <share2 className="w-4 h-4" />
          <span>45</span>
        </button>
      </div>
    </div>
  )
}

// Icon components (inline for simplicity)
function pause() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6v6m4-6v6" /></svg>
}

function play() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 4l11 7-11 7V4z" /></svg>
}

function heart() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l7.78-7.78 5.5-5.5 5.5 5.5z" /></svg>
}

function messagecircle() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7.87 15.11a6.5 6.5 0 00-1.76 3.46l1.6-.62a4 4 0 003.58-3.63M14 6.5a5.5 5.5 0 11-11 0z" /></svg>
}

function share2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 12v.5a2.5 2.5 0 002.5 2.5H9" /></svg>
}

function volume2() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15.54 8.46a5 5 0 010 7.08M5 9h14M5 5h6.5a1.5 1.5 0 010 3H5a2 2 0 010-4z" /></svg>
}