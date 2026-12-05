<?php
/**
 * @var array $account Row being edited (empty when adding)
 * @var array $roles   role => label
 */
$value = function ($field, $default = '') use ($account) {
    return isset($account[$field]) ? $account[$field] : $default;
};
$editing = ! empty($account);
?>
<label>Full name
    <input type="text" name="name" required maxlength="100" value="<?php echo e($value('name')); ?>">
</label>
<label>Username <small class="muted">(used to sign in)</small>
    <input type="text" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]+" autocapitalize="none" value="<?php echo e($value('username')); ?>">
</label>
<label>Phone <small class="muted">(optional)</small>
    <input type="tel" name="phone" maxlength="20" value="<?php echo e($value('phone')); ?>">
</label>
<label>Role
    <select name="role">
        <?php foreach ($roles as $role => $label): ?>
            <option value="<?php echo e($role); ?>"<?php echo $value('role', Auth::ROLE_EMPLOYEE) === $role ? ' selected' : ''; ?>><?php echo e($label); ?></option>
        <?php endforeach; ?>
    </select>
</label>
<label>Status
    <select name="is_active">
        <option value="1"<?php echo (string) $value('is_active', '1') === '1' ? ' selected' : ''; ?>>Active (can log in)</option>
        <option value="0"<?php echo (string) $value('is_active', '1') === '0' ? ' selected' : ''; ?>>Deactivated (cannot log in)</option>
    </select>
</label>
<label><?php echo $editing ? 'New password <small class="muted">(leave empty to keep the current one)</small>' : 'Password <small class="muted">(at least 6 characters)</small>'; ?>
    <input type="password" name="password" minlength="6" autocomplete="new-password"<?php echo $editing ? '' : ' required'; ?>>
</label>
