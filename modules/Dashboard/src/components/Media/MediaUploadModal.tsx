import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  AlertCircle,
  CheckCircle2,
  File as FileIcon,
  Film,
  Loader2,
  Music,
  UploadCloud,
  X,
} from 'lucide-react';
import {
  type MediaItem,
  type MediaList,
  fetchMedia,
  filterItems,
  formatBytes,
  updateMedia,
  uploadMedia,
} from '../../api/media';

export type MediaModalTab = 'upload' | 'library';

export interface MediaUploadModalProps {
  open: boolean;
  onClose: () => void;
  /** Gọi khi người dùng bấm "Insert into post" / "Select". */
  onSelect?: (items: MediaItem[]) => void;
  /** Gọi ngay sau khi upload xong (chưa insert). */
  onUploaded?: (items: MediaItem[]) => void;
  multiple?: boolean;
  initialTab?: MediaModalTab;
  /** Giới hạn 8MB/file giống wp.media mặc định. */
  maxSizeMb?: number;
}

interface QueueEntry {
  key: string;
  file: File;
  previewUrl: string;
  percent: number;
  status: 'pending' | 'uploading' | 'done' | 'error';
  error?: string;
  item?: MediaItem;
}

const DEFAULT_MAX_MB = 8;

function mimeIcon(mime: string, className = 'h-6 w-6') {
  if (mime.startsWith('image/')) return <FileIcon className={className} />;
  if (mime.startsWith('video/')) return <Film className={className} />;
  if (mime.startsWith('audio/')) return <Music className={className} />;
  return <FileIcon className={className} />;
}

/**
 * Media modal giao diện giống wp.media (WordPress): hai tab Upload Files /
 * Media Library, dropzone, hàng đợi upload có progress, grid chọn ảnh và
 * toolbar "Insert into post".
 *
 * Dùng được ở mọi nơi: editor, nút chọn ảnh, form sản phẩm...
 */
export const MediaUploadModal: React.FC<MediaUploadModalProps> = ({
  open,
  onClose,
  onSelect,
  onUploaded,
  multiple = true,
  initialTab = 'upload',
  maxSizeMb = DEFAULT_MAX_MB,
}) => {
  const [tab, setTab] = useState<MediaModalTab>(initialTab);
  const [dragging, setDragging] = useState(false);
  const [queue, setQueue] = useState<QueueEntry[]>([]);
  const [library, setLibrary] = useState<MediaList>({ items: [], total: 0, page: 1, perPage: 24, pages: 0 });
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('');
  const [loading, setLoading] = useState(false);
  const [selected, setSelected] = useState<number[]>([]);
  const [detailId, setDetailId] = useState<number | null>(null);
  const [detailDraft, setDetailDraft] = useState({ title: '', alt_text: '', caption: '', description: '' });
  const [savingDetail, setSavingDetail] = useState(false);
  const inputRef = useRef<HTMLInputElement>(null);
  const maxBytes = maxSizeMb * 1024 * 1024;

  useEffect(() => {
    if (open) {
      setTab(initialTab);
      setQueue([]);
      setSelected([]);
      setDetailId(null);
    }
  }, [open, initialTab]);

  const load = useCallback(
    async (page = 1, signal?: AbortSignal) => {
      setLoading(true);
      try {
        const data = await fetchMedia({ search, page, perPage: 24, signal });
        setLibrary(data);
      } catch (err) {
        if ((err as Error).name !== 'AbortError') {
          setLibrary({ items: [], total: 0, page: 1, perPage: 24, pages: 0 });
        }
      } finally {
        setLoading(false);
      }
    },
    [search],
  );

  useEffect(() => {
    if (!open || tab !== 'library') return;

    const controller = new AbortController();
    load(1, controller.signal);

    return () => controller.abort();
  }, [open, tab, load]);

  const visibleItems = useMemo(() => filterItems(library.items, filter), [library.items, filter]);

  const runUpload = useCallback(
    async (entries: QueueEntry[]) => {
      const patch = (key: string, changes: Partial<QueueEntry>) =>
        setQueue((prev) => prev.map((entry) => (entry.key === key ? { ...entry, ...changes } : entry)));

      entries.forEach((entry) => patch(entry.key, { status: 'uploading' }));

      try {
        const result = await uploadMedia(
          entries.map((entry) => entry.file),
          (fileName, percent) => {
            entries.forEach((entry) => {
              if (entry.file.name === fileName) patch(entry.key, { percent });
            });
          },
        );

        entries.forEach((entry) => {
          const match = result.items.find((item) => item.filename === entry.file.name);
          if (match) {
            patch(entry.key, { status: 'done', percent: 100, item: match });
          } else {
            patch(entry.key, { status: 'error', error: 'Upload failed' });
          }
        });

        if (result.items.length > 0) {
          onUploaded?.(result.items);
        }
      } catch (err) {
        entries.forEach((entry) => patch(entry.key, { status: 'error', error: (err as Error).message }));
      }
    },
    [onUploaded],
  );

  const enqueue = useCallback(
    (files: FileList | File[]) => {
      const incoming = Array.from(files);
      const accepted: QueueEntry[] = [];

      for (const file of incoming) {
        if (file.size > maxBytes) {
          accepted.push({
            key: `${file.name}-${file.size}-${Math.random().toString(36).slice(2)}`,
            file,
            previewUrl: '',
            percent: 0,
            status: 'error',
            error: `File exceeds ${maxSizeMb}MB limit`,
          });
          continue;
        }

        accepted.push({
          key: `${file.name}-${file.size}-${Math.random().toString(36).slice(2)}`,
          file,
          previewUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : '',
          percent: 0,
          status: 'pending',
        });
      }

      setQueue((prev) => (multiple ? [...prev, ...accepted] : accepted));
      setTab('upload');

      const uploadable = accepted.filter((entry) => entry.status !== 'error');
      if (uploadable.length > 0) {
        void runUpload(uploadable);
      }
    },
    [maxBytes, maxSizeMb, multiple, runUpload],
  );

  const toggleSelect = (item: MediaItem) => {
    setSelected((prev) => {
      if (prev.includes(item.id)) return prev.filter((id) => id !== item.id);
      if (!multiple) return [item.id];
      return [...prev, item.id];
    });
    setDetailId(item.id);
    setDetailDraft({
      title: item.title,
      alt_text: item.alt,
      caption: item.caption,
      description: item.description,
    });
  };

  const selectedItems = useMemo(
    () => library.items.filter((item) => selected.includes(item.id)),
    [library.items, selected],
  );

  const uploadedItems = useMemo(
    () => queue.map((entry) => entry.item).filter((item): item is MediaItem => Boolean(item)),
    [queue],
  );

  const detailItem = detailId === null ? null : library.items.find((item) => item.id === detailId) ?? null;

  const saveDetail = async () => {
    if (detailId === null) return;
    setSavingDetail(true);
    try {
      const updated = await updateMedia(detailId, detailDraft);
      setLibrary((prev) => ({
        ...prev,
        items: prev.items.map((item) => (item.id === updated.id ? updated : item)),
      }));
    } finally {
      setSavingDetail(false);
    }
  };

  const insert = () => {
    const items = [...selectedItems, ...uploadedItems.filter((item) => !selected.includes(item.id))];
    onSelect?.(items);
    onClose();
  };

  if (!open) return null;

  const selectionCount = selected.length;

  return (
    <div className="fixed inset-0 z-[1000] flex items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true">
      <div className="flex h-[min(88vh,760px)] w-full max-w-5xl flex-col overflow-hidden rounded-sm bg-white shadow-2xl">
        {/* Header */}
        <div className="flex items-center justify-between border-b border-[#ccd0d4] bg-[#f0f0f1] px-4 py-3">
          <h2 className="m-0 text-[18px] font-semibold text-[#1d2327]">Add Media</h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close"
            className="rounded-sm p-1 text-[#1d2327] hover:bg-[#dcdcde]"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Tabs */}
        <div className="flex items-end gap-1 border-b border-[#ccd0d4] bg-[#f0f0f1] px-4">
          {(['upload', 'library'] as MediaModalTab[]).map((value) => (
            <button
              key={value}
              type="button"
              onClick={() => setTab(value)}
              className={`-mb-px border border-b-0 px-4 py-2 text-[14px] ${
                tab === value
                  ? 'border-[#ccd0d4] bg-white font-semibold text-[#1d2327]'
                  : 'border-transparent text-[#50575e] hover:text-[#1d2327]'
              }`}
            >
              {value === 'upload' ? 'Upload Files' : 'Media Library'}
            </button>
          ))}
        </div>

        <div className="flex min-h-0 flex-1">
          {/* Main */}
          <div className="flex min-w-0 flex-1 flex-col">
            {tab === 'upload' ? (
              <div className="flex min-h-0 flex-1 flex-col p-4">
                <div
                  onDragOver={(event) => {
                    event.preventDefault();
                    setDragging(true);
                  }}
                  onDragLeave={() => setDragging(false)}
                  onDrop={(event) => {
                    event.preventDefault();
                    setDragging(false);
                    if (event.dataTransfer.files.length > 0) enqueue(event.dataTransfer.files);
                  }}
                  onClick={() => inputRef.current?.click()}
                  className={`flex cursor-pointer flex-col items-center justify-center rounded-sm border-2 border-dashed px-4 py-10 text-center transition-colors ${
                    dragging ? 'border-[#2271b1] bg-[#f0f6fc]' : 'border-[#c3c4c7] bg-[#f6f7f7] hover:bg-[#f0f0f1]'
                  }`}
                >
                  <UploadCloud className="mb-2 h-8 w-8 text-[#787c82]" />
                  <p className="m-0 text-[14px] text-[#1d2327]">Drop files to upload</p>
                  <p className="m-0 text-[13px] text-[#646970]">or</p>
                  <span className="mt-2 rounded-sm border border-[#2271b1] bg-[#f6f7f7] px-3 py-1 text-[13px] font-medium text-[#2271b1]">
                    Select Files
                  </span>
                  <p className="m-0 mt-3 text-[12px] text-[#646970]">Maximum upload file size: {maxSizeMb}MB</p>
                </div>
                <input
                  ref={inputRef}
                  type="file"
                  multiple={multiple}
                  className="hidden"
                  onChange={(event) => {
                    if (event.target.files && event.target.files.length > 0) enqueue(event.target.files);
                    event.target.value = '';
                  }}
                />

                {queue.length > 0 && (
                  <ul className="mt-4 min-h-0 flex-1 space-y-2 overflow-y-auto p-0">
                    {queue.map((entry) => (
                      <li
                        key={entry.key}
                        className="flex items-center gap-3 rounded-sm border border-[#dcdcde] bg-white p-2"
                      >
                        <div className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-sm bg-[#f0f0f1] text-[#787c82]">
                          {entry.previewUrl ? (
                            <img src={entry.previewUrl} alt="" className="h-full w-full object-cover" />
                          ) : (
                            mimeIcon(entry.file.type, 'h-5 w-5')
                          )}
                        </div>
                        <div className="min-w-0 flex-1">
                          <p className="m-0 truncate text-[13px] font-medium text-[#1d2327]">{entry.file.name}</p>
                          <p className="m-0 text-[12px] text-[#646970]">{formatBytes(entry.file.size)}</p>
                          <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-[#dcdcde]">
                            <div
                              className={`h-full rounded-full transition-all ${
                                entry.status === 'error' ? 'bg-[#d63638]' : 'bg-[#2271b1]'
                              }`}
                              style={{ width: `${entry.status === 'done' ? 100 : entry.percent}%` }}
                            />
                          </div>
                        </div>
                        <div className="shrink-0 text-[12px]">
                          {entry.status === 'uploading' && <Loader2 className="h-4 w-4 animate-spin text-[#2271b1]" />}
                          {entry.status === 'done' && <CheckCircle2 className="h-4 w-4 text-[#00a32a]" />}
                          {entry.status === 'error' && <AlertCircle className="h-4 w-4 text-[#d63638]" />}
                        </div>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            ) : (
              <div className="flex min-h-0 flex-1 flex-col">
                <div className="flex items-center gap-2 border-b border-[#dcdcde] p-3">
                  <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Search media items..."
                    className="w-56 rounded-sm border border-[#8c8f94] px-2 py-1 text-[13px]"
                  />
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
                  <span className="ml-auto text-[12px] text-[#646970]">
                    {loading ? 'Loading…' : `${library.total} items`}
                  </span>
                </div>

                <div className="min-h-0 flex-1 overflow-y-auto p-3">
                  {visibleItems.length === 0 && !loading ? (
                    <p className="p-6 text-center text-[13px] text-[#646970]">No media items found.</p>
                  ) : (
                    <ul className="grid grid-cols-3 gap-3 p-0 sm:grid-cols-4 md:grid-cols-5">
                      {visibleItems.map((item) => {
                        const isSelected = selected.includes(item.id);
                        return (
                          <li key={item.id}>
                            <button
                              type="button"
                              onClick={() => toggleSelect(item)}
                              className={`group relative block w-full overflow-hidden rounded-sm border-2 bg-white text-left ${
                                isSelected ? 'border-[#2271b1]' : 'border-transparent hover:border-[#c3c4c7]'
                              }`}
                            >
                              <div className="flex aspect-square items-center justify-center bg-[#f0f0f1] text-[#787c82]">
                                {item.isImage ? (
                                  <img
                                    src={item.thumbnailUrl || item.url}
                                    alt={item.alt || item.title}
                                    className="h-full w-full object-cover"
                                    loading="lazy"
                                  />
                                ) : (
                                  mimeIcon(item.mimeType, 'h-8 w-8')
                                )}
                              </div>
                              <p className="m-0 truncate bg-white px-2 py-1 text-[12px] text-[#1d2327]">{item.title}</p>
                              {isSelected && (
                                <span className="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-[#2271b1] text-white">
                                  <CheckCircle2 className="h-4 w-4" />
                                </span>
                              )}
                            </button>
                          </li>
                        );
                      })}
                    </ul>
                  )}
                </div>

                {library.pages > 1 && (
                  <div className="flex items-center justify-center gap-2 border-t border-[#dcdcde] p-2">
                    <button
                      type="button"
                      disabled={library.page <= 1}
                      onClick={() => load(library.page - 1)}
                      className="rounded-sm border border-[#2271b1] px-3 py-1 text-[13px] text-[#2271b1] disabled:opacity-40"
                    >
                      Previous
                    </button>
                    <span className="text-[13px] text-[#646970]">
                      Page {library.page} / {library.pages}
                    </span>
                    <button
                      type="button"
                      disabled={library.page >= library.pages}
                      onClick={() => load(library.page + 1)}
                      className="rounded-sm border border-[#2271b1] px-3 py-1 text-[13px] text-[#2271b1] disabled:opacity-40"
                    >
                      Next
                    </button>
                  </div>
                )}
              </div>
            )}
          </div>

          {/* Attachment details sidebar */}
          {tab === 'library' && detailItem && (
            <aside className="hidden w-72 shrink-0 overflow-y-auto border-l border-[#dcdcde] bg-[#f6f7f7] p-4 md:block">
              <h3 className="m-0 mb-3 text-[14px] font-semibold text-[#1d2327]">Attachment details</h3>
              <div className="mb-3 overflow-hidden rounded-sm bg-[#dcdcde]">
                {detailItem.isImage ? (
                  <img src={detailItem.url} alt={detailItem.alt} className="h-auto w-full object-cover" />
                ) : (
                  <div className="flex h-32 items-center justify-center text-[#787c82]">
                    {mimeIcon(detailItem.mimeType, 'h-8 w-8')}
                  </div>
                )}
              </div>
              <p className="m-0 break-all text-[12px] text-[#646970]">Uploaded: {detailItem.date}</p>
              <p className="m-0 break-all text-[12px] text-[#646970]">
                {detailItem.width}×{detailItem.height} · {formatBytes(detailItem.size)}
              </p>
              <p className="m-0 mt-2 break-all text-[12px] text-[#2271b1]">{detailItem.url}</p>

              {(['title', 'alt_text', 'caption', 'description'] as const).map((field) => (
                <label key={field} className="mt-3 block text-[12px] font-medium text-[#1d2327]">
                  {field === 'alt_text' ? 'Alternative text' : field[0].toUpperCase() + field.slice(1)}
                  <input
                    value={detailDraft[field]}
                    onChange={(event) => setDetailDraft((prev) => ({ ...prev, [field]: event.target.value }))}
                    className="mt-1 w-full rounded-sm border border-[#8c8f94] px-2 py-1 text-[13px]"
                  />
                </label>
              ))}

              <button
                type="button"
                onClick={saveDetail}
                disabled={savingDetail}
                className="mt-3 w-full rounded-sm border border-[#2271b1] bg-[#2271b1] px-3 py-1.5 text-[13px] font-medium text-white disabled:opacity-50"
              >
                {savingDetail ? 'Saving…' : 'Save details'}
              </button>
            </aside>
          )}
        </div>

        {/* Footer toolbar */}
        <div className="flex items-center justify-between gap-3 border-t border-[#ccd0d4] bg-[#f0f0f1] px-4 py-3">
          <button
            type="button"
            onClick={onClose}
            className="rounded-sm border border-[#c3c4c7] bg-white px-3 py-1.5 text-[13px] text-[#1d2327] hover:bg-[#f6f7f7]"
          >
            Cancel
          </button>
          <div className="flex items-center gap-3">
            {selectionCount > 0 && (
              <span className="text-[12px] text-[#646970]">{selectionCount} selected</span>
            )}
            <button
              type="button"
              onClick={insert}
              disabled={selectionCount === 0 && uploadedItems.length === 0}
              className="rounded-sm border border-[#2271b1] bg-[#2271b1] px-3 py-1.5 text-[13px] font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
            >
              Insert into post
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default MediaUploadModal;