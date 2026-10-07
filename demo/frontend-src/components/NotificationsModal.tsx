import React from 'react';
import { X, Bell, PackageCheck, MessageSquare, Heart, Sparkles } from 'lucide-react';
import { AppNotification } from '../types';

interface NotificationsModalProps {
  isOpen: boolean;
  notifications: AppNotification[];
  onClose: () => void;
  onMarkAllRead: () => void;
}

export const NotificationsModal: React.FC<NotificationsModalProps> = ({
  isOpen,
  notifications,
  onClose,
  onMarkAllRead,
}) => {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-start justify-center pt-12 p-3">
      <div className="bg-white rounded-2xl w-full max-w-sm overflow-hidden shadow-2xl flex flex-col max-h-[80vh] animate-in fade-in zoom-in-95">
        {/* Header */}
        <div className="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50">
          <div className="flex items-center space-x-2">
            <Bell className="w-4 h-4 text-blue-600" />
            <h3 className="text-xs font-bold text-gray-900">Th�ng b�o ca bn</h3>
          </div>
          <div className="flex items-center space-x-2">
            <button
              onClick={onMarkAllRead}
              className="text-[10px] text-blue-600 font-bold hover:underline"
            >
              �nh du � c
            </button>
            <button
              onClick={onClose}
              className="p-1 text-gray-400 hover:text-gray-600 rounded-full"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>

        {/* List */}
        <div className="p-2 overflow-y-auto space-y-1 divide-y divide-gray-50">
          {notifications.length === 0 ? (
            <div className="p-8 text-center text-xs text-gray-400">
              Kh�ng c� th�ng b�o mi n�o.
            </div>
          ) : (
            notifications.map((n) => (
              <div
                key={n.id}
                className={`p-3 rounded-xl flex space-x-3 items-start transition-colors ${
                  !n.read ? 'bg-blue-50/40' : 'hover:bg-gray-50'
                }`}
              >
                <img
                  src={n.avatar}
                  alt="Avatar"
                  className="w-9 h-9 rounded-full object-cover flex-shrink-0"
                />
                <div className="flex-1 min-w-0">
                  <div className="flex items-center justify-between">
                    <h4 className="font-bold text-xs text-gray-900 truncate">{n.title}</h4>
                    <span className="text-[9px] text-gray-400">{n.timeAgo}</span>
                  </div>
                  <p className="text-[11px] text-gray-600 mt-0.5 leading-snug line-clamp-2">
                    {n.message}
                  </p>
                </div>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
};
