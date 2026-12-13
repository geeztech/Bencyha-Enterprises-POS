<?php
/**
 * Layout for signed-in pages.
 *
 * @var string $page_view
 * @var string $page_title
 * @var array  $user
 * @var bool   $is_owner
 */

// url, label, owner only, other URL prefixes that highlight the item
$menu = array(
    array('dashboard',         'Dashboard',          FALSE, array()),
    array('daily-stock/entry', 'Key In Daily Stock', FALSE, array('daily-stock/entry/')),
    array('daily-stock',       'Daily Reports',      FALSE, array('daily-stock/view/', 'daily-stock/index')),
    array('pnl',               'Profit & Loss',      TRUE,  array('pnl/')),
    array('products',          'Products & Prices',  TRUE,  array('products/')),
    array('employees',         'Employees',          TRUE,  array('employees/')),
    array('login-history',     'Login History',      TRUE,  array()),
    array('account',           'My Account',         FALSE, array()),
);
$current = trim(uri_string(), '/');
$roles   = Auth::roles();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $this->load->view('layouts/_head'); ?>
</head>
<body>
    <header class="topbar">
        <button type="button" class="menu-toggle js-menu-toggle" aria-label="Menu">&#9776;</button>
        <a class="brand" href="<?php echo e(site_url('dashboard')); ?>"><span class="brand-mark">B</span> <?php echo e(config_item('business_name')); ?></a>
        <div class="topbar-user">
            <span><?php echo e($user['name']); ?> <small class="muted">(<?php echo e($roles[$user['role']]); ?>)</small></span>
            <a class="btn btn-light btn-small" href="<?php echo e(site_url('logout')); ?>">Log out</a>
        </div>
    </header>

    <nav class="sidebar js-sidebar">
        <?php foreach ($menu as list($url, $label, $owner_only, $prefixes)): ?>
            <?php
            if ($owner_only && ! $is_owner) {
                continue;
            }
            $active = $current === $url || ($url === 'dashboard' && $current === '');
            foreach ($prefixes as $prefix) {
                $active = $active || strpos($current, $prefix) === 0;
            }
            ?>
            <a href="<?php echo e(site_url($url)); ?>"<?php echo $active ? ' class="active"' : ''; ?>><?php echo e($label); ?></a>
        <?php endforeach; ?>
    </nav>

    <main class="content">
        <h1 class="page-title"><?php echo e($page_title); ?></h1>
        <?php echo partial('flash'); ?>
        <?php $this->load->view($page_view); ?>
        <?php echo partial('credit'); ?>
    </main>

    <form id="delete-form" method="post" class="hidden">
        <input type="hidden" name="<?php echo e($this->security->get_csrf_token_name()); ?>" value="<?php echo e($this->security->get_csrf_hash()); ?>">
    </form>
    <script src="<?php echo e(base_url('assets/app.js?v=' . config_item('app_version'))); ?>"></script>
</body>
</html>
