<?php
/**
 * @var string $page_title
 */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="author" content="<?php echo e(config_item('app_author') . ' (' . config_item('app_author_handle') . ')'); ?>">
<meta name="csrf-name" content="<?php echo e($this->security->get_csrf_token_name()); ?>">
<meta name="csrf-hash" content="<?php echo e($this->security->get_csrf_hash()); ?>">
<title><?php echo e($page_title . ' | ' . config_item('business_name')); ?></title>
<!-- Installable app (Add to Home screen / Install app) -->
<link rel="manifest" href="<?php echo e(base_url('manifest.json')); ?>">
<meta name="theme-color" content="#1b5e20">
<link rel="icon" type="image/png" href="<?php echo e(base_url('assets/icons/icon-192.png')); ?>">
<link rel="apple-touch-icon" href="<?php echo e(base_url('assets/icons/icon-192.png')); ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Bencyha">
<link rel="stylesheet" href="<?php echo e(base_url('assets/app.css?v=' . config_item('app_version'))); ?>">
