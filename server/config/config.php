<?php
/**
 * Файл с глобальными конфигурациями
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Имя сайта
 * @global string $GL_SITE_NAME
 * @name $GL_SITE_NAME
 */
$GL_SITE_NAME = "iris-psy.org.ua";

/**
 * Хост БД
 * @global string $GL_HOST
 * @name $GL_HOST
 */
require_once dirname(__FILE__) . '/../lib/php/site_config.php';
$GL_CONFIG = site_config();
$GL_HOST = $GL_CONFIG['mysql_host'];

/**
 * Имя БД
 * @global string $GL_DB_NAME
 * @name $GL_DB_NAME
 */
$GL_DB_NAME = $GL_CONFIG['mysql_database'];

/**
 * Пользователь БД
 * @global string $GL_DB_USER
 * @name $GL_DB_USER
 */
$GL_DB_USER = $GL_CONFIG['mysql_user'];

/**
 * Пароль БД
 * @global string $GL_DB_PASSW
 * @name $GL_DB_PASSW
 */
$GL_DB_PASSW = $GL_CONFIG['mysql_password'];

/**
 *
 * @global string $GL_SITE_DIR
 * @name $GL_SITE_DIR
 */
$GL_SITE_DIR = "";

/**
 * Количество сообщений на странице
 * @global int $GL_CONSOLE_MESSAGE_ON_PAGE
 * @name $GL_CONSOLE_MESSAGE_ON_PAGE
 */
$GL_CONSOLE_MESSAGE_ON_PAGE = 50;

///**
// * Масив Регестрации голбальных событий.
// *
// * Глобальные события - те которые могут вызываться из под любого компонента, хотя на самом деле
// * реализуються в одном
// * @global array $GL_GLOBAL_DISPATCH
// * @name $GL_GLOBAL_DISPATCH
// */
//$GL_GLOBAL_DISPATCH = array( 'test' => 'Tester');
?>