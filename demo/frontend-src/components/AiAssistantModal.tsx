import React, { useState } from 'react';
import { X, Sparkles, Send, BookOpen, Bot, Lightbulb, RefreshCw } from 'lucide-react';

interface AiAssistantModalProps {
  isOpen: boolean;
  onClose: () => void;
}

export const AiAssistantModal: React.FC<AiAssistantModalProps> = ({ isOpen, onClose }) => {
  const [prompt, setPrompt] = useState('');
  const [messages, setMessages] = useState<{ role: 'user' | 'ai'; text: string }[]>([
    {
      role: 'ai',
      text: 'Xin ch�o! T�i l� Tr L� AI c S�ch ca BookOwl . Bn mun t�m s�ch theo ch  g�, t�m tt s�ch hay gi � cun s�ch ph� hp h�m nay?',
    },
  ]);
  const [isLoading, setIsLoading] = useState(false);

  if (!isOpen) return null;

  const handleSend = async (customPrompt?: string) => {
    const textToSend = customPrompt || prompt;
    if (!textToSend.trim() || isLoading) return;

    const userMsg = { role: 'user' as const, text: textToSend };
    setMessages((prev) => [...prev, userMsg]);
    if (!customPrompt) setPrompt('');
    setIsLoading(true);

    try {
      const res = await fetch('/api/ai-book-assistant', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ prompt: textToSend, type: 'recommendation' }),
      });
      const data = await res.json();
      if (data.result) {
        setMessages((prev) => [...prev, { role: 'ai', text: data.result }]);
      } else {
        setMessages((prev) => [
          ...prev,
          { role: 'ai', text: 'Rt tic, � c� li xy ra: ' + (data.error || 'Vui l�ng th li.') },
        ]);
      }
    } catch (err) {
      setMessages((prev) => [
        ...prev,
        { role: 'ai', text: 'Kh�ng th kt ni dch v AI. Vui l�ng kim tra li mng.' },
      ]);
    } finally {
      setIsLoading(false);
    }
  };

  const samplePrompts = [
    ' Gi � 3 cun s�ch cha l�nh t�m hn nh nh�ng',
    ' Gi � s�ch t duy & k nng qun l� thi gian',
    ' T�m tt 3 � ct l�i ca cun Sapiens Lc S Lo�i Ngi',
    ' Top s�ch gi tng ma thut hay nht 2026',
  ];

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3">
      <div className="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col h-[85vh] animate-in fade-in zoom-in-95">
        {/* Header */}
        <div className="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 text-white">
          <div className="flex items-center space-x-2">
            <div className="p-1.5 bg-white/20 rounded-lg backdrop-blur-xs">
              <Sparkles className="w-5 h-5 text-amber-300 animate-spin" />
            </div>
            <div>
              <h2 className="text-sm font-bold leading-tight">Tr L� AI T�m & T�m Tt S�ch</h2>
              <p className="text-[10px] text-blue-100">Powered by Gemini 3.6 Flash</p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="p-1 rounded-full text-white/80 hover:text-white hover:bg-white/10 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Message Chat List */}
        <div className="p-4 overflow-y-auto space-y-3 flex-1 bg-gray-50/50">
          {messages.map((msg, idx) => (
            <div
              key={idx}
              className={`flex space-x-2.5 ${
                msg.role === 'user' ? 'justify-end' : 'justify-start'
              }`}
            >
              {msg.role === 'ai' && (
                <div className="w-7 h-7 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs flex-shrink-0 mt-0.5">
                  <Bot className="w-4 h-4" />
                </div>
              )}
              <div
                className={`max-w-[82%] text-xs p-3 rounded-2xl whitespace-pre-line leading-relaxed ${
                  msg.role === 'user'
                    ? 'bg-blue-600 text-white rounded-tr-none shadow-xs font-medium'
                    : 'bg-white text-gray-800 border border-gray-200/80 rounded-tl-none shadow-xs'
                }`}
              >
                {msg.text}
              </div>
            </div>
          ))}

          {isLoading && (
            <div className="flex space-x-2 items-center text-xs text-indigo-600 font-medium p-2">
              <RefreshCw className="w-4 h-4 animate-spin text-indigo-600" />
              <span>AI ang suy ngh v� t�m c�u tr li cho bn...</span>
            </div>
          )}
        </div>

        {/* Quick Sample Prompts */}
        <div className="p-2.5 bg-white border-t border-gray-100 overflow-x-auto scrollbar-none flex gap-1.5 text-[11px]">
          {samplePrompts.map((p, i) => (
            <button
              key={i}
              onClick={() => handleSend(p)}
              disabled={isLoading}
              className="flex-shrink-0 bg-gray-100 hover:bg-blue-50 hover:text-blue-600 text-gray-700 px-2.5 py-1.5 rounded-full transition-colors border border-gray-200"
            >
              {p}
            </button>
          ))}
        </div>

        {/* Input Bar */}
        <div className="p-3 bg-white border-t border-gray-100 flex items-center space-x-2">
          <input
            type="text"
            placeholder="Nhp t�n cun s�ch hoc cm x�c bn mun c..."
            value={prompt}
            onChange={(e) => setPrompt(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && handleSend()}
            className="flex-1 text-xs px-3 py-2.5 bg-gray-100 border border-transparent rounded-xl focus:outline-none focus:bg-white focus:border-blue-500 transition-all"
          />
          <button
            onClick={() => handleSend()}
            disabled={!prompt.trim() || isLoading}
            className="p-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white rounded-xl transition-colors shadow-sm"
          >
            <Send className="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  );
};
