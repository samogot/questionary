<form class="login-form email-pas-auth" action="<?php echo $this->url('EmailPasAuth', 'loginProcess'); ?>"
      method="post">
    <label for="email"><span class="lang">Email</span></span></label><br/>
    <input type="text" name="email"/><br/>
    <label for="password"><span class="lang">Пароль</span></label><br/>
    <input type="password" name="password"/><br/>
    <input type="checkbox" name="cookie"/><label for="cookie"><span class="lang">Запомнить</span></label>
    <input type="checkbox" name="ip"/><label for="ip"><span class="lang">Привязать к IP</span></label><br/>
    <input type="submit"/>
</form>
<?php if ($allowRegister): ?>
<a href="<?php echo $this->url('EmailPasAuth', 'Register'); ?>"><span class="lang">Регистрация</span></a>
<?php endif; ?>
