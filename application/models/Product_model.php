<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Products counted every day, with their selling price.
 */
class Product_model extends MY_Model
{
    protected $table         = 'products';
    protected $fillable      = array('name', 'unit_price', 'returnable', 'bottles_per_case', 'ml_per_bottle', 'margin_per_case', 'sort_order', 'is_active');
    protected $default_order = 'sort_order ASC, name ASC';

    /**
     * Active products plus any hidden product already counted on the sheet.
     *
     * @param int[] $counted_ids
     */
    public function for_sheet(array $counted_ids = array())
    {
        $this->db->group_start()->where('is_active', 1);
        if ( ! empty($counted_ids)) {
            $this->db->or_where_in('id', $counted_ids);
        }
        $this->db->group_end();
        return $this->db->order_by($this->default_order)->get($this->table)->result_array();
    }

    public function is_counted($id)
    {
        return $this->db->where('product_id', $id)->count_all_results('stock_counts') > 0;
    }

    public function count_unpriced()
    {
        return $this->db->where(array('is_active' => 1, 'unit_price <=' => 0))->count_all_results($this->table);
    }
}
