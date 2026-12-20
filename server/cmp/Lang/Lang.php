<?php

class Lang extends Base
{

    private static $_sess_l;

    /**
     * Инициализатор, задает текущий язык для использования в бд
     */
    public function _init()
    {
        if ($this->l === null)
            $this->l = 'ru';
        $this->DBProc->set_current_lang($this->l);
        setlocale(LC_ALL, 'rus', 'ru_Ru', 'ru_RU', 'ru', 'RU', 'russian');
    }

}