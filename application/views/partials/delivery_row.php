<?php
/**
 * One editable delivery document row.
 *
 * @var int|string $index    Row index (__INDEX__ in the template)
 * @var array      $delivery invoice_number, delivery_number, note
 */
$prefix = 'deliveries[' . $index . ']';
?>
<tr class="js-row">
    <td><input type="text" maxlength="50" name="<?php echo e($prefix); ?>[invoice_number]" value="<?php echo e($delivery['invoice_number']); ?>" placeholder="Invoice no."></td>
    <td><input type="text" maxlength="50" name="<?php echo e($prefix); ?>[delivery_number]" value="<?php echo e($delivery['delivery_number']); ?>" placeholder="Delivery no."></td>
    <td><input type="text" maxlength="255" name="<?php echo e($prefix); ?>[note]" value="<?php echo e($delivery['note']); ?>" placeholder="e.g. supplier, vehicle"></td>
    <td><button type="button" class="btn btn-icon js-remove-row" title="Remove">&times;</button></td>
</tr>
