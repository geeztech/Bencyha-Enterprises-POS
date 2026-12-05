<?php
/**
 * @var array $users
 * @var array $roles
 */
?>
<div class="columns">
    <section class="card">
        <h2>Add employee</h2>
        <?php echo form_open('employees/store', array('class' => 'form')); ?>
            <?php echo $this->load->view('pages/employees/_form', array('account' => array()), TRUE); ?>
            <button type="submit" class="btn btn-primary">Create account</button>
        <?php echo form_close(); ?>
    </section>

    <section class="card wide">
        <h2>Accounts</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Name</th><th>Username</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $item): ?>
                <tr>
                    <td><?php echo e($item['name']); ?></td>
                    <td><?php echo e($item['username']); ?></td>
                    <td><?php echo e($item['phone']); ?></td>
                    <td><?php echo e($roles[$item['role']]); ?></td>
                    <td><?php echo $item['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge">Deactivated</span>'; ?></td>
                    <td class="actions">
                        <a class="btn btn-small" href="<?php echo e(site_url('employees/edit/' . $item['id'])); ?>">Edit</a>
                        <a class="btn btn-small" href="<?php echo e(site_url('login-history?user=' . $item['id'] . '&from=' . date('Y-m-d', strtotime('-30 days')))); ?>">Logins</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
