<?php
/**
 * @var array $report             Daily_stock_service::report()
 * @var array $expense_categories key => label
 * @var bool  $can_edit
 * @var bool  $is_owner
 */
$sheet = $report['sheet'];
$date  = $report['date'];
?>
<section class="card">
    <div class="card-header">
        <div>
            <h2><?php echo e(long_date($date)); ?></h2>
            <p class="muted">Keyed in by <strong><?php echo e($sheet['entered_by_name']); ?></strong>, last saved <?php echo e($sheet['updated_at']); ?>
                <?php if ($sheet['notes'] !== ''): ?><br>Notes: <?php echo e($sheet['notes']); ?><?php endif; ?></p>
        </div>
        <div class="actions no-print">
            <?php if ($can_edit): ?><a class="btn btn-primary" href="<?php echo e(site_url('daily-stock/entry/' . $date)); ?>">Edit</a><?php endif; ?>
            <button type="button" class="btn js-print">Print</button>
            <?php if ($is_owner): ?>
                <button type="button" class="btn btn-danger js-delete" data-url="<?php echo e(site_url('daily-stock/delete/' . $date)); ?>" data-confirm="Delete the whole sheet of <?php echo e(long_date($date)); ?>?">Delete</button>
            <?php endif; ?>
        </div>
    </div>
    <?php echo partial('baseline_note', array('report' => $report)); ?>
    <?php foreach ($report['warnings'] as $warning): ?>
        <div class="alert alert-danger"><?php echo e($warning); ?></div>
    <?php endforeach; ?>
    <?php echo partial('totals', array('totals' => $report['totals'])); ?>
</section>

<section class="card">
    <h2>Stock and sales</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th class="num">Opening</th><th class="num">Received</th><th class="num">Closing</th><th class="num">Sold</th><th class="num">Price</th><th class="num">Value</th></tr></thead>
        <tbody>
        <?php foreach ($report['lines'] as $line): ?>
            <tr<?php echo $line['sold'] !== NULL && $line['sold'] < 0 ? ' class="row-danger"' : ''; ?>>
                <td><?php echo e($line['name']); ?></td>
                <td class="num"><?php echo $line['opening'] === NULL ? '&mdash;' : e(number_format($line['opening'])); ?></td>
                <td class="num"><?php echo e(number_format($line['received'])); ?></td>
                <td class="num"><?php echo $line['closing'] === NULL ? '&mdash;' : e(number_format($line['closing'])); ?></td>
                <td class="num"><strong><?php echo $line['sold'] === NULL ? '&mdash;' : e(number_format($line['sold'])); ?></strong></td>
                <td class="num"><?php echo e(money($line['unit_price'])); ?></td>
                <td class="num"><?php echo e(money($line['value'])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4">Total</th><th class="num"><?php echo e(number_format($report['totals']['units_sold'])); ?></th><th></th><th class="num"><?php echo e(money($report['totals']['sales_value'])); ?></th></tr></tfoot>
    </table></div>
</section>

<section class="card">
    <h2>Expenses</h2>
    <?php if (empty($report['expenses'])): ?>
        <p class="muted">No expenses keyed in for this day.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Expense</th><th>Note</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($report['expenses'] as $expense): ?>
                <tr>
                    <td><?php echo e(isset($expense_categories[$expense['category']]) ? $expense_categories[$expense['category']] : $expense['category']); ?></td>
                    <td><?php echo e($expense['note']); ?></td>
                    <td class="num"><?php echo e(money($expense['amount'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total expenses</th><th class="num"><?php echo e(money($report['totals']['expenses'])); ?></th></tr></tfoot>
        </table></div>
    <?php endif; ?>
</section>
