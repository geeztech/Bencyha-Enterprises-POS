<?php
/**
 * @var string $month     YYYY-MM
 * @var array  $statement Pnl_statement::for_month(): rows, figures, days, period
 */
$figures = $statement['figures'];
$cards   = array(
    // label, value, colour, is money
    array('Cases sold', $figures['volume'], '', FALSE),
    array('Total revenue', $figures['revenue'], 'blue', TRUE),
    array('Gross margin', $figures['gross_margin'], 'green', TRUE),
    array('Operating expenses', $figures['opex'], 'red', TRUE),
    array('Net margin', $figures['net_margin'], 'green', TRUE),
    array('EBIT', $figures['ebit'], 'amber', TRUE),
);
?>
<div class="toolbar">
    <form method="get" action="<?php echo e(site_url('pnl')); ?>" class="inline-form">
        <label>Month <input type="month" name="month" value="<?php echo e($month); ?>" max="<?php echo e(date('Y-m')); ?>"></label>
        <button type="submit" class="btn">Show</button>
    </form>
    <div class="actions">
        <a class="btn" href="<?php echo e(site_url('pnl/costs/' . $month)); ?>">Key in monthly costs</a>
        <a class="btn btn-primary" href="<?php echo e(site_url('pnl/download/' . $month)); ?>">Download Excel</a>
    </div>
</div>

<section class="card">
    <h2>Profit &amp; Loss for <?php echo e($statement['period']); ?></h2>
    <p class="muted small">
        Built from <?php echo (int) $statement['days']; ?> daily sheet(s) of this month and the monthly costs.
        Pink cells are keyed in on <a href="<?php echo e(site_url('pnl/costs/' . $month)); ?>">Monthly costs</a>;
        Fuel, Offloading, Staff feeding (lunch), M-Pesa and Other also include the daily sheet expenses.
    </p>
    <div class="cards">
        <?php foreach ($cards as list($label, $value, $colour, $is_money)): ?>
            <div class="card stat <?php echo $colour; ?>">
                <div class="stat-value"><?php echo e($is_money ? money($value) : qty($value)); ?></div>
                <div class="stat-label"><?php echo e($label); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <div class="table-wrap"><table class="pnl-sheet">
        <?php foreach ($statement['rows'] as $cells): ?>
            <tr>
                <?php for ($column = 0; $column < count(Pnl_statement::COLUMN_WIDTHS); $column++): ?>
                    <?php $cell = isset($cells[$column]) ? $cells[$column] : NULL; ?>
                    <?php if ($cell === NULL): ?>
                        <td></td>
                    <?php else: ?>
                        <td class="cell-<?php echo e($cell['s']); ?>"><?php echo e(cell_text($cell)); ?></td>
                    <?php endif; ?>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
    </table></div>
</section>
