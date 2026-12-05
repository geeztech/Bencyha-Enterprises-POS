<?php
/**
 * @var array $product
 */
?>
<section class="card narrow">
    <?php echo form_open('products/update/' . $product['id'], array('class' => 'form')); ?>
        <?php $this->load->view('pages/products/_form'); ?>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Save</button>
            <a class="btn" href="<?php echo e(site_url('products')); ?>">Cancel</a>
        </div>
    <?php echo form_close(); ?>
</section>
