<?php
/**
 * Содержит класс Site
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Класс сайта - обрабатывает все входящие сообщения и в зависимости от механизма связи распределяет их обработку
 *
 * При формировании новой странички используется механизм буфферизации для
 * реализации принципа подключения библиотек "по необходимости".
 * Также используеться буферизация для замены ссылок в сгенерированной страничке
 *
 * @author Александр Громовой
 * @author Иван Найдёнов
 * @version 1.1
 * @modified v1.1 от 08 января 2012 года
 * @package IC-CMS
 * @subpackage Core
 */
class Site extends Viewer
{

    /**
     * Конструктор класса Site.
     * - Заносит обект сайт в компоненты, так как первый вызов идет не через
     * магический метод {@link __get}
     * - Переопределяет версию
     * - Инициализирует компоненты Session и Lang
     */
    public function __construct()
    {
        parent::__construct();
        self::$components['Site'] = $this;
        $this->version = "1.1";
        if (isset($this->Session))
            $this->Session;
        if (isset($this->Lang))
            $this->Lang;
    }

    /**
     * Функция проводит главный разбор событий
     *
     * Порядок проверки действий для обработки события
     * <ol>
     * <li>Публичный метод в с именем e_$evt в компоненте $cmp</li>
     * <li>Вид $evtPage для компонента $cmp загружаеться как страница</li>
     * <li>Вид $evt для компонента $cmp загружаеться как вид</li>
     * <li>Обрабатываеться зарегестрированное глобальное событие из масива
     * {@link $GL_GLOBAL_DISPATCH}</li>
     * <li>Функция Dispatch компонента $cmp (или его родителя если в
     * компоненте отсутствет такая функция)</li>
     * <li>Сообщение о {@link SEQURITY} ошибке</li>
     * </ol>
     *
    //	 * @global array $GL_GLOBAL_DISPATCH
     */
    public function Dispatch()
    {
//		global $GL_GLOBAL_DISPATCH;
        // Проводим разбор входной ссылки $_SERVER['SCRIPT_NAME'] а части $urlParts
        $baseUrl = str_replace('index.php', '', $_SERVER['SCRIPT_NAME']);
        $path_query = preg_replace('@' . $baseUrl . '(.*?)(\?.*)?$@i', '\\1', $_SERVER['REQUEST_URI']);
        $urlParts = explode('/', $path_query);
        $urlParts = array_filter($urlParts);
        self::$baseUrl = $baseUrl;
        self::$jsData['baseUrl'] = $baseUrl;

        if (!isset($urlParts[0]))
            $urlParts[0] = 'Site';
        if (!isset($urlParts[1]))
            $urlParts[1] = 'Main';
        $cmp = $urlParts[0];
        $evt = $urlParts[1];

        foreach ($urlParts as &$part) {
            $part = urldecode($part);
        }

        ob_start();

        if (!isset($this->$cmp)) {
            $this->addEvent(SEQURITY, "Попытка доступа к несуществующему компоненту $cmp");
        } else {
            try {
                $evt_method = 'e_' . $evt;
                // Пробуем запустить функцию 'e_'.$evt из компонента
                if (method_exists($cmp, $evt_method)) {
                    $reflection = new ReflectionMethod($cmp, $evt_method);
                    if (!$reflection->isPublic()) {
                        $this->addEvent(SEQURITY, "Попытка доступа к запрещенной функции $cmp.$evt");
                    } else {
                        call_user_func_array(array(&$this->$cmp, $evt_method), array_slice($urlParts, 2));
                    }
                } // Пробуем загрузить вид $evt
                else if ($this->checkViewExist($evt, $cmp)) {
                    $this->$cmp->loadView($evt, NULL);
                } //			// Проверяем не зарегестрированно ли такое глобальное событе
//			else if (key_exists($evt, $GL_GLOBAL_DISPATCH))
//			{
//				$params = array_diff_key($urlParts, array('evt' => ''));
//				call_user_func_array(array(&$this->$GL_GLOBAL_DISPATCH[$evt], $evt_method), $params);
//			}
                else if (method_exists($cmp, 'Dispatch')) {
                    if ($cmp == 'Site')
                        $this->Base->Dispatch($cmp, $evt, array_slice($urlParts, 2));
                    else
                        $this->$cmp->Dispatch($cmp, $evt, array_slice($urlParts, 2));
                } else {
                    $this->addEvent(SEQURITY, "Попытка доступа к несуществующему событию $evt компонента $cmp");
                }
            } catch (PageExit $e) { // выход из страници в случае отсутствия достпа
            }
            catch (AjaxErrorException $e) {
                self::$ajaxResult['error'] = $e->getMessage();
            }
        }
        $result_page = ob_get_clean();

        if (empty($_POST['isAjax'])) {
            $data['pageContents'] = $result_page;
            ob_start();
            $this->loadView(self::$layout, $data);
            $result_page = ob_get_clean();
            echo $this->linkReplace($result_page, $baseUrl);
        } else {
            if ($result_page) {
                if (!isset(self::$ajaxResult['error']))
                    self::$ajaxResult['error'] = '';
                self::$ajaxResult['error'] .= $result_page;
            }
            self::$ajaxResult['jsData'] = self::$jsData;
            $result = json_encode(self::$ajaxResult);
            echo $this->linkReplace($result, $baseUrl);
        }
    }

    /**
     * Замена ссылок в сгрнерированном коде страници
     *
     * Замена сылок: Добавление $baseUrl в начало href, src и action параметров
     * ЛЮБЫХ html тегов, например a, link (href), img, script (src),
     * form (action), только если ссылка не начинаеться с названия ЛЮБОЙ схемы
     * протокола (внешняя ссылка), например http: https: ftp: mailto: javascript:,
     *  c учетом whitesace`ов и невозможсти срабатываний вне парaметров тега
     * (например переменная в скрипте)
     * - возможно стоит перечислить все разрешенные протоколы, тогда вместо (?!\w+://) будет (?!(https?|ftp|...)://)
     * - возможно стоит перечислить все разрешенные теги, тогда вместо <[^>]+ будет <(a|img|...)[^>]+
     *
     * @param string $html Сгеренрированный код страници
     * @param string $baseUrl Базовая ссылка
     * @return string Код страници с преобразованными ссылками
     */
    private function linkReplace($html, $baseUrl)
    {
        return preg_replace("@(<[^>]+(src|href|action)\s*=\s*['\"])(?!\w+:)@i", '\\1' . $baseUrl, $html);
    }

}

class PageExit extends Exception
{

}

class AjaxErrorException extends Exception
{

}