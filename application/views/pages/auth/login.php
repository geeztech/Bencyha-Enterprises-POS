<?php echo form_open('login/authenticate', array('class' => 'form')); ?>
    <label>Username
        <input type="text" name="username" required autofocus autocomplete="username" autocapitalize="none">
    </label>
    <label>Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primary btn-block">Sign in</button>
<?php echo form_close(); ?>
