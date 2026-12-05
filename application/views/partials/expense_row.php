<?php
/**
 * One editable expense row.
 *
 * @var int|string $index      Row index (__INDEX__ in the template)
 * @var array      $expense    category, amount, note
 * @var array      $categories key => label
 */
$prefix = 'expenses[' . $index . ']';
?>
<tr class="js-expense-row">
    <td>
        <select name="<?php echo e($prefix); ?>[category]">
            <?php foreach ($categories as $key => $label): ?>
                <option value="<?php echo e($key); ?>"<?php echo $key === $expense['category'] ? ' selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
        </select>
    </td>
    <td><input type="number" min="0" step="0.01" inputmode="decimal" class="js-expense-amount" name="<?php echo e($prefix); ?>[amount]" value="<?php echo e($expense['amount'] === '' ? '' : (float) $expense['amount']); ?>" placeholder="0"></td>
    <td><input type="text" maxlength="255" name="<?php echo e($prefix); ?>[note]" value="<?php echo e($expense['note']); ?>"></td>
    <td><button type="button" class="btn btn-icon js-remove-expense" title="Remove">&times;</button></td>
</tr>
