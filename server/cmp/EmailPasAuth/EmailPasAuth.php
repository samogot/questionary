<?php
/**
 * Содержит класс EmailPasAuth
 * @package IC-CMS
 * @subpackage User
 */

/**
 * Класс EmailPasAuth отвечает аутентификацию пользователя с помощю эмейла и пароля
 *
 * @requirement {@link User}
 * @requirement {@link Auth}
 * @requirement {@link DBProc}
 * @modified v1.0 от 10 января 2012 года
 * @version 1.0
 * @author Иван Найдёнов
 * @package IC-CMS
 * @subpackage User
 */
class EmailPasAuth extends User implements IAuth
{

    /**
     * Опция, показывает разрешина ли регистрация новых пользователей
     * @var boolean
     */
    public $allowRegister = true;

    /**
     * {@inheritdoc}. Не используеться
     */
    public function serializeToCookies()
    {

    }

    /**
     * {@inheritdoc}. Не используеться
     */
    public function deserializeFromCookies()
    {

    }

    /**
     * Показывает поля для ввода эмейла и пароля
     */
    public function showLoginForm()
    {
        $this->loadView('login_form');
    }

    /**
     * Обработка формы логина
     * @return void
     */
    public function e_loginProcess()
    {
        $email = $_POST['email'];
        $password = $_POST['password'];
        $cookie = $_POST['cookie'] === 'checked';
        $ip = $_POST['ip'] === 'checked';

        $this->DBProc->StartBuffer(array('extC' => true, 'extR' => true));
        // Получаем идентификатор пользователя если правельный логин - пароль. экранирование проходит автоматически
        $this->DBProc->authenticate($email, $password, '@id_user');
        $this->saveUserIp('@id_user'); // Сохраняем ip пользователя
        $this->DBProc->Get('@id_user');
        $id = $this->DBProc->CallBuffer();
        if ($id == null) { // Если идентификатор не получен, значит нет такой пары логин-пароль
            $this->addEvent(ERROR, 'Логин или пароль не верны', print_r($_POST, true));
            return;
        }
        $this->id = $id; // сохраняем айди
        if ($cookie)
            $this->saveToCookies(true); // запоменаем в куки еси заданно
        $this->redirect(getenv("HTTP_REFERER")); // возращаемся на предидущую страницу
    }

    /**
     * Страница формы регестрации
     */
    public function e_Register()
    {
        if ($allowRegister) { // если регестрация разрешина
            $this->loadView('RegisterPage');
        } else
            $this->addEvent(ERROR, "Регистрация запрещена");
    }

    /**
     * Обработка формы регестрации
     */
    public function e_registerProcess()
    {
        if ($allowRegister) { // если регестрация разрешина
            if ($_POST['password'] === $_POST['password_repeat']) { // если пароли совпадают
                $this->DBProc->StartBuffer(array('extC' => true, 'extR' => true));
                $this->DBProc->register_user($_POST['email'], $_POST['password']); // процедура регестрации
                $this->saveUserIp('@id_user'); // сохраняем айпи
                $this->DBProc->Get('@id_user'); // получаем новый айди
                $id = $this->DBProc->CallBuffer();
                if ($id != false) { // если прошло успешно
                    $this->id = $id;
                } else { // иначе - сообщение об ошибке
                    $this->addEvent(ERROR, "Такой email уже зарегестрирован");
                    $this->redirect(getenv("HTTP_REFERER"));
                }
            } else {
                $this->addEvent(ERROR, "Пароли не совпадают");
                $this->redirect(getenv("HTTP_REFERER"));
            }
        } else {
            $this->addEvent(ERROR, "Регистрация запрещена");
            $this->redirect(getenv("HTTP_REFERER"));
        }
    }

}
