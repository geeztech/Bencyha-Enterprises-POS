<p>Welcome! Create the <strong>owner</strong> account. The owner can add employees, set prices and see the login history.</p>
<?php echo form_open('setup', array('class' => 'form')); ?>
    <label>Your name
        <input type="text" name="name" required maxlength="100" value="<?php echo e(set_value('name')); ?>">
    </label>
    <label>Username <small class="muted">(letters, numbers, - or _; used to sign in)</small>
        <input type="text" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]+" autocapitalize="none">
    </label>
    <label>Phone <small class="muted">(optional)</small>
        <input type="tel" name="phone" maxlength="20">
    </label>
    <label>Password <small class="muted">(at least 8 characters)</small>
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <label>Confirm password
        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
    </label>
    <button type="submit" class="btn btn-primary btn-block">Create owner account</button>
<?php echo form_close(); ?>
