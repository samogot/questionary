<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-118775467-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-118775467-1');
</script>
<?php

$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';

$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');
//mysql_query("SET NAMES 'utf8'");

$email = $db->escape_string($_POST['email']);
$name = $db->escape_string($_POST['name']);
$age = $db->escape_string($_POST['age']);
$sex = $db->escape_string($_POST['sex']);
$region = $db->escape_string($_POST['region']); 

$db->query("insert into reg(`email`, `name`, `age`, `sex`, `region`) values ('$email','$name','$age','$sex','$region')");
$code = ($db->insert_id + 80025) % 90000;
$code_s = "$code";
$code = $code_s[0].((ord($code_s[1])+ord($code_s[2])+ord($code_s[3])+ord($code_s[4])-48*4+1)%10).substr($code_s,1);
$db->query("update reg set code='$code' where id='$db->insert_id'");
mail($email,'Реєстрація', "Дякуємо, що зареєструвались, ваш код для проходження опитуваня: $code");
echo "Дякуємо, що зареєструвались. Код для проходження опитуваня був надісланий на ваш email. <a href='android_asset'>Продовжити</a>";
