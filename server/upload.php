<?php
/**
 * Created by IntelliJ IDEA.
 * User: Самогот
 * Date: 01.10.12
 * Time: 7:30
 * To change this template use File | Settings | File Templates.
 */
define('SECURE', 'REDACTED_MASTER_PASSWORD');

// file_put_contents('temp/' . time() . '.txt', print_r($_FILES, true) . print_r($_REQUEST, true));
if ($_POST['secure'] === SECURE)
    if (!$_FILES['uploadedfile']['error']) {
        $device = $_POST['device'];
        if (strstr($_FILES['uploadedfile']['name'], '.db') !== false) {
            $filename = "upload/$device/${device}_" . time() . ".db";
            if (!file_exists(dirname($filename)))
                mkdir(dirname($filename), 0777, true);
            if (move_uploaded_file($_FILES['uploadedfile']['tmp_name'], $filename)) {
                runAsync('Upload/processDB', array(
                    'path' => $filename,
                    'device' => $device,
                    'secure' => SECURE));
                echo "OK";
            }
        } else {
            $filename = "upload/$device/" . str_replace("/mnt/sdcard/questionary/", "", $_POST['path']);
            if (!file_exists(dirname($filename)))
                mkdir(dirname($filename), 0777, true);
            if (move_uploaded_file($_FILES['uploadedfile']['tmp_name'], $filename)) {
                runAsync('Upload/processMedia', array(
                    'path' => $filename,
                    'device' => $device,
                    'secure' => SECURE));
                echo "OK";
            }
        }
    }


function runAsync($url, $params)
{

    foreach ($params as $key => &$val) {
        if (is_array($val)) $val = implode(',', $val);
        $post_params[] = $key . '=' . urlencode($val);
    }
    $post_string = implode('&', $post_params);

    $parts = parse_url("http://" . $_SERVER['HTTP_HOST'] . str_replace('upload.php', '', $_SERVER['SCRIPT_NAME']) . $url);

    $fp = fsockopen($parts['host'],
        isset($parts['port']) ? $parts['port'] : 80,
        $errno, $errstr, 30);

    if ($fp == 0)
        die("Couldn't open a socket to " . $url . " (" . $errstr . ")");

    $out = "POST " . $parts['path'] . " HTTP/1.1\r\n";
    $out .= "Host: " . $parts['host'] . "\r\n";
    $out .= "Content-Type: application/x-www-form-urlencoded\r\n";
    $out .= "Content-Length: " . strlen($post_string) . "\r\n";
    $out .= "Connection: Close\r\n\r\n";
    if (isset($post_string)) $out .= $post_string;

    fwrite($fp, $out);
    sleep(1);
    fclose($fp);
}