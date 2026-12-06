<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Read from environment variables, with Laragon defaults.
$env = function ($name, $default) {
    $value = getenv($name);
    return $value === FALSE ? $default : $value;
};

$active_group  = 'default';
$query_builder = TRUE;

$db['default'] = array(
    'dsn'          => '',
    'hostname'     => $env('DB_HOST', 'localhost'),
    'username'     => $env('DB_USERNAME', 'root'),
    'password'     => $env('DB_PASSWORD', ''),
    'database'     => $env('DB_DATABASE', 'bencyha'),
    'dbdriver'     => 'mysqli',
    'dbprefix'     => '',
    'pconnect'     => FALSE,
    'db_debug'     => (ENVIRONMENT === 'development'),
    'cache_on'     => FALSE,
    'cachedir'     => '',
    'char_set'     => 'utf8mb4',
    'dbcollat'     => 'utf8mb4_unicode_ci',
    'swap_pre'     => '',
    'encrypt'      => FALSE,
    'compress'     => FALSE,
    'stricton'     => TRUE,
    'failover'     => array(),
    'save_queries' => (ENVIRONMENT === 'development'),
);
unset($env);

// On a web host without environment variables, put the host's database
// details in application/config/database.local.php (see database.local.example.php).
if (is_file(__DIR__ . '/database.local.php')) {
    include __DIR__ . '/database.local.php';
}
