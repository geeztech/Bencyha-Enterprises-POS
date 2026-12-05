<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Today at a glance, the last 7 days and (for the owner) today's logins.
 */
class Dashboard extends Authenticated_Controller
{
    const RECENT_DAYS = 7;

    public function index()
    {
        $this->load->library('daily_stock_service');
        $today = date('Y-m-d');

        $data = array(
            'today'     => $this->daily_stock_service->report($today),
            'recent'    => $this->daily_stock_service->summary(date('Y-m-d', strtotime('-' . (self::RECENT_DAYS - 1) . ' days')), $today),
            'month'     => $this->daily_stock_service->summary(date('Y-m-01'), $today),
            'unpriced'  => $this->product_model->count_unpriced(),
            'logins'    => array(),
        );
        if ($this->auth->is_owner()) {
            $data['logins'] = $this->login_history_model->between($today, $today);
        }

        $this->render('dashboard/index', 'Dashboard', $data);
    }
}
