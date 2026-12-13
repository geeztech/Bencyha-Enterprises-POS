<?php
/**
 * @var array $products
 * @var array $product  Empty (for the add form)
 */
?>
<div class="columns">
    <section class="card">
        <h2>Add product</h2>
        <?php echo form_open('products/store', array('class' => 'form')); ?>
            <?php $this->load->view('pages/products/_form'); ?>
            <button type="submit" class="btn btn-primary">Add product</button>
        <?php echo form_close(); ?>
    </section>

    <section class="card wide">
        <h2>Products</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>#</th><th>Product</th><th class="num">Price</th><th class="num">Margin / case</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($products as $item): ?>
                <tr>
                    <td><?php echo e($item['sort_order']); ?></td>
                    <td><?php echo e($item['name']); ?><?php if ($item['returnable']): ?> <span class="badge badge-info">Glass &middot; empties</span><?php endif; ?></td>
                    <td class="num"><?php echo e(money($item['unit_price'])); ?><?php if ((float) $item['unit_price'] <= 0): ?> <span class="badge badge-warning">Set price</span><?php endif; ?></td>
                    <td class="num"><?php echo (float) $item['margin_per_case'] > 0 ? e(number_format((float) $item['margin_per_case'], 2)) : '<span class="muted">&mdash;</span>'; ?></td>
                    <td><?php echo $item['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge">Hidden</span>'; ?></td>
                    <td class="actions">
                        <a class="btn btn-small" href="<?php echo e(site_url('products/edit/' . $item['id'])); ?>">Edit</a>
                        <button type="button" class="btn btn-small btn-danger js-delete" data-url="<?php echo e(site_url('products/delete/' . $item['id'])); ?>" data-confirm="Delete <?php echo e($item['name']); ?>?">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
