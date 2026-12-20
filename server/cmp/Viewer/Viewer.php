<?php
/**
 * Содержит класс Viewer
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Класс Viewer обеспечивает единый механизм работы с видами
 *
 * - загрузка видов,
 * - загрузка библиотек css,
 * - загрузка библиотек js.
 * Реализует функции для работы с механизмами
 * каналов связи клиент-сервер.
 *
 * @author Александр Громовой
 * @version 1.0
 * @modified v1.0 от 02 августа 2011 года
 * @package IC-CMS
 * @subpackage Core
 */
class Viewer extends Base
{

    protected static $js_libs = array();
    protected static $css_libs = array();
    protected static $keywords = array();
    public static $pageTitle = '';
    public static $layout = 'defaultLayout';
    var $role_id = ""; // Переменная, хранящая роль пользователя
    protected static $ajaxResult = null;
    protected static $jsData = array();

    /**
     * Проверяет сущевствование вида
     *
     * @param string $viewName Имя вида
     * @param string $component Имя компонента для поторого ведеться проверка
     * @return boolean результат проверки
     */
    function checkViewExist($viewName, $component = NULL)
    {
        if ($component)
            $cmp = $component;
        else
            $cmp = $this->component;
        echo $cmp;
        return file_exists("vw/$cmp/$viewName.php") ||
            file_exists("cmp/$cmp/vw/$viewName.php") ||
            file_exists("cmp/$cmp/test/$viewName.php");
    }

    /**
     * По имени вида подключает файл, содержащий этот вид по имени текущего
     * компонента.
     *
     * Сначала происходит поиск и загрузка вида пользователя, находящегося в
     * папке vw корневой папки сайта.
     *
     * Если пользовательский вид не найден, тогда происходит поиск и загрузка
     * вида из папки vw вызывающего компонента.
     *
     * Если и там файл не найден - тогда формируется событие об ошибке.
     *
     * Перед загрузкой вида входной массив с данными преобразоуется в список
     * переменных имя = значение
     *
     * @param string $viewName имя вида
     * @param array $data ассоциативный массив вида переменная = значение
     * @param type $component Компонент для которого загружаеться вид
     */
    function loadView($viewName, $data = NULL, $component = NULL, $bufferised = false)
    {

        try {
            if ($component)
                $cmp = $component;
            else
                $cmp = $this->component;
            // Проверка прав доступа пользователя к виду
            // Преобразовываем входной ассоциативный массив в список переменных имя = значение
            if (!is_null($data))
                extract($data);
            // Загружaем вид
            ob_start();
            if (file_exists("vw/$cmp/$viewName.php"))
                include("vw/$cmp/$viewName.php");
            else if (file_exists("cmp/$cmp/vw/$viewName.php"))
                include("cmp/$cmp/vw/$viewName.php");
            else if (file_exists("cmp/$cmp/test/$viewName.php"))
                include("cmp/$cmp/test/$viewName.php");
            else {
                $this->addEvent(ERROR, "Файл вида $viewName компонента {$cmp} не найден");
            }
            $text = ob_get_clean();
            // Добавляем идентефикатор вида
            $viewId = "{$cmp}_$viewName" . (isset($data['id']) ? '_' . $data['id'] : '');
            $text = preg_replace('@^(.*?)<(\w+)(([^>]*?)(\s+class=[' . "'" . '"](.*?)[' . "'" . '"])(.*?)|(.*?))>@is', '\\1<\\2 class="vw-file \\6" id="' . $viewId . '" \\4\\7\\8>', $text);

            // выводим или  возвращаем
            if ($bufferised)
                return $text;
            else
                echo $text;
        } catch (ViewExit $e) { // Безопасный выход из вида
        }
    }

    function updateView($viewName, $data = null, $component = null)
    {
        $view = $this->loadView($viewName, $data, $component, true);
        if (empty($_POST['isAjax']))
            echo $view;
        else
            self::$ajaxResult['updatedViews'][] = $view;
    }

    /**
     * Делает то же, что и loadView, только подключает дополнительно header и
     * footer для формирования цельной странички.
     *
     * Сначала происходит поиск и загрузка вида пользователя, находящегося в
     * папке vw корневой папки сайта.
     *
     * Если пользовательский вид не найден, тогда происходит поиск и загрузка
     * вида из папки vw вызывающего компонента.
     *
     * Если и там файл не найден - тогда формируется событие об ошибке.
     *
     * @deprecated
     * @param string $viewName имя вида
     * @param array $data ассоциативный массив вида переменная = значение
     * @param type $component Компонент для которого загружаеться вид
     */
    function loadPage($viewName, $data = NULL, $component = NULL)
    {
        //Запускаем режим буфферизации
        ob_start();
        $this->loadView($viewName, $data, $component);
        // Завершаем режим буфферизации выходных данных и запоминаем результат в переменную $result_page
        $result_page = ob_get_clean();
        // Выводим шапку, тело и фундамен страницы
        $this->Viewer->loadView("header");
        echo $result_page;
        $this->Viewer->loadView("footer");
    }

    /**
     * Функция для загрузки данных из таблицы или вида $table в вид $view
     *
     * Для использования этой функции необходимо, чтобы в представлении $view
     * использовалась переменная-массив, имя которой совпадает с именем вида.
     *
     * Например, вид vw_seans.php должен использовать переменную $vw_seans,
     * в которой хранится массив вида $vw_seans[0]["Столбец1"]
     *
     * @deprecated Отказ от доступа к напрямую к таблице. <b>Функционал
     * необходимо переписать с использованием процедур</b>
     * @param string $table имя таблицы
     * @param array $col_ar массив столбцов
     * @param string $str_condition строка условий в поле WHERE
     * @param string $view имя вида
     */
    public function loadContent($table, $col_ar, $str_condition, $view)
    {

        //Создаем динамически переменную по имени вида и загружаем  в неё результат запроса из базы данных
        $$view = $this->DB->Select($table, $col_ar, $str_condition);
        // Загружаем вид.
        $this->loadView($view);
    }

    /**
     * Функция для подгрузки новых данных из таблицы или вида $table в вид $view
     *
     * @deprecated Отказ от доступа к напрямую к таблице. <b>Функционал
     * необходимо переписать с использованием процедур</b>
     * @param string $table имя таблицы
     * @param array $col_ar массив столбцов
     * @param string $str_condition строка условий в поле WHERE
     * @param string $view имя вида
     * @param int $id_name имя столца, идентифициирующего запись
     * @param int $id_last идентификатор последней записи со стороны клиента
     */
    function loadNewContent($table, $col_ar, $str_condition, $view, $id_name, $id_last)
    {
        if (empty($view))
            return;
        $$view = $this->DB->Select($table, $col_ar, $str_condition);
        // Если есть новые записи - ищем новое максимальное значение  поля id_name и кодируем результат в json-форму.
        if (count($$view) != 0) {
            $max_id = $this->DB->Select($table, array("MAX($id_name) as $id_name"), $str_condition, NULL, NULL, 1);
            //Так как нам необходимо сформировать json массив, выводим данные не клиенту, а сначала в буфер, а потом в переменную $view_result
            ob_start();
            $this->loadView($view);
            $view_result = ob_get_clean();

            echo json_encode(array("id_last" => $max_id[$id_name], "data" => $view_result));
        } // Если новых записей нет- возвращаем пустую структуру.
        else {
            echo json_encode(array("id_last" => 0, "data" => ""));
        }
    }

    /**
     * Функция для подключения файлов Javascript на страничке, где используется текущий вид.
     * - Сначала происходит поиск и загрузка файла, находящегося в папке lib/js корневой папки сайта.
     * - Если файл не найден, тогда происходит поиск и загрузка  файла из папки vw/js корневой папки сайта.
     * - Если файл не найден, тогда происходит поиск и загрузка  файла из папки vw/js вызывающего компонента.
     * - Если и там файл не найден - тогда формируется событие об ошибке.
     * @param type $file Имя файла. Неоходимо передавать без пути к файлу.
     * @return boolean
     */
    public function includeJS($file)
    {

        //Ищем файлы в соответствующих папках
        $lib_name = "";
        if (strstr($file, '//') !== false)
            $lib_name = $file;
        else if (file_exists("lib/js/$file"))
            $lib_name = "lib/js/$file";
        else if (file_exists("vw/js/$file"))
            $lib_name = "vw/js/$file";
        else if (file_exists("cmp/{$this->component}/vw/js/$file"))
            $lib_name = "cmp/{$this->component}/vw/js/$file";
        else {
            $this->addEvent(ERROR, "Javascript файл $file компонента {$this->component} не найден");
            return FALSE;
        }

        // Если имя библиотеки не пустое и не повторяется, добавляем его в массив c именами библиотек
        if (($lib_name != "") and (!in_array($lib_name, self::$js_libs)))
            self::$js_libs[] = $lib_name;

        //Если подключение успешно - возвращаем TRUE
        return TRUE;
    }

    /**
     * Функция для подключения файлов CSS на страничке, где используется текущий вид.
     * - Сначала происходит поиск и загрузка файла, находящегося в папке lib/css корневой папки сайта.
     * - Если файл не найден, тогда происходит поиск и загрузка  файла из папки vw/css корневой папки сайта.
     * - Если файл не найден, тогда происходит поиск и загрузка  файла из папки vw/css вызывающего компонента.
     * - Если и там файл не найден - тогда формируется событие об ошибке.
     * @param type $file Имя файла. Неоходимо передавать без пути к файлу.
     * @return boolean
     */
    public function includeCSS($file)
    {
        //Ищем файлы в соответствующих папках
        $lib_name = "";
//		echo "---------------------------------";
        if (strstr($file, '//') !== false)
            $lib_name = $file;
        else if (file_exists("lib/css/$file"))
            $lib_name = "lib/css/$file";
        else if (file_exists("vw/css/$file"))
            $lib_name = "vw/css/$file";
        else if (file_exists("cmp/{$this->component}/vw/css/$file"))
            $lib_name = "cmp/{$this->component}/vw/css/$file";
        else {
            $this->addEvent(ERROR, "CSS файл $file  компонента {$this->component} не найден");
            return FALSE;
        }

        // Если имя библиотеки не пустое и не повторяется, добавляем его в массив c именами библиотек
        if (($lib_name != "") and (!in_array($lib_name, self::$css_libs)))
            self::$css_libs[] = $lib_name;

        //Если подключение успешно - возвращаем TRUE
        return TRUE;
    }

    /**
     * Функция для добавления ключевых слов к каждому виду
     *
     * Функция разбивает входные слова на отдельные составляющие и сохраняет их в массиве $keywords
     * Например  $keyword_string = "дело, система, успех, счастье"
     *
     * @param string $keyword_string ключевые слова, например "дело, система, успех, счастье"
     */
    public function addKeywords($keyword_string)
    {

        //Удаляем все пробельные символы из строки с ключевыми словами
        $keyword_string = preg_replace("!\s+!s", " ", $keyword_string);

        // Разделяем строку на слова с помощью функции explode и присоединяем новый масив к уже существующим значениям
        self::$keywords = array_merge(self::$keywords, explode(',', $keyword_string));
        // Фильтруем массив, чтобы каждое слово было уникальным
        self::$keywords = array_unique(self::$keywords);
    }

    /**
     * Функция для подключения файлов Javascript в раздел <head> на страничке
     * в виде     <script type="text/javascript" src="FILE.JS"></script>
     */
    public function loadJS()
    {
        foreach (self::$js_libs as $file)
            echo '<script type="text/javascript" src="' . $file . '"></script>' . "\n"; //.chr(10)
    }

    public function loadJsData()
    {
        $data = json_encode(self::$jsData);
        echo "<script>jsData=JSON.parse('$data')</script>";
    }

    /**
     * Функция для подключения файлов CSS в раздел <head> на страничке
     * в виде     <link rel="stylesheet" type="text/css" href="FILE.CSS" />
     */
    public function loadCSS()
    {
//		echo "***************";
        foreach (self::$css_libs as $file)
            echo '<link rel="stylesheet" type="text/css" href="' . $file . '"/>' . "\n"; //.chr(10)
    }

    /**
     * Функция для вывода ключевых слов в раздел <meta name и <meta http-equiv
     */
    public function loadKeywords()
    {
        $keyword_string = implode(", ", self::$keywords);
        echo '<meta name="keywords" content="' . $keyword_string . '">."\n"'; //.chr(10)
        echo '<meta http-equiv="Keywords" content="' . $keyword_string . '">."\n"'; //.chr(10)
    }

    /**
     * Возвращает TRUE, если для роли  $role_id просмотр вида $view запрещен
     * и FALSE в ином случае
     *
     * @deprecated Отказ от концепции фиксированных ролей
     * @param string $view имя вида
     * @param int $role_id роль пользователя
     * @return boolean
     */
    public function isForbiddenViewAccess($view, $role_id)
    {

        $forbidden_views = $this->DB->Select("vw_view_access", array("*"), "view = '$view' and access_view = 1");
        if (count($forbidden_views) != 0) {
            $this->addEvent(SEQURITY, "Попытка открытия запрещенного вида $viewName ролью $role_id. Компонент {$this->component}");
            return TRUE;
        }
        return FALSE;
    }

    /**
     * Функция вывода нужного елемента формы
     * @param string $type тип елемента
     * @param string $name имя елемета
     * @param string|array $value презаданное значение елемента в виде строки
     * или масива для списков с множественным выбором
     * @param string $args дополнительные хтмл аргументы, молжет использоваться для задания класса и т.п.
     * @param array $list список опций для елементов типа select
     * @return void
     */
    public function showInput($type, $name, $value = '', $args = '', $list = array())
    {
        if (!$this->checkParams(func_get_args(), "STRING, STRING,, STRING, null or array", __FILE__, __LINE__, __FUNCTION__))
            return;
        switch ($type) {
            case 'textarea':
                echo "<textarea name='$name' $args>$value</textarea>";
                break;
            case 'select':
                echo "<select name='$name' $args>";
                if (!is_array($value))
                    $value = array($value);
                foreach ($list as $opt) {
                    if (in_array($opt, $value))
                        $selected = 'selected';
                    else
                        $selected = '';
                    echo "<option $selected>$opt</option>";
                }
                echo "</select>";
                break;
            case 'fakelist':
                echo "<div class='fakelist' name='$name'>";
                if (!is_array($value))
                    $values = array($value);
                else
                    $values = $value;
                foreach ($values as $value)
                    $this->showInput('hidden', $name, $value);
                $this->showInput('select', '', array(), 'size=3', $values);
                $this->showInput('button', '', '<-', 'class="add-button"');
                $this->showInput('text', '', '', 'class="add-text"');
                echo '</div>';
                break;
            case 'date':
                $this->includeJS('jquery.js');
                $this->includeJS('jquery-ui.js');
                $this->includeJS('common.js');
                $this->includeCSS('jquery-ui.css');
            default :
                echo "<input type='$type' name='$name' value='$value' $args />";
                break;
        }
    }

}

class ViewExit extends Exception
{

}