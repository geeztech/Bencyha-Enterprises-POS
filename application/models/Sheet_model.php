<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Daily stock sheets with their counts and expenses.
 */
class Sheet_model extends MY_Model
{
    const COUNTS_TABLE   = 'stock_counts';
    const EXPENSES_TABLE = 'sheet_expenses';

    protected $table    = 'stock_sheets';
    protected $fillable = array('sheet_date', 'notes', 'entered_by', 'entered_by_name', 'created_at', 'updated_at');

    public function find_by_date($date)
    {
        return $this->find_by('sheet_date', $date);
    }

    /** The latest sheet before $date, or NULL. */
    public function previous_before($date)
    {
        return $this->db->where('sheet_date <', $date)->order_by('sheet_date', 'DESC')->limit(1)
            ->get($this->table)->row_array() ?: NULL;
    }

    /** Sheets between two dates (inclusive), oldest first. */
    public function between($from, $to)
    {
        return $this->db->where('sheet_date >=', $from)->where('sheet_date <=', $to)
            ->order_by('sheet_date', 'ASC')->get($this->table)->result_array();
    }

    /** product_id => count row */
    public function counts($sheet_id)
    {
        $counts = array();
        foreach ($this->db->get_where(self::COUNTS_TABLE, array('sheet_id' => $sheet_id))->result_array() as $row) {
            $counts[(int) $row['product_id']] = $row;
        }
        return $counts;
    }

    /** product_id => closing count */
    public function closing_counts($sheet_id)
    {
        return array_map(function ($row) {
            return (float) $row['closing'];
        }, $this->counts($sheet_id));
    }

    public function expenses($sheet_id)
    {
        return $this->db->order_by('id', 'ASC')
            ->get_where(self::EXPENSES_TABLE, array('sheet_id' => $sheet_id))->result_array();
    }

    /**
     * Create or replace the sheet of a date in one transaction.
     *
     * @param array $counts   product_id => [received, closing, unit_price]
     * @param array $expenses rows of [category, amount, note]
     * @param array $author   users row
     * @return int|false Sheet ID
     */
    public function save_day($date, array $counts, array $expenses, array $author, $notes)
    {
        $now   = date('Y-m-d H:i:s');
        $sheet = $this->find_by_date($date);

        $this->db->trans_start();

        $values = array(
            'notes'           => $notes,
            'entered_by'      => $author['id'],
            'entered_by_name' => $author['name'],
            'updated_at'      => $now,
        );
        if ($sheet) {
            $sheet_id = (int) $sheet['id'];
            $this->update($sheet_id, $values);
            $this->db->delete(self::COUNTS_TABLE, array('sheet_id' => $sheet_id));
            $this->db->delete(self::EXPENSES_TABLE, array('sheet_id' => $sheet_id));
        } else {
            $sheet_id = $this->create(array_merge($values, array('sheet_date' => $date, 'created_at' => $now)));
        }

        foreach ($counts as $product_id => $count) {
            $this->db->insert(self::COUNTS_TABLE, array_merge($count, array('sheet_id' => $sheet_id, 'product_id' => $product_id)));
        }
        foreach ($expenses as $expense) {
            $this->db->insert(self::EXPENSES_TABLE, array_merge($expense, array('sheet_id' => $sheet_id)));
        }

        $this->db->trans_complete();
        return $this->db->trans_status() ? $sheet_id : FALSE;
    }
}
