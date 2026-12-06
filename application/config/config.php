<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Set APP_URL in production. The fallback derives it from the request
// (host validated), so the app works at its own domain or in a sub-folder.
$config['base_url'] = getenv('APP_URL') ?: call_user_func(function () {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    if ( ! preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
        $host = 'localhost';
    }
    // Behind a local HTTPS tunnel (Cloudflare) the proxy tells us the original scheme.
    $from_local_proxy = isset($_SERVER['REMOTE_ADDR']) && in_array($_SERVER['REMOTE_ADDR'], array('127.0.0.1', '::1'), TRUE);
    $https = ( ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($from_local_proxy && isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $scheme = $https ? 'https://' : 'http://';
    $path   = isset($_SERVER['SCRIPT_NAME']) ? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/' : '/';
    return $scheme . $host . $path;
});

$config['index_page']           = '';
$config['uri_protocol']         = 'REQUEST_URI';
$config['url_suffix']           = '';
$config['language']             = 'english';
$config['charset']              = 'UTF-8';
$config['enable_hooks']         = FALSE;
$config['subclass_prefix']      = 'MY_';
$config['composer_autoload']    = FALSE;
$config['permitted_uri_chars']  = 'a-z 0-9~%.:_\-';
$config['enable_query_strings'] = FALSE;
$config['controller_trigger']   = 'c';
$config['function_trigger']     = 'm';
$config['directory_trigger']    = 'd';
$config['allow_get_array']      = TRUE;

$config['log_threshold']        = 1;
$config['log_path']             = '';
$config['log_file_extension']   = '';
$config['log_file_permissions'] = 0644;
$config['log_date_format']      = 'Y-m-d H:i:s';
$config['error_views_path']     = '';
$config['cache_path']           = '';
$config['cache_query_string']   = FALSE;

$config['encryption_key'] = getenv('APP_KEY') ?: '48a4bfb22ae5ba03e7c92779e1eb5a26';

$config['sess_driver']             = 'database';
$config['sess_cookie_name']        = 'bencyha_session';
$config['sess_expiration']         = 7200;
$config['sess_save_path']          = 'ci_sessions';
$config['sess_match_ip']           = FALSE;
$config['sess_time_to_update']     = 300;
$config['sess_regenerate_destroy'] = FALSE;

$config['cookie_prefix']   = '';
$config['cookie_domain']   = '';
$config['cookie_path']     = '/';
$config['cookie_secure']   = FALSE;
$config['cookie_httponly'] = TRUE;

$config['standardize_newlines'] = FALSE;
$config['global_xss_filtering'] = FALSE;

$config['csrf_protection']   = TRUE;
$config['csrf_token_name']   = 'csrf_token';
$config['csrf_cookie_name']  = 'bencyha_csrf';
$config['csrf_expire']       = 7200;
$config['csrf_regenerate']   = FALSE;
$config['csrf_exclude_uris'] = array();

$config['compress_output']    = FALSE;
$config['time_reference']     = 'local';
$config['rewrite_short_tags'] = FALSE;
// Requests through the local tunnel arrive from 127.0.0.1; trust its X-Forwarded-For
// so the login history records the visitor's real address.
$config['proxy_ips']          = '127.0.0.1,::1';
