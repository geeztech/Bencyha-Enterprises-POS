<?php
/**
 * @var array $product Row being edited (empty when adding)
 */
$value = function ($field, $default = '') use ($product) {
    return isset($product[$field]) ? $product[$field] : $default;
};
?>
<label>Product name
    <input type="text" name="name" required maxlength="100" value="<?php echo e($value('name')); ?>" placeholder="e.g. 500ml Dasani">
</label>
<label>Selling price (<?php echo e(config_item('currency')); ?>, per unit counted)
    <input type="number" name="unit_price" required min="0" step="0.01" inputmode="decimal" value="<?php echo e($value('unit_price', '0')); ?>">
</label>
<fieldset class="field-row">
    <legend>Pack details for the monthly Profit &amp; Loss</legend>
    <label>Bottles in case
        <input type="number" name="bottles_per_case" min="0" step="1" value="<?php echo e($value('bottles_per_case', '0')); ?>">
    </label>
    <label>Mls per bottle
        <input type="number" name="ml_per_bottle" min="0" step="1" value="<?php echo e($value('ml_per_bottle', '0')); ?>">
    </label>
    <label>Margin per case (<?php echo e(config_item('currency')); ?>)
        <input type="number" name="margin_per_case" min="0" step="0.01" inputmode="decimal" value="<?php echo e($value('margin_per_case', '0')); ?>">
    </label>
</fieldset>
<label>Position on the sheet <small class="muted">(smaller numbers first)</small>
    <input type="number" name="sort_order" step="1" value="<?php echo e($value('sort_order', '0')); ?>">
</label>
<label>Packaging
    <select name="returnable">
        <option value="0"<?php echo (string) $value('returnable', '0') === '0' ? ' selected' : ''; ?>>Not returnable (plastic, cans, cartons)</option>
        <option value="1"<?php echo (string) $value('returnable', '0') === '1' ? ' selected' : ''; ?>>Glass bottles in returnable crates (track empties)</option>
    </select>
</label>
<label>Status
    <select name="is_active">
        <option value="1"<?php echo (string) $value('is_active', '1') === '1' ? ' selected' : ''; ?>>Active (on the daily sheet)</option>
        <option value="0"<?php echo (string) $value('is_active', '1') === '0' ? ' selected' : ''; ?>>Hidden</option>
    </select>
</label>
