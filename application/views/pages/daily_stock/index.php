<?php
/**
 * @var string $month          Y-m
 * @var array  $summary        Daily_stock_service::summary()
 * @var bool   $can_edit_today
 */
?>
<div class="toolbar">
    <form method="get" action="<?php echo e(site_url('daily-stock')); ?>" class="inline-form">
        <label>Month <input type="month" name="month" value="<?php echo e($month); ?>" max="<?php echo e(date('Y-m')); ?>"></label>
        <button type="submit" class="btn">Show</button>
    </form>
    <?php if ($can_edit_today): ?>
        <a class="btn btn-primary" href="<?php echo e(site_url('daily-stock/entry')); ?>">Key in today's stock</a>
    <?php endif; ?>
</div>

<section class="card">
    <h2>Totals for <?php echo e(date('F Y', strtotime($month . '-01'))); ?></h2>
    <?php echo partial('totals', array('totals' => $summary['total'])); ?>
</section>

<section class="card">
    <h2>Days</h2>
    <?php echo partial('days_table', array('days' => $summary['days'])); ?>
</section>
