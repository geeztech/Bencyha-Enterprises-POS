<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base for owner-only pages (employees, products and prices, login history).
 */
abstract class Owner_Controller extends Authenticated_Controller
{
    protected $allowed_roles = array(Auth::ROLE_OWNER);
}
