<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Costs and figures keyed in once a month for the P&L (one row per line).
 */
class Monthly_cost_model extends MY_Model
{
    protected $table = 'monthly_costs';

    /**
     * @param string $month YYYY-MM
     * @return array line_key => amount
     */
    public function for_month($month)
    {
        $rows = $this->db->get_where($this->table, array('month' => $month))->result_array();
        return array_map('floatval', array_column($rows, 'amount', 'line_key'));
    }

    /**
     * Replace the month's figures (zero amounts are not stored).
     *
     * @param array $amounts line_key => amount
     */
    public function save_month($month, array $amounts)
    {
        $rows = array();
        foreach ($amounts as $key => $amount) {
            if ((float) $amount != 0) {
                $rows[] = array('month' => $month, 'line_key' => $key, 'amount' => $amount);
            }
        }

        $this->db->trans_start();
        $this->db->delete($this->table, array('month' => $month));
        if ( ! empty($rows)) {
            $this->db->insert_batch($this->table, $rows);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }
}
