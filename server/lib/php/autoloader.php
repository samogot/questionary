<?php
/**
 * Файл содержащий магическую функцию __autoload
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Подключает (include) требуемый класс при первом обращении к нему
 * @param string $class_name Имя подключаемого класса
 */
function __autoload($class_name)
{
    include ("cmp/" . $class_name . "/" . $class_name . ".php");
}

?>