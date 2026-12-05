<?php
/**
 * Key in the closing stock and expenses of a day.
 *
 * @var array       $report             Daily_stock_service::report()
 * @var array       $expense_categories key => label
 * @var string|null $min_date           Earliest date this user may pick (NULL = no limit)
 * @var bool        $is_owner
 */
$date     = $report['date'];
$expenses = $report['expenses'];
if (empty($expenses)) {
    // Start with an empty row for each usual expense.
    foreach (array_keys($expense_categories) as $category) {
        if ($category !== 'other') {
            $expenses[] = array('category' => $category, 'amount' => '', 'note' => '');
        }
    }
}
?>
<?php echo form_open('daily-stock/save', array('class' => 'js-daily-sheet', 'data-currency' => config_item('currency'))); ?>

<section class="card">
    <div class="card-header">
        <label class="date-picker">Date
            <input type="date" name="sheet_date" required class="js-date-nav" value="<?php echo e($date); ?>"
                   max="<?php echo e(date('Y-m-d')); ?>"<?php echo $min_date !== NULL ? ' min="' . e($min_date) . '"' : ''; ?>
                   data-url="<?php echo e(site_url('daily-stock/entry')); ?>">
        </label>
        <strong><?php echo e(long_date($date)); ?></strong>
    </div>
    <?php if ($report['sheet']): ?>
        <div class="alert alert-success">Already keyed in by <strong><?php echo e($report['sheet']['entered_by_name']); ?></strong> (<?php echo e($report['sheet']['updated_at']); ?>). Saving again replaces it.</div>
    <?php endif; ?>
    <?php echo partial('baseline_note', array('report' => $report)); ?>
</section>

<section class="card">
    <h2>Stock count</h2>
    <p class="muted">Count what is left at the end of the day and type it under <strong>Closing stock</strong>. Fill <strong>Received</strong> only if new stock came in today. Halves are allowed (e.g. 2.5 for two and a half packs).</p>
    <div class="table-wrap"><table class="sheet">
        <thead>
            <tr><th>Product</th><th class="num">Price</th><th class="num">Opening</th><th>Received</th><th>Closing stock *</th><th class="num">Sold</th><th class="num">Value</th></tr>
        </thead>
        <tbody>
        <?php foreach ($report['lines'] as $line): ?>
            <tr class="js-stock-line" data-opening="<?php echo $line['opening'] === NULL ? '' : (float) $line['opening']; ?>" data-price="<?php echo e($line['unit_price']); ?>">
                <td><?php echo e($line['name']); ?></td>
                <td class="num"><?php echo e(money($line['unit_price'])); ?></td>
                <td class="num"><?php echo $line['opening'] === NULL ? '&mdash;' : e(qty($line['opening'])); ?></td>
                <td><input type="number" min="0" step="0.5" inputmode="decimal" class="js-received" name="received[<?php echo (int) $line['product_id']; ?>]" value="<?php echo $line['received'] ? (float) $line['received'] : ''; ?>" placeholder="0"></td>
                <td><input type="number" min="0" step="0.5" inputmode="decimal" required class="js-closing" name="closing[<?php echo (int) $line['product_id']; ?>]" value="<?php echo $line['closing'] === NULL ? '' : (float) $line['closing']; ?>"></td>
                <td class="num js-sold"><?php echo $line['sold'] === NULL ? '&mdash;' : e(qty($line['sold'])); ?></td>
                <td class="num js-value"><?php echo e(money($line['value'])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if ($is_owner): ?>
        <p class="muted small">Prices come from <a href="<?php echo e(site_url('products')); ?>">Products &amp; Prices</a>. Saving a day stores the prices as they are now.</p>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Expenses for the day</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Expense</th><th>Amount</th><th>Note</th><th></th></tr></thead>
        <tbody class="js-expense-rows">
        <?php foreach (array_values($expenses) as $index => $expense): ?>
            <?php echo partial('expense_row', array('index' => $index, 'expense' => $expense, 'categories' => $expense_categories)); ?>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <template class="js-expense-template"><?php echo partial('expense_row', array('index' => '__INDEX__', 'expense' => array('category' => 'other', 'amount' => '', 'note' => ''), 'categories' => $expense_categories)); ?></template>
    <button type="button" class="btn js-add-expense">+ Add expense</button>
</section>

<section class="card">
    <h2>Summary</h2>
    <?php echo partial('totals', array('totals' => $report['totals'])); ?>
    <p class="muted small">Sold = opening + received &minus; closing. Money received = sales value &minus; expenses.</p>
    <label>Notes (optional)
        <input type="text" name="notes" maxlength="255" value="<?php echo e($report['sheet'] ? $report['sheet']['notes'] : ''); ?>">
    </label>
    <div class="actions">
        <button type="submit" class="btn btn-primary">Save daily stock</button>
        <a class="btn" href="<?php echo e(site_url('daily-stock')); ?>">Cancel</a>
    </div>
</section>

<?php echo form_close(); ?>
