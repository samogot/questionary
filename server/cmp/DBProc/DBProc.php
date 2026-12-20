<?php
/**
 * Содержит класс для работы с процедурами БД
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Класс DBProc урезанная и обновленная версия класса {@link DB} с возможностью
 * работы только с процедурами
 *
 * @example docs/examples/DBProc_usage.php
 *
 * @requirement {@link Base}
 * @modified v1.0 от 10 января 2012 года
 * @version 1.0
 * @author Иван Найдёнов
 * @package IC-CMS
 * @subpackage Core
 */
class DBProc extends Base
{

    /**
     * Объект драйвера BD mysqli
     * @var mysqli
     */
    private $mysqli;

    /**
     * Необходимо ли весли лог обращений к БД
     * @var boolean
     */
    protected $is_log = FALSE;

    /**
     * Буфер лога
     * @var string
     */
    protected $log_buffer = "";

    /**
     * Масив вызовов процедур для буферезированных (пакетных) запросов
     * @var array
     */
    protected $callBuffer = NULL;

    /**
     * Сохраненные опции для применения опций на вызов или период
     * @var array
     */
    protected $savedOptions;

    /**
     * Опция: раскрывать одноелементный масив в случае если sql вернул только 1 табличный результат
     * @var boolean
     */
    public $extractOneTable = true;

    /**
     * Опция: раскрывать одноелементный масив в случае если в таблице только 1 сторка
     * @var boolean
     */
    public $extractOneRow = false;

    /**
     * Опция: раскрывать одноелементный масив в случае если в строке только одно поле
     * @var boolean
     */
    public $extractOneColumn = false;

    /**
     * Опция: экранировать параметры, передаваемые в процедуру
     * @var boolean
     */
    public $escapeParams = true;

    /**
     * Конструктор класса.
     *
     * Подключение к базе данных с использованием глобальных переменных конфигурационного файла {@link config.php}
     *
     * Устанавливает по умолчанию кодировку UTF8
     *
     * @global string $GL_HOST Адрес сервера mysql из настроек. Используеться по умолчанию
     * @global string $GL_DB_USER Имя пользователя mysql из настроек. Используеться по умолчанию
     * @global string $GL_DB_PASSW Пароль пользователя mysql из настроек. Используеться по умолчанию
     * @global string $GL_DB_NAME Название базы данных из настроек. Используеться по умолчанию
     * @param string $db_host Адрес сервера mysql
     * @param string $db_user Имя пользователя mysql
     * @param string $db_passw Пароль пользователя mysql
     * @param string $db_name Название базы данных
     */
    public function __construct($db_host = NULL, $db_user = NULL, $db_passw = NULL, $db_name = NULL)
    {
        Base::__construct();
        $this->dbprefix = 'db';
        if (in_array('DB', get_declared_classes()) && $db_host == NULL) {
            // если уже был инициализирован класс DB и используются глобальные настройки,
            // взять объект mysqli из него
            $this->mysqli = $this->DB->mysqli;
        } else { // иначе создать используя голобальные или задданные настройки
            global $GL_HOST;
            global $GL_DB_USER;
            global $GL_DB_PASSW;
            global $GL_DB_NAME;

            if ($db_host == NULL) {
                $db_host = $GL_HOST;
                $db_user = $GL_DB_USER;
                $db_passw = $GL_DB_PASSW;
                $db_name = $GL_DB_NAME;
            }


            $this->mysqli = new mysqli($db_host, $db_user, $db_passw, $db_name);
            if ($this->mysqli->connect_error) {
                die('Connect Error (' . $this->mysqli->connect_errno . ') ' . $this->mysqli->connect_error);
            }

            $this->query("SET NAMES utf8");
        }
    }

    /**
     * Функция query запускает на выполнение в БД код sql и получает множественные ответы в виде масива.
     *
     * Так же может заменять масивы с одним елементом на просто еденичный елемент, в случе необходимости
     *
     * @param string $sql код sql
     * @return array|boolean
     */
    protected function query($sql)
    {
        //var_dump($sql);
        if ($this->is_log)
            $this->log_buffer .= $sql;

        if ($this->mysqli->multi_query($sql)) { // Выполняем запрос
            if ($this->mysqli->more_results()) { // Проверяем есть ли табличный ответ
                $result = array();
                do {
                    if ($q = $this->mysqli->store_result()) { // Получаем одну таблицу (результат одного Seleсt`a)
                        $tempres = array();
                        if ($this->extractOneColumn && $q->field_count == 1) {
                            // Извлекаем еденичные колонки если задданно
                            while ($row = $q->fetch_assoc())
                                $tempres[] = array_shift($row);
                        } else {
                            while ($row = $q->fetch_assoc())
                                $tempres[] = $row;
                        }
                        // Извлекаем еденичные строки если задданно
                        if ($this->extractOneRow && $q->num_rows == 1)
                            $tempres = $tempres[0];
                        $result[] = $tempres;
                        $q->free();
                    }
                } while ($this->mysqli->next_result());
                // Извлекаем еденичные таблици если задданно
                if ($this->extractOneTable && count($result) == 1)
                    $result = $result[0];
                // проверяем небыло ли ошибки после первого результата
                if ($this->mysqli->error)
                    $this->addEvent(ERROR, "ERROR_SQL: Запрос $sql не был выполнен", $this->mysqli->error);
            } else // запрос не выводит не одного табличного результата
                $result = true;
        } else { // возникла ошибка до вывода первого результата
            $this->addEvent(ERROR, "ERROR_SQL: Запрос $sql не был выполнен", $this->mysqli->error);
            $result = false;
        }

        return $result;
    }

    /**
     * Запускает режим буферизации вызовов процедур.
     *
     * В режиме буферизации каждая процедура не выполняеться в момент вызова,
     * а записываеться в буфер {@link $callBuffer}. Выполнение же процедур
     * проходит пакетно в момент вызова метода Call();
     *
     * Опционально может установить параметры на период буферизации
     *
     * @param type $options
     */
    public function StartBuffer($options = null)
    {
        if ($options !== null) {
            $this->SaveOptions(); // сохраняем предидущие опции
            $this->SetOptions($options); // устанавливаем новые опции
        }
        $this->callBuffer = array(); // инициализируем буффер
    }

    /**
     * Инициирует пакетный вызов процедур и завершает режим буферизации вызовов
     *
     * Опционально может установить параметры на момент вызова
     *
     * @return array|boolean
     */
    public function CallBuffer($options = null)
    {
        if ($this->callBuffer === null) // если буфер не проинициализирован - выходим
            return false;
        if (empty($this->callBuffer)) // если нечего выполнять - выходим
            return true;
        $this->SetOptions($options); // устанавливаем новые опции если они есть
        $sql = implode("\n", $this->callBuffer);
        $this->callBuffer = null; // завершаем режим буферризации
        $return = $this->query($sql); // выполняем запрос
        $this->RestoreOptions(); // Вспоменаем настройки если они были запомнены
        return $return;
    }

    /**
     * Выполнение процедуры MySQL
     *
     * @param string $procedure имя процедуры
     * @param string $param_string список входных/выходных параметров
     * @return array|boolean Результат роботы процедуры
     */
    protected function Call($procedure, $param_string = "")
    {
        $sql = "CALL $procedure ($param_string);"; // генерируем запрос
        if ($this->callBuffer === null) { // если буфер не проинициализирован
            $return = $this->query($sql); // выполняем процедуру
            $this->RestoreOptions();
            return $return;
        } else { // режим буферизации
            array_push($this->callBuffer, $sql."\n"); // добавляем в буффер
            return true;
        }
    }

    /**
     * Магический метод для вызова процедуры по ее имени в стиле php
     *
     * @param string $name Имя вызываемой процедуры
     * @param array $arguments Масив аргументов передаваемых в процедуру
     * @return array|boolean Результат роботы процедуры
     */
    public function __call($name, $arguments)
    {
        $trace = debug_backtrace(false); // получаем стек вызовов
        $dbprefix = $this->{$trace[2]['class']}->dbprefix; // получаем префикс вызвавшего класса
        // вормируем строку параметров
        $param_string = '';
        foreach ($arguments as $i => $arg) {
            if ($i != 0) // если не первый елемент - ставим запятую
                $param_string .= ',';
            if ($arg === null || $arg === 'NULL') // если параметр null
                $param_string .= "NULL"; // пишем NULL без кавычек
//else if(substr_compare($arg, '@', 0, 1)===0)
            else if (isset($arg[0]) && $arg[0] == '@') { // если параметр - переменная sql
                $arg = substr($arg, 1); // обрезаем собаку
                if ($this->escapeParams) // при необходимости экранируем
                    $arg = $this->mysqli->real_escape_string($arg);
                $param_string .= "@'$arg'"; // возвращаем собаку обрамив кавычками
            } else { // иначе - обычный входной аргумент
                if ($this->escapeParams) // если зданно - экранируем
                    $arg = $this->mysqli->real_escape_string($arg);
                $param_string .= "'$arg'";
            }
        }
        // передаем сформированное имя процедуры и строку аргументов на выполнение
        return $this->Call($dbprefix . '_proc_' . $name, $param_string);
    }

    /**
     * Получает sql переменную как табличный результат
     *
     * При небуферизированном выводе применяет {@link extractOneRow} и {@link extractOneColumn}
     *
     * @param string $name Имя sql переменной
     */
    public function Get($name, $options = array())
    {
        if ($name[0] == '@') // обрезаем @
            $name = substr($name, 1);
        return $this->show_var($name); // вызываем процедуру для отображения значения переменной
    }

    /**
     * Устанавливает новые опции
     * @param array $options Oпции
     */
    function SetOptions($options)
    {
        if (isset($options['extT']))
            $this->extractOneTable = $options['extT'];
        if (isset($options['extR']))
            $this->extractOneRow = $options['extR'];
        if (isset($options['extC']))
            $this->extractOneColumn = $options['extC'];
        if (isset($options['escape']))
            $this->escapeParams = $options['escape'];
    }

    /**
     * Сохраняет опции перед пременением временных
     */
    private function SaveOptions()
    {
        $this->savedOptions['extractOneTable'] = $this->extractOneTable;
        $this->savedOptions['extractOneRow'] = $this->extractOneRow;
        $this->savedOptions['extractOneColumn'] = $this->extractOneColumn;
        $this->savedOptions['escapeParams'] = $this->escapeParams;
    }

    /**
     * Востанавливает сохраненные опции
     */
    private function RestoreOptions()
    {
        if ($this->savedOptions === null)
            return;
        $this->extractOneTable = $this->savedOptions['extractOneTable'];
        $this->extractOneRow = $this->savedOptions['extractOneRow'];
        $this->extractOneColumn = $this->savedOptions['extractOneColumn'];
        $this->escapeParams = $this->savedOptions['escapeParams'];
        $this->savedOptions = null;
    }

    /**
     * Применяет опции для одного небуферезированного вызова Call или Get и
     * возвращает обект {@link DBProc} для вызова Call
     *
     * В случае буферизации вызовов не имеет эфекта
     *
     * @param type $options
     * @return DBProc
     */
    public function O($options)
    {
        if ($this->callBuffer === null) { // если не режим буфферизации
            $this->SaveOptions();
            $this->SetOptions($options);
        }
        return $this;
    }

    /**
     * Функция StartLog возвращает запускает режим логирования sql-запросов
     */
    public function StartLog()
    {
        $this->is_log = TRUE;
    }

    /**
     * Функция GetAndCleanDBLog возвращает историю запросов в текущем объекте БД, очищает её и останавливает режим логирования.
     * @return string
     */
    public function GetAndCleanDBLog()
    {
        $result = $this->log_buffer;
        $this->log_buffer = "";
        $this->is_log = FALSE;
        return $result;
    }

}
