<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| Monthly Profit & Loss statement
| -------------------------------------------------------------------
| Line keys are stored in monthly_costs.line_key: add new lines freely,
| never rename an existing key.
|
| pnl_cost_groups  The operating expense groups, in statement order.
|                  Each line is key => label, or key => [label, daily category]:
|                  a line with a daily category also adds the month's total of
|                  that expense from the daily sheets (config app.php).
| pnl_inputs       Other figures keyed in once a month.
| pnl_vehicles     Vehicle replacement (depreciation) blocks: monthly cost =
|                  (replacement value - disposal value) / months x units.
*/
$config['pnl_cost_groups'] = array(
    'admin' => array(
        'label' => 'Total Admin costs',
        'lines' => array(
            'occd_manager'      => 'OCCD Manager',
            'mobile_controller' => 'Mac Mobile Controller',
            'dispatcher'        => 'Dispatcher',
            'cashier'           => 'Cashier',
            'cleaner'           => 'Cleaner/ Cleaning Services',
            'staff_feeding'     => array('Staff feeding', 'lunch'),
            'water'             => 'Water',
            'mpesa_fees'        => array('Safaricom - MPESA Transactions fees', 'mpesa'),
            'bank_charges'      => 'Bank Charges',
            'internet'          => 'Internet',
            'electricity'       => 'Electricity',
            'transport'         => 'Transport Expenses',
            'airtime'           => 'Telephone / Airtime',
            'professional_fees' => 'Proffesional Fees (KRA Auditor)',
            'medical_cover'     => 'Medicare (NHIF) Cover (divided by 12 Months)',
            'nssf'              => 'NSSF',
            'business_permit'   => 'License/BUSINESS PERMIT',
            'stationery'        => 'Office Machines & Stationary',
            'other_admin'       => array('Other expenses (miscelleneous)', 'other'),
        ),
    ),
    'distribution' => array(
        'label' => 'Total Distribution Costs',
        'lines' => array(
            'fuel'            => array('Fuel', 'fuel'),
            'offloading'      => array('Offloading / Loading', 'offloading'),
            'drivers'         => 'Drivers & Turnboys',
            'vehicle_repairs' => 'Vehicle Repairs & Maintenance',
            'vehicle_cover'   => 'Vehicle Insurance',
            'parking'         => 'Parking / County Fees',
        ),
    ),
    'warehousing' => array(
        'label' => 'Total Warehousing Costs',
        'lines' => array(
            'rent'        => 'Store Rent',
            'security'    => 'Security',
            'storekeeper' => 'Store Keeper',
            'store_other' => 'Other Warehousing Costs',
        ),
    ),
);

$config['pnl_inputs'] = array(
    'discounts'          => 'Total Discounts',
    'directors_salaries' => 'Directors Salaries / Emolument',
);

$config['pnl_vehicles'] = array(
    'canter'  => array('label' => 'Canter', 'months' => 60, 'years' => 5),
    'tuk_tuk' => array('label' => 'Tuk Tuk', 'months' => 36, 'years' => 3),
);
