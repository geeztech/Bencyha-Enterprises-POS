<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Login, logout and "who is signed in". Every login and logout is written
 * to the login history.
 */
class Auth
{
    const ROLE_OWNER    = 'owner';
    const ROLE_EMPLOYEE = 'employee';

    const SESSION_USER_ID  = 'user_id';
    const SESSION_LOGIN_ID = 'login_history_id';

    /** @var CI_Controller */
    private $ci;

    /** @var array|null */
    private $user;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model(array('user_model', 'login_history_model'));
    }

    public static function roles()
    {
        return array(self::ROLE_OWNER => 'Owner', self::ROLE_EMPLOYEE => 'Employee');
    }

    /**
     * @return string|null NULL on success, otherwise the reason it failed
     */
    public function attempt($username, $password)
    {
        $user = $this->ci->user_model->find_by('username', $username);

        if ( ! $user || ! password_verify($password, $user['password'])) {
            return 'Wrong username or password';
        }
        if ( ! $user['is_active']) {
            return 'This account has been deactivated. Ask the owner.';
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->ci->user_model->set_password($user['id'], $password);
        }

        $this->ci->session->sess_regenerate(TRUE);
        $this->ci->session->set_userdata(array(
            self::SESSION_USER_ID  => (int) $user['id'],
            self::SESSION_LOGIN_ID => $this->ci->login_history_model->record_login(
                $user,
                $this->ci->input->ip_address(),
                $this->ci->input->user_agent()
            ),
        ));
        $this->user = NULL;
        return NULL;
    }

    public function logout()
    {
        $login_id = $this->ci->session->userdata(self::SESSION_LOGIN_ID);
        if ($login_id) {
            $this->ci->login_history_model->record_logout($login_id);
        }
        $this->ci->session->sess_destroy();
        $this->user = NULL;
    }

    /**
     * Signed in with an account that still exists and is active.
     */
    public function check()
    {
        $user = $this->user();
        return $user !== NULL && (int) $user['is_active'] === 1;
    }

    public function user()
    {
        $id = $this->ci->session->userdata(self::SESSION_USER_ID);
        if ($this->user === NULL && $id) {
            $this->user = $this->ci->user_model->find($id);
        }
        return $this->user;
    }

    public function id()
    {
        $user = $this->user();
        return $user ? (int) $user['id'] : NULL;
    }

    public function role()
    {
        $user = $this->user();
        return $user ? $user['role'] : NULL;
    }

    public function is_owner()
    {
        return $this->role() === self::ROLE_OWNER;
    }
}
