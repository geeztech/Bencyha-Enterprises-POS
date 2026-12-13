<?php
/**
 * One row per keyed-in day.
 *
 * @var array $days Daily_stock_service::summary()['days']
 */
?>
<?php if (empty($days)): ?>
    <p class="muted">No days keyed in for this period.</p>
<?php else: ?>
    <div class="table-wrap"><table>
        <thead>
            <tr><th>Date</th><th class="num">Units sold</th><th class="num">Sales value</th><th class="num">Expenses</th><th class="num">Money received</th><th class="num">Empties</th><th class="num">Empties in store</th><th>Keyed in by</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($days as $day): ?>
            <tr>
                <td>
                    <?php echo e(date('D d M Y', strtotime($day['date']))); ?>
                    <?php if ( ! $day['has_previous']): ?><span class="badge badge-warning">First day</span><?php endif; ?>
                    <?php if ($day['warnings']): ?><span class="badge badge-danger" title="Some counts do not add up">Check counts</span><?php endif; ?>
                </td>
                <td class="num"><?php echo e(qty($day['totals']['units_sold'])); ?></td>
                <td class="num"><?php echo e(money($day['totals']['sales_value'])); ?></td>
                <td class="num"><?php echo e(money($day['totals']['expenses'])); ?></td>
                <td class="num"><strong><?php echo e(money($day['totals']['money_received'])); ?></strong></td>
                <td class="num"><?php echo e(qty($day['totals']['empties'])); ?></td>
                <td class="num"><?php echo e(qty($day['totals']['empties_in_store'])); ?></td>
                <td><?php echo e($day['entered_by']); ?></td>
                <td class="actions"><a href="<?php echo e(site_url('daily-stock/view/' . $day['date'])); ?>">View</a> <a href="<?php echo e(site_url('daily-stock/sale-out/' . $day['date'])); ?>" target="_blank">Print</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
