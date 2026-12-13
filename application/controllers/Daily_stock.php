<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Key in the closing count of every product and the day's expenses;
 * sales and money received are calculated automatically.
 *
 * Employees may key in today and the last few days (config/app.php,
 * employee_days_back); the owner may edit any past date.
 */
class Daily_stock extends Authenticated_Controller
{
    const ROUTE = 'daily-stock';

    public function __construct()
    {
        parent::__construct();
        $this->load->library('daily_stock_service');
    }

    /** Month overview. */
    public function index()
    {
        $month = (string) $this->input->get('month');
        if ( ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }
        $from = $month . '-01';

        $this->render('daily_stock/index', 'Daily Reports', array(
            'month'          => $month,
            'summary'        => $this->daily_stock_service->summary($from, date('Y-m-t', strtotime($from))),
            'can_edit_today' => $this->can_edit(date('Y-m-d')),
        ));
    }

    /** Form to key in or correct the sheet of a date. */
    public function entry($date = NULL)
    {
        $date = is_valid_date($date) ? $date : date('Y-m-d');
        if ( ! $this->can_edit($date)) {
            $this->redirect_with_flash(self::ROUTE, 'You can only key in stock for today or recent days', self::FLASH_ERROR);
        }

        $this->render('daily_stock/entry', 'Key In Daily Stock', array(
            'report'             => $this->daily_stock_service->report($date),
            'expense_categories' => $this->daily_stock_service->expense_categories(),
            'min_date'           => $this->earliest_editable_date(),
        ));
    }

    public function save()
    {
        $this->require_post();

        $date = (string) $this->input->post('sheet_date');
        if ( ! is_valid_date($date) || ! $this->can_edit($date)) {
            $this->redirect_with_flash(self::ROUTE . '/entry', 'Choose today or a recent date you are allowed to edit', self::FLASH_ERROR);
        }

        $input = array(
            'expenses'   => $this->posted_expenses(),
            'deliveries' => $this->posted_deliveries(),
        );
        foreach (array('opening', 'received', 'closing', 'empties_opening', 'empties_collected') as $field) {
            $input[$field] = $this->quantities($field);
        }
        if (in_array(NULL, $input, TRUE)) {
            $this->redirect_with_flash(self::ROUTE . '/entry/' . $date, 'Stock and crates must be whole or half numbers (e.g. 3 or 2.5) and amounts must be 0 or more', self::FLASH_ERROR);
        }
        if (empty($input['closing'])) {
            $this->redirect_with_flash(self::ROUTE . '/entry/' . $date, 'Enter the closing stock of the products', self::FLASH_ERROR);
        }

        $notes = substr(trim((string) $this->input->post('notes')), 0, 255);
        if ( ! $this->daily_stock_service->save($date, $input, $notes, $this->auth->user())) {
            $this->redirect_with_flash(self::ROUTE . '/entry/' . $date, 'The sheet could not be saved, please try again', self::FLASH_ERROR);
        }
        $this->redirect_with_flash(self::ROUTE . '/view/' . $date, 'Daily stock saved');
    }

    /** Calculated report of a date. */
    public function view($date = NULL)
    {
        $this->render('daily_stock/view', 'Daily Report', $this->report_data($date));
    }

    /** The same report as a printable Daily Sale Out (opens the print dialog). */
    public function sale_out($date = NULL)
    {
        $this->render('daily_stock/view', 'Daily Sale Out', $this->report_data($date), 'print');
    }

    /**
     * View data for the report of a date; back to the list when nothing was keyed in.
     */
    private function report_data($date)
    {
        $date   = is_valid_date($date) ? $date : date('Y-m-d');
        $report = $this->daily_stock_service->report($date);
        if ( ! $report['sheet']) {
            $this->redirect_with_flash(self::ROUTE, 'Nothing has been keyed in for ' . long_date($date), self::FLASH_ERROR);
        }

        return array(
            'report'             => $report,
            'expense_categories' => $this->daily_stock_service->expense_categories(),
            'can_edit'           => $this->can_edit($date),
        );
    }

    public function delete($date = NULL)
    {
        $this->require_post();
        $this->require_owner();
        if (is_valid_date($date)) {
            $this->daily_stock_service->delete($date);
        }
        $this->redirect_with_flash(self::ROUTE, 'Day deleted');
    }

    /** Owner: any date up to today. Employees: the last few days only. */
    private function can_edit($date)
    {
        $earliest = $this->earliest_editable_date();
        return $date <= date('Y-m-d') && ($earliest === NULL || $date >= $earliest);
    }

    /** NULL = no limit */
    private function earliest_editable_date()
    {
        if ($this->auth->is_owner()) {
            return NULL;
        }
        return date('Y-m-d', strtotime('-' . (int) config_item('employee_days_back') . ' days'));
    }

    /**
     * product_id => quantity >= 0 in whole or half units (e.g. 2.5 packs);
     * blank fields skipped; NULL if any is invalid.
     */
    private function quantities($field)
    {
        $quantities = array();
        foreach ((array) $this->input->post($field) as $product_id => $value) {
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            if ( ! preg_match('/^\d{1,7}(\.(0+|50*))?$/', $value) || ! ctype_digit((string) $product_id)) {
                return NULL;
            }
            $quantities[(int) $product_id] = (float) $value;
        }
        return $quantities;
    }

    /**
     * Delivery documents of the stock received; rows without an invoice or
     * delivery number are ignored.
     */
    private function posted_deliveries()
    {
        $deliveries = array();
        foreach ((array) $this->input->post('deliveries') as $row) {
            $row      = (array) $row;
            $delivery = array();
            foreach (array('invoice_number' => 50, 'delivery_number' => 50, 'note' => 255) as $field => $max_length) {
                $delivery[$field] = substr(trim(isset($row[$field]) ? (string) $row[$field] : ''), 0, $max_length);
            }
            if ($delivery['invoice_number'] !== '' || $delivery['delivery_number'] !== '') {
                $deliveries[] = $delivery;
            }
        }
        return $deliveries;
    }

    /**
     * Expense rows that have an amount; NULL if a category or amount is invalid.
     */
    private function posted_expenses()
    {
        $categories = $this->daily_stock_service->expense_categories();
        $expenses   = array();

        foreach ((array) $this->input->post('expenses') as $row) {
            $row    = (array) $row;
            $amount = isset($row['amount']) ? trim((string) $row['amount']) : '';
            if ($amount === '') {
                continue;
            }
            $category = isset($row['category']) ? (string) $row['category'] : '';
            if ( ! isset($categories[$category]) || ! is_numeric($amount) || (float) $amount < 0 || (float) $amount > 99999999) {
                return NULL;
            }
            $expenses[] = array(
                'category' => $category,
                'amount'   => round((float) $amount, 2),
                'note'     => substr(trim(isset($row['note']) ? (string) $row['note'] : ''), 0, 255),
            );
        }
        return $expenses;
    }
}
