export interface MediaItem {
  id: number;
  title: string;
  filename: string;
  relativePath: string;
  url: string;
  thumbnailUrl: string;
  mimeType: string;
  size: number;
  width: number;
  height: number;
  alt: string;
  caption: string;
  description: string;
  date: string;
  isImage: boolean;
  bloggerStatus: 'pending' | 'uploaded' | 'failed' | 'skipped';
  bloggerUrl: string;
}

export interface MediaList {
  items: MediaItem[];
  total: number;
  page: number;
  perPage: number;
  pages: number;
}

export interface MediaUpdate {
  title?: string;
  alt_text?: string;
  caption?: string;
  description?: string;
}

const BASE = '/api/admin/media-library';

export const MEDIA_IMAGE_FILTERS: { label: string; value: string }[] = [
  { label: 'All media items', value: '' },
  { label: 'Images', value: 'image' },
  { label: 'Documents', value: 'document' },
  { label: 'Video', value: 'video' },
  { label: 'Audio', value: 'audio' },
];

function matchesFilter(item: MediaItem, filter: string): boolean {
  if (filter === '' || filter === 'image') return true;
  return item.mimeType.startsWith(filter === 'document' ? 'application/' : `${filter}/`);
}

export async function fetchMedia(params: {
  search?: string;
  mime?: string;
  page?: number;
  perPage?: number;
  signal?: AbortSignal;
}): Promise<MediaList> {
  const query = new URLSearchParams();
  if (params.search) query.set('search', params.search);
  if (params.mime) query.set('mime', params.mime);
  if (params.page) query.set('page', String(params.page));
  if (params.perPage) query.set('per_page', String(params.perPage));

  const res = await fetch(`${BASE}?${query.toString()}`, {
    headers: { Accept: 'application/json' },
    signal: params.signal,
  });

  if (!res.ok) {
    throw new Error(`Media library request failed: ${res.status}`);
  }

  const data = (await res.json()) as MediaList;

  return { ...data, items: data.items ?? [] };
}

export async function uploadMedia(
  files: File[],
  onProgress?: (fileName: string, percent: number) => void,
): Promise<{ items: MediaItem[]; uploaded: number; errors: { file: string; error: string }[] }> {
  const form = new FormData();
  files.forEach((file) => form.append('files[]', file, file.name));

  // XHR (không phải fetch) để có progress thật, giống wp.media.
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', `${BASE}/upload`);

    xhr.upload.onprogress = (event) => {
      if (!event.lengthComputable || !onProgress) return;
      const percent = Math.round((event.loaded / event.total) * 100);
      files.forEach((file) => onProgress(file.name, percent));
    };

    xhr.onload = () => {
      try {
        const payload = JSON.parse(xhr.responseText) as {
          items?: MediaItem[];
          uploaded?: number;
          errors?: { file: string; error: string }[];
          error?: string;
        };

        if (xhr.status >= 400) {
          reject(new Error(payload.error ?? `Upload failed: ${xhr.status}`));
          return;
        }

        resolve({
          items: payload.items ?? [],
          uploaded: payload.uploaded ?? 0,
          errors: payload.errors ?? [],
        });
      } catch {
        reject(new Error(`Invalid upload response: ${xhr.status}`));
      }
    };

    xhr.onerror = () => reject(new Error('Network error during upload'));
    xhr.send(form);
  });
}

export async function updateMedia(id: number, patch: MediaUpdate): Promise<MediaItem> {
  const res = await fetch(`${BASE}/${id}`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(patch),
  });

  if (!res.ok) {
    throw new Error(`Update failed: ${res.status}`);
  }

  const payload = (await res.json()) as { item: MediaItem };

  return payload.item;
}

export async function deleteMedia(id: number): Promise<void> {
  const res = await fetch(`${BASE}/${id}`, {
    method: 'DELETE',
    headers: { Accept: 'application/json' },
  });

  if (!res.ok) {
    throw new Error(`Delete failed: ${res.status}`);
  }
}

export function filterItems(items: MediaItem[], filter: string): MediaItem[] {
  return items.filter((item) => matchesFilter(item, filter));
}

export function formatBytes(bytes: number): string {
  if (bytes <= 0) return '0 B';
  const units = ['B', 'KB', 'MB', 'GB'];
  const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
  return `${(bytes / 1024 ** i).toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
}