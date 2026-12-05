<?php
$CI =& get_instance();
foreach (array('success' => 'alert-success', 'error' => 'alert-danger') as $type => $class):
    $message = $CI->session->flashdata($type);
    if ($message): ?>
        <div class="alert <?php echo $class; ?>"><?php echo e($message); ?></div>
    <?php endif;
endforeach;
