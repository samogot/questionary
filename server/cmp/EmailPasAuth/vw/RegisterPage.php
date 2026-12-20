<form id="register-form" action="<?php echo $this->url('EmailPasAuth', 'registerFinish'); ?>" method="post">
    <label for="email"><span class="lang">Email</span></span></label><br/>
    <input type="text" name="email"/><br/>
    <label for="password"><span class="lang">Пароль</span></label><br/>
    <input type="password" name="password"/><br/>
    <label for="password_repeat"><span class="lang">Повторите пароль</span></label><br/>
    <input type="password" name="password_repeat"/><br/>
    <input type="submit"/>
</form>