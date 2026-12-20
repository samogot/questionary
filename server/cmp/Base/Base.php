<?php
/**
 * Содержит класс Base и глобальные константы уровней событий
 * @package IC-CMS
 * @subpackage Core
 */
/**
 * Константа показующаяя DEBUG уровень события.
 * Используеться для вывода отладочной информации
 */
define('DEBUG', 0);

/**
 * Константа показующаяя EVENT уровень события.
 */
define('EVENT', 1);

/**
 * Константа показующаяя INFO уровень события.
 */
define('INFO', 2);

/**
 * Константа показующаяя WARNING уровень события.
 * Используеться для вывода информации об ошибках, не влияющих на возможность
 * закончить текущую операцию
 */
define('WARNING', 3);

/**
 * Константа показующаяя ERROR уровень события.
 * Используеться для вывода информации об ошибках, при которых текущую операцию
 * закончить невозможно
 */
define('ERROR', 4);

/**
 * Константа показующаяя SEQURITY уровень события.
 * Используеться для вывода информации об ошибках, которые несут себе опасность
 * того, что кто-то пытаеться взломать систему
 */
define('SEQURITY', 5);

/**
 * Базовый класс для всех компонентов CIT-CMS
 *
 * Класс Base обеспечивает автоматическую подгрузку необходимых компонентов.
 *
 * Все наследники данного класса умеют создавать динамически объект компонента
 * в момент его первого использования
 *
 * Возможности класса:
 * - Динамический доступ к компонентам по имени - функция  __get($component)
 * - Возможность добавления сообщений (при наличии компонента DB)
 *
 * @modified v1.0 от 02 августа 2011 года
 * @property-read DBProc $DBProc
 * @property-read Session $Session
 * @property-read User $User
 * @property-read UnregIPAuth $UnregIPAuth
 * @property-read EmailPasAuth $EmailPasAuth
 * @property-read Tester $Tester
 * @version 1.0
 * @author Александр Громовой
 * @package IC-CMS
 * @subpackage Core
 */
class Base
{

    /**
     * Массив для  хранения динамически-создаваемых компонентов
     * @static
     * @var array
     */
    protected static $components = array();

    /**
     * Базовая часть ссылки. Ссылка на папку содержащую index.php
     * @var string
     */
    public static $baseUrl;

    /**
     * Переменная хранит имя компонента
     * @var string
     */
    var $component;

    /**
     * Переменная хранит версию компонента
     * @var string
     */
    var $version;

    /**
     * Переменная хранит БД префикс компонента
     *
     * БД префикс используеться в названиях сущостей БД относящихся к этому
     * компоненту. По умолчанию соответствует названию компонента без строчных
     * гласных букв, например для Base - bs, а для ITMaster - itmstr
     *
     * @var string
     */
    var $dbprefix;

    /**
     * Переменная для блокировки добавления новых сообщений
     *
     * FALSE - разрешено
     *
     * TRUE - запрещено
     *
     * @static
     * @var bool
     */
    protected static $is_block_event = FALSE;

    /**
     * Базовый конструктор компонента.
     *
     * Устанавливает имя версию и префикс бд по умолчанию. Имя по умолчанию
     * соответствует имени класса, версия по умолчанию - 1.0, а бд префикс по
     * умолчанию - имя без строчных гласных букв, преведенное в нижний регистр
     *
     * Так же прописывает в консоль сообщене на уровне DEBUG о том что
     * компонент создался
     */
    protected function __construct()
    {
        $this->component = get_class($this);
        $this->dbprefix = strtolower(preg_replace('/[aeiouy]/', '', $this->component));
        $this->version = "1.0";
//		echo 'Создаеться компонент ' . $this->component;
    }

    /**
     * Проверяет сущевствоване компонента по его имени
     *
     * Магический метод __isset вызываеться при проверки сущесвования поля
     * $component, например isset($this->User). Проверяет сущесвоване компонента
     * посредством проверки сущесвования php файла, содержащего этот компонент
     *
     * @param string $component Имя проверяемого компонента
     * @return bool true - если компонент сущевствет. Иначе false
     */
    public function __isset($component)
    {
        return file_exists("cmp/$component/$component.php");
    }

    /**
     * Получает обект компонента по его имени или сессионное поле
     *
     * Магический метод __get запускается, когда идут вызовы к необъявленным атрибутам
     * класса Base. Если имя атрибута имеет имя одного из компонентов -
     * компонент создается динамически и сохраняется в переменную ассоциативного
     * массива $components по имени компонента. Если происходит повторное
     * обращение к компоненту - тогда возвращается уже существующий объект
     * в массиве $components
     *
     * Если существует компонент сессия пробуем получить сессионое поле с
     * помощью вызова функции {@link magicGetEmbedding}
     *
     * @param string $component Имя вызываемого компонента или сессионного поля
     * @return Base|mixed Обект вызываемого компонента или значение сессионного поля
     */
    public function &__get($component)
    {
        if (isset($this->$component)) { // Проверяем сществует ли такой компонент
            if (class_exists($component)) { // Если компонент - класс - получаем его обект
                // Если компонент уже создан - возвращаем результат
                if (array_key_exists($component, self::$components)) {
                    return self::$components[$component];
                } // Если компонент еще не создан - создаем
                else {
                    self::$components[$component] = new $component();
                    // если в компоненте есть метод _init, для дополнительной инициализации
                    if (method_exists($component, '_init')) {
                        $refl = new ReflectionMethod($component, '_init');
                        // только если метод _init объявлен в этом классе, а не унаследован
                        if ($refl->class == $component)
                            self::$components[$component]->_init();
                    }
                    return self::$components[$component];
                }
            } else { // иначе, если интерфейс
                $this->addEvent(ERROR, "Попытка обращения к интерфейсу как к компоненту");
                return null;
            }
        } else if (isset($this->Session)) { // Если Сущевствует компонент Session пробуем получить сессионное поле
            return $this->Session->magicGetEmbedding($component);
        } else {
            $this->addEvent(ERROR, "Попытка обращения к несуществующему свойству");
            return null;
        }
    }

    /**
     * Устанавливает значение сессионного поля
     *
     * Если существует компонент сессия пробуем установить  значение сессионного
     * поля с помощью вызова функции {@link magicSetEmbedding}
     *
     * @param string $name Имя устанавлеваемого сессионного поля
     * @param mixed $value Устанавлеваеме значение сессионного поля
     */
    public function __set($name, $value)
    {
        if (!isset($this->$name) && isset($this->Session)) {
            $this->Session->magicSetEmbedding($name, $value);
        }
    }

    /**
     * Родительский диспатч. Вызывается в последнем случае. Альтеративый вариант
     * реализации голбальных событий
     * @param string $cmp Вызываемый компонент
     * @param string $evt Вызываемое событие
     * @param array $args Остальные аргументы
     */
    function Dispatch($cmp, $evt, $args)
    {
        switch ($evt) {
            // Встроенная возможность теcтирования компонентов
            case 'test':
                $this->Tester->loadView("test_$cmp", NULL, $cmp);
                break;
            default:
                $this->addEvent(SEQURITY, "Попытка доступа к несуществующему событию $evt компонента $cmp");
                break;
        }
    }

    /**
     * Процедура добавляет событие в таблицу событий
     *
     * Процедура сама определяет сайт, компонент, IP пользователя,
     * URL с которого идет запрос, URL куда идет пользователь, время события
     * и добавляет их в таблицу event.
     *
     * @global string $GL_SITE_NAME Имя сайта
     * @param int $type Уровень сообщения. Может быть одним из значений
     * {@link DEBUG}, {@link EVENT}, {@link INFO}, {@link WARNING}, {@link ERROR}
     * или {@link SEQURITY}
     * @param string $message Сообщение, описывающее событие
     * @param string $notes Опциональная информация описывающая событие
     * @return void
     */
    public function addEvent($type, $message, $notes = NULL)
    {
        global $GL_SITE_NAME;
        //Если установлена блокировка добавления сообщений - выход
        if (self::$is_block_event)
            return;

        // Выводим сообщение пользователю - для тестирования.
        if ($type > 3) {
            echo "<font color='red'>$message</font><br>";
            echo $notes;
            //print_r(debug_backtrace(false));
        }

        $site = $GL_SITE_NAME;
        $user_ip = getenv("REMOTE_ADDR"); // получаем IP посетителя
        $url_from = getenv("HTTP_REFERER"); // получает URL, с которого пришёл посетитель
        $url_to = getenv("REQUEST_URI"); // получаем относительный адрес странички,
        $trace = print_r(debug_backtrace(), true);
        // Вызываем процедуру вставки событий, блокируя повторный вызов функции AddEvent,
        // чтобы не получилось бесконечного цикла.
        self::$is_block_event = TRUE;
        $this->DBProc->insert_event($site, $this->component, $this->version, $user_ip, $message, $type, $url_from, $url_to, $notes);
        self::$is_block_event = FALSE;
    }

    /**
     * Получение новых событий с применением фильтров по сайту, компоненту,
     * дате и типу,  а также у которых id_message > id_last_message..
     *
     * @param string $site Фильтр по имени сайта
     * @param string $component Фильтр по имени компонента
     * @param mixed $date_from Начальная дата фильтра по дате
     * @param mixed $date_to Конечная дата фильтра по дате
     * @param int $type Фильтр по уровню собыия
     * @param int $id_last_event Фильтр по последнему id события
     * @param string $limit Ограничение количевства записей, по умолжанию первые 50
     * @return array Список найденых событий
     */
    function getEvents($site = "", $component = "", $date_from = "", $date_to = "", $type = "", $id_last_event = "", $limit = "0,50")
    {

        //Увеличиваем $date_to на 1 день для выполнения условия сравнения.
        if ($date_to != "") {
            $date_object = new DateTime($date_to);
            $interval = new DateInterval('P1D');
            $date_object->add($interval);
            $date_to = $date_object->format("Y-m-d");
        }

        //Формируем строку условий для запроса выборки новых событий.
        $condition = "1";
        $condition = ($site == "") ? $condition : "$condition AND site = '$site'";
        $condition = ($component == "") ? $condition : "$condition AND component = '$component'";
        $condition = ($date_from == "") ? $condition : "$condition AND event_time > '$date_from'";
        $condition = ($date_to == "") ? $condition : "$condition AND event_time < '$date_to'";
        $condition = ($type == "") ? $condition : "$condition AND type = $type";
        $condition = ($id_last_event == "") ? $condition : "$condition AND id_event > $id_last_event";

//		echo $condition;
//		echo"LIMIT=$limit";
        //Запрос в БД на получение новых событий.
        $result = $this->DB->Select("bs_view_event", array("*"), $condition, "id_event DESC", "NULL", $limit);
        $count = $this->DB->Select("bs_view_event", array("COUNT(*) as `count`"), $condition, "id_event DESC", "NULL", 1);
        $result["count"] = $count["count"];
        return $result;
    }

    /**
     * Функция возвращает список сайтов, отправлявших события
     * @return array Cписок сайтов, отправлявших события
     */
    function getSites()
    {
        return $this->DB->Select("bs_site", array("site"));
    }

    /**
     * Функция возвращает список компонентов, отправлявших события
     * @return array Cписок компонентов, отправлявших события
     */
    function getComponents()
    {
        return $this->DB->Select("bs_component", array("component"));
    }

    /**
     * Функция предназначена для  проверки ограничений доступа.
     * В случае нарушения ограничения функция формирует сообщение типа SEQURITY с описанием и возвращает FALSE
     * Если ни одно из ограничений не нарушено - функция возвращает TRUE
     *
     * @deprecated Отказ от концепции ролей. Рекомендуеться использовать компонент {@link User}
     * @param array $aa массив ролей array(READER, USER, ADMIN), или строка с идентификаторами ролей "0,1,2,5"
     * @param string $file имя файла
     * @param int $line строка для проверки доступа
     * @param string $function функция,  в которой ведется проверка
     * @return boolean Результат проверки
     */
    public function checkAccess($aa, $file = NULL, $line = NULL, $function = NULL)
    {

        $result = TRUE;

        // Если на вход передается строка с идентификаторами возможных ролей, тогда формируем массив
        if (!is_array($aa)) {
            $accepted_role = preg_split("![\s]*[,]+[\s]*!i", $aa);
        } else
            $accepted_role = $aa;

        if (!in_array($this->role, $accepted_role)) {
            $this->addEvent(SEQURITY, "SEQURITY:Попытка получить доступ к запрещенному ресурсу {$this->role}. Функция $function, файл $file, строка $line.");
            $result = FALSE;
        }
        return $result;
    }

    /**
     * Функция предназначена для проверки ограничений переменных.
     * В случае нарушения ограничения функция формирует ошибку с описанием и возвращает FALSE
     * Если ни одно из ограничений не нарушено - функция возвращает TRUE
     *
     * @param array|mixed $param_list Массив параметров или одиночный параметр
     * @param string|array $constraints Строка или массив с ограничениями для каждого из параметров
     * @param string $file Имя файла
     * @param int $line Строка в которой происходит проверка
     * @param string $function Функция в которой происходит проверка
     * @return boolean Результат проверки
     */
    public function checkParams($param_list, $constraints, $file = NULL, $line = NULL, $function = NULL)
    {
        $result = TRUE;

        // Если на вход передается всего один параметр, тогда формируем массив с параметрам
        if (!is_array($param_list)) {
            $params[] = $param_list;
        } else
            $params = $param_list;
        if (is_string($constraints)) { // Если ограничения заданны строкой - разбиваем на массив
            // Преобразовываем все буквы строки с ограничениями в нижний регистр
            $constraints = strtolower($constraints);
            // Разбиваем строку с ограничениями по параметрам
            $constr_array = explode(",", $constraints);
        } else // Преобразовываем все буквы строк с ограничениями в нижний регистр
            $constr_array = array_map(strtolower, $constraints);

        foreach ($constr_array as $key => $value) {
            // Если не существует соответствующего параметра - продолжаем цикл
            if (!array_key_exists($key, $params)) {
//				$this->addEvent(WARNING, "WARNING PARAMS: Отсутствует входной параметр для ограничения №$key.<br> Функция $function, файл $file, строка $line.");
                continue;
            }
            // Для каждого параметра
            $constraint_list = explode("&", $value);
            foreach ($constraint_list as $constraint) {
                $constr = trim($constraint);
                $param = $params[$key];
                // Если найдена открывающая скобка - значит указан допустимый список значений и  анализ проводится в ветке else.
                if (stripos($constr, "(") === false) {
                    switch ($constr) {
                        case "":
                            break;
                        case "not null":
                            if (is_null($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр не может быть NULL.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "not empty":
                            if (empty($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр не может быть EMPTY.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "int":
                            if (!is_int($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть INT.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "int or empty":
                            if (!(empty($param) or is_int($param))) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр может быть INT или NULL.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "numeric":
                            if (!is_numeric($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть INT.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "string":
                            if (!is_string($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть строкой.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "date":
                            if (!preg_match('/^\d{2,4}[\W_]?\d{2}[\W_]?\d{2}$/', $param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть датой.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "array":
                            if (!is_array($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть массивом.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "null or array":
                            if (!(is_array($param) or is_null($param))) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key. Параметр должен быть массивом или NULL.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "file":
                            if (!file_exists($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Файл $param не найден.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        case "dir":
                            if (!is_dir($param)) {
                                $this->addEvent(ERROR, "ERROR_PARAMS:Папка $param не найдена.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                                $result = FALSE;
                            }
                            break;
                        default:
                            $this->addEvent(WARNING, "WARNING PARAMS: Недопустимое значение ограничения $constr.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                            break;
                    }
                } else {
                    // Проверка на нахождение в списке допустимыз хначений.
                    // Раскрываем скобки
                    $constr = preg_replace("![\s]*[\(\)][\s]*!i", "", $constr);
                    // Разбиваем строку на список допустимых значений
                    $enum = preg_split("![\s]*[:]+[\s]*!i", $constr);
                    // Если входной параметр не находится в списке допустимых значений - ошибка.
                    if (!in_array(strtolower($params[$key]), $enum)) {
                        $this->addEvent(ERROR, "ERROR_PARAMS:Недопустимое значение параметра №$key {$params[$key]}. Параметр должен принимать одно из значений $constr.", $this->retvardump($param) . "Функция $function, файл $file, строка $line.");
                        $result = FALSE;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * Возвращает результат вызова функции var_dump с переданными аргументами.
     * @param string ... Произвольное количевтво аргументов.
     * @return string var_dump переданных аргументов
     */
    public function retvardump()
    {
        ob_start();
        $var = func_get_args();
        call_user_func_array('var_dump', $var);
        return ob_get_clean();
    }

    /**
     * Генерирует URL адрес по переданным частям адреса
     * @param string ... Произвольное количевтво частей адреса.
     * @return string URL Адрес
     */
    public function url()
    {
        $arr = array_filter(func_get_args());
        foreach ($arr as &$part) {
            $part = urlencode($part);
        }
        return implode('/', $arr);
    }

    /**
     * Генерирует URL адрес для просмотра объекта компонента
     * @param string $cmp Имя компонента на который генерируеться ссылка
     * @param int $id Идентификатор просматриваемого объекта
     * @param string $slug Текстовый Идентификатор для поисковой оптимизации
     * @return string URL Адрес
     */
    public function urlView($cmp, $id, $slug)
    {
        return $this->url($cmp, 'View', $id, $this->translit($slug));
    }

    /**
     * Приводит строку в вид пригодный для использования в ссылках.
     * Производит транслитерацию и очистку от не буквенно-цыферных символов
     * @param string $str Строка для преобразования
     * @return string Преобразованная строка
     */
    public function translit($str)
    {
        // Убираем тэги
        $str = strip_tags($str);
        //Транслитирируем
        $str = strtr($str, array(
                'А' => 'a', 'Б' => 'b', 'В' => 'v', 'Г' => 'g', 'Ґ' => 'g',
                'Д' => 'd', 'Е' => 'e', 'Є' => 'ye', 'Ё' => 'ye', 'Ж' => 'zh',
                'З' => 'z', 'І' => 'i', 'Ї' => 'yi', 'И' => 'i', 'Й' => 'y',
                'К' => 'k', 'Л' => 'l', 'М' => 'm', 'Н' => 'n', 'О' => 'o',
                'П' => 'p', 'Р' => 'r', 'С' => 's', 'Т' => 't', 'У' => 'u',
                'Ф' => 'f', 'Х' => 'kh', 'Ц' => 'c', 'Ч' => 'ch', 'Ш' => 'sh',
                'Щ' => 'shch', 'Ъ' => '', 'Ы' => 'y', 'Ь' => '', 'Э' => 'e',
                'Ю' => 'yu', 'Я' => 'ya', 'а' => 'a', 'б' => 'b', 'в' => 'v',
                'г' => 'g', 'ґ' => 'g', 'д' => 'd', 'е' => 'e', 'є' => 'ye',
                'ё' => 'ye', 'ж' => 'zh', 'з' => 'z', 'і' => 'i', 'ї' => 'yi',
                'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
                'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's',
                'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'c',
                'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y',
                'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya'
            )
        );
        //Приводим в нижний регистр
        $str = strtolower($str);
        //задаем масив правил для замены
        $trans = array(
            '&\#\d+?;' => '', // Убрать цивровые html сущности
            '&\S+?;' => '', // Убрать символьные html сущности
            '[\s_\.]+' => '-', // Пробельные символы и точки заменить на дефис
            '[^a-z0-9\-]' => '', // Убрать все что осталось кроме букв, цифр и дефиса
            '-+' => '-', // Сократить повторы дефиса
            '-$' => '', // Убрать дефис в конце
            '^-' => '' // -//- в начале
        );
        foreach ($trans as $key => $val) {
            $str = preg_replace("#" . $key . "#i", $val, $str);
        }
        return trim(stripslashes($str));
    }

    /**
     * Переадресует на целевую страницу или на главную, если страница не заданна
     *
     * @param string|array $uri Ссылка на целевую страницу в виде стоки или в виде масива частей ссылки
     * @param string $method Метод переадресации, допустимые значения script, location, refresh
     * @param int $http_response_code Http код возвращаемый серверу при использовании метода location
     */
    public function redirect($uri = '', $method = null, $http_response_code = 302)
    {
        if (is_array($uri))
            $uri = call_user_func_array(array($this, 'url'), $uri);
        if (!preg_match('#^https?://#i', $uri)) {
            $uri = self::$baseUrl . $uri;
        }
        if ($method === null) {
            if ($_POST['isAjax'])
                $method = 'ajax';
            else
                $method = 'location';
        }

        switch ($method) {
            case 'ajax':
                self::$ajaxResult['script'] .= "window.location.href='$uri';";
            case 'script':
                echo "<script>window.location.href='$uri';</script>";
                break;
            case 'refresh':
                header("Refresh:0;url=" . $uri);
                break;
            case 'location':
            default:
                header("Location: " . $uri, TRUE, $http_response_code);
                break;
        }

        exit;
    }

    public
    function runAsync($url, $params)
    {

        foreach ($params as $key => &$val) {
            if (is_array($val)) $val = implode(',', $val);
            $post_params[] = $key . '=' . urlencode($val);
        }
        $post_string = implode('&', $post_params);

        $parts = parse_url("http://" . $_SERVER['HTTP_HOST'] . self::$baseUrl . $url);

        $fp = fsockopen($parts['host'],
            isset($parts['port']) ? $parts['port'] : 80,
            $errno, $errstr, 30);

        if ($fp == 0)
            $this->addEvent(ERROR, "Couldn't open a socket to " . $url . " (" . $errstr . ")");

        $out = "POST " . $parts['path'] . " HTTP/1.1\r\n";
        $out .= "Host: " . $parts['host'] . "\r\n";
        $out .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $out .= "Content-Length: " . strlen($post_string) . "\r\n";
        $out .= "Connection: Close\r\n\r\n";
        if (isset($post_string)) $out .= $post_string;

        fwrite($fp, $out);
        fclose($fp);
    }
}
