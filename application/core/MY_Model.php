<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base model with the CRUD every table needs. Only $fillable columns are
 * ever written, so a crafted form cannot set other columns.
 */
abstract class MY_Model extends CI_Model
{
    /** @var string */
    protected $table;

    /** @var string */
    protected $primary_key = 'id';

    /** @var string[] */
    protected $fillable = array();

    /** @var string|null ORDER BY used by all() */
    protected $default_order = NULL;

    public function all()
    {
        if ($this->default_order !== NULL) {
            $this->db->order_by($this->default_order, '', FALSE); // fixed SQL from the model class, never user input
        }
        return $this->db->get($this->table)->result_array();
    }

    public function find($id)
    {
        return $this->db->get_where($this->table, array($this->primary_key => $id))->row_array() ?: NULL;
    }

    public function find_by($column, $value)
    {
        return $this->db->get_where($this->table, array($column => $value))->row_array() ?: NULL;
    }

    public function create(array $attributes)
    {
        $this->db->insert($this->table, $this->only_fillable($attributes));
        return (int) $this->db->insert_id();
    }

    public function update($id, array $attributes)
    {
        $values = $this->only_fillable($attributes);
        return empty($values) ? FALSE : $this->db->where($this->primary_key, $id)->update($this->table, $values);
    }

    public function delete($id)
    {
        return $this->db->where($this->primary_key, $id)->delete($this->table);
    }

    public function count_all()
    {
        return $this->db->count_all($this->table);
    }

    /**
     * Whether $column = $value exists on a row other than $except_id.
     */
    public function value_taken($column, $value, $except_id = NULL)
    {
        $this->db->where($column, $value);
        if ($except_id !== NULL) {
            $this->db->where($this->primary_key . ' !=', $except_id);
        }
        return $this->db->count_all_results($this->table) > 0;
    }

    protected function only_fillable(array $attributes)
    {
        return array_intersect_key($attributes, array_flip($this->fillable));
    }
}
