<?php
/**
 * What the opening stock is compared with.
 *
 * @var array $report
 */
?>
<?php if ($report['has_previous']): ?>
    <div class="alert alert-info">Opening stock = closing stock of <strong><?php echo e(long_date($report['previous_date'])); ?></strong>.</div>
<?php else: ?>
    <div class="alert alert-warning">This is the first day keyed in: these counts are the <strong>starting stock</strong>, so no sales are calculated for it. Sales are calculated from the next day.</div>
<?php endif; ?>
