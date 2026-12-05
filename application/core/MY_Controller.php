<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'libraries/Auth.php';

/**
 * Base controller: flash messages, redirects and page rendering.
 */
class MY_Controller extends CI_Controller
{
    const FLASH_SUCCESS = 'success';
    const FLASH_ERROR   = 'error';

    public function __construct()
    {
        parent::__construct();
        $this->load->library('auth');
    }

    protected function redirect_with_flash($route, $message, $type = self::FLASH_SUCCESS)
    {
        $this->session->set_flashdata($type, $message);
        redirect($route);
    }

    /**
     * Redirect back with the first validation error as the flash message.
     */
    protected function redirect_with_validation_error($route)
    {
        $errors = $this->form_validation->error_array();
        $this->redirect_with_flash($route, reset($errors) ?: 'Please check the form', self::FLASH_ERROR);
    }

    protected function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_error('Method not allowed', 405);
        }
    }

    /**
     * Trimmed values of the given POST fields.
     */
    protected function posted(array $fields)
    {
        $values = array();
        foreach ($fields as $field) {
            $values[$field] = trim((string) $this->input->post($field));
        }
        return $values;
    }

    /**
     * Render a page inside a layout.
     *
     * @param string $view   View path under views/pages/
     * @param string $title  Page title
     * @param array  $data   Variables for the view
     * @param string $layout guest (login, setup) or app (logged in)
     */
    protected function render($view, $title, array $data = array(), $layout = 'app')
    {
        $this->load->view('layouts/' . $layout, array_merge($data, array(
            'page_view'  => 'pages/' . $view,
            'page_title' => $title,
            'user'       => $this->auth->user(),
            'is_owner'   => $this->auth->is_owner(),
        )));
    }
}

require_once APPPATH . 'core/Authenticated_Controller.php';
require_once APPPATH . 'core/Owner_Controller.php';
