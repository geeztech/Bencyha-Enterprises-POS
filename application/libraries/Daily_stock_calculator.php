<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Works out one day's sales, money and empty crates from the stock counts.
 * Pure calculation (no database), so the rules live in one place:
 *
 *   opening          = closing count of the previous sheet
 *                      (keyed in on the very first sheet)
 *   sold             = (opening + received) - closing
 *   value            = sold x price
 *   money received   = total value - total expenses
 *
 * Returnable products (glass bottles in crates: 200ml, 300ml, 500ml):
 *   empties          = all crates sold (200ml + 300ml + 500ml)
 *   empties opening  = empties in store at the end of the previous sheet
 *                      (keyed in on the very first sheet)
 *   empties in store = empties opening + empties - empties collected by the supplier
 */
class Daily_stock_calculator
{
    /**
     * @param array      $products products rows (id, name, unit_price, returnable)
     * @param array|null $previous NULL on the first sheet, otherwise
     *                             ['closing' => product_id => qty, 'empties' => product_id => qty]
     * @param array      $counts   product_id => [opening, received, closing, unit_price, empties_opening, empties_collected]
     * @param array      $expenses rows with 'amount'
     * @return array lines, totals, has_previous, warnings
     */
    public function calculate(array $products, $previous, array $counts, array $expenses)
    {
        $has_previous = is_array($previous);
        $lines        = array();
        $warnings     = array();
        $totals       = array('units_sold' => 0.0, 'sales_value' => 0.0, 'expenses' => 0.0, 'empties' => 0.0, 'empties_in_store' => 0.0);

        foreach ($products as $product) {
            $id         = (int) $product['id'];
            $count      = isset($counts[$id]) ? $counts[$id] : array();
            $returnable = ! empty($product['returnable']);

            $received = $this->number($count, 'received', 0.0);
            $closing  = $this->number($count, 'closing', NULL);
            $price    = isset($count['unit_price']) ? (float) $count['unit_price'] : (float) $product['unit_price'];
            $opening  = $has_previous
                ? (isset($previous['closing'][$id]) ? $previous['closing'][$id] : 0.0)
                : $this->number($count, 'opening', NULL);

            $sold  = ($opening !== NULL && $closing !== NULL) ? $opening + $received - $closing : NULL;
            $value = $sold !== NULL ? $sold * $price : 0.0;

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

            $line = array(
                'product_id' => $id,
                'name'       => $product['name'],
                'returnable' => $returnable,
                'opening'    => $opening,
                'received'   => $received,
                'closing'    => $closing,
                'sold'       => $sold,
                'unit_price' => $price,
                'value'      => $value,
            );

            if ($returnable) {
                $line = array_merge($line, $this->empties($product, $count, $previous, $sold, $warnings));
                $totals['empties']          += $line['empties_from_sales'];
                $totals['empties_in_store'] += $line['empties_closing'];
            }

            $lines[] = $line;
        }

        foreach ($expenses as $expense) {
            $totals['expenses'] += (float) $expense['amount'];
        }
        $totals['money_received'] = $totals['sales_value'] - $totals['expenses'];

        return array('lines' => $lines, 'totals' => $totals, 'has_previous' => $has_previous, 'warnings' => $warnings);
    }

    /**
     * Empty crates of one returnable product.
     */
    private function empties(array $product, array $count, $previous, $sold, array &$warnings)
    {
        $id = (int) $product['id'];

        $opening = is_array($previous)
            ? (isset($previous['empties'][$id]) ? $previous['empties'][$id] : 0.0)
            : $this->number($count, 'empties_opening', 0.0);
        $from_sales = $sold !== NULL ? $sold : 0.0;
        $collected  = $this->number($count, 'empties_collected', 0.0);
        $closing    = $opening + $from_sales - $collected;

        if ($closing < 0) {
            $warnings[] = sprintf(
                '%s: %s empty crates were collected but only %s were in store. Check the empties collected.',
                $product['name'], qty($collected), qty($opening + $from_sales)
            );
        }

        return array(
            'empties_opening'    => $opening,
            'empties_from_sales' => $from_sales,
            'empties_collected'  => $collected,
            'empties_closing'    => $closing,
        );
    }

    private function number(array $count, $field, $default)
    {
        return isset($count[$field]) && $count[$field] !== '' ? (float) $count[$field] : $default;
    }
}
