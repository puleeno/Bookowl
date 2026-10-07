import React, { useState, useEffect, useRef } from 'react';
import {
  Play,
  Pause,
  RotateCcw,
  Volume2,
  VolumeX,
  Sparkles,
  Headphones,
  FastForward,
  ChevronDown,
  ChevronUp,
  Wand2,
} from 'lucide-react';

interface AiAudioPlayerProps {
  bookTitle: string;
  author: string;
  summaryText: string;
  coverImage?: string;
}

export const AiAudioPlayer: React.FC<AiAudioPlayerProps> = ({
  bookTitle,
  author,
  summaryText,
  coverImage,
}) => {
  const [isPlaying, setIsPlaying] = useState(false);
  const [currentTime, setCurrentTime] = useState(0);
  const [playbackSpeed, setPlaybackSpeed] = useState<number>(1.0);
  const [isMuted, setIsMuted] = useState(false);
  const [isExpanded, setIsExpanded] = useState(false);
  const [voiceVoiceAvailable, setVoiceAvailable] = useState(false);

  // Estimate duration: ~2.5 words per second
  const wordCount = summaryText.trim().split(/\s+/).length;
  const estimatedDuration = Math.max(30, Math.round((wordCount / 2.5)));
  const duration = estimatedDuration;

  const timerRef = useRef<NodeJS.Timeout | null>(null);
  const utteranceRef = useRef<SpeechSynthesisUtterance | null>(null);

  // Check speech synthesis support
  useEffect(() => {
    if ('speechSynthesis' in window) {
      setVoiceAvailable(true);
    }
  }, []);

  // Cleanup speech on unmount
  useEffect(() => {
    return () => {
      if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
      }
      if (timerRef.current) clearInterval(timerRef.current);
    };
  }, []);

  // Sync state when book Title or summary changes
  useEffect(() => {
    if ('speechSynthesis' in window) {
      window.speechSynthesis.cancel();
    }
    setIsPlaying(false);
    setCurrentTime(0);
    if (timerRef.current) clearInterval(timerRef.current);
  }, [bookTitle, summaryText]);

  // Handle Play / Pause logic
  const togglePlay = () => {
    if (isPlaying) {
      // Pause
      setIsPlaying(false);
      if ('speechSynthesis' in window && window.speechSynthesis.speaking) {
        window.speechSynthesis.pause();
      }
      if (timerRef.current) clearInterval(timerRef.current);
    } else {
      // Play
      setIsPlaying(true);

      if ('speechSynthesis' in window) {
        if (window.speechSynthesis.paused) {
          window.speechSynthesis.resume();
        } else {
          window.speechSynthesis.cancel();
          const cleanText = `S�ch ${bookTitle}, t�c gi ${author}. T�m tt ni dung: ${summaryText}`;
          const utterance = new SpeechSynthesisUtterance(cleanText);
          utterance.lang = 'vi-VN';
          utterance.rate = playbackSpeed;
          utterance.volume = isMuted ? 0 : 1;

          // Try finding a Vietnamese voice
          const voices = window.speechSynthesis.getVoices();
          const viVoice = voices.find((v) => v.lang.includes('vi') || v.lang.includes('VI'));
          if (viVoice) {
            utterance.voice = viVoice;
          }

          utterance.onend = () => {
            setIsPlaying(false);
            setCurrentTime(duration);
            if (timerRef.current) clearInterval(timerRef.current);
          };

          utterance.onerror = () => {
            setIsPlaying(false);
            if (timerRef.current) clearInterval(timerRef.current);
          };

          utteranceRef.current = utterance;
          window.speechSynthesis.speak(utterance);
        }
      }

      // Progress Timer
      if (timerRef.current) clearInterval(timerRef.current);
      timerRef.current = setInterval(() => {
        setCurrentTime((prev) => {
          if (prev >= duration) {
            setIsPlaying(false);
            if (timerRef.current) clearInterval(timerRef.current);
            return 0;
          }
          return prev + 1;
        });
      }, 1000 / playbackSpeed);
    }
  };

  const handleRestart = () => {
    if ('speechSynthesis' in window) {
      window.speechSynthesis.cancel();
    }
    setCurrentTime(0);
    setIsPlaying(false);
    if (timerRef.current) clearInterval(timerRef.current);
  };

  const handleSeek = (e: React.ChangeEvent<HTMLInputElement>) => {
    const newTime = Number(e.target.value);
    setCurrentTime(newTime);
    // Restart voice from offset if playing
    if (isPlaying && 'speechSynthesis' in window) {
      window.speechSynthesis.cancel();
      togglePlay();
    }
  };

  const handleSpeedChange = () => {
    const speeds = [1.0, 1.25, 1.5, 2.0];
    const nextIdx = (speeds.indexOf(playbackSpeed) + 1) % speeds.length;
    const newSpeed = speeds[nextIdx];
    setPlaybackSpeed(newSpeed);

    if (utteranceRef.current && 'speechSynthesis' in window) {
      utteranceRef.current.rate = newSpeed;
    }
  };

  const toggleMute = () => {
    setIsMuted(!isMuted);
    if ('speechSynthesis' in window && utteranceRef.current) {
      utteranceRef.current.volume = isMuted ? 1 : 0;
    }
  };

  const formatTime = (seconds: number) => {
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  };

  // AI Key Bullet Points generator from text
  const keyPoints = [
    `Bi cnh v� t tng ct l�i ca cun s�ch ${bookTitle}.`,
    `Phng ph�p ng dng thc t v�o i sng v� c�ng vic.`,
    `Li khuy�n t gi� t t�c gi ${author} gi�p bn ph�t trin bn th�n.`,
  ];

  return (
    <div className="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-2xl p-3.5 shadow-xl border border-indigo-500/30 overflow-hidden relative group">
      {/* Background Subtle Glow Accent */}
      <div className="absolute -right-8 -top-8 w-24 h-24 bg-indigo-500/10 rounded-full blur-xl pointer-events-none" />

      {/* Top Header Bar */}
      <div className="flex items-center justify-between gap-2 mb-2.5">
        <div className="flex items-center gap-2">
          <span className="inline-flex items-center gap-1 bg-gradient-to-r from-amber-400 to-rose-500 text-slate-950 font-black text-[10px] px-2 py-0.5 rounded-full shadow-xs uppercase tracking-wider">
            <Sparkles className="w-3 h-3 fill-slate-950" />
            AI Voice Summary
          </span>
          <span className="text-slate-400 text-[11px] font-medium hidden sm:inline">
            Ging c AI th�ng minh
          </span>
        </div>

        <button
          onClick={() => setIsExpanded(!isExpanded)}
          className="text-indigo-200 hover:text-white text-xs font-semibold flex items-center gap-1 transition-colors cursor-pointer"
        >
          <Wand2 className="w-3.5 h-3.5 text-amber-400" />
          <span>{isExpanded ? 'n 3 � ch�nh' : 'Xem 3 � ch�nh'}</span>
          {isExpanded ? (
            <ChevronUp className="w-3.5 h-3.5" />
          ) : (
            <ChevronDown className="w-3.5 h-3.5" />
          )}
        </button>
      </div>

      {/* Main Mini Player Controls Row */}
      <div className="flex items-center gap-3">
        {/* Play/Pause Button */}
        <button
          onClick={togglePlay}
          className="w-10 h-10 rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-400 hover:to-indigo-500 active:scale-95 text-white flex items-center justify-center shadow-md shadow-indigo-500/25 transition-all cursor-pointer flex-shrink-0"
          title={isPlaying ? 'Tm dng' : 'Nghe t�m tt AI'}
        >
          {isPlaying ? (
            <Pause className="w-5 h-5 fill-white" />
          ) : (
            <Play className="w-5 h-5 fill-white ml-0.5" />
          )}
        </button>

        {/* Info & Sound Wave Visualizer */}
        <div className="flex-1 min-w-0">
          <div className="flex items-center justify-between gap-2 mb-1">
            <div className="flex items-center gap-1.5 truncate">
              <Headphones className="w-3.5 h-3.5 text-indigo-400 flex-shrink-0" />
              <p className="text-xs font-extrabold text-white truncate">
                T�m tt audio: {bookTitle}
              </p>
            </div>

            {/* Sound wave bars when playing */}
            {isPlaying && (
              <div className="flex items-end gap-0.5 h-3 flex-shrink-0">
                <span className="w-0.5 bg-amber-400 rounded-full animate-pulse h-2" />
                <span className="w-0.5 bg-indigo-400 rounded-full animate-bounce h-3" />
                <span className="w-0.5 bg-rose-400 rounded-full animate-pulse h-1.5" />
                <span className="w-0.5 bg-amber-400 rounded-full animate-bounce h-2.5" />
              </div>
            )}
          </div>

          {/* Progress Slider */}
          <div className="flex items-center gap-2">
            <span className="text-[10px] font-mono text-indigo-300 w-8">
              {formatTime(currentTime)}
            </span>
            <input
              type="range"
              min={0}
              max={duration}
              value={currentTime}
              onChange={handleSeek}
              className="flex-1 h-1 bg-slate-700 appearance-none rounded-lg accent-indigo-400 cursor-pointer"
            />
            <span className="text-[10px] font-mono text-slate-400 w-8 text-right">
              {formatTime(duration)}
            </span>
          </div>
        </div>

        {/* Secondary Controls: Speed, Restart, Mute */}
        <div className="flex items-center gap-1 flex-shrink-0">
          <button
            onClick={handleSpeedChange}
            className="px-2 py-1 bg-slate-800/80 hover:bg-slate-700 text-indigo-200 rounded-lg text-[10px] font-bold border border-slate-700 transition-colors cursor-pointer"
            title="i tc  c"
          >
            {playbackSpeed}x
          </button>

          <button
            onClick={handleRestart}
            className="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition-colors cursor-pointer"
            title="Ph�t li t u"
          >
            <RotateCcw className="w-3.5 h-3.5" />
          </button>

          <button
            onClick={toggleMute}
            className="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition-colors cursor-pointer"
            title={isMuted ? 'Bt �m thanh' : 'Tt ting'}
          >
            {isMuted ? (
              <VolumeX className="w-3.5 h-3.5 text-rose-400" />
            ) : (
              <Volume2 className="w-3.5 h-3.5" />
            )}
          </button>
        </div>
      </div>

      {/* Expanded Section: 3 Key AI Summary Highlights */}
      {isExpanded && (
        <div className="mt-3 pt-3 border-t border-slate-800/80 text-xs space-y-2 animate-in fade-in slide-in-from-top-1">
          <p className="text-[11px] font-bold text-amber-300 flex items-center gap-1">
            <Sparkles className="w-3 h-3" /> 3 im Ni Bt T�m Tt T ng:
          </p>
          <ul className="space-y-1.5 pl-1">
            {keyPoints.map((point, index) => (
              <li key={index} className="flex items-start gap-2 text-slate-300 text-[11px]">
                <span className="w-4 h-4 rounded-full bg-indigo-900 text-indigo-200 font-bold flex items-center justify-center text-[9px] flex-shrink-0 mt-0.5">
                  {index + 1}
                </span>
                <span>{point}</span>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
};
