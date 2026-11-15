<?php

declare(strict_types=1);

namespace PrestoWorld\Core\Media;

use Cycle\Database\DatabaseInterface;

/**
 * WpMediaShims — các hàm "wordpress-shims" quản lý media.
 *
 * Mỗi method trùng tên/tương đương hành vi với một hàm WordPress, nhưng đọc/ghi
 * bảng `{prefix}media` (canonical) và file thật trong thư mục uploads.
 *
 * Khác biệt duy nhất so với WP (có chủ đích):
 * - `wp_upload_bits()` nhận đường dẫn file nguồn thay vì raw content, vì entry
 *   point là upload multipart của dashboard.
 * - URL trả về là tuyệt đối (VPS/hosting) khi cấu hình được base URL, ngược lại
 *   trả đường dẫn tương đối `/uploads/...` để frontend tự ghép origin.
 */
final class WpMediaShims
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $prefix = '',
        private readonly string $baseUrl = '',
    ) {
    }

    public function table(): string
    {
        return $this->prefix . 'media';
    }

    /**
     * Thư mục uploads trên đĩa (web-served). `PW_MEDIA_UPLOAD_DIR` cho phép trỏ
     * sang volume riêng trên VPS.
     */
    public function uploadsDir(): string
    {
        $configured = getenv('PW_MEDIA_UPLOAD_DIR');

        if (is_string($configured) && $configured !== '') {
            return rtrim($configured, '/');
        }

        return base_path('public/uploads');
    }

    /**
     * wp_upload_dir() — thư mục con theo thời gian: `{uploads}/2026/11`.
     *
     * @return array{dir: string, url: string, subdir: string}
     */
    public function wp_upload_dir(string $time = ''): array
    {
        $stamp = $time !== '' ? strtotime($time) : time();
        $subdir = $stamp === false ? '' : '/' . date('Y/m', $stamp);

        return [
            'dir' => $this->uploadsDir() . $subdir,
            'url' => $this->baseUrl . '/uploads' . $subdir,
            'subdir' => $subdir,
        ];
    }

    /**
     * wp_insert_attachment() — tạo bản ghi attachment từ một file đã nằm trong
     * thư mục uploads. Trả về id media, 0 khi thất bại.
     *
     * @param array<string, mixed> $args
     */
    public function wp_insert_attachment(array $args, string $relativePath = '', int $parentPostId = 0): int
    {
        $filename = basename($relativePath);
        $title = (string) ($args['title'] ?? '');
        if ($title === '') {
            $title = pathinfo($filename, PATHINFO_FILENAME);
        }

        $mime = (string) ($args['mime_type'] ?? '');
        $size = (int) ($args['size'] ?? 0);
        $width = (int) ($args['width'] ?? 0);
        $height = (int) ($args['height'] ?? 0);

        $absolute = $relativePath !== '' ? $this->uploadsDir() . '/' . $relativePath : '';
        if ($mime === '' && $absolute !== '' && is_file($absolute)) {
            $mime = (string) (mime_content_type($absolute) ?: 'application/octet-stream');
        }
        if ($size === 0 && $absolute !== '' && is_file($absolute)) {
            $size = (int) filesize($absolute);
        }
        if (($width === 0 || $height === 0) && $mime !== '' && str_starts_with($mime, 'image/') && $absolute !== '' && is_file($absolute)) {
            $info = @getimagesize($absolute);
            if ($info !== false) {
                $width = $width > 0 ? $width : (int) $info[0];
                $height = $height > 0 ? $height : (int) $info[1];
            }
        }

        $now = date('Y-m-d H:i:s');
        $meta = $args['meta'] ?? [];
        if (!is_array($meta)) {
            $meta = [];
        }

        $this->db->insert($this->table())->values([
            'title' => mb_substr($title, 0, 255),
            'filename' => mb_substr($filename, 0, 255),
            'relative_path' => mb_substr($relativePath, 0, 500),
            'url' => $this->wp_get_attachment_url_by_path($relativePath),
            'thumbnail_url' => '',
            'mime_type' => mb_substr($mime, 0, 120),
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'alt_text' => mb_substr((string) ($args['alt_text'] ?? ''), 0, 500),
            'caption' => (string) ($args['caption'] ?? ''),
            'description' => (string) ($args['description'] ?? ''),
            'storage_driver' => (string) ($args['storage_driver'] ?? 'local'),
            'user_id' => (int) ($args['user_id'] ?? 0) ?: null,
            'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        $insertId = $this->db->getDriver()->lastInsertID();
        $id = is_scalar($insertId) ? (int) $insertId : 0;

        if ($id > 0) {
            $this->db->update($this->table(), ['parent_id' => $parentPostId], ['id' => $id])->run();
        }

        return $id;
    }

    /**
     * wp_delete_attachment() — xoá bản ghi + file (khi force_delete).
     */
    public function wp_delete_attachment(int $id, bool $forceDelete = false): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }

        if ($forceDelete) {
            $path = $this->uploadsDir() . '/' . $row['relative_path'];
            if ($row['relative_path'] !== '' && is_file($path)) {
                @unlink($path);
            }
        }

        $this->db->delete($this->table(), ['id' => $id])->run();

        return true;
    }

    /**
     * wp_get_attachment_url() — public URL của attachment.
     */
    public function wp_get_attachment_url(int $id): string
    {
        $row = $this->find($id);
        if ($row === null) {
            return '';
        }

        return (string) ($row['url'] !== '' ? $row['url'] : $this->wp_get_attachment_url_by_path((string) $row['relative_path']));
    }

    /**
     * wp_get_attachment_image_src() — [url, width, height, is_intermediate].
     *
     * @return array{0: string, 1: int, 2: int, 3: bool}|null
     */
    public function wp_get_attachment_image_src(int $id, string $size = 'full'): ?array
    {
        $row = $this->find($id);
        if ($row === null || !str_starts_with((string) $row['mime_type'], 'image/')) {
            return null;
        }

        $url = (string) ($row['url'] !== '' ? $row['url'] : $this->wp_get_attachment_url_by_path((string) $row['relative_path']));

        return [$url, (int) $row['width'], (int) $row['height'], $size !== 'full'];
    }

    /**
     * wp_get_attachment_image() — trả thẻ <img> (attr: alt, class, ...).
     *
     * @param array<string, string|int> $attr
     */
    public function wp_get_attachment_image(int $id, string $size = 'thumbnail', array $attr = []): string
    {
        $src = $this->wp_get_attachment_image_src($id, $size);
        if ($src === null) {
            return '';
        }

        $row = $this->find($id);
        $alt = (string) ($attr['alt'] ?? ($row['alt_text'] ?? ''));
        $class = trim((string) ($attr['class'] ?? ''));

        return sprintf(
            '<img src="%s" alt="%s"%s%s%s />',
            htmlspecialchars($src[0], ENT_QUOTES),
            htmlspecialchars($alt, ENT_QUOTES),
            $src[1] > 0 ? ' width="' . $src[1] . '"' : '',
            $src[2] > 0 ? ' height="' . $src[2] . '"' : '',
            $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES) . '"' : '',
        );
    }

    /**
     * wp_get_attachment_metadata() — {file, width, height, sizes}.
     *
     * @return array<string, mixed>
     */
    public function wp_get_attachment_metadata(int $id): array
    {
        $row = $this->find($id);
        if ($row === null) {
            return [];
        }

        $stored = $row['meta'];
        if (is_string($stored) && $stored !== '') {
            $decoded = json_decode($stored, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'file' => $row['relative_path'],
            'width' => (int) $row['width'],
            'height' => (int) $row['height'],
            'sizes' => [],
        ];
    }

    /**
     * wp_update_attachment_metadata().
     *
     * @param array<string, mixed> $data
     */
    public function wp_update_attachment_metadata(int $id, array $data): void
    {
        $this->db->update($this->table(), ['meta' => json_encode($data, JSON_UNESCAPED_UNICODE)], ['id' => $id])->run();
    }

    /**
     * wp_attachment_is_image().
     */
    public function wp_attachment_is_image(int $id): bool
    {
        $row = $this->find($id);

        return $row !== null && str_starts_with((string) $row['mime_type'], 'image/');
    }

    /**
     * wp_upload_bits() — ghi file vào `{uploads}/Y/m`, tạo attachment và trả
     * `{file, url, type, error}` đúng dạng WP.
     *
     * @param string $bits Đường dẫn tuyệt đối tới file nguồn (tmp upload).
     * @param array<string, mixed>|null $time
     * @return array{file: string, url: string, type: string, error: false|int}
     */
    public function wp_upload_bits(string $name, ?string $deprecated, string $bits, ?array $time = null): array
    {
        if (!is_file($bits)) {
            return ['file' => '', 'url' => '', 'type' => '', 'error' => 1];
        }

        $dir = $this->wp_upload_dir(is_string($time['time'] ?? null) ? (string) $time['time'] : '');
        if (!is_dir($dir['dir']) && !@mkdir($dir['dir'], 0755, true) && !is_dir($dir['dir'])) {
            return ['file' => '', 'url' => '', 'type' => '', 'error' => 1];
        }

        $filename = $this->uniqueFilename($dir['dir'], $name);
        $target = $dir['dir'] . '/' . $filename;

        if (!@copy($bits, $target)) {
            return ['file' => '', 'url' => '', 'type' => '', 'error' => 1];
        }

        $relativePath = trim(str_replace($this->uploadsDir(), '', $target), '/');
        $mime = (string) (mime_content_type($target) ?: $this->guessMime($filename));
        $id = $this->wp_insert_attachment([
            'title' => pathinfo($filename, PATHINFO_FILENAME),
            'mime_type' => $mime,
            'size' => (int) filesize($target),
        ], $relativePath);

        return [
            'file' => $target,
            'url' => $id > 0 ? $this->wp_get_attachment_url($id) : $dir['url'] . '/' . $filename,
            'type' => $mime,
            'error' => false,
        ];
    }

    /**
     * media_handle_upload() — xử lý một field của `$_FILES`.
     */
    public function media_handle_upload(string $field = 'file', int $postId = 0): int
    {
        $file = $_FILES[$field] ?? null;

        if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return 0;
        }

        $result = $this->wp_upload_bits((string) $file['name'], null, (string) $file['tmp_name']);
        if ($result['error'] !== false) {
            return 0;
        }

        $relativePath = trim(str_replace($this->uploadsDir(), '', $result['file']), '/');
        $row = $this->findByPath($relativePath);

        return $row !== null ? (int) $row['id'] : 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table())
            ->where('id', $id)
            ->limit(1)
            ->run()
            ->fetch();

        return is_array($row) && $row !== [] ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPath(string $relativePath): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table())
            ->where('relative_path', $relativePath)
            ->limit(1)
            ->run()
            ->fetch();

        return is_array($row) && $row !== [] ? $row : null;
    }

    public function uniqueFilename(string $dir, string $name): string
    {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = $base === '' ? 'upload' : $base;
        $candidate = $base . ($ext !== '' ? '.' . $ext : '');
        $i = 1;

        while (is_file($dir . '/' . $candidate)) {
            $candidate = $base . '-' . $i . ($ext !== '' ? '.' . $ext : '');
            $i++;
        }

        return $candidate;
    }

    public function wp_get_attachment_url_by_path(string $relativePath): string
    {
        if ($relativePath === '') {
            return '';
        }

        return rtrim($this->baseUrl, '/') . '/uploads/' . ltrim($relativePath, '/');
    }

    private function guessMime(string $path): string
    {
        static $mimes = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
            'avif' => 'image/avif', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
            'mp4' => 'video/mp4', 'webm' => 'video/webm',
            'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg',
            'pdf' => 'application/pdf', 'zip' => 'application/zip',
            'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        return $mimes[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}