<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// URLs follow controller/method; dashes map to underscores (daily-stock -> Daily_stock).
$route['default_controller']   = 'dashboard';
$route['404_override']         = '';
$route['translate_uri_dashes'] = TRUE;

$route['login']  = 'login/index';
$route['logout'] = 'login/logout';
$route['setup']  = 'login/setup';
