<?php
/**
 * @var array $account
 */
?>
<section class="card narrow">
    <?php echo form_open('employees/update/' . $account['id'], array('class' => 'form')); ?>
        <?php $this->load->view('pages/employees/_form'); ?>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Save</button>
            <a class="btn" href="<?php echo e(site_url('employees')); ?>">Cancel</a>
        </div>
    <?php echo form_close(); ?>
</section>
