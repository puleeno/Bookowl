<?php
/**
 * Minimal template canvas — loads theme like WordPress loads Gutenberg:
 * a thin HTML shell around the rendered block template (wp_head / body / footer).
 *
 * @package BookPress
 */

$content = '';
if (isset($regions) && is_array($regions) && isset($regions['content'])) {
    $content = (string) $regions['content'];
} elseif (isset($data) && is_array($data) && isset($data['content'])) {
    $content = (string) $data['content'];
} elseif (isset($BP_CONTENT)) {
    $content = (string) $BP_CONTENT;
}
$headCss = (string) ($BP_HEAD_CSS ?? '');
?><!DOCTYPE html>
<html lang="vi" <?php if (function_exists('language_attributes')) { language_attributes(); } ?>>
<head>
    <meta charset="<?php echo function_exists('bloginfo') ? bloginfo('charset') : 'UTF-8'; ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/content/themes/timeless/assets/css/dist/tailwind.css">
    <?php if (function_exists('wp_head')) { wp_head(); } ?>
    <?php echo $headCss; ?>
</head>
<body <?php if (function_exists('body_class')) { body_class(); } ?>>
<?php if (function_exists('wp_body_open')) { wp_body_open(); } ?>
<?php echo $BP_ADMIN_BAR; ?>
<?php echo $content; ?>
<?php if (function_exists('wp_footer')) { wp_footer(); } ?>
</body>
</html>
