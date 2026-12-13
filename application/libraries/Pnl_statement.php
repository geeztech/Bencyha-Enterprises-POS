<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Builds the monthly Profit & Loss statement (layout of the distributor P&L
 * template) from the daily sheets and the monthly costs.
 *
 * The statement is a grid of cells. Each cell holds its value, a style and,
 * for calculated cells, the Excel formula, so the page and the downloaded
 * workbook show the same figures and the workbook recalculates when edited.
 * Formulas may refer to named cells as {name}; names are resolved at the end.
 */
class Pnl_statement
{
    /** Column widths of the grid (A to I) in Excel character units. */
    const COLUMN_WIDTHS = array(46, 18, 12, 14, 14, 14, 14, 18, 18);

    /** @var CI_Controller */
    private $ci;

    /** @var array[] rows of cells (column index => cell) */
    private $rows = array();

    /** @var string[] cell name => address, e.g. total_volume => D27 */
    private $names = array();

    /** @var float cases sold in the month (for the per-case column) */
    private $volume = 0.0;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->config->load('pnl');
        $this->ci->load->library('daily_stock_service');
        $this->ci->load->model(array('monthly_cost_model', 'product_model', 'user_model'));
    }

    /**
     * Everything keyed in for a month (YYYY-MM).
     */
    public function month_data($month)
    {
        $from   = $month . '-01';
        $totals = $this->ci->daily_stock_service->period_totals($from, date('Y-m-t', strtotime($from)));
        $owner  = $this->ci->user_model->find_by('role', Auth::ROLE_OWNER);

        $products = array_values(array_filter($this->ci->product_model->all(), function ($product) use ($totals) {
            return $product['is_active'] || isset($totals['products'][$product['id']]);
        }));

        return array(
            'period'      => date('F Y', strtotime($from)),
            'distributor' => $owner ? $owner['name'] : config_item('business_name'),
            'products'    => $products,
            'sales'       => $totals['products'],
            'expenses'    => $totals['expenses'],
            'days'        => $totals['days'],
            'costs'       => $this->ci->monthly_cost_model->for_month($month),
        );
    }

    /**
     * The statement of a month: rows (grid of cells) and the key figures.
     */
    public function for_month($month)
    {
        $data = $this->month_data($month);
        return array_merge($this->build($data), array('days' => $data['days'], 'period' => $data['period']));
    }

    /**
     * The figures keyed in once a month, grouped for the form:
     * group title => [line_key => [label, daily expense category or NULL]].
     */
    public function input_fields()
    {
        $groups = array();
        foreach (config_item('pnl_cost_groups') as $group) {
            $title = preg_replace('/^Total /', '', $group['label']);
            foreach ($group['lines'] as $key => $line) {
                $groups[$title][$key] = $this->line($line);
            }
        }
        foreach (config_item('pnl_inputs') as $key => $label) {
            $groups['Discounts & directors'][$key] = array($label, NULL);
        }
        foreach (config_item('pnl_vehicles') as $key => $vehicle) {
            $groups['Vehicle replacement'][$key . '_replacement'] = array($vehicle['label'] . ' replacement value', NULL);
            $groups['Vehicle replacement'][$key . '_disposal']    = array($vehicle['label'] . ' disposal value after ' . $vehicle['years'] . ' years', NULL);
            $groups['Vehicle replacement'][$key . '_units']       = array('Number of ' . $vehicle['label'] . 's', NULL);
        }
        return $groups;
    }

    private function build(array $data)
    {
        $this->rows  = array();
        $this->names = array();
        $costs       = $data['costs'];
        $cost        = function ($key) use ($costs) {
            return isset($costs[$key]) ? $costs[$key] : 0.0;
        };

        $this->add(array($this->cell('Distributor Name', 'bold'), $this->cell($data['distributor'])));
        $this->add(array($this->cell('Distributor Account Number', 'bold'), $this->cell((string) config_item('distributor_account_number'))));
        $this->add(array($this->cell('Profit and Loss Statement Period', 'bold'), $this->cell($data['period'])));
        $this->add(array($this->cell('Date', 'bold'), $this->cell(date('l, d F Y'))));
        $this->add(array());

        $sales = $this->add_products($data['products'], $data['sales']);
        $this->add(array());

        $expenses     = $this->expense_figures($data['expenses'], $cost);
        $opex         = array_sum($expenses['totals']);
        $discounts    = $cost('discounts');
        $total_rev    = $sales['revenue'] - $discounts;
        $cogs         = $sales['revenue'] - $sales['margin'];
        $gross_margin = $total_rev - $cogs;
        $net_margin   = $gross_margin - $opex;
        $directors    = $cost('directors_salaries');

        $this->summary('Total Volume (PC)', $sales['volume'], '{total_volume}', 'qty');
        $this->summary('Total Gross Rev', $sales['revenue'], '{gross_revenue}', 'money', 'gross_rev');
        $this->summary('Total Discounts', $discounts, NULL, 'input', 'discounts');
        $this->summary('Total Rev', $total_rev, '{gross_rev}-{discounts}', 'money', 'total_rev');
        $this->summary('COGS', $cogs, '{gross_revenue}-{gross_margin}', 'money', 'cogs');
        $this->summary('Total Gross Margin', $gross_margin, '{total_rev}-{cogs}', 'money', 'net_gross_margin');
        $first = count($this->rows) + 1;
        foreach ($expenses['totals'] as $name => $amount) {
            $this->summary($expenses['labels'][$name], $amount, '{' . $name . '}', 'money', 'summary_' . $name);
        }
        $this->summary('Total Operative Expenses', $opex, sprintf('SUM(B%d:B%d)', $first, count($this->rows)), 'total', 'opex');
        $this->summary('Total Net Margin', $net_margin, '{net_gross_margin}-{opex}', 'total', 'net_margin');
        $this->add(array());

        $this->summary('% Discounts', $this->ratio($discounts, $sales['revenue']), $this->ratio_formula('{discounts}', '{gross_rev}'), 'pct');
        foreach ($expenses['totals'] as $name => $amount) {
            $label = preg_replace('/^Total (.*?)( costs| Costs)?$/', '% $1 Costs', $expenses['labels'][$name]);
            $this->summary($label, $this->ratio($amount, $total_rev), $this->ratio_formula('{summary_' . $name . '}', '{total_rev}'), 'pct');
        }
        $this->summary('% OPEX', $this->ratio($opex, $total_rev), $this->ratio_formula('{opex}', '{total_rev}'), 'total_pct');
        $this->summary('% Net Margin', $this->ratio($net_margin, $total_rev), $this->ratio_formula('{net_margin}', '{total_rev}'), 'total_pct');
        $this->add(array());

        $this->add_expenses($expenses);
        $this->add(array());

        $this->summary('EBITDA before Tax and Directors Salaries / Emolument', $net_margin, '{net_margin}', 'total', 'ebitda');
        $this->summary('Directors Salaries / Emolument', $directors, NULL, 'input', 'directors');
        $this->summary('EBIT', $net_margin - $directors, '{ebitda}-{directors}', 'total');

        return array(
            'rows'    => $this->resolved_rows(),
            'figures' => array(
                'volume'       => $sales['volume'],
                'revenue'      => $total_rev,
                'gross_margin' => $gross_margin,
                'opex'         => $opex,
                'net_margin'   => $net_margin,
                'ebit'         => $net_margin - $directors,
            ),
        );
    }

    /**
     * The pack table: cases sold, revenue and margin per product.
     */
    private function add_products(array $products, array $sales)
    {
        $this->add(array_map(function ($title) {
            return $this->cell($title, 'header');
        }, array('Pack', 'Bottles in case', 'Mls per bottle', 'Volume in Phy Cases', 'Pack Mix (Physical cases)', 'Wholesale Price', 'Margins per case', 'Gross Revenue', 'Gross Margin')));

        $this->volume = 0.0;
        foreach ($products as $product) {
            $this->volume += isset($sales[$product['id']]) ? $sales[$product['id']]['sold'] : 0.0;
        }

        $totals = array('volume' => $this->volume, 'revenue' => 0.0, 'margin' => 0.0);
        $first  = count($this->rows) + 1;
        foreach ($products as $product) {
            $row     = count($this->rows) + 1;
            $sold    = isset($sales[$product['id']]) ? $sales[$product['id']]['sold'] : 0.0;
            $revenue = isset($sales[$product['id']]) ? $sales[$product['id']]['value'] : 0.0;
            // Average price actually charged (prices may change during the month)
            $price   = $sold > 0 ? $revenue / $sold : (float) $product['unit_price'];
            $margin  = (float) $product['margin_per_case'];

            $totals['revenue'] += $revenue;
            $totals['margin']  += $sold * $margin;
            $this->add(array(
                $this->cell($product['name']),
                $this->cell((int) $product['bottles_per_case'], 'int'),
                $this->cell((int) $product['ml_per_bottle'], 'int'),
                $this->cell($sold, 'qty'),
                $this->cell($this->ratio($sold, $this->volume), 'pct', $this->ratio_formula("D$row", '{total_volume}')),
                $this->cell($price, 'money'),
                $this->cell($margin, 'money'),
                $this->cell($revenue, 'money', "D$row*F$row"),
                $this->cell($sold * $margin, 'money', "D$row*G$row"),
            ));
        }

        $last = max($first, count($this->rows));
        $this->add(array(
            $this->cell('Total Revenue', 'bold'), NULL, NULL,
            $this->cell($this->volume, 'total_qty', "SUM(D$first:D$last)"),
            $this->cell($this->volume > 0 ? 1 : 0, 'total_pct', "SUM(E$first:E$last)"),
            NULL, NULL,
            $this->cell($totals['revenue'], 'total', "SUM(H$first:H$last)"),
            $this->cell($totals['margin'], 'total', "SUM(I$first:I$last)"),
        ), array('total_volume' => 'D', 'gross_revenue' => 'H', 'gross_margin' => 'I'));

        return $totals;
    }

    /**
     * Amounts of every operating expense line: monthly cost + the month's
     * daily sheet expenses of the linked category.
     */
    private function expense_figures(array $daily, callable $cost)
    {
        $figures = array('groups' => array(), 'vehicles' => array(), 'totals' => array(), 'labels' => array());

        foreach (config_item('pnl_cost_groups') as $group_key => $group) {
            $lines = array();
            foreach ($group['lines'] as $key => $line) {
                list($label, $category) = $this->line($line);
                $lines[] = array($label, $cost($key) + ($category !== NULL && isset($daily[$category]) ? $daily[$category] : 0.0));
            }
            $name = 'total_' . $group_key;
            $figures['groups'][$name] = array('label' => $group['label'], 'lines' => $lines);
            $figures['totals'][$name] = array_sum(array_column($lines, 1));
            $figures['labels'][$name] = $group['label'];
        }

        $vehicle_total = 0.0;
        foreach (config_item('pnl_vehicles') as $key => $vehicle) {
            $vehicle['replacement'] = $cost($key . '_replacement');
            $vehicle['disposal']    = $cost($key . '_disposal');
            $vehicle['units']       = $cost($key . '_units');
            $vehicle['monthly']     = ($vehicle['replacement'] - $vehicle['disposal']) / $vehicle['months'];
            $vehicle_total += $vehicle['monthly'] * $vehicle['units'];
            $figures['vehicles'][$key] = $vehicle;
        }
        $figures['totals']['total_vehicles'] = $vehicle_total;
        $figures['labels']['total_vehicles'] = 'Total Vehicle Replacment Costs';

        return $figures;
    }

    /**
     * The Operating Expenses table: Amount and Per Case.
     */
    private function add_expenses(array $figures)
    {
        $this->add(array($this->cell('Operating Expenses', 'header'), $this->cell('Amount', 'header'), $this->cell('Per Case', 'header')));

        foreach ($figures['groups'] as $name => $group) {
            $first = count($this->rows) + 1;
            foreach ($group['lines'] as $line) {
                $this->expense_row($line[0], $line[1], 'input');
            }
            $this->expense_row($group['label'], $figures['totals'][$name], 'total', sprintf('SUM(B%d:B%d)', $first, count($this->rows)), $name);
        }

        $vehicle_cells = array();
        foreach ($figures['vehicles'] as $key => $vehicle) {
            $r = count($this->rows) + 1;
            $this->add(array($this->cell($vehicle['label'] . ' Replacement Cost', 'bold')));
            $this->add(array($this->cell('Replacement Value'), $this->cell($vehicle['replacement'], 'input')));
            $this->add(array($this->cell('Disposal Value after ' . $vehicle['years'] . 'years'), $this->cell($vehicle['disposal'], 'input')));
            $this->add(array($this->cell('Total depreciation in ' . $vehicle['months'] . ' month'), $this->cell($vehicle['replacement'] - $vehicle['disposal'], 'money', sprintf('B%d-B%d', $r + 1, $r + 2))));
            $this->add(array($this->cell('Actual Depreciation per Month'), $this->cell($vehicle['monthly'], 'money', sprintf('B%d/%d', $r + 3, $vehicle['months']))));
            $this->add(array($this->cell('Total Unit'), $this->cell($vehicle['units'], 'input')));
            $this->add(array($this->cell('Total ' . $vehicle['label'], 'bold'), $this->cell($vehicle['monthly'] * $vehicle['units'], 'total', sprintf('B%d*B%d', $r + 4, $r + 5))));
            $vehicle_cells[] = 'B' . ($r + 6);
        }
        $this->expense_row('Total Vehicle Replacment Costs', $figures['totals']['total_vehicles'], 'total', implode('+', $vehicle_cells), 'total_vehicles');
        $this->expense_row('Total Operative Expenses', array_sum($figures['totals']), 'total', '{opex}');
    }

    /** A row with an amount and its cost per case sold. */
    private function expense_row($label, $amount, $style, $formula = NULL, $name = NULL)
    {
        $row = count($this->rows) + 1;
        $this->add(array(
            $this->cell($label, $style === 'total' ? 'bold' : 'text'),
            $this->cell($amount, $style, $formula),
            $this->cell($this->ratio($amount, $this->volume), 'money', $this->ratio_formula("B$row", '{total_volume}')),
        ), $name ? array($name => 'B') : array());
    }

    private function summary($label, $value, $formula, $style, $name = NULL)
    {
        $this->add(array($this->cell($label, 'label'), $this->cell($value, $style, $formula)), $name ? array($name => 'B') : array());
    }

    /**
     * Append a row; $names gives names to cells of this row (name => column letter).
     */
    private function add(array $cells, array $names = array())
    {
        $this->rows[] = $cells;
        foreach ($names as $name => $column) {
            $this->names[$name] = $column . count($this->rows);
        }
    }

    private function cell($value, $style = 'text', $formula = NULL)
    {
        return array('v' => $value, 's' => $style, 'f' => $formula);
    }

    /** Replace {name} in formulas with the named cell's address. */
    private function resolved_rows()
    {
        $map = array();
        foreach ($this->names as $name => $address) {
            $map['{' . $name . '}'] = $address;
        }
        foreach ($this->rows as $r => $cells) {
            foreach ($cells as $c => $cell) {
                if ($cell !== NULL && $cell['f'] !== NULL) {
                    $this->rows[$r][$c]['f'] = strtr($cell['f'], $map);
                }
            }
        }
        return $this->rows;
    }

    private function ratio($part, $whole)
    {
        return $whole != 0 ? $part / $whole : 0.0;
    }

    private function ratio_formula($part, $whole)
    {
        return "IF($whole=0,0,$part/$whole)";
    }

    /** A config line is 'label' or [label, daily expense category]. */
    private function line($line)
    {
        return is_array($line) ? array($line[0], $line[1]) : array($line, NULL);
    }
}
