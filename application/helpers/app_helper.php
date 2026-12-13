<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Small view helpers.
 */

if ( ! function_exists('e')) {
    /** HTML-escape a value. */
    function e($value)
    {
        return html_escape((string) $value);
    }
}

if ( ! function_exists('money')) {
    /** "Ksh 1,050" (whole shillings; cents are kept in the database). */
    function money($amount)
    {
        return config_item('currency') . ' ' . number_format(round((float) $amount), 0);
    }
}

if ( ! function_exists('long_date')) {
    /** "Saturday, 05 Dec 2026" */
    function long_date($date)
    {
        return date('l, d M Y', strtotime($date));
    }
}

if ( ! function_exists('is_current')) {
    /** Whether the current URL starts with $route (for the active menu item). */
    function is_current($route)
    {
        $uri = trim(uri_string(), '/');
        return $uri === $route || strpos($uri, $route . '/') === 0;
    }
}

if ( ! function_exists('partial')) {
    /**
     * Render views/partials/<name>.php with only $data in scope.
     */
    function partial($name, array $data = array())
    {
        $__file = VIEWPATH . 'partials/' . $name . '.php';
        $render = function () use ($__file, $data) {
            extract($data, EXTR_SKIP);
            ob_start();
            include $__file;
            return ob_get_clean();
        };
        return $render();
    }
}

if ( ! function_exists('is_valid_date')) {
    /** Whether $date is a real Y-m-d calendar date. */
    function is_valid_date($date)
    {
        if ( ! is_string($date) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
            return FALSE;
        }
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

if ( ! function_exists('qty')) {
    /** Stock quantity: "12", "2.5" (halves are allowed, e.g. half a pack). */
    function qty($quantity)
    {
        $quantity = round((float) $quantity, 2);
        return floor($quantity) == $quantity ? number_format($quantity) : rtrim(rtrim(number_format($quantity, 2), '0'), '.');
    }
}

if ( ! function_exists('cell_text')) {
    /**
     * Display text of a statement cell (['v' => value, 's' => style]).
     */
    function cell_text(array $cell)
    {
        $value = $cell['v'];
        switch ($cell['s']) {
            case 'money': case 'input': case 'total':
                return round((float) $value, 2) == 0 ? '-' : number_format((float) $value, 2);
            case 'pct': case 'total_pct':
                return number_format((float) $value * 100, 1) . '%';
            case 'qty': case 'total_qty':
                return qty($value);
            case 'int':
                return number_format((float) $value);
            default:
                return (string) $value;
        }
    }
}
