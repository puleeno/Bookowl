import React, { createContext, useCallback, useContext, useMemo, useState } from 'react';
import { type MediaItem } from '../../api/media';
import { MediaUploadModal, type MediaModalTab } from './MediaUploadModal';

export interface MediaPickerOptions {
  multiple?: boolean;
  initialTab?: MediaModalTab;
  maxSizeMb?: number;
}

export interface MediaPickerApi {
  /** Mở modal và resolve danh sách ảnh người dùng chọn/insert. */
  openPicker: (options?: MediaPickerOptions) => Promise<MediaItem[]>;
}

const MediaPickerContext = createContext<MediaPickerApi | null>(null);

interface PendingPicker {
  options: MediaPickerOptions;
  resolve: (items: MediaItem[]) => void;
}

/**
 * Cung cấp `useMediaPicker()` cho toàn bộ dashboard: editor, nút chọn ảnh, form
 * sản phẩm… chỉ cần gọi `openPicker()` để mở đúng modal WordPress.
 */
export const MediaPickerProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [pending, setPending] = useState<PendingPicker | null>(null);

  const openPicker = useCallback(
    (options: MediaPickerOptions = {}) =>
      new Promise<MediaItem[]>((resolve) => {
        setPending({ options, resolve });
      }),
    [],
  );

  const api = useMemo<MediaPickerApi>(() => ({ openPicker }), [openPicker]);

  const close = useCallback(() => {
    setPending((current) => {
      current?.resolve([]);
      return null;
    });
  }, []);

  return (
    <MediaPickerContext.Provider value={api}>
      {children}
      <MediaUploadModal
        open={pending !== null}
        initialTab={pending?.options.initialTab ?? 'upload'}
        multiple={pending?.options.multiple ?? true}
        maxSizeMb={pending?.options.maxSizeMb ?? 8}
        onClose={close}
        onSelect={(items) => pending?.resolve(items)}
      />
    </MediaPickerContext.Provider>
  );
};

export function useMediaPicker(): MediaPickerApi {
  const context = useContext(MediaPickerContext);

  if (context === null) {
    console.warn('useMediaPicker called outside MediaPickerProvider, returning no-op');
    return {
      openPicker: async () => [],
    };
  }

  return context;
}