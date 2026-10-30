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
<html <?php if (function_exists('language_attributes')) { language_attributes(); } ?>>
<head>
    <meta charset="<?php echo function_exists('bloginfo') ? bloginfo('charset') : 'UTF-8'; ?>" />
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
