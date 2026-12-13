<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Builds daily reports and saves daily sheets.
 *
 * Only what staff key in is stored. Opening stock, sales, money and empty
 * crates are recalculated by walking the sheets in date order (each day
 * starts from the previous day's result), so correcting an earlier day
 * automatically corrects every later day.
 */
class Daily_stock_service
{
    /** @var CI_Controller */
    private $ci;

    /** @var array|null products rows keyed by id (loaded once) */
    private $products;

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
        $days = $this->calculate_days($date);
        if (isset($days[$date])) {
            return $days[$date];
        }

        // Nothing saved for this date yet: start from the last saved day.
        $previous = empty($days) ? NULL : end($days);
        return $this->build_day($date, NULL, array(), array(), array(), $previous);
    }

    /**
     * Per-day totals between two dates (newest first) plus the period totals.
     * Empties in store is a balance, so the period shows the latest day's value.
     */
    public function summary($from, $to)
    {
        $days  = array();
        $total = array('units_sold' => 0.0, 'sales_value' => 0.0, 'expenses' => 0.0, 'money_received' => 0.0, 'empties' => 0.0, 'empties_in_store' => 0.0);

        foreach ($this->calculate_days($to) as $date => $day) {
            if ($date < $from) {
                continue;
            }
            $days[] = array(
                'date'         => $date,
                'entered_by'   => $day['sheet']['entered_by_name'],
                'totals'       => $day['totals'],
                'has_previous' => $day['has_previous'],
                'warnings'     => count($day['warnings']),
            );
            foreach (array('units_sold', 'sales_value', 'expenses', 'money_received', 'empties') as $key) {
                $total[$key] += $day['totals'][$key];
            }
            $total['empties_in_store'] = $day['totals']['empties_in_store'];
        }

        return array('days' => array_reverse($days), 'total' => $total);
    }

    /**
     * Totals of a period for the monthly P&L: units sold and sales value per
     * product (product_id => [sold, value]) and expenses per daily category.
     */
    public function period_totals($from, $to)
    {
        $products = array();
        $expenses = array();
        $days     = 0;

        foreach ($this->calculate_days($to) as $date => $day) {
            if ($date < $from) {
                continue;
            }
            $days++;
            foreach ($day['lines'] as $line) {
                $id = $line['product_id'];
                if ( ! isset($products[$id])) {
                    $products[$id] = array('sold' => 0.0, 'value' => 0.0);
                }
                $products[$id]['sold']  += (float) $line['sold'];
                $products[$id]['value'] += $line['value'];
            }
            foreach ($day['expenses'] as $expense) {
                $category = $expense['category'];
                $expenses[$category] = (isset($expenses[$category]) ? $expenses[$category] : 0.0) + (float) $expense['amount'];
            }
        }

        return array('products' => $products, 'expenses' => $expenses, 'days' => $days);
    }

    /**
     * Save the sheet of a date. Each count stores the current price, so later
     * price changes do not alter past days (re-saving a day applies new prices).
     * Opening stock and opening empties are only kept on the first sheet.
     *
     * @param array $input closing, received, opening, empties_opening, empties_collected
     *                     (each product_id => quantity), expenses, deliveries
     */
    public function save($date, array $input, $notes, array $author)
    {
        $is_first = ! $this->ci->sheet_model->has_sheet_before($date);
        $existing = $this->ci->sheet_model->find_by_date($date);
        $counted  = $existing ? array_keys($this->ci->sheet_model->counts($existing['id'])) : array();
        $value    = function ($field, $id, $default) use ($input) {
            return isset($input[$field][$id]) ? $input[$field][$id] : $default;
        };

        $counts = array();
        foreach ($this->ci->product_model->for_sheet($counted) as $product) {
            $id = (int) $product['id'];
            if ( ! isset($input['closing'][$id])) {
                continue;
            }
            $returnable  = ! empty($product['returnable']);
            $counts[$id] = array(
                'opening'           => $is_first ? $value('opening', $id, NULL) : NULL,
                'received'          => $value('received', $id, 0),
                'closing'           => $input['closing'][$id],
                'unit_price'        => $product['unit_price'],
                'empties_opening'   => $is_first && $returnable ? $value('empties_opening', $id, 0) : NULL,
                'empties_collected' => $returnable ? $value('empties_collected', $id, 0) : 0,
            );
        }

        return $this->ci->sheet_model->save_day($date, $counts, $input['expenses'], $input['deliveries'], $author, $notes);
    }

    public function delete($date)
    {
        $sheet = $this->ci->sheet_model->find_by_date($date);
        return $sheet ? $this->ci->sheet_model->delete($sheet['id']) : FALSE;
    }

    /**
     * Calculate every saved day up to $to, oldest first: date => day.
     */
    private function calculate_days($to)
    {
        $sheets = $this->ci->sheet_model->up_to($to);
        $ids    = array_map('intval', array_column($sheets, 'id'));

        $counts     = $this->ci->sheet_model->children(Sheet_model::COUNTS_TABLE, $ids);
        $expenses   = $this->ci->sheet_model->children(Sheet_model::EXPENSES_TABLE, $ids);
        $deliveries = $this->ci->sheet_model->children(Sheet_model::DELIVERIES_TABLE, $ids);

        $days     = array();
        $previous = NULL;
        foreach ($sheets as $sheet) {
            $id       = (int) $sheet['id'];
            $previous = $this->build_day(
                $sheet['sheet_date'],
                $sheet,
                array_column($counts[$id], NULL, 'product_id'),
                $expenses[$id],
                $deliveries[$id],
                $previous
            );
            $days[$sheet['sheet_date']] = $previous;
        }
        return $days;
    }

    /**
     * @param array|null $previous_day The previous calculated day (NULL = first sheet)
     */
    private function build_day($date, $sheet, array $counts, array $expenses, array $deliveries, $previous_day)
    {
        $products = $this->products_for($counts);
        $result   = $this->ci->daily_stock_calculator->calculate(
            $products,
            $previous_day ? $this->carry_forward($previous_day) : NULL,
            $counts,
            $expenses
        );

        return array_merge($result, array(
            'date'          => $date,
            'sheet'         => $sheet,
            'previous_date' => $previous_day ? $previous_day['date'] : NULL,
            'expenses'      => $expenses,
            'deliveries'    => $deliveries,
        ));
    }

    /**
     * Closing stock and empties of a day, to open the next one. A product
     * that was not counted that day keeps its opening figure.
     */
    private function carry_forward(array $day)
    {
        $closing = array();
        $empties = array();
        foreach ($day['lines'] as $line) {
            $id = $line['product_id'];
            $closing[$id] = $line['closing'] !== NULL ? $line['closing'] : (float) $line['opening'];
            if ($line['returnable']) {
                $empties[$id] = $line['empties_closing'];
            }
        }
        return array('closing' => $closing, 'empties' => $empties);
    }

    /**
     * Active products, plus hidden ones that were counted on this sheet.
     */
    private function products_for(array $counts)
    {
        if ($this->products === NULL) {
            $this->products = array_column($this->ci->product_model->all(), NULL, 'id');
        }
        return array_values(array_filter($this->products, function ($product) use ($counts) {
            return $product['is_active'] || isset($counts[$product['id']]);
        }));
    }
}
