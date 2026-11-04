import { createSignal, onCleanup, onMount } from 'solid-js'

interface PomodoroTimerIslandProps {
  initialMinutes?: number
}

const STORAGE_KEY = 'bookowl:pomodoro'

interface PomodoroState {
  workMinutes: number
  shortBreakMinutes: number
  longBreakMinutes: number
  longBreakInterval: number
  autoStartBreaks: boolean
  autoStartPomodoros: boolean
  soundEnabled: boolean
  sessionsCompletedToday: number
  totalSessions: number
  totalMinutes: number
  currentState: 'work' | 'shortBreak' | 'longBreak'
  currentCycle: number
}

const defaultState: PomodoroState = {
  workMinutes: 25,
  shortBreakMinutes: 5,
  longBreakMinutes: 15,
  longBreakInterval: 4,
  autoStartBreaks: false,
  autoStartPomodoros: false,
  soundEnabled: true,
  sessionsCompletedToday: 0,
  totalSessions: 0,
  totalMinutes: 0,
  currentState: 'work',
  currentCycle: 1,
}

function formatTime(totalSeconds: number) {
  const mins = Math.max(0, Math.floor(totalSeconds / 60))
  const secs = Math.max(0, totalSeconds % 60)
  return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
}

export function PomodoroTimerIsland(props: PomodoroTimerIslandProps) {
  const [state, setState] = createSignal<PomodoroState>({ ...defaultState, workMinutes: props.initialMinutes ?? 25 })
  const [seconds, setSeconds] = createSignal((props.initialMinutes ?? 25) * 60)
  const [isRunning, setIsRunning] = createSignal(false)
  const [showSettings, setShowSettings] = createSignal(false)
  const [tab, setTab] = createSignal<'timer' | 'stats' | 'settings'>('timer')

  let timerInterval: number | undefined
  let audioCtx: AudioContext | null = null

  const playSound = () => {
    if (!state().soundEnabled) return
    try {
      if (!audioCtx) {
        audioCtx = new (window.AudioContext || (window as any).webkitAudioContext)()
      }
      const osc = audioCtx.createOscillator()
      const gain = audioCtx.createGain()
      osc.connect(gain)
      gain.connect(audioCtx.destination)
      osc.frequency.value = 880
      osc.type = 'sine'
      gain.gain.setValueAtTime(0.3, audioCtx.currentTime)
      gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.5)
      osc.start(audioCtx.currentTime)
      osc.stop(audioCtx.currentTime + 0.5)
    } catch (e) {}
  }

  const getDurationForState = (s: PomodoroState = state()) => {
    if (s.currentState === 'shortBreak') return s.shortBreakMinutes * 60
    if (s.currentState === 'longBreak') return s.longBreakMinutes * 60
    return s.workMinutes * 60
  }

  const saveLocal = (s: PomodoroState) => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(s))
    } catch (e) {}
  }

  const loadLocal = () => {
    try {
      const raw = localStorage.getItem(STORAGE_KEY)
      if (raw) {
        const parsed = JSON.parse(raw)
        const merged = { ...defaultState, ...parsed }
        setState(merged)
        setSeconds(getDurationForState(merged))
      }
    } catch (e) {}
  }

  const syncFromServer = async () => {
    try {
      const res = await fetch('/api/pomodoro', { credentials: 'same-origin' })
      const json = await res.json()
      if (json?.success && json?.data) {
        const d = json.data
        const merged: PomodoroState = {
          workMinutes: d.workMinutes ?? 25,
          shortBreakMinutes: d.shortBreakMinutes ?? 5,
          longBreakMinutes: d.longBreakMinutes ?? 15,
          longBreakInterval: d.longBreakInterval ?? 4,
          autoStartBreaks: !!d.autoStartBreaks,
          autoStartPomodoros: !!d.autoStartPomodoros,
          soundEnabled: d.soundEnabled !== false,
          sessionsCompletedToday: d.sessionsCompletedToday ?? 0,
          totalSessions: d.totalSessions ?? 0,
          totalMinutes: d.totalMinutes ?? 0,
          currentState: d.currentState === 'shortBreak' || d.currentState === 'longBreak' ? d.currentState : 'work',
          currentCycle: d.currentCycle ?? 1,
        }
        setState(merged)
        setSeconds(getDurationForState(merged))
        saveLocal(merged)
      }
    } catch (e) {}
  }

  const saveToServer = async (patch: Partial<PomodoroState>) => {
    try {
      await fetch('/api/pomodoro', {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(patch),
      })
    } catch (e) {}
  }

  const completeSession = async () => {
    try {
      const res = await fetch('/api/pomodoro/session/complete', {
        method: 'POST',
        credentials: 'same-origin',
      })
      const json = await res.json()
      if (json?.success && json?.data) {
        const d = json.data
        setState((prev) => ({
          ...prev,
          sessionsCompletedToday: d.sessionsCompletedToday ?? prev.sessionsCompletedToday + 1,
          totalSessions: d.totalSessions ?? prev.totalSessions + 1,
          totalMinutes: d.totalMinutes ?? prev.totalMinutes + prev.workMinutes,
          currentCycle: d.currentCycle ?? prev.currentCycle,
        }))
        saveLocal(state())
      }
    } catch (e) {}
  }

  const switchToNext = async () => {
    stopTimer()
    const current = state()
    if (current.currentState === 'work') {
      await completeSession()
      const updated = state()
      if (updated.currentCycle % Math.max(1, updated.longBreakInterval) === 0) {
        setState((prev) => ({ ...prev, currentState: 'longBreak' }))
        setSeconds(updated.longBreakMinutes * 60)
        if (updated.autoStartBreaks) startTimer()
      } else {
        setState((prev) => ({ ...prev, currentState: 'shortBreak' }))
        setSeconds(updated.shortBreakMinutes * 60)
        if (updated.autoStartBreaks) startTimer()
      }
    } else {
      setState((prev) => ({ ...prev, currentState: 'work' }))
      setSeconds(current.workMinutes * 60)
      if (current.autoStartPomodoros) startTimer()
    }
    const s = state()
    saveLocal(s)
    saveToServer({ current_state: s.currentState, current_cycle: s.currentCycle })
    playSound()
  }

  const startTimer = () => {
    if (timerInterval) return
    setIsRunning(true)
    timerInterval = window.setInterval(() => {
      setSeconds((prev) => {
        if (prev <= 1) {
          switchToNext()
          return 0
        }
        return prev - 1
      })
    }, 1000)
  }

  const stopTimer = () => {
    if (timerInterval) {
      clearInterval(timerInterval)
      timerInterval = undefined
    }
    setIsRunning(false)
  }

  const handleToggleTimer = () => {
    if (isRunning()) {
      stopTimer()
    } else {
      startTimer()
    }
  }

  const resetTimer = () => {
    stopTimer()
    setSeconds(getDurationForState(state()))
    setState((prev) => ({ ...prev, currentState: 'work' }))
    saveLocal(state())
  }

  const updateSetting = (key: keyof PomodoroState, value: any) => {
    setState((prev) => {
      const next = { ...prev, [key]: value }
      saveLocal(next)
      return next
    })
    const map: Record<string, string> = {
      workMinutes: 'work_minutes',
      shortBreakMinutes: 'short_break_minutes',
      longBreakMinutes: 'long_break_minutes',
      longBreakInterval: 'long_break_interval',
      autoStartBreaks: 'auto_start_breaks',
      autoStartPomodoros: 'auto_start_pomodoros',
      soundEnabled: 'sound_enabled',
    }
    if (map[key]) {
      saveToServer({ [map[key]]: value })
    }
    if (key === 'workMinutes' && state().currentState === 'work' && !isRunning()) {
      setSeconds((Number(value) || 25) * 60)
    }
  }

  onMount(() => {
    loadLocal()
    syncFromServer()
  })

  onCleanup(() => {
    if (timerInterval) clearInterval(timerInterval)
  })

  const currentDuration = () => getDurationForState(state())
  const progress = () => {
    const d = currentDuration()
    if (d === 0) return 100
    return Math.max(0, Math.min(100, ((d - seconds()) / d) * 100))
  }

  const stateLabel = () => {
    const s = state()
    if (s.currentState === 'shortBreak') return 'Nghỉ ngắn'
    if (s.currentState === 'longBreak') return 'Nghỉ dài'
    return 'Tập trung'
  }

  return (
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
      <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Pomodoro Timer</h3>
        <button onClick={() => setTab(tab() === 'settings' ? 'timer' : 'settings')} class="p-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-50">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
        </button>
      </div>

      {tab() === 'timer' && (
        <div class="p-4 space-y-3">
          <div class="text-center">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-slate-50 text-xs font-semibold text-slate-600 mb-2">
              {stateLabel()} • Chu kỳ {state().currentCycle}/{state().longBreakInterval}
            </div>
            <div class="text-4xl font-black text-slate-900 tracking-tight tabular-nums">{formatTime(seconds())}</div>
            <div class="mt-2 h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-blue-600 transition-all duration-1000" style={{ width: `${progress()}%` }}></div>
            </div>
          </div>

          <div class="flex items-center justify-center gap-2">
            <button onClick={handleToggleTimer} class="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center shadow-sm">
              {isRunning() ? (
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>
              ) : (
                <svg class="w-4 h-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"></path></svg>
              )}
            </button>
            <button onClick={resetTimer} class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center border border-slate-200">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </button>
            <button onClick={switchToNext} class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center border border-slate-200">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"></path></svg>
            </button>
          </div>

          <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Hôm nay</span>
            <span class="font-bold text-slate-800">{state().sessionsCompletedToday} phiên • {(state().totalMinutes / 60).toFixed(1)}h</span>
          </div>
        </div>
      )}

      {tab() === 'settings' && (
        <div class="p-4 space-y-3">
          <div class="grid grid-cols-2 gap-2">
            <label class="text-xs text-slate-600">Tập trung (phút)
              <input type="number" min="1" max="60" value={state().workMinutes} onInput={(e:any) => updateSetting('workMinutes', parseInt(e.target.value)||25)} class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm" />
            </label>
            <label class="text-xs text-slate-600">Nghỉ ngắn (phút)
              <input type="number" min="1" max="30" value={state().shortBreakMinutes} onInput={(e:any) => updateSetting('shortBreakMinutes', parseInt(e.target.value)||5)} class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm" />
            </label>
            <label class="text-xs text-slate-600">Nghỉ dài (phút)
              <input type="number" min="1" max="60" value={state().longBreakMinutes} onInput={(e:any) => updateSetting('longBreakMinutes', parseInt(e.target.value)||15)} class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm" />
            </label>
            <label class="text-xs text-slate-600">Chu kỳ nghỉ dài
              <input type="number" min="2" max="10" value={state().longBreakInterval} onInput={(e:any) => updateSetting('longBreakInterval', parseInt(e.target.value)||4)} class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm" />
            </label>
          </div>
          <label class="flex items-center justify-between text-xs text-slate-600">
            Tự động bắt đầu nghỉ
            <input type="checkbox" checked={state().autoStartBreaks} onChange={(e:any) => updateSetting('autoStartBreaks', e.target.checked)} />
          </label>
          <label class="flex items-center justify-between text-xs text-slate-600">
            Tự động bắt đầu phiên mới
            <input type="checkbox" checked={state().autoStartPomodoros} onChange={(e:any) => updateSetting('autoStartPomodoros', e.target.checked)} />
          </label>
          <label class="flex items-center justify-between text-xs text-slate-600">
            Âm báo
            <input type="checkbox" checked={state().soundEnabled} onChange={(e:any) => updateSetting('soundEnabled', e.target.checked)} />
          </label>
        </div>
      )}
    </div>
  )
}
