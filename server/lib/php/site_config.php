<?php
/**
 * Deployment settings and secrets, loaded from a JSON file outside the web root.
 *
 * The file is $QUESTIONARY_CONFIG if that environment variable is set, otherwise
 * <home>/.site-config/<domain dir>/<site dir>.json, following the hosting's
 * ~/<domain>/<site> layout: for the web root ~/iris-psy.org.ua/questionary it is
 * ~/.site-config/iris-psy.org.ua/questionary.json.
 * Format: see config/README.md. Written for old PHP versions on purpose.
 */

function site_config_path()
{
    $env = getenv('QUESTIONARY_CONFIG');
    if ($env) {
        return $env;
    }
    $root = dirname(dirname(dirname(__FILE__)));  // lib/php/ -> web root
    $domain = dirname($root);
    return dirname($domain) . '/.site-config/' . basename($domain) . '/' . basename($root) . '.json';
}

function site_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = site_config_path();
    $data = is_readable($path) ? json_decode(file_get_contents($path), true) : null;
    $required = array('mysql_host', 'mysql_user', 'mysql_password', 'mysql_database',
                      'master_password', 'recaptcha_secret');
    $ok = is_array($data);
    if ($ok) {
        foreach ($required as $key) {
            // Fail closed: an empty master password would match an empty ?secure=.
            if (!isset($data[$key]) || !is_string($data[$key]) || $data[$key] === '') {
                $ok = false;
                break;
            }
        }
    }
    if (!$ok) {
        error_log("questionary: missing or invalid config file $path");
        header('HTTP/1.1 500 Internal Server Error');
        exit('Server configuration error');
    }
    $config = $data;
    return $config;
}

/** The $SECURE array the standalone scripts (bulletin.php, getBase.php, ...) expect. */
function site_secure_array()
{
    $c = site_config();
    return array(
        'sql_server' => $c['mysql_host'],
        'sql_login' => $c['mysql_user'],
        'sql_passw' => $c['mysql_password'],
        'sql_db' => $c['mysql_database'],
        'recaptcha-secret' => $c['recaptcha_secret'],
    );
}

function site_master_password()
{
    $c = site_config();
    return $c['master_password'];
}
