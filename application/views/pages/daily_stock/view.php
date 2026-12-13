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
            <a class="btn" href="<?php echo e(site_url('daily-stock/sale-out/' . $date)); ?>" target="_blank">Print sale out</a>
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
    <p class="muted small"><strong>Sold</strong> = (opening + received) &minus; closing &middot; <strong>Value</strong> = sold &times; price</p>
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th class="num">Opening</th><th class="num">Received</th><th class="num">Closing</th><th class="num">Sold</th><th class="num">Price</th><th class="num">Value</th></tr></thead>
        <tbody>
        <?php foreach ($report['lines'] as $line): ?>
            <tr<?php echo $line['sold'] !== NULL && $line['sold'] < 0 ? ' class="row-danger"' : ''; ?>>
                <td><?php echo e($line['name']); ?></td>
                <td class="num"><?php echo $line['opening'] === NULL ? '&mdash;' : e(qty($line['opening'])); ?></td>
                <td class="num"><?php echo e(qty($line['received'])); ?></td>
                <td class="num"><?php echo $line['closing'] === NULL ? '&mdash;' : e(qty($line['closing'])); ?></td>
                <td class="num"><strong><?php echo $line['sold'] === NULL ? '&mdash;' : e(qty($line['sold'])); ?></strong></td>
                <td class="num"><?php echo e(money($line['unit_price'])); ?></td>
                <td class="num"><?php echo e(money($line['value'])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4">Total</th><th class="num"><?php echo e(qty($report['totals']['units_sold'])); ?></th><th></th><th class="num"><?php echo e(money($report['totals']['sales_value'])); ?></th></tr></tfoot>
    </table></div>
</section>

<section class="card">
    <h2>Stock received</h2>
    <?php if (empty($report['deliveries'])): ?>
        <p class="muted">No delivery documents keyed in for this day.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Invoice number</th><th>Delivery number</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($report['deliveries'] as $delivery): ?>
                <tr><td><?php echo e($delivery['invoice_number']); ?></td><td><?php echo e($delivery['delivery_number']); ?></td><td><?php echo e($delivery['note']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php $returnable = array_filter($report['lines'], function ($line) { return $line['returnable']; }); ?>
<?php if ($returnable): ?>
    <section class="card">
        <h2>Empties (crates)</h2>
        <p class="muted small"><strong>Empties</strong> = all glass crates sold (200ml + 300ml + 500ml). <strong>Empties in store</strong> = opening empties + empties &minus; collected by the supplier.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Product</th><th class="num">Opening empties</th><th class="num">+ Empties (crates sold)</th><th class="num">&minus; Collected</th><th class="num">= Empties in store</th></tr></thead>
            <tbody>
            <?php foreach ($returnable as $line): ?>
                <tr<?php echo $line['empties_closing'] < 0 ? ' class="row-danger"' : ''; ?>>
                    <td><?php echo e($line['name']); ?></td>
                    <td class="num"><?php echo e(qty($line['empties_opening'])); ?></td>
                    <td class="num"><?php echo e(qty($line['empties_from_sales'])); ?></td>
                    <td class="num"><?php echo e(qty($line['empties_collected'])); ?></td>
                    <td class="num"><strong><?php echo e(qty($line['empties_closing'])); ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Total crates</th>
                    <th class="num"><?php echo e(qty(array_sum(array_column($returnable, 'empties_opening')))); ?></th>
                    <th class="num"><?php echo e(qty($report['totals']['empties'])); ?></th>
                    <th class="num"><?php echo e(qty(array_sum(array_column($returnable, 'empties_collected')))); ?></th>
                    <th class="num"><?php echo e(qty($report['totals']['empties_in_store'])); ?></th>
                </tr>
            </tfoot>
        </table></div>
    </section>
<?php endif; ?>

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
