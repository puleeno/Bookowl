#!/usr/bin/env php
<?php

/**
 * BookOwl Image Queue Client
 * Adds image processing jobs to the queue
 */

require_once __DIR__ . '/../../vendor/autoload.php';

const QUEUE_DIR = '/var/www/bookowl.org/storage/queues/images';

$shortOptions = 'i:p:w:h';
$longOptions = ['image:', 'post-id:', 'watermark', 'master-id:', 'product-id:', 'help'];
$options = getopt($shortOptions, $longOptions);

if (isset($options['h']) || isset($options['help']) || (!isset($options['i']) && !isset($options['image']))) {
    echo <<<USAGE
Usage: php queue-image.php -i <image_path> -p <blog_post_id> --master-id=<id> --product-id=<external_id> [-w]

Options:
  -i, --image=PATH          Path to image file
  -p, --post-id=ID          Blogger post ID
  --master-id=ID            bow_product_masters.id (> 0, bắt buộc)
  --product-id=ID           Định danh sản phẩm BookPress (bow_products.external_id, bắt buộc)
  -w, --watermark           Remove watermark using visualgpt.io
  -h, --help                Show this help

Example:
  php queue-image.php -i /path/to/image.jpg -p 123456789 --master-id=42 --product-id=EXT-1 -w

USAGE;
    exit(1);
}

$imagePath = $options['i'] ?? $options['image'];
$postId = $options['p'] ?? $options['post-id'];
$removeWatermark = isset($options['w']) || isset($options['watermark']);
$masterId = (int) ($options['master-id'] ?? 0);
$productId = trim((string) ($options['product-id'] ?? ''));

// Gate: chỉ queue ảnh khi đã xác định được sản phẩm BookPress và map
// được master tương ứng. Chưa map thì từ chối ngay, không đưa vào queue.
if ($masterId <= 0 || $productId === '') {
    fwrite(STDERR, "Error: chưa xác định/map được master product (cần --master-id > 0 và --product-id)\n");
    exit(1);
}

if (!file_exists($imagePath)) {
    fwrite(STDERR, "Error: Image file not found: $imagePath\n");
    exit(1);
}

if (!is_dir(QUEUE_DIR)) {
    mkdir(QUEUE_DIR, 0755, true);
}

$queueFile = QUEUE_DIR . '/' . uniqid('img_', true) . '.json';
$queueData = [
    'image_path' => realpath($imagePath),
    'blog_post_id' => $postId,
    'master_id' => $masterId,
    'bookpress_product_id' => $productId,
    'remove_watermark' => $removeWatermark,
    'retry_count' => 0,
    'queued_at' => date('c'),
];

file_put_contents($queueFile, json_encode($queueData, JSON_PRETTY_PRINT));

echo "Queued image for processing:\n";
echo "  File: $queueFile\n";
echo "  Image: $imagePath\n";
echo "  Post ID: $postId\n";
echo "  Master ID: $masterId\n";
echo "  Product ID: $productId\n";
echo "  Remove watermark: " . ($removeWatermark ? 'yes' : 'no') . "\n";