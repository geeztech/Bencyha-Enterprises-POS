<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Builds daily reports and saves daily sheets.
 *
 * Only raw counts are stored; sales and money are always recalculated, so
 * correcting an earlier day automatically corrects the day after it.
 */
class Daily_stock_service
{
    /** @var CI_Controller */
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model(array('sheet_model', 'product_model'));
        $this->ci->load->library('daily_stock_calculator');
    }

    public function expense_categories()
    {
        return config_item('expense_categories');
    }

    /**
     * Everything needed to show or key in the sheet of a date
     * ('sheet' is NULL when nothing is saved for it yet).
     */
    public function report($date)
    {
        $sheets   = $this->ci->sheet_model;
        $sheet    = $sheets->find_by_date($date);
        $previous = $sheets->previous_before($date);
        $counts   = $sheet ? $sheets->counts($sheet['id']) : array();
        $expenses = $sheet ? $sheets->expenses($sheet['id']) : array();

        $result = $this->ci->daily_stock_calculator->calculate(
            $this->ci->product_model->for_sheet(array_keys($counts)),
            $previous ? $sheets->closing_counts($previous['id']) : NULL,
            $counts,
            $expenses
        );

        return array_merge($result, array(
            'date'          => $date,
            'sheet'         => $sheet,
            'previous_date' => $previous ? $previous['sheet_date'] : NULL,
            'expenses'      => $expenses,
        ));
    }

    /**
     * Per-day totals between two dates (newest first) plus their sum.
     */
    public function summary($from, $to)
    {
        $days  = array();
        $total = array('units_sold' => 0, 'sales_value' => 0.0, 'expenses' => 0.0, 'money_received' => 0.0);

        foreach ($this->ci->sheet_model->between($from, $to) as $sheet) {
            $report = $this->report($sheet['sheet_date']);
            $days[] = array(
                'date'         => $sheet['sheet_date'],
                'entered_by'   => $sheet['entered_by_name'],
                'totals'       => $report['totals'],
                'has_previous' => $report['has_previous'],
                'warnings'     => count($report['warnings']),
            );
            foreach ($total as $key => $value) {
                $total[$key] = $value + $report['totals'][$key];
            }
        }

        return array('days' => array_reverse($days), 'total' => $total);
    }

    /**
     * Save the sheet of a date. Each count stores the current price, so later
     * price changes do not alter past days (re-saving a day applies new prices).
     *
     * @param array $closing  product_id => closing count
     * @param array $received product_id => quantity received
     * @param array $expenses rows of [category, amount, note]
     */
    public function save($date, array $closing, array $received, array $expenses, $notes, array $author)
    {
        $existing = $this->ci->sheet_model->find_by_date($date);
        $counted  = $existing ? array_keys($this->ci->sheet_model->counts($existing['id'])) : array();
        $counts   = array();

        foreach ($this->ci->product_model->for_sheet($counted) as $product) {
            $id = (int) $product['id'];
            if (isset($closing[$id])) {
                $counts[$id] = array(
                    'received'   => isset($received[$id]) ? $received[$id] : 0,
                    'closing'    => $closing[$id],
                    'unit_price' => $product['unit_price'],
                );
            }
        }

        return $this->ci->sheet_model->save_day($date, $counts, $expenses, $author, $notes);
    }

    public function delete($date)
    {
        $sheet = $this->ci->sheet_model->find_by_date($date);
        return $sheet ? $this->ci->sheet_model->delete($sheet['id']) : FALSE;
    }
}
