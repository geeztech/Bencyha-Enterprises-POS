<?php
/**
 * Layout for pages without the menu (sign in, first-time setup).
 *
 * @var string $page_view
 * @var string $page_title
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $this->load->view('layouts/_head'); ?>
</head>
<body class="guest">
    <main class="guest-card">
        <div class="brand brand-large"><span class="brand-mark">B</span> <?php echo e(config_item('business_name')); ?></div>
        <?php echo partial('flash'); ?>
        <?php $this->load->view($page_view); ?>
    </main>
    <?php echo partial('credit'); ?>
    <script src="<?php echo e(base_url('assets/app.js?v=' . config_item('app_version'))); ?>"></script>
</body>
</html>
