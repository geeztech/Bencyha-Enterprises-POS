<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| Application settings
| -------------------------------------------------------------------
*/
$config['business_name'] = 'Bencyha Enterprises';
$config['app_name']      = 'Bencyha Enterprises';
$config['app_version']   = '1.1.0';
$config['currency']      = 'Ksh';

$config['app_author']        = 'Cynthia Akhangwa';
$config['app_author_handle'] = 'techCynthia';
$config['app_author_email']  = 'milliecynthia518@gmail.com';

/*
| Daily stock sheet
|   expense_categories  key => label. Keys are stored in sheet_expenses.category:
|                       add new ones at the end, never rename existing keys.
|   employee_days_back  How many days back an employee may key in or correct a
|                       sheet (0 = today only, 1 = today and yesterday). The owner
|                       may edit any past date.
*/
$config['expense_categories'] = array(
    'fuel'       => 'Fuel',
    'lunch'      => 'Lunch',
    'offloading' => 'Offloading',
    'mpesa'      => 'M-Pesa transaction cost',
    'other'      => 'Other',
);
$config['employee_days_back'] = 1;
