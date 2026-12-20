<?php
/**
 * Файл запускающий работу IC-CMS
 *
 * Стартует сессию, создает обект класса сайт и запускает {@link Site::Dispatch}
 * @package IC-CMS
 * @subpackage Core
 */
/**
 * Подключает магическую функцию {@link __autoload}
 */
require ('lib/php/autoloader.php');

/**
 * Подключает глобальные конфигурационные опции
 */
require ('config/config.php');


header("Content-Type: text/html; charset=utf-8");
error_reporting(E_ERROR | E_WARNING | E_PARSE);

$site = new Site();
$site->Dispatch();
?>