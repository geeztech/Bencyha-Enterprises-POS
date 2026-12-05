<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sign in, sign out, and the one-time owner setup.
 */
class Login extends MY_Controller
{
    public function index()
    {
        if ($this->user_model->count_all() === 0) {
            redirect('setup');
        }
        if ($this->auth->check()) {
            redirect('dashboard');
        }
        $this->render('auth/login', 'Sign in', array(), 'guest');
    }

    public function authenticate()
    {
        $this->require_post();
        $this->form_validation->set_rules('username', 'Username', 'trim|required');
        $this->form_validation->set_rules('password', 'Password', 'required');
        if ( ! $this->form_validation->run()) {
            $this->redirect_with_validation_error('login');
        }

        $error = $this->auth->attempt(strtolower($this->input->post('username')), $this->input->post('password'));
        if ($error !== NULL) {
            $this->redirect_with_flash('login', $error, self::FLASH_ERROR);
        }
        redirect('dashboard');
    }

    public function logout()
    {
        $this->auth->logout();
        redirect('login');
    }

    /**
     * First run only: create the owner account.
     */
    public function setup()
    {
        if ($this->user_model->count_all() > 0) {
            redirect('login');
        }

        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('name', 'Your name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('username', 'Username', 'trim|required|min_length[3]|max_length[50]|alpha_dash');
            $this->form_validation->set_rules('phone', 'Phone', 'trim|max_length[20]');
            $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]');
            $this->form_validation->set_rules('password_confirm', 'Confirm password', 'required|matches[password]');
            if ( ! $this->form_validation->run()) {
                $this->redirect_with_validation_error('setup');
            }

            $values = $this->posted(array('name', 'username', 'phone'));
            $values['username']  = strtolower($values['username']);
            $values['role']      = Auth::ROLE_OWNER;
            $values['is_active'] = 1;
            $this->user_model->create_account($values, $this->input->post('password'));
            $this->redirect_with_flash('login', 'Owner account created. Sign in to start.');
        }

        $this->render('auth/setup', 'Set up Bencyha Enterprises', array(), 'guest');
    }
}
