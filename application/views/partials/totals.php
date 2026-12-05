<?php
/**
 * Money summary cards. On the entry form app.js updates [data-total] live.
 *
 * @var array $totals units_sold, sales_value, expenses, money_received
 */
$cards = array(
    'units_sold'     => array('Units sold', ''),
    'sales_value'    => array('Sales value', 'blue'),
    'expenses'       => array('Expenses', 'red'),
    'money_received' => array('Money received', 'green'),
);
?>
<div class="cards">
    <?php foreach ($cards as $key => $card): ?>
        <div class="card stat <?php echo $card[1]; ?>">
            <div class="stat-value" data-total="<?php echo $key; ?>"><?php echo e($key === 'units_sold' ? number_format($totals[$key]) : money($totals[$key])); ?></div>
            <div class="stat-label"><?php echo e($card[0]); ?></div>
        </div>
    <?php endforeach; ?>
</div>
