import { createSignal } from 'solid-js'

interface PomodoroTimerIslandProps {
  initialMinutes?: number
}

export function PomodoroTimerIsland(props: PomodoroTimerIslandProps) {
  const { initialMinutes = 25 } = props
  const [seconds, setSeconds] = createSignal(initialMinutes * 60)
  const [isRunning, setIsRunning] = createSignal(false)
  
  let timerInterval: any = null
  
  // Timer logic
  const handleToggleTimer = () => {
    setIsRunning(!isRunning())
    if (isRunning()) {
      // Stop timer
      if (timerInterval) clearInterval(timerInterval)
    } else {
      // Start timer
      timerInterval = setInterval(() => {
        setSeconds(prev => {
          if (prev <= 0) {
            setIsRunning(false)
            clearInterval(timerInterval)
            return 0
          }
          return prev - 1
        })
      }, 1000)
    }
  }
  
  const formatTime = (totalSeconds: number) => {
    const mins = Math.floor(totalSeconds / 60)
    const secs = totalSeconds % 60
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
  }
  
  // Cleanup on unmount would go here with onCleanup
  
  return (
    <div className="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
      <div className="flex items-center justify-between mb-3">
        <h3 className="text-sm font-bold text-slate-900">Timer Đọc Sách</h3>
        <button
          onClick={handleToggleTimer}
          className="p-1 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors"
        >
          {isRunning() ? <pause className="w-4 h-4" /> : <play className="w-4 h-4" />}
        </button>
      </div>
      
      <div className="text-center mb-4">
        <div className="flex items-center justify-center space-x-2">
          <div className="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center">
            <timer className="w-6 h-6 text-blue-600" />
          </div>
          <span className="text-2xl font-bold text-slate-900">{formatTime(seconds())}</span>
        </div>
        <p className="text-xs text-slate-500 mt-1">
          {isRunning() ? 'Đang đếm ngược...' : 'Nhấn để bắt đầu'}
        </p>
      </div>
      
      <div className="mt-4 space-y-2 text-xs text-slate-600">
        <div className="flex items-center">
          <clock className="w-4 h-4 text-slate-400" />
          <span className="ml-1">25 phút</span>
        </div>
        <div className="flex items-center">
          <circleicon className="w-4 h-4 text-slate-400" />
          <span className="ml-1">Chế độ làm việc</span>
        </div>
      </div>
    </div>
  )
}

// Icon components
function timer() {
  return <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3" /></svg>
}

function pause() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6v6m4-6v6" /></svg>
}

function play() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 4l11 7-11 7V4z" /></svg>
}

function clock() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 2a10 10 0 100 20 12A10 10 0 0012 2zm0 20a8 8 0 010-16z" /></svg>
}

function circleicon() {
  return <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 2a10 10 0 100 20 12A10 10 0 0012 2zm0 20a8 8 0 010-16z" /></svg>
}