<?php
/**
 * Deployment settings and secrets, loaded from config/secrets.php in the web root
 * (or from $QUESTIONARY_CONFIG if that environment variable is set).
 *
 * The hosting's open_basedir keeps PHP inside the web root, so the file can't live
 * outside it. It is not in git and deploys never touch it. It is a PHP file that
 * exits on its first line, followed by JSON, so requesting it over HTTP returns
 * nothing even if the .htaccess block on config/ were lost.
 * Format: see config/README.md. Written for PHP 5.6 on purpose.
 */

function site_config_path()
{
    $env = getenv('QUESTIONARY_CONFIG');
    if ($env) {
        return $env;
    }
    return dirname(dirname(dirname(__FILE__))) . '/config/secrets.php';  // lib/php/ -> web root
}

function site_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = site_config_path();
    $raw = is_readable($path) ? file_get_contents($path) : false;
    if ($raw !== false && strncmp($raw, '<?php', 5) === 0) {
        $raw = (string)substr($raw, strpos($raw . "\n", "\n") + 1);  // drop the guard line
    }
    $data = $raw === false ? null : json_decode($raw, true);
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
