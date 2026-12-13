#!/usr/bin/env php
<?php

/**
 * BookOwl User Daemon
 * Handles Blogger image uploads and visualgpt.io watermark removal
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Symfony\Component\Process\Process;

class BookOwlUserDaemon
{
    private const QUEUE_DIR = '/var/www/bookowl.org/storage/queues/images';
    private const PROCESSED_DIR = '/var/www/bookowl.org/storage/processed/images';
    private const LOG_FILE = '/var/log/bookowl-user.log';
    private const PID_FILE = '/run/bookowl-user.pid';
    private const VISUALGPT_API_URL = 'https://visualgpt.io/api/watermark-remover';

    private bool $running = true;
    private Client $httpClient;
    private array $bloggerConfig;
    private int $pollInterval = 30;
    private int $maxRetries = 3;

    public function __construct()
    {
        $this->setupSignalHandlers();
        $this->httpClient = new Client([
            'timeout' => 120,
            'connect_timeout' => 30,
        ]);
        $this->loadBloggerConfig();
        $this->ensureDirectories();
    }

    private function setupSignalHandlers(): void
    {
        pcntl_signal(SIGTERM, [$this, 'shutdown']);
        pcntl_signal(SIGINT, [$this, 'shutdown']);
        pcntl_signal(SIGHUP, [$this, 'reloadConfig']);
    }

    public function shutdown(int $signal): void
    {
        $this->log("Received signal $signal, shutting down...");
        $this->running = false;
    }

    public function reloadConfig(int $signal): void
    {
        $this->log("Reloading configuration...");
        $this->loadBloggerConfig();
    }

    private function loadBloggerConfig(): void
    {
        $this->bloggerConfig = [
            'client_id' => $_ENV['BLOGGER_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['BLOGGER_CLIENT_SECRET'] ?? '',
            'refresh_token' => $_ENV['BLOGGER_REFRESH_TOKEN'] ?? '',
            'blog_id' => $_ENV['BLOGGER_BLOG_ID'] ?? '',
        ];

        $this->log("Blogger config loaded: " . ($this->bloggerConfig['blog_id'] ? 'configured' : 'missing'));
    }

    private function ensureDirectories(): void
    {
        foreach ([self::QUEUE_DIR, self::PROCESSED_DIR] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    public function run(): void
    {
        $this->writePidFile();
        $this->log("BookOwl User Daemon started (PID: " . getmypid() . ")");

        while ($this->running) {
            pcntl_signal_dispatch();

            $this->processQueue();

            sleep($this->pollInterval);
        }

        $this->cleanup();
        $this->log("BookOwl User Daemon stopped");
    }

    private function processQueue(): void
    {
        $files = glob(self::QUEUE_DIR . '/*.json');
        if (empty($files)) return;

        $this->log("Processing " . count($files) . " queued images");

        foreach ($files as $file) {
            if (!$this->running) break;

            $this->processQueueItem($file);
        }
    }

    private function processQueueItem(string $queueFile): void
    {
        $data = json_decode(file_get_contents($queueFile), true);
        if (!$data) {
            $this->log("Invalid queue file: $queueFile", 'error');
            unlink($queueFile);
            return;
        }

        $imagePath = $data['image_path'] ?? '';
        $blogPostId = $data['blog_post_id'] ?? '';
        $removeWatermark = $data['remove_watermark'] ?? false;
        $retryCount = $data['retry_count'] ?? 0;

        // Gate: chỉ upload khi đã xác định được sản phẩm BookPress và map
        // được master tương ứng (queue-image.php ghi master_id +
        // bookpress_product_id). Job cũ/chưa map → skipped_unmapped,
        // không gọi uploadToBlogger, file giữ nguyên.
        $masterId = (int) ($data['master_id'] ?? 0);
        $bookpressProductId = trim((string) ($data['bookpress_product_id'] ?? ''));
        if ($masterId <= 0 || $bookpressProductId === '') {
            $this->log("Skipping unmapped image (master_id={$masterId}, product_id={$bookpressProductId}): {$imagePath}", 'error');
            $this->moveToProcessed($queueFile, array_merge($data, [
                'status' => 'skipped_unmapped',
                'error' => 'chưa xác định/map được master product cho sản phẩm BookPress này',
                'processed_at' => date('c'),
            ]));
            return;
        }

        if (!file_exists($imagePath)) {
            $this->log("Image not found: $imagePath", 'error');
            $this->moveToProcessed($queueFile, $data, 'failed: image not found');
            return;
        }

        try {
            $processedImagePath = $imagePath;

            if ($removeWatermark) {
                $this->log("Removing watermark from: $imagePath");
                $processedImagePath = $this->removeWatermark($imagePath);
            }

            $this->log("Uploading to Blogger: $processedImagePath");
            $bloggerUrl = $this->uploadToBlogger($processedImagePath, $blogPostId);

            $this->log("Successfully uploaded to Blogger: $bloggerUrl");
            $this->moveToProcessed($queueFile, array_merge($data, [
                'blogger_url' => $bloggerUrl,
                'status' => 'completed',
                'processed_at' => date('c'),
            ]));

            if ($processedImagePath !== $imagePath && file_exists($processedImagePath)) {
                unlink($processedImagePath);
            }

        } catch (\Throwable $e) {
            $this->log("Error processing queue item: " . $e->getMessage(), 'error');

            if ($retryCount < $this->maxRetries) {
                $data['retry_count'] = $retryCount + 1;
                $data['last_error'] = $e->getMessage();
                file_put_contents($queueFile, json_encode($data, JSON_PRETTY_PRINT));
                $this->log("Retrying... (attempt " . ($retryCount + 1) . "/{$this->maxRetries})");
            } else {
                $this->moveToProcessed($queueFile, array_merge($data, [
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'processed_at' => date('c'),
                ]));
            }
        }
    }

    private function removeWatermark(string $imagePath): string
    {
        $apiKey = $_ENV['VISUALGPT_API_KEY'] ?? '';
        if (empty($apiKey)) {
            throw new RuntimeException('VISUALGPT_API_KEY not configured');
        }

        $imageData = base64_encode(file_get_contents($imagePath));
        $mimeType = mime_content_type($imagePath);

        $response = $this->httpClient->post(self::VISUALGPT_API_URL, [
            'headers' => [
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'image' => "data:{$mimeType};base64,{$imageData}",
                'options' => [
                    'quality' => 'high',
                ],
            ],
        ]);

        $result = json_decode($response->getBody()->getContents(), true);
        $processedImageBase64 = $result['processed_image'] ?? '';

        if (empty($processedImageBase64)) {
            throw new RuntimeException('No processed image returned from visualgpt.io');
        }

        $processedImagePath = sys_get_temp_dir() . '/bookowl_watermark_' . uniqid() . '.png';
        file_put_contents($processedImagePath, base64_decode($processedImageBase64));

        return $processedImagePath;
    }

    private function uploadToBlogger(string $imagePath, string $blogPostId): string
    {
        $accessToken = $this->getBloggerAccessToken();

        $imageData = file_get_contents($imagePath);
        $mimeType = mime_content_type($imagePath);
        $fileName = basename($imagePath);

        $boundary = '----BookOwlBoundary' . uniqid();
        $body = '';

        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"image\"; filename=\"{$fileName}\"\r\n";
        $body .= "Content-Type: {$mimeType}\r\n\r\n";
        $body .= $imageData . "\r\n";
        $body .= "--{$boundary}--\r\n";

        $blogId = $this->bloggerConfig['blog_id'];
        $url = "https://www.googleapis.com/upload/blogger/v3/blogs/{$blogId}/posts/{$blogPostId}/images?uploadType=multipart";

        $response = $this->httpClient->post($url, [
            'headers' => [
                'Authorization' => "Bearer {$accessToken}",
                'Content-Type' => "multipart/related; boundary={$boundary}",
                'Content-Length' => strlen($body),
            ],
            'body' => $body,
        ]);

        $result = json_decode($response->getBody()->getContents(), true);
        return $result['url'] ?? '';
    }

    private function getBloggerAccessToken(): string
    {
        static $cachedToken = null;
        static $tokenExpiry = 0;

        if ($cachedToken && time() < $tokenExpiry - 60) {
            return $cachedToken;
        }

        $response = $this->httpClient->post('https://oauth2.googleapis.com/token', [
            'form_params' => [
                'client_id' => $this->bloggerConfig['client_id'],
                'client_secret' => $this->bloggerConfig['client_secret'],
                'refresh_token' => $this->bloggerConfig['refresh_token'],
                'grant_type' => 'refresh_token',
            ],
        ]);

        $result = json_decode($response->getBody()->getContents(), true);
        $cachedToken = $result['access_token'] ?? '';
        $tokenExpiry = time() + ($result['expires_in'] ?? 3600);

        if (empty($cachedToken)) {
            throw new RuntimeException('Failed to obtain Blogger access token');
        }

        return $cachedToken;
    }

    private function moveToProcessed(string $queueFile, array $data, string $status = null): void
    {
        $data['status'] = $status ?? $data['status'] ?? 'unknown';
        $data['processed_at'] = date('c');

        $processedFile = self::PROCESSED_DIR . '/' . basename($queueFile);
        file_put_contents($processedFile, json_encode($data, JSON_PRETTY_PRINT));
        unlink($queueFile);
    }

    private function writePidFile(): void
    {
        file_put_contents(self::PID_FILE, (string)getmypid());
    }

    private function cleanup(): void
    {
        if (file_exists(self::PID_FILE)) {
            unlink(self::PID_FILE);
        }
    }

    private function log(string $message, string $level = 'info'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $line = "[{$timestamp}] [{$level}] {$message}\n";

        file_put_contents(self::LOG_FILE, $line, FILE_APPEND | LOCK_EX);
        error_log($line);
    }
}

// Entry point
$daemon = new BookOwlUserDaemon();
$daemon->run();