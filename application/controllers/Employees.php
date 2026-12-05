<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Staff accounts (owner only): add employees or other owners, reset
 * passwords, deactivate. Deactivated accounts cannot log in; their history stays.
 */
class Employees extends Owner_Controller
{
    const ROUTE = 'employees';

    public function index()
    {
        $this->render('employees/index', 'Employees', array(
            'users' => $this->user_model->all(),
            'roles' => Auth::roles(),
        ));
    }

    public function edit($id = NULL)
    {
        $this->render('employees/edit', 'Edit Account', array(
            'account' => $this->find_or_404($id),
            'roles'   => Auth::roles(),
        ));
    }

    public function store()
    {
        $this->require_post();
        $this->validate(NULL);
        $this->user_model->create_account($this->input_values(), $this->input->post('password'));
        $this->redirect_with_flash(self::ROUTE, 'Account created. Give the username and password to the employee.');
    }

    public function update($id = NULL)
    {
        $this->require_post();
        $account = $this->find_or_404($id);
        $this->validate($id);

        $values = $this->input_values();
        if ($this->would_remove_last_owner($account, $values)) {
            $this->redirect_with_flash(self::ROUTE . '/edit/' . $id, 'There must always be at least one active owner', self::FLASH_ERROR);
        }

        $this->user_model->update($id, $values);
        $new_password = (string) $this->input->post('password');
        if ($new_password !== '') {
            $this->user_model->set_password($id, $new_password);
        }
        $this->redirect_with_flash(self::ROUTE, 'Account updated');
    }

    /**
     * @param int|null $id NULL when creating (password required)
     */
    private function validate($id)
    {
        $this->form_validation->set_rules('name', 'Name', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('username', 'Username', array(
            'trim', 'required', 'min_length[3]', 'max_length[50]', 'alpha_dash',
            array('username_free', function ($username) use ($id) {
                return ! $this->user_model->value_taken('username', strtolower($username), $id);
            }),
        ), array('username_free' => 'That username is already taken'));
        $this->form_validation->set_rules('phone', 'Phone', 'trim|max_length[20]');
        $this->form_validation->set_rules('role', 'Role', 'required|in_list[' . implode(',', array_keys(Auth::roles())) . ']');
        $this->form_validation->set_rules('is_active', 'Status', 'in_list[0,1]');
        $this->form_validation->set_rules('password', 'Password', ($id === NULL ? 'required|' : '') . 'min_length[6]');

        if ( ! $this->form_validation->run()) {
            $this->redirect_with_validation_error($id ? self::ROUTE . '/edit/' . $id : self::ROUTE);
        }
    }

    private function input_values()
    {
        $values = $this->posted(array('name', 'username', 'phone', 'role'));
        $values['username']  = strtolower($values['username']);
        $values['is_active'] = $this->input->post('is_active') === '0' ? 0 : 1;
        return $values;
    }

    private function would_remove_last_owner(array $account, array $values)
    {
        $is_active_owner = $account['role'] === Auth::ROLE_OWNER && (int) $account['is_active'] === 1;
        $stays_owner     = $values['role'] === Auth::ROLE_OWNER && $values['is_active'] === 1;
        return $is_active_owner && ! $stays_owner && $this->user_model->count_active_owners() <= 1;
    }

    private function find_or_404($id)
    {
        $account = $id ? $this->user_model->find($id) : NULL;
        if ( ! $account) {
            show_404();
        }
        return $account;
    }
}
