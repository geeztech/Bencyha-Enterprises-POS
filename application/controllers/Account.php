<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * The signed-in user's own password.
 */
class Account extends Authenticated_Controller
{
    public function index()
    {
        $this->render('account/index', 'My Account');
    }

    public function password()
    {
        $this->require_post();
        $this->form_validation->set_rules('current_password', 'Current password', 'required');
        $this->form_validation->set_rules('password', 'New password', 'required|min_length[6]');
        $this->form_validation->set_rules('password_confirm', 'Confirm new password', 'required|matches[password]');
        if ( ! $this->form_validation->run()) {
            $this->redirect_with_validation_error('account');
        }

        $user = $this->auth->user();
        if ( ! password_verify($this->input->post('current_password'), $user['password'])) {
            $this->redirect_with_flash('account', 'Your current password is wrong', self::FLASH_ERROR);
        }

        $this->user_model->set_password($user['id'], $this->input->post('password'));
        $this->redirect_with_flash('account', 'Password changed');
    }
}
