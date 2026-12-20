<?php
/**
 * Содержит класс User
 * @package IC-CMS
 * @subpackage User
 */

/**
 * Класс User отвечает за действия с пользователем
 *
 * Класс реализует возможности
 * - Блокировки доступа к странице
 * - Проверки доступа на выполнение определенных действий
 * - Хранение и получение дополнительной информации о пользвателе
 * - Синхронизация с разными механизмами аутентификации, описанные интерфейсом {@link Auth}
 *
 * @requirement {@link Base}
 * @requirement {@link DBProc}
 * @requirement {@link UnregIPAuth}
 * @requirement {@link Session}
 * @modified v1.0 от 10 января 2012 года
 * @property int $id {@link _sess_id declatation} ID Текущего пользователя
 * @property string $auth {@link _sess_auth declatation} Выбраный класс аутентификации
 * @property array $permissionsCache {@link _sess_permissionsCache declatation} Кэш разрешений
 * @version 1.0
 * @author Иван Найдёнов
 * @package IC-CMS
 * @subpackage User
 */
class User extends Viewer
{

    /**
     * ID Текущего пользователя
     * @abstract Описывает сессионное поле. Прямой доступ запрещен. Используеться классом {@link Session}
     * @name $id
     * @var int
     */
    protected static $_sess_id;

    /**
     * Выбраный класс аутентификации
     * @abstract Описывает сессионное поле. Прямой доступ запрещен. Используеться классом {@link Session}
     * @name $auth
     * @var string
     */
    private static $_sess_auth;

    /**
     * Кэш разрешений
     *
     * Структура масива: <code>array(string $resource$action=>boolean|array(int=>boolean))</code>
     * @abstract Описывает сессионное поле. Прямой доступ запрещен. Используеться классом {@link Session}
     * @var array(string=>boolean|array(int=>boolean))
     */
    //private
    static $_sess_permissionsCache;

    /**
     * Обработчик по умолчанию отсутствия доступа к странице
     * @var function(string,string,int)
     */
    protected $accessDenied;

    /**
     * Конструктор класса
     *
     * Устанавливает текущего пользователя
     */
    public function __construct()
    {
        Base::__construct();
    }

    /**
     * Инициализатор.
     * - Устанавливает метод аутентификации по умолчанию, если не задан
     * - Определяет текущий идентификатор пользователя
     * - Устанавливает реакцию по умолчанию на попытку не авторизированого доступа к виду или станице
     * - Запоменает айди текущего пользователя для последубюего использования в бд
     */
    protected function _init()
    {
        if ($this->auth === null)
            $this->auth = "UnregIPAuth"; // если не задан спопоб авторизации выбираем айпи
        if ($this->id === null) // если пользователь не авторизирован
            if (!$this->tryRestoreFromCookies()) // пробуем авторизировать из куки
                $this->getAuth()->e_loginProcess(); // выполняем авторизацию по айпи
        $this->accessDenied = array($this, 'defaultAccessDenied');
        $this->DBProc->set_current_id_user($this->id);
    }

    /**
     * Возвращает текущий компонент для аутентификации
     * @return IAuth
     */
    function getAuth()
    {
        return $this->{$this->auth};
    }

    /**
     * Возвращает ID пользователя
     * @return int ID пользователя
     */
    public function getIdUser()
    {
        return $this->id;
    }

    /**
     * Функция вызов которой во время логина необходим в каждом компоненте аутентификации для
     *  занесения в базу ip пользователя
     */
    protected function saveUserIp($id = null)
    {
        if ($id === null)
            $id = $this->id;
        $this->DBProc->login_save_ip($id, getenv("REMOTE_ADDR"));
    }

    /**
     * Пробует востановить пользователя сохраненного в куки. Вызываеться при отсутствии сессии
     *
     * Если есть куки - запускает процедуру с входными параметрами cookie_public
     * и текущий ip. Процедура ищет в базе cookie_private сгренерированный с
     * использованием ip, если не находит пробует найти cookie_private без
     * привязки к ip. Процедура возвращает id_user и метод аутентификации.
     *
     * На стороне php вызываеться {@link IAuth::deserializeFromCookies} нужного метода аутентификации
     *
     * @see saveToCookies подробнее описания cookie_public и cookie_private
     * @return boolean Если удалось востановить true, иначе false
     */
    private function tryRestoreFromCookies()
    {
        return false;
    }

    /**
     * Сохраняет пользователя в куки. Вызываеться при логине
     *
     * Запускает процедуру с входными параметрами id_user, ip (или пустая
     * строка если не заданна привязка к ip) и метод аутентификации и получаем на выход значие cookie_public
     *
     * Внутри функция генерирует cookie_public (возвращает) и cookie_private (записывает в базу)
     * и записывает в базу метод аутентификации
     *
     * cookie_public - значение хранящаеся на стороне пользователя.
     * генерируеться как MD5(RAND())
     *
     * cookie_private - значение хранящаеся в базе данных. генерируется как
     * MD5(CONCAT(cookie_private, ip, salt)), где salt - любое значение константное
     * для сайта и не известное пользователю. может храниться в базе данных или
     * задаваться литерально в самой процедуре
     *
     * @param boolean $bindToIp Необходимо ли привязывать сохраненные куки к ip пользователя
     */
    protected function saveToCookies($bindToIp)
    {

    }

    /**
     * Кеширует все разрешения
     */
    private function cachePermissions()
    {
        $cache = $this->DBProc->cache_permissions();
        foreach ($cache as $perm) {
            switch ($perm['value']) {
                case 2:
                    $val = false;
                    break;
                case 1:
                    $val = true;
                    break;
                case 0:
                    $val = array();
                    break;
            }
            $this->permissionsCache[$perm['resource']][$perm['action']] = $val;
        }
    }

    /**
     * Устанавливает полученый ранее кэш разрешений на определенный ресурс
     *
     * @param string $resource Имя ресурса
     * @param array(array(string=>int|boolean)) $cache Двумерный масив
     * вида <code>array(array('id'=>int, string $action=>boolean))</code>
     */
    public function setPermissionResourceCache($resource, $cache)
    {

    }

    /**
     * Проверяет наличие разрешение на выполнение действия $action над ресурсом
     * $resource с идентификатором $id
     *
     * Для порверки беруться данные из кэша. Если кэш не был установлен заранее
     * с помощью {@link setPermissionResourceCache}, то он будетзапрошен из базы данных
     *
     * @param string $resource Название ресурса
     * @param string $action Название действия которое будет производиться с ресурсом
     * @param int $id Идентификатор ресурса. Используеться только при ограничении
     * доступа к некоторым ресурсам
     * @return boolean Если доступ разрешен будет возвращено true. Если доступ
     * запрещен, или разрешен для некоторых ресурсов данного типа, но идентификатор
     * не указан, будет возвращено false
     */
    public function checkAccess($resource, $action, $id = null)
    {
        if ($this->permissionsCache === null) // если нету кэша разрешений - получаем
            $this->cachePermissions();
        $permVal = $this->permissionsCache[$resource][$action];
        if (!is_array($permVal)) // если нет различия для разных айди ресурсов
            return (bool)$permVal; // возвращем значение
        else if ($id === null) // если есть различия, а айди не задан - запрещаем доступ
            return false;
        else if (is_bool($permVal[$id])) // Если в кеше есть значене для текущего айди
            return $permVal[$id]; // возвращем значение
        else {
            // иначе получаем значения из бд
            $this->DBProc->StartBuffer(array('extC' => true, 'extR' => true));
            $this->DBProc->check_permission($resource, $action, $this->id, $id, '@permVal');
            $this->DBProc->Get('@permVal');
            $permVal = $this->DBProc->CallBuffer();
            $this->permissionsCache[$resource][$action][$id] = $permVal; // и кешируем
            return $permVal;
        }
    }

    /**
     * Ограничивает доступ к виду наличием разрешения на выполнение действия
     * $action над ресурсом $resource с идентификатором $id
     *
     * Может быть вызван только внутри вида
     *
     * В случае отсутствия доступа вызывает $function, или если она не заданна,
     * то вызымаеться {@link pageDenied обработчик по умолчанию отсутствия доступа к странице}
     *
     * @param string $resource Название ресурса
     * @param string $action Название действия которое будет производиться с ресурсом
     * @param int $id Идентификатор ресурса. Используеться только при ограничении
     * доступа к некоторым ресурсам
     * @param function(string,string,int) $function Пользовательская функция для
     * обработки запрета доступа к странице. В качестве параметров будут переданы
     * ресурс действие и айди. Если не задано будет выполненa функция по
     * умолчанию {@link pageDenied}
     */
    public function checkViewAccess($resource, $action, $id = null, $function = null)
    {
        if (!$this->checkAccess($resource, $action, $id)) {
            if ($function === null)
                call_user_func($this->accessDenied, $resource, $action, $id);
            else
                call_user_func($function, $resource, $action, $id);
            throw new ViewExit(); // Выход из текущего вида
        }
    }

    /**
     * Ограничивает доступ к странице наличием разрешения на выполнение действия
     * $action над ресурсом $resource с идентификатором $id
     *
     * В случае отсутствия доступа вызывает $function, или если она не заданна,
     * то вызымаеться {@link pageDenied обработчик по умолчанию отсутствия доступа к странице}
     *
     * @param string $resource Название ресурса
     * @param string $action Название действия которое будет производиться с ресурсом
     * @param int $id Идентификатор ресурса. Используеться только при ограничении
     * доступа к некоторым ресурсам
     * @param function(string,string,int) $function Пользовательская функция для
     * обработки запрета доступа к странице. В качестве параметров будут переданы
     * ресурс действие и айди. Если не задано будет выполненa функция по
     * умолчанию {@link pageDenied}
     */
    public function checkPageAccess($resource, $action, $id = null, $function = null)
    {
        if (!$this->checkAccess($resource, $action, $id)) {
            if ($function === null)
                call_user_func($this->accessDenied, $resource, $action, $id);
            else
                call_user_func($function, $resource, $action, $id);
            throw new PageExit(); // Выход из обработки текущей страницы
        }
    }

    private function defaultAccessDenied($resource, $action, $id)
    {
        $message = "Попытка не авторизированного доступа к странице c ограниченым доступом";
        $idnote = $id === null ? '' : "c  id $id";
        $notes = "Отсутсует разрешение на действие $action над рессурсом $resource $idnote для пользователя $this->id";
        $this->addEvent(SEQURITY, $message, $notes);
    }

    /**
     * Событийная функция показывающая страницу профиля пользователя
     *
     * @param int $idUser ID пользователя
     */
    public function e_View($idUser)
    {

    }

    /**
     * Событийная функция показывающая список пользователей
     */
    public function e_List()
    {

    }

    /**
     * Событийная функция показывающая страницу редактирования профиля (своего)
     */
    public function e_Profile()
    {

    }

}