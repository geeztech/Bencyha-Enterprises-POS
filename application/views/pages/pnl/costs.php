<?php
/**
 * @var string $month  YYYY-MM
 * @var string $period e.g. December 2026
 * @var array  $fields Pnl_statement::input_fields(): group => [key => [label, daily category]]
 * @var array  $values Saved amounts: key => amount
 * @var array  $daily  The month's daily sheet expenses: category => amount
 */
?>
<div class="toolbar">
    <form method="get" class="inline-form" action="<?php echo e(site_url('pnl/costs')); ?>">
        <label>Month <input type="month" name="month" value="<?php echo e($month); ?>" max="<?php echo e(date('Y-m')); ?>"></label>
        <button type="submit" class="btn">Show</button>
    </form>
    <a class="btn" href="<?php echo e(site_url('pnl?month=' . $month)); ?>">Back to the P&amp;L</a>
</div>

<?php echo form_open('pnl/save/' . $month, array('class' => 'card')); ?>
    <h2>Monthly costs for <?php echo e($period); ?></h2>
    <p class="muted small">Key in the costs of the whole month. Leave a line empty when there is no cost.
        Lines marked "+ daily sheets" add your amount to what staff keyed in on the daily sheets.</p>

    <?php foreach ($fields as $group => $lines): ?>
        <h3><?php echo e($group); ?></h3>
        <div class="table-wrap"><table>
            <tbody>
            <?php foreach ($lines as $key => list($label, $category)): ?>
                <?php $amount = isset($values[$key]) ? $values[$key] : ''; ?>
                <tr>
                    <td><?php echo e($label); ?>
                        <?php if ($category !== NULL): ?>
                            <br><span class="muted small">+ daily sheets: <?php echo e(money(isset($daily[$category]) ? $daily[$category] : 0)); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="num"><input type="number" min="0" step="0.01" inputmode="decimal" name="costs[<?php echo e($key); ?>]" value="<?php echo e($amount === '' ? '' : (float) $amount); ?>" placeholder="0"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endforeach; ?>

    <button type="submit" class="btn btn-primary">Save monthly costs</button>
<?php echo form_close(); ?>
