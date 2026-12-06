<?php
/**
 * Day (or period) summary cards. On the entry form app.js updates [data-total] live.
 *
 * @var array $totals units_sold, sales_value, expenses, money_received, empties, empties_in_store
 */
$cards = array(
    // key => [label, colour, is money]
    'units_sold'       => array('Units sold', '', FALSE),
    'sales_value'      => array('Value of sales', 'blue', TRUE),
    'expenses'         => array('Expenses', 'red', TRUE),
    'money_received'   => array('Money received', 'green', TRUE),
    'empties'          => array('Empties (glass crates sold)', 'amber', FALSE),
    'empties_in_store' => array('Empties in store (crates)', 'amber', FALSE),
);
?>
<div class="cards">
    <?php foreach ($cards as $key => list($label, $colour, $is_money)): ?>
        <div class="card stat <?php echo $colour; ?>">
            <div class="stat-value" data-total="<?php echo $key; ?>"<?php echo $is_money ? ' data-money' : ''; ?>><?php echo e($is_money ? money($totals[$key]) : qty($totals[$key])); ?></div>
            <div class="stat-label"><?php echo e($label); ?></div>
        </div>
    <?php endforeach; ?>
</div>
