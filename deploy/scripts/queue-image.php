#!/usr/bin/env php
<?php

/**
 * BookOwl Image Queue Client
 * Adds image processing jobs to the queue
 */

require_once __DIR__ . '/../../vendor/autoload.php';

const QUEUE_DIR = '/var/www/bookowl.org/storage/queues/images';

$shortOptions = 'i:p:w:h';
$longOptions = ['image:', 'post-id:', 'watermark', 'help'];
$options = getopt($shortOptions, $longOptions);

if (isset($options['h']) || isset($options['help']) || !isset($options['i'], $options['image'])) {
    echo <<<USAGE
Usage: php queue-image.php -i <image_path> -p <blog_post_id> [-w]

Options:
  -i, --image=PATH        Path to image file
  -p, --post-id=ID        Blogger post ID
  -w, --watermark         Remove watermark using visualgpt.io
  -h, --help              Show this help

Example:
  php queue-image.php -i /path/to/image.jpg -p 123456789 -w

USAGE;
    exit(1);
}

$imagePath = $options['i'] ?? $options['image'];
$postId = $options['p'] ?? $options['post-id'];
$removeWatermark = isset($options['w']) || isset($options['watermark']);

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
    'remove_watermark' => $removeWatermark,
    'retry_count' => 0,
    'queued_at' => date('c'),
];

file_put_contents($queueFile, json_encode($queueData, JSON_PRETTY_PRINT));

echo "Queued image for processing:\n";
echo "  File: $queueFile\n";
echo "  Image: $imagePath\n";
echo "  Post ID: $postId\n";
echo "  Remove watermark: " . ($removeWatermark ? 'yes' : 'no') . "\n";