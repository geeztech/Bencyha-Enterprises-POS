<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Works out one day's sales and money from the stock counts.
 * Pure calculation (no database), so the rules live in one place:
 *
 *   opening        = closing count of the previous sheet
 *   sold           = opening + received - closing
 *   sales value    = sold x unit price
 *   money received = total sales value - total expenses
 *
 * Without a previous sheet the opening stock is unknown: that day is the
 * starting count and nothing is counted as sold.
 */
class Daily_stock_calculator
{
    /**
     * @param array      $products products rows (id, name, unit_price)
     * @param array|null $previous product_id => previous closing count, NULL if no previous sheet
     * @param array      $counts   product_id => [received, closing, unit_price]
     * @param array      $expenses rows with 'amount'
     * @return array lines, totals, has_previous, warnings
     */
    public function calculate(array $products, $previous, array $counts, array $expenses)
    {
        $has_previous = is_array($previous);
        $lines        = array();
        $warnings     = array();
        $totals       = array('units_sold' => 0, 'sales_value' => 0.0, 'expenses' => 0.0);

        foreach ($products as $product) {
            $id    = (int) $product['id'];
            $count = isset($counts[$id]) ? $counts[$id] : array();

            $received = isset($count['received']) ? (float) $count['received'] : 0.0;
            $closing  = isset($count['closing']) ? (float) $count['closing'] : NULL;
            $price    = isset($count['unit_price']) ? (float) $count['unit_price'] : (float) $product['unit_price'];
            $opening  = $has_previous ? (isset($previous[$id]) ? $previous[$id] : 0) : NULL;
            $sold     = ($opening !== NULL && $closing !== NULL) ? $opening + $received - $closing : NULL;
            $value    = $sold !== NULL ? $sold * $price : 0.0;

            if ($sold !== NULL) {
                $totals['units_sold']  += $sold;
                $totals['sales_value'] += $value;
                if ($sold < 0) {
                    $warnings[] = sprintf(
                        '%s: closing stock (%s) is more than opening + received (%s). Recount or check the stock received.',
                        $product['name'], qty($closing), qty($opening + $received)
                    );
                }
            }

            $lines[] = array(
                'product_id' => $id,
                'name'       => $product['name'],
                'opening'    => $opening,
                'received'   => $received,
                'closing'    => $closing,
                'sold'       => $sold,
                'unit_price' => $price,
                'value'      => $value,
            );
        }

        foreach ($expenses as $expense) {
            $totals['expenses'] += (float) $expense['amount'];
        }
        $totals['money_received'] = $totals['sales_value'] - $totals['expenses'];

        return array('lines' => $lines, 'totals' => $totals, 'has_previous' => $has_previous, 'warnings' => $warnings);
    }
}
