<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Monthly Profit & Loss statement (owner only): built automatically from the
 * daily sheets plus the costs keyed in once a month, downloadable as Excel.
 */
class Pnl extends Owner_Controller
{
    const ROUTE = 'pnl';

    public function __construct()
    {
        parent::__construct();
        $this->load->library('pnl_statement');
    }

    public function index()
    {
        $month = $this->month($this->input->get('month'));
        $this->render('pnl/index', 'Profit & Loss', array(
            'month'     => $month,
            'statement' => $this->pnl_statement->for_month($month),
        ));
    }

    public function download($month = NULL)
    {
        $month = $this->month($month);
        $this->load->library('xlsx_writer');
        $this->xlsx_writer->download(
            'Bencyha P&L ' . date('F Y', strtotime($month . '-01')) . '.xlsx',
            strtoupper(date('F Y', strtotime($month . '-01'))),
            $this->pnl_statement->for_month($month)['rows'],
            Pnl_statement::COLUMN_WIDTHS
        );
    }

    public function costs($month = NULL)
    {
        $month = $this->month($month ?: $this->input->get('month'));
        $data  = $this->pnl_statement->month_data($month);
        $this->render('pnl/costs', 'Monthly Costs', array(
            'month'  => $month,
            'period' => $data['period'],
            'fields' => $this->pnl_statement->input_fields(),
            'values' => $data['costs'],
            'daily'  => $data['expenses'],
        ));
    }

    public function save($month = NULL)
    {
        $this->require_post();
        $month   = $this->month($month);
        $posted  = (array) $this->input->post('costs');
        $amounts = array();

        foreach ($this->pnl_statement->input_fields() as $lines) {
            foreach ($lines as $key => $line) {
                $value = isset($posted[$key]) ? trim((string) $posted[$key]) : '';
                if ($value !== '' && ( ! is_numeric($value) || $value < 0)) {
                    $this->redirect_with_flash(self::ROUTE . '/costs/' . $month, $line[0] . ': enter a number of 0 or more', self::FLASH_ERROR);
                }
                $amounts[$key] = (float) $value;
            }
        }

        $this->monthly_cost_model->save_month($month, $amounts);
        $this->redirect_with_flash(self::ROUTE . '?month=' . $month, 'Monthly costs saved');
    }

    /** A valid YYYY-MM, or the current month. */
    private function month($value)
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $value) ? $value : date('Y-m');
    }
}
