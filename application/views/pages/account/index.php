<?php
/**
 * @var array $user
 */
?>
<section class="card narrow">
    <p><strong><?php echo e($user['name']); ?></strong><br><span class="muted">Username: <?php echo e($user['username']); ?></span></p>
    <h2>Change password</h2>
    <?php echo form_open('account/password', array('class' => 'form')); ?>
        <label>Current password
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>New password <small class="muted">(at least 6 characters)</small>
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
        </label>
        <label>Confirm new password
            <input type="password" name="password_confirm" required minlength="6" autocomplete="new-password">
        </label>
        <button type="submit" class="btn btn-primary">Change password</button>
    <?php echo form_close(); ?>
</section>
