<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Who logged in and out, and when (owner only).
 */
class Login_history extends Owner_Controller
{
    const DEFAULT_DAYS = 7;

    public function index()
    {
        $to      = $this->date_param('to', date('Y-m-d'));
        $from    = $this->date_param('from', date('Y-m-d', strtotime('-' . self::DEFAULT_DAYS . ' days')));
        $user_id = ctype_digit((string) $this->input->get('user')) ? (int) $this->input->get('user') : NULL;
        if ($from > $to) {
            list($from, $to) = array($to, $from);
        }

        $this->render('login_history/index', 'Login History', array(
            'from'    => $from,
            'to'      => $to,
            'user_id' => $user_id,
            'users'   => $this->user_model->all(),
            'entries' => $this->login_history_model->between($from, $to, $user_id),
            'roles'   => Auth::roles(),
        ));
    }

    private function date_param($name, $default)
    {
        $value = (string) $this->input->get($name);
        return is_valid_date($value) ? $value : $default;
    }
}
