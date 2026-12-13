<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\MediaRelation;
use App\Repositories\MediaRelationRepository;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Core\Cache\CacheInvalidation;
use PrestoWorld\Core\Media\WpMediaShims;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Media Library API — bảng `{prefix}media` + file thật trong `{public}/uploads`.
 *
 * GET    /api/admin/media-library            — danh sách (search/mime/page)
 * POST   /api/admin/media-library/upload     — multipart, field `file` hoặc `files[]`
 * POST   /api/admin/media-library/{id}       — cập nhật title/alt/caption/description
 * DELETE /api/admin/media-library/{id}       — xoá bản ghi + file
 * GET    /api/admin/media-library/stats      — tổng số + đếm theo nhóm mime
 *
 * `url` là public URL tuyệt đối trên VPS/hosting để agents tải về và reupload
 * lên Blogger.
 */
class MediaLibraryController
{
    private const PER_PAGE_MAX = 100;

    private string $prefix;

    private ?MediaRelationRepository $relations = null;

    public function __construct(
        protected DatabaseInterface $db,
    ) {
        $this->prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
    }

    public function index(Request $request): Response
    {
        $shims = $this->shims($request);
        $baseUrl = $this->resolveBaseUrl($request);

        $search = trim((string) $request->query('search', ''));
        $mime = trim((string) $request->query('mime', ''));
        $perPage = max(1, min(self::PER_PAGE_MAX, (int) $request->query('per_page', 24)));
        $page = max(1, (int) $request->query('page', 1));

        try {
            $total = $this->buildQuery($shims, $search, $mime)->count();

            $rows = $this->buildQuery($shims, $search, $mime)
                ->orderBy('id', 'DESC')
                ->limit($perPage)
                ->offset(($page - 1) * $perPage)
                ->run()
                ->fetchAll();
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Media library unavailable: ' . $e->getMessage()], 500);
        }

        // Quan hệ ảnh ↔ product/post/feed (bow_media_relations) — nạp theo
        // lô cho trang hiện tại; bảng chưa migrate thì bỏ qua, không phá
        // danh sách media.
        $relationsByMedia = [];
        try {
            $relationsByMedia = $this->relations()->forMediaMany(
                array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $rows),
            );
        } catch (\Throwable) {
            $relationsByMedia = [];
        }

        return Response::json([
            'items' => array_map(
                fn (array $row): array => $this->serialize(
                    $row,
                    $baseUrl,
                    $relationsByMedia[(int) ($row['id'] ?? 0)] ?? [],
                ),
                $rows,
            ),
            'total' => (int) $total,
            'page' => $page,
            'perPage' => $perPage,
            'pages' => (int) ceil($total / $perPage),
        ]);
    }

    public function stats(): Response
    {
        $shims = $this->shims(null);

        try {
            $rows = $this->db->select('mime_type')->from($shims->table())->run()->fetchAll();
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Media library unavailable: ' . $e->getMessage()], 500);
        }

        $byMime = [];
        foreach ($rows as $row) {
            $mime = (string) ($row['mime_type'] ?? 'application/octet-stream');
            $group = str_contains($mime, '/') ? explode('/', $mime, 2)[0] : $mime;
            $byMime[$group] = ($byMime[$group] ?? 0) + 1;
        }

        // Ảnh đã map master (qua bow_media_relations) vs chưa map — chưa
        // map thì không được upload lên Blogger.
        $mappedMedia = 0;
        $unmappedMedia = 0;
        try {
            $mappedIds = array_flip($this->relations()->mappedMediaIds());
            $allIds = $this->db->select('id')->from($shims->table())->run()->fetchAll();
            foreach ($allIds as $idRow) {
                if (isset($mappedIds[(int) ($idRow['id'] ?? 0)])) {
                    $mappedMedia++;
                } else {
                    $unmappedMedia++;
                }
            }
        } catch (\Throwable) {
            // Bảng quan hệ chưa migrate: giữ nguyên 0.
        }

        return Response::json([
            'total' => count($rows),
            'byMime' => $byMime,
            'mappedMedia' => $mappedMedia,
            'unmappedMedia' => $unmappedMedia,
        ]);
    }

    public function upload(Request $request): Response
    {
        $files = $this->collectUploads();

        if ($files === []) {
            return Response::json(['error' => 'No file uploaded or upload error'], 400);
        }

        $shims = $this->shims($request);
        $baseUrl = $this->resolveBaseUrl($request);
        $items = [];
        $errors = [];

        foreach ($files as $file) {
            try {
                $result = $shims->wp_upload_bits((string) $file['name'], null, (string) $file['tmp_name']);

                if ($result['error'] !== false) {
                    $errors[] = ['file' => (string) $file['name'], 'error' => 'upload_failed'];
                    continue;
                }

                $relativePath = trim(str_replace($shims->uploadsDir(), '', $result['file']), '/');
                $row = $shims->findByPath($relativePath);
                if ($row === null) {
                    $errors[] = ['file' => (string) $file['name'], 'error' => 'attachment_not_created'];
                    continue;
                }

                $items[] = $this->serialize($row, $baseUrl);
            } catch (\Throwable $e) {
                $errors[] = ['file' => (string) ($file['name'] ?? ''), 'error' => $e->getMessage()];
            }
        }

        CacheInvalidation::onContentChange('media-upload');

        return Response::json([
            'items' => $items,
            'uploaded' => count($items),
            'errors' => $errors,
        ], $items === [] ? 422 : 201);
    }

    public function update(int $id, Request $request): Response
    {
        $shims = $this->shims($request);

        if ($shims->find($id) === null) {
            return Response::json(['error' => 'Media not found'], 404);
        }

        $body = $request->getJson() ?? [];
        $data = [];

        foreach (['title', 'alt_text', 'caption', 'description'] as $field) {
            if (isset($body[$field]) && is_scalar($body[$field])) {
                $data[$field] = (string) $body[$field];
            }
        }

        if ($data === []) {
            return Response::json(['error' => 'No updatable fields'], 400);
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->update($shims->table(), $data, ['id' => $id])->run();

        CacheInvalidation::onContentChange('media-update');

        $relations = [];
        try {
            $relations = $this->relations()->forMedia($id);
        } catch (\Throwable) {
            $relations = [];
        }

        return Response::json([
            'item' => $this->serialize($shims->find($id) ?? [], $this->resolveBaseUrl($request), $relations),
        ]);
    }

    public function delete(int $id): Response
    {
        $shims = $this->shims(null);

        if ($shims->find($id) === null) {
            return Response::json(['error' => 'Media not found'], 404);
        }

        if (!$shims->wp_delete_attachment($id, true)) {
            return Response::json(['error' => 'Delete failed'], 500);
        }

        CacheInvalidation::onContentChange('media-delete');

        return Response::json(['deleted' => $id]);
    }

    private function buildQuery(WpMediaShims $shims, string $search, string $mime)
    {
        $query = $this->db->select('*')->from($shims->table());

        if ($search !== '') {
            $query->where('title', 'LIKE', '%' . $search . '%')
                ->orWhere('filename', 'LIKE', '%' . $search . '%');
        }

        if ($mime !== '') {
            $query->where('mime_type', $mime);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<MediaRelation> $relations Quan hệ của ảnh này (bow_media_relations)
     * @return array<string, mixed>
     */
    private function serialize(array $row, string $baseUrl, array $relations = []): array
    {
        $relativePath = (string) ($row['relative_path'] ?? '');
        $url = (string) ($row['url'] ?? '');
        if ($url === '' && $relativePath !== '') {
            $url = rtrim($baseUrl, '/') . '/uploads/' . ltrim($relativePath, '/');
        }

        $mime = (string) ($row['mime_type'] ?? '');

        return [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'filename' => (string) ($row['filename'] ?? ''),
            'relativePath' => $relativePath,
            'url' => $url,
            'thumbnailUrl' => (string) (($row['thumbnail_url'] ?? '') !== '' ? $row['thumbnail_url'] : $url),
            'mimeType' => $mime,
            'size' => (int) ($row['size'] ?? 0),
            'width' => (int) ($row['width'] ?? 0),
            'height' => (int) ($row['height'] ?? 0),
            'alt' => (string) ($row['alt_text'] ?? ''),
            'caption' => (string) ($row['caption'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'date' => (string) ($row['created_at'] ?? ''),
            'isImage' => str_starts_with($mime, 'image/'),
            'bloggerStatus' => (string) ($row['blogger_status'] ?? 'pending'),
            'bloggerUrl' => (string) ($row['blogger_url'] ?? ''),
            'relations' => array_map(
                static fn (MediaRelation $relation): array => $relation->toArray(),
                $relations,
            ),
            'masterId' => $this->resolveMasterId($relations),
            'mapped' => $this->resolveMasterId($relations) !== null,
        ];
    }

    /**
     * @return list<array{name: string, tmp_name: string, error: int}>
     */
    private function collectUploads(): array
    {
        $files = [];

        $single = $_FILES['file'] ?? null;
        if (is_array($single) && isset($single['tmp_name'])) {
            $files[] = [
                'name' => (string) ($single['name'] ?? ''),
                'tmp_name' => (string) $single['tmp_name'],
                'error' => (int) ($single['error'] ?? UPLOAD_ERR_NO_FILE),
            ];
        }

        $multiple = $_FILES['files'] ?? null;
        if (is_array($multiple) && isset($multiple['name'])) {
            $names = is_array($multiple['name']) ? $multiple['name'] : [$multiple['name']];
            foreach ($names as $i => $name) {
                $files[] = [
                    'name' => (string) $name,
                    'tmp_name' => (string) (is_array($multiple['tmp_name']) ? ($multiple['tmp_name'][$i] ?? '') : ($multiple['tmp_name'] ?? '')),
                    'error' => (int) (is_array($multiple['error']) ? ($multiple['error'][$i] ?? UPLOAD_ERR_NO_FILE) : ($multiple['error'] ?? UPLOAD_ERR_NO_FILE)),
                ];
            }
        }

        return array_values(array_filter(
            $files,
            static fn (array $file): bool => $file['error'] === UPLOAD_ERR_OK && $file['tmp_name'] !== '',
        ));
    }

    private function relations(): MediaRelationRepository
    {
        return $this->relations ??= new MediaRelationRepository($this->db, $this->prefix);
    }

    /**
     * @param list<MediaRelation> $relations
     */
    private function resolveMasterId(array $relations): ?int
    {
        foreach ($relations as $relation) {
            $masterId = $relation->resolvedMasterId();
            if ($masterId !== null) {
                return $masterId;
            }
        }

        return null;
    }

    private function shims(?Request $request): WpMediaShims
    {
        return new WpMediaShims($this->db, $this->prefix, $this->resolveBaseUrl($request));
    }

    private function resolveBaseUrl(?Request $request): string
    {
        $configured = getenv('PW_MEDIA_BASE_URL');
        if (is_string($configured) && $configured !== '') {
            return rtrim($configured, '/');
        }

        $home = \PrestoWorld\Core\Config::string('home_url');
        if ($home !== '') {
            return rtrim($home, '/');
        }

        if ($request === null) {
            return '';
        }

        $host = $request->server('HTTP_HOST');
        if (!is_string($host) || $host === '') {
            return '';
        }

        $https = $request->server('HTTPS');
        $scheme = (is_string($https) && $https !== '' && $https !== 'off') ? 'https' : 'http';

        return $scheme . '://' . $host;
    }
}