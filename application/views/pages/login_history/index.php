<?php
/**
 * @var string   $from
 * @var string   $to
 * @var int|null $user_id
 * @var array    $users
 * @var array    $entries
 * @var array    $roles
 */
?>
<div class="toolbar">
    <form method="get" action="<?php echo e(site_url('login-history')); ?>" class="inline-form">
        <label>From <input type="date" name="from" value="<?php echo e($from); ?>"></label>
        <label>To <input type="date" name="to" value="<?php echo e($to); ?>"></label>
        <label>Person
            <select name="user">
                <option value="">Everyone</option>
                <?php foreach ($users as $item): ?>
                    <option value="<?php echo (int) $item['id']; ?>"<?php echo $user_id === (int) $item['id'] ? ' selected' : ''; ?>><?php echo e($item['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn">Show</button>
    </form>
</div>

<section class="card">
    <?php if (empty($entries)): ?>
        <p class="muted">No logins in this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Name</th><th>Role</th><th>Logged in</th><th>Logged out</th><th>Time spent</th><th>Device address</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $entry): ?>
                <?php
                $in       = strtotime($entry['logged_in_at']);
                $duration = $entry['logged_out_at'] ? strtotime($entry['logged_out_at']) - $in : NULL;
                ?>
                <tr>
                    <td><?php echo e($entry['user_name']); ?></td>
                    <td><?php echo e(isset($roles[$entry['role']]) ? $roles[$entry['role']] : $entry['role']); ?></td>
                    <td><?php echo e(date('D d M Y, H:i', $in)); ?></td>
                    <td><?php echo $entry['logged_out_at'] ? e(date('D d M Y, H:i', strtotime($entry['logged_out_at']))) : '<span class="muted">No log out (still signed in or closed the browser)</span>'; ?></td>
                    <td><?php echo $duration === NULL ? '&mdash;' : e(sprintf('%dh %02dm', intdiv($duration, 3600), intdiv($duration % 3600, 60))); ?></td>
                    <td><?php echo e($entry['ip_address']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
