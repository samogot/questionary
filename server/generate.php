<meta charset='utf-8'> 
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

$region = $db->escape_string($_POST['region']);
$city = $db->escape_string($_POST['city']);
$school = $db->escape_string($_POST['school']);
$class = $db->escape_string($_POST['class']);
$sex = $db->escape_string($_POST['sex']);
$gen_count = $db->escape_string($_POST['gen_count']);
$gen_code_pair = $db->escape_string($_POST['gen_code_pair']);
$who = $db->escape_string($_POST['who']);
if($gen_count > 30) $gen_count=30;	

if(isset($_GET['autogen']))
{
	?>
		<form action="generate.php" method="post">
		Для генерації декілька кодів вставте у кожну строку значення region city school class sex розділені символом табўляції<br/>
		<textarea name="data" rows=15 cols=100></textarea>
		<br/>
		<label>
			Пароль 
			<input type="text" name="pass"/>	
		</label><br/>
		<input type="submit" value="Генерувати"/>	
		</form>
        <script src="/android_asset/js/jquery.js"> </script>
        <script type="text/javascript" src="/android_asset/schools.js"></script>
	<?php
	exit;
}
if(!(isset($_POST['pass']) && $region>0 && $city>0 && $school>0 && (($class>0 && $sex>0 && $who!='') || $gen_count==0) || isset($_POST['data'])))
{
	?>
		<form action="generate.php" method="post">
		<p>Вітаємо! Ваш статус  — <b>організатор</b> дослідження в школі, що надає право генерувати коди-паролі учасників, контролювати процес опитування і <a href="client.html">переглядати</a> узагальнені результати школи.</p>
		<p><b>Призначення даної сторінки</b>  — генерація кодів-паролів для опитуваних. Код-пароль має функцію багаторазового доступу до сиситеми опитування та системи отримання власного індивідуального результату. За потребою учасника цей код-пароль може використвуватися в інших модулях  дослідження. Система участі в різних модулях надає учаснику більше інформації про особливості власної готовності до професійного самоздійсненння. Передача кодів-паролів від організатора учаснику має  відбуватися конфіденційно. Не допускайте обміну кодів-паролів між учасниками!</p>
		<p>Генерація кодів-паролів відбувається <b>поступально</b> (у спосіб накопиченнязагального списку). Необхідна кількість кодів-паролів генерується за кожною з вибраних Вами категорій: стать, клас (навчальний клас, педагоги, батьки…).</p>
		<p>Загальний список кодів-паролів утворюється автоматично і стає формою для обліку. Імена в базу не поступають, що гарантує захист  персональної інформації.</p>
		<p><b style="color:red">Всі поля обов’язкові до заповнення!</b></p>
		<label>
			Область
			<select name="region" id="region-select"><option value="0">Виберіть область</option></select>
		</label><br/>
		<label>
	        Населений пункт
	        <select name="city" id="city-select"><option value="0">Виберіть населений пункт</option></select>
		</label><br/>
		<label>
			Навчальний заклад
	        <select name="school" id="school-select"><option value="0">Виберіть навчальний заклад</option></select>
		</label><br/>
		<label>
			Клас
	        <select name="class" id="class-select">
	        	<option value="0">Виберіть клас</option>
				    <option value="21">1-й клас</option>
						<option value="22">2-й клас</option>
						<option value="23">3-й клас</option>
						<option value="24">4-й клас</option>
						<option value="25">5-й клас</option>
						<option value="26">6-й клас</option>
						<option value="27">7-й клас</option>
						<option value="8">8-й клас</option>
	        	<option value="9">9-й клас</option>
	        	<option value="10">10-й клас</option>
	        	<option value="11">11-й клас</option>
	        	<option value="1">Батьки учнів</option>
	        	<option value="2">Педагоги</option>
	        	<option value="31">Педагоги 01-04 класів</option>
	        	<option value="32">Педагоги 05-12 класів</option>
	        </select>
		</label><br/>
		<label>
			Стать
			<select name="sex">
				<option value='1'>Чол.</option>
				<option value='2'>Жін.</option>
			</select>
		</label><br/>
		<label>
			<input type="checkbox" name="gen_code_pair" value="1">
			Генерувати парний код для батьків
		</label><br/>
		<label>
			Кількість кодів
			<input type="number" max="30" name="gen_count"/>	
		</label><br/>
		<label>
			Хто вы 
			<input type="text" name="who"/>	
		</label><br/>
		<label>
			Пароль 
			<input type="text" name="pass"/>	
		</label><br/>
		<input type="submit" value="Генерувати"/>	
		</form>
        <script src="/android_asset/js/jquery.js"> </script>
        <script type="text/javascript" src="/android_asset/schools.js"></script>
	<?php
	exit;
}
else if($_POST['pass']==substr(md5($school),0,6) || $_POST['pass']=='REDACTED_MASTER_PASSWORD')
{
	if(isset($_POST['data'])) {
		$lines_arr = explode("\n", $_POST['data']);
		$who='Авто перегенерація';
		$gen_count = count($lines_arr);
	}
	$codes='0';
	for($i=0;$i<$gen_count;++$i) {
		if(isset($lines_arr))
			list($region, $city, $school, $class, $sex) = explode("\t", $lines_arr[$i]);
		$db->query("insert into reg_all set 
      sex='$sex', 
      region='$region', 
      city='$city', 
      school='$school', 
			class='$class', 
			gen_count='$gen_count', 
      ip='$_SERVER[REMOTE_ADDR]'");
		$insert_id = $db->insert_id;
		$result = $db->query("SELECT id_to_code($insert_id);");
		$code = $result->fetch_array(MYSQLI_NUM)[0];
    $codes .= ",$code";
		if($class>2 && $gen_code_pair) $set_code_pair = ", code_pair=$code + 1";
		$db->query("update reg_all set code='$code' $set_code_pair  where id='$insert_id'");
	}
	if($gen_count>0){
		$sql="select '' as `Ім’я&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;`, code as `Інд. номер`, CASE sex WHEN 1 THEN 'Чол.' WHEN 2 THEN 'Жін.' END as `Стать`, CASE class WHEN 1 THEN 'Батьки' WHEN 2 THEN 'Педагоги' ELSE concat(class,'-й класс') END as `Класс`, code_pair as `Інд. номер батьків`, '' `Статус в родині<br>(Батько/Мати/Опікун тощо)` from reg_all where  "./*(isset($lines_arr)?*/"code in ($codes)"/*:"school='$school'")*/." order by id;";
		$result = $db->query($sql);
		// echo $db->error;
		echo '<table cellspacing="0" cellpadding="5" border="1"><tr>';
		foreach ($result->fetch_fields() as $field)
		    echo "<th>$field->name</th>";
		echo '</tr>';

		while ($row = $result->fetch_array(MYSQLI_NUM)) {
		    echo '<tr>';
		    for ($i = 0; $i < count($row); ++$i)
		        echo "<td>$row[$i]</td>";
		    echo '</tr>';
		}
		echo '</table>';
	}
	echo '<p>Всі згенеровані паролі:</p>';
	$sql="select '' as `Ім’я&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;`, code as `Інд. номер`, CASE sex WHEN 1 THEN 'Чол.' WHEN 2 THEN 'Жін.' END as `Стать`, CASE class WHEN 1 THEN 'Батьки' WHEN 2 THEN 'Педагоги' ELSE concat(class,'-й класс') END as `Класс`, code_pair as `Інд. номер батьків`, '' `Статус в родині<br>(Батько/Мати/Опікун тощо)` from reg_all where  school='$school' and reg_date > DATE_SUB(now(), INTERVAL 6 MONTH) and gen_count is not null order by id;";
	$result = $db->query($sql);
	// echo $db->error;
	echo '<table cellspacing="0" cellpadding="5" border="1"><tr>';
	foreach ($result->fetch_fields() as $field)
	    echo "<th>$field->name</th>";
	echo '</tr>';

	while ($row = $result->fetch_array(MYSQLI_NUM)) {
	    echo '<tr>';
	    for ($i = 0; $i < count($row); ++$i)
	        echo "<td>$row[$i]</td>";
	    echo '</tr>';
	}
	echo '</table>';
	echo "<p class='no-print'><a href='generate.php'>Повернутись</a>. <a href='javascript:print()'>Надрукувати цю сторінку</a></p><style>@media print {.no-print, .no-print * {display: none !important; } }</style>";

	if($gen_count>0){
		$sql="select code as `Інд. номер`, 
			CASE sex WHEN 1 THEN 'Чол.' WHEN 2 THEN 'Жін.' END as `Стать`, 
			CASE class WHEN 1 THEN 'Батьки' WHEN 2 THEN 'Педагоги' ELSE concat(class,'-й класс') END as `Класс`,
			code_pair as `Інд. номер батьків`,
			reg_date as `Дата геренації`,
			gen_by as `Хто генерував`,
			ip as `IP адреса`,
			if(code in ($codes),'Новий','') as `Новий?`
			from reg_all 
			where school='$school' 
			and gen_count is not null 
			order by id;";
		$message="Область: $region, місто: $city, школа: $school - було згенеровано $gen_count нових кодів для класу $class та статі $sex. Генерація відбулася з IP $_SERVER[REMOTE_ADDR], а користувач підписав себе як '$who'";
		$result = $db->query($sql);
		// echo $db->error;
		$message .= '<br><table cellspacing="0" cellpadding="5" border="1"><tr>';
		foreach ($result->fetch_fields() as $field)
		    $message .= "<th>$field->name</th>";
		$message .= '</tr>';

		while ($row = $result->fetch_array(MYSQLI_NUM)) {
		    $message .= '<tr>';
		    for ($i = 0; $i < count($row); ++$i)
		        $message .= "<td>$row[$i]</td>";
		    $message .= '</tr>';
		}
		$message .= '</table>';

		$headers  = 'From: noreply@iris-psy.org.ua' . "\r\n";
		$headers .= 'Reply-To: iris_psy@ukr.net' . "\r\n";
		$headers .= 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";

		mail("grigorovskaya_lv@ukr.net,iris_psy@ukr.net", "Згенеровано нові коди для школи $school", $message, $headers);
		// mail("samogot@gmail.com", "Згенеровано нові коди для школи $school", $message, $headers);
	}
}
else {
	echo "Невірний пароль. <a href='generate.php'>Продовжити</a>";
}
