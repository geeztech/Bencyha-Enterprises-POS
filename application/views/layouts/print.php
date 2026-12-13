<?php
/**
 * Printable document layout (e.g. Daily Sale Out): business header, the page,
 * and signature lines. Opens the print dialog on load (data-auto-print).
 *
 * @var string $page_view
 * @var string $page_title
 * @var array  $user
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $this->load->view('layouts/_head'); ?>
</head>
<body class="print-sheet" data-auto-print>
    <div class="actions no-print print-toolbar">
        <button type="button" class="btn btn-primary js-print">Print</button>
        <a class="btn" href="<?php echo e(site_url('daily-stock')); ?>">Back</a>
    </div>

    <header class="print-header">
        <h1><?php echo e(config_item('business_name')); ?></h1>
        <h2><?php echo e($page_title); ?></h2>
    </header>

    <?php $this->load->view($page_view); ?>

    <footer class="signatures">
        <div>Prepared by: ______________________</div>
        <div>Checked by: ______________________</div>
        <div>Printed <?php echo e(date('d M Y, H:i')); ?> by <?php echo e($user['name']); ?></div>
    </footer>
    <script src="<?php echo e(base_url('assets/app.js?v=' . config_item('app_version'))); ?>"></script>
</body>
</html>
