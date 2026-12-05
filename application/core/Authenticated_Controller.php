<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base for every page behind the login. Subclasses are protected by default.
 */
abstract class Authenticated_Controller extends MY_Controller
{
    /** @var string[] Roles allowed to use this controller. */
    protected $allowed_roles = array(Auth::ROLE_OWNER, Auth::ROLE_EMPLOYEE);

    public function __construct()
    {
        parent::__construct();

        if ( ! $this->auth->check()) {
            redirect('login');
        }
        if ( ! in_array($this->auth->role(), $this->allowed_roles, TRUE)) {
            $this->redirect_with_flash('dashboard', 'Only the owner can open that page', self::FLASH_ERROR);
        }
    }

    protected function require_owner()
    {
        if ( ! $this->auth->is_owner()) {
            $this->redirect_with_flash('dashboard', 'Only the owner can do that', self::FLASH_ERROR);
        }
    }
}
