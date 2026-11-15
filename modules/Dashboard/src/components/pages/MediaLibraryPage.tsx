import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { AlertCircle, Copy, ImageOff, Loader2, Plus, Search, Trash2, UploadCloud } from 'lucide-react';
import type { ScreenProps } from '../../screens/registry';
import {
  type MediaItem,
  type MediaList,
  deleteMedia,
  fetchMedia,
  filterItems,
  formatBytes,
} from '../../api/media';
import { useMediaPicker } from '../Media/MediaPickerProvider';

const PAGE_SIZE = 24;

/**
 * Màn hình Media Library của dashboard: grid ảnh, tìm kiếm, chọn nhiều, xoá,
 * phân trang — dữ liệu từ bảng `{prefix}media` (file thật trong `/uploads`).
 */
export const MediaLibraryPage: React.FC<ScreenProps> = ({ title }) => {
  const { openPicker } = useMediaPicker();
  const [data, setData] = useState<MediaList>({ items: [], total: 0, page: 1, perPage: PAGE_SIZE, pages: 0 });
  const [page, setPage] = useState(1);
  const [searchInput, setSearchInput] = useState('');
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [selected, setSelected] = useState<number[]>([]);
  const [busy, setBusy] = useState(false);

  const load = useCallback(
    async (targetPage: number, signal?: AbortSignal) => {
      setLoading(true);
      setError(null);
      try {
        const result = await fetchMedia({ search, page: targetPage, perPage: PAGE_SIZE, signal });
        setData(result);
      } catch (err) {
        if ((err as Error).name !== 'AbortError') {
          setError((err as Error).message);
          setData({ items: [], total: 0, page: targetPage, perPage: PAGE_SIZE, pages: 0 });
        }
      } finally {
        setLoading(false);
      }
    },
    [search],
  );

  useEffect(() => {
    const controller = new AbortController();
    void load(page, controller.signal);

    return () => controller.abort();
  }, [load, page]);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearch(searchInput.trim());
      setPage(1);
    }, 300);

    return () => window.clearTimeout(timer);
  }, [searchInput]);

  const items = useMemo(() => filterItems(data.items, filter), [data.items, filter]);
  const allSelected = items.length > 0 && items.every((item) => selected.includes(item.id));

  const toggle = (id: number) =>
    setSelected((prev) => (prev.includes(id) ? prev.filter((value) => value !== id) : [...prev, id]));

  const toggleAll = () =>
    setSelected(allSelected ? [] : items.map((item) => item.id));

  const remove = async (item: MediaItem) => {
    setBusy(true);
    try {
      await deleteMedia(item.id);
      setSelected((prev) => prev.filter((id) => id !== item.id));
      await load(page);
    } catch (err) {
      setError((err as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const removeSelected = async () => {
    if (selected.length === 0) return;
    setBusy(true);
    try {
      await Promise.all(selected.map((id) => deleteMedia(id)));
      setSelected([]);
      await load(page);
    } catch (err) {
      setError((err as Error).message);
    } finally {
      setBusy(false);
    }
  };

  const copyUrl = async (url: string) => {
    try {
      await navigator.clipboard.writeText(url);
    } catch {
      setError('Clipboard unavailable');
    }
  };

  const addNew = async () => {
    const inserted = await openPicker({ multiple: true, initialTab: 'upload' });
    if (inserted.length > 0) {
      setPage(1);
      await load(1);
    }
  };

  return (
    <div className="flex h-full flex-col gap-4 p-4">
      <header className="flex flex-wrap items-center gap-3">
        <h1 className="m-0 text-[23px] font-normal text-[#1d2327]">{title || 'Media Library'}</h1>
        <span className="text-[13px] text-[#646970]">{data.total} items</span>

        <div className="ml-auto flex items-center gap-2">
          <div className="relative">
            <Search className="pointer-events-none absolute left-2 top-1/2 h-4 w-4 -translate-y-1/2 text-[#787c82]" />
            <input
              type="search"
              value={searchInput}
              onChange={(event) => setSearchInput(event.target.value)}
              placeholder="Search media items..."
              className="w-56 rounded-sm border border-[#8c8f94] py-1 pl-8 pr-2 text-[13px]"
            />
          </div>
          <select
            value={filter}
            onChange={(event) => setFilter(event.target.value)}
            className="rounded-sm border border-[#8c8f94] px-2 py-1 text-[13px]"
          >
            <option value="">All media items</option>
            <option value="image">Images</option>
            <option value="video">Video</option>
            <option value="audio">Audio</option>
            <option value="document">Documents</option>
          </select>
          <button
            type="button"
            onClick={addNew}
            className="inline-flex items-center gap-1 rounded-sm border border-[#2271b1] bg-[#2271b1] px-3 py-1.5 text-[13px] font-medium text-white hover:bg-[#135e96]"
          >
            <Plus className="h-4 w-4" />
            Add New
          </button>
        </div>
      </header>

      {error && (
        <p className="m-0 flex items-center gap-2 rounded-sm border border-[#d63638] bg-[#fcf0f1] px-3 py-2 text-[13px] text-[#d63638]">
          <AlertCircle className="h-4 w-4" />
          {error}
        </p>
      )}

      <div className="flex items-center gap-3 border-y border-[#dcdcde] bg-[#f6f7f7] px-3 py-2">
        <label className="inline-flex items-center gap-2 text-[13px] text-[#1d2327]">
          <input type="checkbox" checked={allSelected} onChange={toggleAll} />
          Select all
        </label>
        {selected.length > 0 && (
          <button
            type="button"
            onClick={removeSelected}
            disabled={busy}
            className="inline-flex items-center gap-1 rounded-sm border border-[#d63638] px-2 py-1 text-[13px] text-[#d63638] disabled:opacity-50"
          >
            <Trash2 className="h-3.5 w-3.5" />
            Delete permanently ({selected.length})
          </button>
        )}
        {loading && (
          <span className="ml-auto inline-flex items-center gap-1 text-[12px] text-[#646970]">
            <Loader2 className="h-3.5 w-3.5 animate-spin" />
            Loading…
          </span>
        )}
      </div>

      <div className="min-h-0 flex-1 overflow-y-auto">
        {items.length === 0 && !loading ? (
          <div className="flex flex-col items-center justify-center gap-2 py-16 text-[#646970]">
            <ImageOff className="h-8 w-8" />
            <p className="m-0 text-[13px]">No media items found.</p>
            <button
              type="button"
              onClick={addNew}
              className="mt-1 inline-flex items-center gap-1 rounded-sm border border-[#2271b1] px-3 py-1.5 text-[13px] text-[#2271b1]"
            >
              <UploadCloud className="h-4 w-4" />
              Upload files
            </button>
          </div>
        ) : (
          <ul className="grid grid-cols-2 gap-3 p-0 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
            {items.map((item) => {
              const isSelected = selected.includes(item.id);
              return (
                <li
                  key={item.id}
                  className={`overflow-hidden rounded-sm border-2 bg-white ${
                    isSelected ? 'border-[#2271b1]' : 'border-[#dcdcde]'
                  }`}
                >
                  <div className="relative flex aspect-square items-center justify-center bg-[#f0f0f1] text-[#787c82]">
                    {item.isImage ? (
                      <img
                        src={item.thumbnailUrl || item.url}
                        alt={item.alt || item.title}
                        className="h-full w-full object-cover"
                        loading="lazy"
                      />
                    ) : (
                      <span className="text-[12px] uppercase">{item.mimeType.split('/')[1] ?? 'file'}</span>
                    )}
                    <input
                      type="checkbox"
                      checked={isSelected}
                      onChange={() => toggle(item.id)}
                      className="absolute left-2 top-2 h-4 w-4"
                      aria-label={`Select ${item.title}`}
                    />
                  </div>
                  <div className="p-2">
                    <p className="m-0 truncate text-[13px] font-medium text-[#1d2327]">{item.title}</p>
                    <p className="m-0 text-[12px] text-[#646970]">
                      {item.width > 0 ? `${item.width}×${item.height} · ` : ''}
                      {formatBytes(item.size)}
                    </p>
                    <div className="mt-1 flex items-center gap-2">
                      <button
                        type="button"
                        onClick={() => copyUrl(item.url)}
                        className="inline-flex items-center gap-1 text-[12px] text-[#2271b1]"
                      >
                        <Copy className="h-3.5 w-3.5" />
                        Copy URL
                      </button>
                      <button
                        type="button"
                        onClick={() => remove(item)}
                        disabled={busy}
                        className="inline-flex items-center gap-1 text-[12px] text-[#d63638] disabled:opacity-50"
                      >
                        <Trash2 className="h-3.5 w-3.5" />
                        Delete
                      </button>
                    </div>
                    {item.bloggerStatus !== 'pending' && (
                      <p className="m-0 mt-1 truncate text-[11px] text-[#646970]">Blogger: {item.bloggerStatus}</p>
                    )}
                  </div>
                </li>
              );
            })}
          </ul>
        )}
      </div>

      {data.pages > 1 && (
        <div className="flex items-center justify-center gap-2 border-t border-[#dcdcde] pt-3">
          <button
            type="button"
            disabled={page <= 1}
            onClick={() => setPage((prev) => Math.max(1, prev - 1))}
            className="rounded-sm border border-[#2271b1] px-3 py-1 text-[13px] text-[#2271b1] disabled:opacity-40"
          >
            Previous
          </button>
          <span className="text-[13px] text-[#646970]">
            Page {page} / {data.pages}
          </span>
          <button
            type="button"
            disabled={page >= data.pages}
            onClick={() => setPage((prev) => prev + 1)}
            className="rounded-sm border border-[#2271b1] px-3 py-1 text-[13px] text-[#2271b1] disabled:opacity-40"
          >
            Next
          </button>
        </div>
      )}
    </div>
  );
};

export default MediaLibraryPage;