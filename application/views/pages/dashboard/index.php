<?php
/**
 * @var array $today    Daily_stock_service::report() for today
 * @var array $recent   summary() of the last 7 days
 * @var array $month    summary() of this month
 * @var int   $unpriced Active products without a price
 * @var array $logins   Today's logins (owner only)
 * @var bool  $is_owner
 */
?>
<?php if ($unpriced > 0): ?>
    <div class="alert alert-warning">
        <?php echo (int) $unpriced; ?> product(s) have no selling price yet, so their sales count as Ksh 0.
        <?php if ($is_owner): ?><a href="<?php echo e(site_url('products')); ?>">Set prices</a><?php else: ?>Ask the owner to set the prices.<?php endif; ?>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card-header">
        <h2>Today &middot; <?php echo e(long_date($today['date'])); ?></h2>
        <a class="btn btn-primary" href="<?php echo e(site_url('daily-stock/entry')); ?>"><?php echo $today['sheet'] ? 'Update today&#39;s stock' : 'Key in today&#39;s stock'; ?></a>
    </div>
    <?php if ($today['sheet']): ?>
        <p class="muted">Keyed in by <?php echo e($today['sheet']['entered_by_name']); ?> at <?php echo e(date('H:i', strtotime($today['sheet']['updated_at']))); ?>.
            <a href="<?php echo e(site_url('daily-stock/view/' . $today['date'])); ?>">Open report</a> &middot; <a href="<?php echo e(site_url('daily-stock/sale-out/' . $today['date'])); ?>" target="_blank">Print sale out</a></p>
        <?php echo partial('totals', array('totals' => $today['totals'])); ?>
    <?php else: ?>
        <p class="muted">Today's stock has not been keyed in yet.</p>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-header"><h2>This month (<?php echo e(date('F Y')); ?>)</h2><a href="<?php echo e(site_url('daily-stock')); ?>">All days</a></div>
    <?php echo partial('totals', array('totals' => $month['total'])); ?>
</section>

<section class="card">
    <h2>Last 7 days</h2>
    <?php echo partial('days_table', array('days' => $recent['days'])); ?>
</section>

<?php if ($is_owner): ?>
    <section class="card">
        <div class="card-header"><h2>Logged in today</h2><a href="<?php echo e(site_url('login-history')); ?>">Login history</a></div>
        <?php if (empty($logins)): ?>
            <p class="muted">Nobody else has logged in today.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Name</th><th>Logged in</th><th>Logged out</th></tr></thead>
                <tbody>
                <?php foreach ($logins as $login): ?>
                    <tr>
                        <td><?php echo e($login['user_name']); ?></td>
                        <td><?php echo e(date('H:i', strtotime($login['logged_in_at']))); ?></td>
                        <td><?php echo $login['logged_out_at'] ? e(date('H:i', strtotime($login['logged_out_at']))) : '<span class="muted">still signed in</span>'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
