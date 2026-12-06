<?php
/**
 * Key in a day: opening (first sheet only), stock received with its delivery
 * documents and empties collected, closing stock, and expenses. app.js
 * recalculates sold, money and empties while typing.
 *
 * @var array       $report             Daily_stock_service::report()
 * @var array       $expense_categories key => label
 * @var string|null $min_date           Earliest date this user may pick (NULL = no limit)
 * @var bool        $is_owner
 */
$date       = $report['date'];
$is_first   = ! $report['has_previous'];
$returnable = array_filter($report['lines'], function ($line) {
    return $line['returnable'];
});

$expenses = $report['expenses'];
if (empty($expenses)) {
    // Start with an empty row for each usual expense.
    foreach (array_keys($expense_categories) as $category) {
        if ($category !== 'other') {
            $expenses[] = array('category' => $category, 'amount' => '', 'note' => '');
        }
    }
}
$deliveries = $report['deliveries'] ?: array(array('invoice_number' => '', 'delivery_number' => '', 'note' => ''));

// Value for a quantity <input>: plain number, empty when unknown.
$input_value = function ($quantity) {
    return $quantity === NULL ? '' : (float) $quantity;
};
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
    <h2>1. Stock</h2>
    <p class="muted"><?php echo $is_first ? 'Type the <strong>opening stock</strong> (what was in store this morning), any stock <strong>received</strong>, and the <strong>closing stock</strong> (what is left now).' : '<strong>Opening</strong> is yesterday\'s closing stock. Type any stock <strong>received</strong> and the <strong>closing stock</strong> (what is left now).'; ?>
        Halves are allowed (e.g. 2.5).</p>
    <div class="table-wrap"><table class="sheet">
        <thead>
            <tr><th>Product</th><th class="num">Price</th><th<?php echo $is_first ? '' : ' class="num"'; ?>>Opening<?php echo $is_first ? ' *' : ''; ?></th><th>Received</th><th>Closing *</th><th class="num">Sold</th><th class="num">Value</th></tr>
        </thead>
        <tbody>
        <?php foreach ($report['lines'] as $line): ?>
            <?php $id = (int) $line['product_id']; ?>
            <tr class="js-stock-line" data-product="<?php echo $id; ?>" data-opening="<?php echo e($input_value($line['opening'])); ?>" data-price="<?php echo e($line['unit_price']); ?>">
                <td><?php echo e($line['name']); ?><?php if ($line['returnable']): ?> <span class="badge badge-info">glass</span><?php endif; ?></td>
                <td class="num"><?php echo e(money($line['unit_price'])); ?></td>
                <?php if ($is_first): ?>
                    <td><input type="number" min="0" step="0.5" inputmode="decimal" required class="js-opening" name="opening[<?php echo $id; ?>]" value="<?php echo e($input_value($line['opening'])); ?>"></td>
                <?php else: ?>
                    <td class="num"><?php echo e(qty($line['opening'])); ?></td>
                <?php endif; ?>
                <td><input type="number" min="0" step="0.5" inputmode="decimal" class="js-received" name="received[<?php echo $id; ?>]" value="<?php echo $line['received'] ? e((float) $line['received']) : ''; ?>" placeholder="0"></td>
                <td><input type="number" min="0" step="0.5" inputmode="decimal" required class="js-closing" name="closing[<?php echo $id; ?>]" value="<?php echo e($input_value($line['closing'])); ?>"></td>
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
    <h2>2. Stock received</h2>
    <p class="muted">If stock was delivered today, record each delivery's documents and the empty crates the supplier took away.</p>
    <div class="js-repeatable">
        <div class="table-wrap"><table>
            <thead><tr><th>Invoice number</th><th>Delivery number</th><th>Note</th><th></th></tr></thead>
            <tbody class="js-rows">
            <?php foreach (array_values($deliveries) as $index => $delivery): ?>
                <?php echo partial('delivery_row', array('index' => $index, 'delivery' => $delivery)); ?>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <template class="js-row-template"><?php echo partial('delivery_row', array('index' => '__INDEX__', 'delivery' => array('invoice_number' => '', 'delivery_number' => '', 'note' => ''))); ?></template>
        <button type="button" class="btn js-add-row">+ Add delivery</button>
    </div>

    <?php if ($returnable): ?>
        <h3>Empties collected by the supplier (crates)</h3>
        <div class="table-wrap"><table class="sheet">
            <thead><tr><th>Product</th><th>Empty crates collected</th></tr></thead>
            <tbody>
            <?php foreach ($returnable as $line): ?>
                <tr>
                    <td><?php echo e($line['name']); ?></td>
                    <td><input type="number" min="0" step="0.5" inputmode="decimal" class="js-empties-collected" data-product="<?php echo (int) $line['product_id']; ?>" name="empties_collected[<?php echo (int) $line['product_id']; ?>]" value="<?php echo $line['empties_collected'] ? e((float) $line['empties_collected']) : ''; ?>" placeholder="0"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if ($returnable): ?>
    <section class="card">
        <h2>3. Empties in store (crates)</h2>
        <p class="muted"><strong>Empties</strong> = all glass crates sold (200ml + 300ml + 500ml). <strong>Empties in store</strong> = opening empties + empties &minus; empties collected by the supplier.</p>
        <div class="table-wrap"><table class="sheet">
            <thead><tr><th>Product</th><th<?php echo $is_first ? '' : ' class="num"'; ?>>Opening empties</th><th class="num">+ Empties (crates sold)</th><th class="num">&minus; Collected</th><th class="num">= Empties in store</th></tr></thead>
            <tbody>
            <?php foreach ($returnable as $line): ?>
                <?php $id = (int) $line['product_id']; ?>
                <tr class="js-empties-line" data-product="<?php echo $id; ?>" data-opening="<?php echo e((float) $line['empties_opening']); ?>">
                    <td><?php echo e($line['name']); ?></td>
                    <?php if ($is_first): ?>
                        <td><input type="number" min="0" step="0.5" inputmode="decimal" class="js-empties-opening" name="empties_opening[<?php echo $id; ?>]" value="<?php echo $line['empties_opening'] ? e((float) $line['empties_opening']) : ''; ?>" placeholder="0"></td>
                    <?php else: ?>
                        <td class="num"><?php echo e(qty($line['empties_opening'])); ?></td>
                    <?php endif; ?>
                    <td class="num js-empties-sold"><?php echo e(qty($line['empties_from_sales'])); ?></td>
                    <td class="num js-empties-collected-view"><?php echo e(qty($line['empties_collected'])); ?></td>
                    <td class="num"><strong class="js-empties-closing"><?php echo e(qty($line['empties_closing'])); ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Total crates</th>
                    <th class="num" data-empties-sum="opening"><?php echo e(qty(array_sum(array_column($returnable, 'empties_opening')))); ?></th>
                    <th class="num" data-total="empties"><?php echo e(qty($report['totals']['empties'])); ?></th>
                    <th class="num" data-empties-sum="collected"><?php echo e(qty(array_sum(array_column($returnable, 'empties_collected')))); ?></th>
                    <th class="num" data-total="empties_in_store"><?php echo e(qty($report['totals']['empties_in_store'])); ?></th>
                </tr>
            </tfoot>
        </table></div>
    </section>
<?php endif; ?>

<section class="card">
    <h2><?php echo $returnable ? '4' : '3'; ?>. Expenses for the day</h2>
    <div class="js-repeatable">
        <div class="table-wrap"><table>
            <thead><tr><th>Expense</th><th>Amount</th><th>Note</th><th></th></tr></thead>
            <tbody class="js-rows">
            <?php foreach (array_values($expenses) as $index => $expense): ?>
                <?php echo partial('expense_row', array('index' => $index, 'expense' => $expense, 'categories' => $expense_categories)); ?>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <template class="js-row-template"><?php echo partial('expense_row', array('index' => '__INDEX__', 'expense' => array('category' => 'other', 'amount' => '', 'note' => ''), 'categories' => $expense_categories)); ?></template>
        <button type="button" class="btn js-add-row">+ Add expense</button>
    </div>
</section>

<section class="card">
    <h2>Summary</h2>
    <?php echo partial('totals', array('totals' => $report['totals'])); ?>
    <p class="muted small"><strong>Sold</strong> = (opening + received) &minus; closing <p class="muted small">Sold = opening + received &minus; closing. Money received = sales value &minus; expenses.</p>middot; <strong>Value</strong> = sold &times; price &middot; <strong>Money received</strong> = value of sales &minus; expenses &middot; <strong>Empties</strong> = all glass crates sold (200ml + 300ml + 500ml)</p>
    <label>Notes (optional)
        <input type="text" name="notes" maxlength="255" value="<?php echo e($report['sheet'] ? $report['sheet']['notes'] : ''); ?>">
    </label>
    <div class="actions">
        <button type="submit" class="btn btn-primary">Save daily stock</button>
        <a class="btn" href="<?php echo e(site_url('daily-stock')); ?>">Cancel</a>
    </div>
</section>

<?php echo form_close(); ?>
