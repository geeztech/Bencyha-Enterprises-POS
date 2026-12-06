<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Daily stock sheets with their counts, expenses and delivery documents.
 */
class Sheet_model extends MY_Model
{
    const COUNTS_TABLE     = 'stock_counts';
    const EXPENSES_TABLE   = 'sheet_expenses';
    const DELIVERIES_TABLE = 'sheet_deliveries';

    protected $table    = 'stock_sheets';
    protected $fillable = array('sheet_date', 'notes', 'entered_by', 'entered_by_name', 'created_at', 'updated_at');

    public function find_by_date($date)
    {
        return $this->find_by('sheet_date', $date);
    }

    /** Whether any sheet exists before $date. */
    public function has_sheet_before($date)
    {
        return $this->db->where('sheet_date <', $date)->count_all_results($this->table) > 0;
    }

    /** Sheets up to $to (inclusive), oldest first. */
    public function up_to($to)
    {
        return $this->db->where('sheet_date <=', $to)->order_by('sheet_date', 'ASC')->get($this->table)->result_array();
    }

    /**
     * Rows of a child table for many sheets, grouped: sheet_id => rows.
     *
     * @param string $table COUNTS_TABLE, EXPENSES_TABLE or DELIVERIES_TABLE
     * @param int[]  $sheet_ids
     */
    public function children($table, array $sheet_ids)
    {
        $grouped = array_fill_keys($sheet_ids, array());
        if (empty($sheet_ids)) {
            return $grouped;
        }
        $rows = $this->db->where_in('sheet_id', $sheet_ids)->order_by('id', 'ASC')->get($table)->result_array();
        foreach ($rows as $row) {
            $grouped[(int) $row['sheet_id']][] = $row;
        }
        return $grouped;
    }

    /** product_id => count row, for one sheet. */
    public function counts($sheet_id)
    {
        $counts = array();
        foreach ($this->db->get_where(self::COUNTS_TABLE, array('sheet_id' => $sheet_id))->result_array() as $row) {
            $counts[(int) $row['product_id']] = $row;
        }
        return $counts;
    }

    /**
     * Create or replace the sheet of a date in one transaction.
     *
     * @param array $counts     product_id => count columns
     * @param array $expenses   rows of [category, amount, note]
     * @param array $deliveries rows of [invoice_number, delivery_number, note]
     * @param array $author     users row
     * @return int|false Sheet ID
     */
    public function save_day($date, array $counts, array $expenses, array $deliveries, array $author, $notes)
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
            foreach (array(self::COUNTS_TABLE, self::EXPENSES_TABLE, self::DELIVERIES_TABLE) as $table) {
                $this->db->delete($table, array('sheet_id' => $sheet_id));
            }
        } else {
            $sheet_id = $this->create(array_merge($values, array('sheet_date' => $date, 'created_at' => $now)));
        }

        foreach ($counts as $product_id => $count) {
            $this->db->insert(self::COUNTS_TABLE, array_merge($count, array('sheet_id' => $sheet_id, 'product_id' => $product_id)));
        }
        foreach ($expenses as $expense) {
            $this->db->insert(self::EXPENSES_TABLE, array_merge($expense, array('sheet_id' => $sheet_id)));
        }
        foreach ($deliveries as $delivery) {
            $this->db->insert(self::DELIVERIES_TABLE, array_merge($delivery, array('sheet_id' => $sheet_id)));
        }

        $this->db->trans_complete();
        return $this->db->trans_status() ? $sheet_id : FALSE;
    }
}
