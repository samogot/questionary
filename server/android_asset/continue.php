<script type="text/javascript" src="/ga.js"></script>
<?php

$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';

$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');
//mysql_query("SET NAMES 'utf8'");

$code = $db->escape_string($_POST['code']);

if($code>0) {
	$res = $db->query("SELECT id_form, name,
				(select max(cast(replace(substring_index(`key`,'_',1),'quest','') as decimal)) 
				 from frm_questions where id_form = f.id_form) cur,
				(select max(cast(replace(substring_index(`key`,'_',1),'quest','') as decimal)) 
				 from frm_questions inner join frm_forms using(id_form)
	     		 where id_file = f.id_file) max,
				frm_func_get_form_stop_time(id_form) time
				FROM `frm_forms` f 
				left join rsrch_files using (id_file)
				WHERE `id_worker` = '$code'");// and id_device = '$_SERVER[REMOTE_ADDR]'");

	echo "За кодом $code та IP-адресою $_SERVER[REMOTE_ADDR] наявні такі незакінчені анкети:<ul>";
	$any=false;
	while ($row = $res->fetch_array(MYSQLI_NUM)) 
		if($row[2]<$row[3]) {
			$any=true;
			echo "<li>$row[4]: Aнкета $row[1] ($row[2]/$row[3]). <a href=\"/android_asset/run.html#$row[1]/quest$row[2].html#$code#$row[0]\">Продовжити</a></li>";
		}
	echo "</ul>";
	if(!$any)
		echo "<i>Незавершені анкети відсутні</i>";
}
else	echo "<i>Недопустымый код '$code'</i>";