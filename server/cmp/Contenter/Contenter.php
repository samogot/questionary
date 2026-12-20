<?php
/**
 * Содержит класс Contenter
 * @package IC-CMS
 * @subpackage Core
 */

/**
 * Класс Contenter отвечает за весь функционал связанный с редактированием на
 * лету и возможными другими функциями контентных компонентов
 *
 * Класс реализует возможности
 * - Базовый класс для всех генерируемых контентных компонентов
 * - Реализует функционал для редактирования на лету
 * - Кеширует таблици и поля из БД для текущего компонента
 *
 * @requirement {@link Viewer}
 * @requirement {@link DBProc}
 * @modified v1.0 от 26 января 2012 года
 * @property array $cellIdCache {@link _sess_cellIdCache declatation} Кэш айди ячеек
 * @version 1.0
 * @author Иван Найдёнов
 * @package IC-CMS
 * @subpackage Core
 */
class Contenter extends Viewer
{

    /**
     * Кэш айди ячеек
     *
     * Структура масива: <code>array(array(string $type, string $tableName, string $fieldName, int $rowId, string $resource))</code>
     * @abstract Описывает сессионное поле. Прямой доступ запрещен. Используеться классом {@link Session}
     * @var array
     */
    private static $_sess_cellIdCache;

    protected function __construct()
    {
        parent::__construct();
        $this->includeJS('jquery.js');
        $this->includeJS('jquery.hotkeys.js');
        $this->includeJS('jquery.autoresize.js');
        $this->includeJS('mDOMupdate.js');
        $this->includeJS('viewer.js');
        $this->includeJS('contenter.js');
        $this->includeCSS('contenter.css');
    }

    /**
     * Инициализатор.
     * - Переопределяет БД префикс на более читаемый
     */
    public function _init()
    {
        $this->dbprefix = 'contntr'; //cntntr
        if ($this->cellIdCache === null)
            $this->cellIdCache = array();
    }

    private function findCacheKey($param_array)
    {
        if ($this->cellIdCache === null)
            return null;
        foreach ($this->cellIdCache as $key => $var)
            if ($var[0] == $param_array[0] && $var[1] == $param_array[1] && $var[2] == $param_array[2])
                return $key;
        return null;
    }

    private function getCacheId($param_array, $rowId)
    {

//		var_dump($param_array, $this->cellIdCache);
        // если параметры еще не кешированы - сохраняем
        $key = $this->findCacheKey($param_array);
        if ($key === null) {
            $this->cellIdCache[] = $param_array;
            $key = $this->findCacheKey($param_array);
        } else
            $this->cellIdCache[$key] = $param_array;
        // получаем айди ячейки используя айди в кеше
        return 'cell' . $key . '_' . $rowId;
    }

    private function getParamsById($cellId)
    {
        list($cacheId, $rowId) = explode('_', substr($cellId, 4));
        if (isset($this->cellIdCache[$cacheId]))
            return array($this->cellIdCache[$cacheId], $rowId);
        else
            return false;
    }

    /**
     * Функция для отрисовки ячеек для отображения/редактирования на лету
     *
     * @param string $type тип требуемой ячейки
     * @param string|array $tableName имя таблици содержащей ячейку
     * @param string|array $fieldName имя поля (столбца) содержащего ячейку.
     * @param int $rowId идентификатор сторки содержащей ячейку
     * @param string|array $value отображаемое значение. Если не заданно будет получено из БД
     * @param string $resource имя ресурса доступа, разрешение на редактирование который
     * требуеться для изменения значения поля
     */
    protected function Input($type, $tableName, $fieldName = null, $rowId = NULL, $value = NULL, $extraIn = array())
    {
        $default = array(
            'resource' => $this->component,
            'action' => $type === 'add' ? 'New' : $type === 'delete' ? 'Delete' : 'Edit',
            'resourceRowId' => $rowId,
            'phpOnChange' => null,
            'phpInstedChange' => null,
            'jsOnChange' => '',
            'valueList' => null,
            'valueListDB' => null
        );
        $extra = array_merge($default, $extraIn);
        $extra['type'] = $type;
        $extra['tableName'] = $tableName;
        $extra['fieldName'] = $fieldName;
        $extra['rowId'] = $rowId;
        if (is_string($extra['phpOnChange']))
            $extra['phpOnChange'] = array($this, $extra['phpOnChange']);
        if (is_string($extra['phpInstedChange']))
            $extra['phpInstedChange'] = array($this, $extra['phpInstedChange']);
        // получаем айди ячейки используя айди в кеше
        $id = $this->getCacheId(array($type, $tableName, $fieldName, $extra), $rowId);
        if ($value === NULL && !empty($tableName) && !empty($fieldName) && !empty($rowId)) {
            $this->DBProc->StartBuffer(array('extC' => true, 'extR' => true));
            $this->DBProc->get_cell($tableName, $fieldName, $rowId, '@value');
            $this->DBProc->Get('value');
            $value = $this->DBProc->CallBuffer();
        }
        switch ($type) {
            case 'combobox':
                if ($extra['valueList'] === null && is_array($extra['valueListDB'])) {
                    $extra['valueList'] = $this->listField($extra['valueListDB'][0], $extra['valueListDB'][1]);
                }
                $selected = $value;
                foreach ($extra['valueList'] as $var)
                    if ($var['id'] == $selected)
                        $value = $var['v'];
                self::$jsData['input'][$id]['selected'] = $selected;
                self::$jsData['input'][$id]['valueList'] = $extra['valueList'];
                $class = 'valuable';
                break;
            case 'date':
                $this->includeCSS('jquery-ui.css');
                $this->includeJS('jquery-ui.js');
                $class = 'valuable';
                break;
            case 'color':
                $this->includeJS('mColorPicker.js');
                $class = 'valuable';
                break;
            case 'text':
            case 'textarea':
            case 'ckedit':
                $class = 'valuable';
                break;
            case 'add':
            case 'delete':
                $value = null;
                $class = 'button';
                break;
        }
        self::$jsData['input'][$id]['type'] = $type;
        $this->includeJS("contntr/$type.js");
        $access = $this->User->checkAccess($extra['resource'], $extra['action'], $extra['resourceRowId']);
        if (empty($value))
            $value = '&nbsp;';
        echo "<span";
        if ($access)
            echo " id='$id' class='contenter-input $type $class'";
        echo ">$value</span>";
    }

    /**
     * Отображает переключатель режима редактирования/просмотра с редактированием
     */
    protected function showEditModeSwitcher()
    {
        $this->loadView('edit_mode_switcher', NULL, 'Contenter');
    }

    /**
     *
     *
     * @param type $tableName
     * @param type $fieldName
     * @return type
     */
    protected function listField($tableName, $fieldName)
    {
        return $this->DBProc->select($tableName, $fieldName, null);
    }

    /**
     * Событийная функция обработки изменения значения ячейки на лету
     *
     * @param string $cell_id айди ячейки
     * @return void
     */
    public function e_editCell($cell_id)
    {
        $params = $this->getParamsById($cell_id);
//			throw new AjaxErrorException('Test');
        if ($params === false) {
            echo $cell_id;
            throw new AjaxErrorException('Не найдена ячейка для редактирования. Попробуйте обновить страницу. Не забудьте скопировать измененный текст, если он ценен');
        }
        list(list($type, $tableName, $fieldName, $extra), $rowId) = $params;
        if (isset($_POST['value']))
            $extra['value'] = $value = htmlspecialchars_decode($_POST['value']);
        self::$ajaxResult['script'] = $extra['jsOnChange'];
        if ($extra['phpInstedChange'] !== null)
            call_user_func($extra['phpInstedChange'], $extra);
        else {
            switch ($type) {
                case 'add':
                    if (!$this->User->checkAccess($extra['resource'], $extra['action'], $extra['resourceRowId']))
                        throw new AjaxErrorException('У вас нету права на выполнение этого действия');
                    self::$ajaxResult['newRowId'] = $this->DBProc->O(array('extR' => true, 'extC' => true))->create_row($tableName, $fieldName, $rowId);
                    break;
                case 'delete':
                    if (!$this->User->checkAccess($extra['resource'], $extra['action'], $extra['resourceRowId']))
                        throw new AjaxErrorException('У вас нету права на выполнение этого действия');
                    $this->DBProc->delete_row($tableName, $rowId);
                    break;
                default:
                    if (isset($this->$type) && method_exists($type, computeChange))
                        $this->$type->computeChange($extra);
                    else {
                        if (!$this->User->checkAccess($extra['resource'], $extra['action'], $extra['resourceRowId']))
                            throw new AjaxErrorException('У вас нету права на выполнение этого действия');
                        $this->DBProc->set_cell($tableName, $fieldName, $rowId, $value);
                        ob_start();
                        $this->Input($type, $tableName, $fieldName, $rowId, $value, $extra);
                        self::$ajaxResult['updatedViews'][] = ob_get_clean();
                        break;
                    }
                    break;
            }
            if ($extra['phpOnChange'] !== null)
                call_user_func($extra['phpOnChange'], $extra);
        }
    }

}