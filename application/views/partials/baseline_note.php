<?php
/**
 * What the opening stock comes from.
 *
 * @var array $report
 */
?>
<?php if ($report['has_previous']): ?>
    <div class="alert alert-info">Opening stock and opening empties = closing figures of <strong><?php echo e(long_date($report['previous_date'])); ?></strong>.</div>
<?php else: ?>
    <div class="alert alert-warning">This is the <strong>first day</strong> keyed in, so the opening stock and opening empties are typed in by hand. From the next day they carry over automatically.</div>
<?php endif; ?>
