<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-118775467-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-118775467-1');
</script>
<?php
//if ($_GET['secure'] !== 'REDACTED_MASTER_PASSWORD') exit;

require_once "vendor/autoload.php";
use HJSON\HJSONParser;
use HJSON\HJSONStringifier;

$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';
$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');

function genSQL($quest, $param) {
	global $ind_where;
	global $bulletin_id;
	$sql = '';
	$input = $quest['input'] ? "_input$quest[input]" : '';
	$suffix = $quest['transform_suffix'] ? "\$\$$quest[transform_suffix]" : '';
	switch($quest['type']) {
		case 'one':
			if($param)
				$sql = "SELECT $param, quest$quest[num]$input$suffix, round(count(id_form) * 100
						/ (SELECT count(*) FROM `bulletin_data_$bulletin_id` WHERE $param = p.$param AND quest$quest[num]$input$suffix IS NOT NULL), 2)
						FROM (SELECT DISTINCT $param FROM `bulletin_data_$bulletin_id`) p
						  CROSS JOIN (SELECT DISTINCT quest$quest[num]$input$suffix FROM `bulletin_data_$bulletin_id`) q
						  LEFT JOIN `bulletin_data_$bulletin_id` d USING ($param, quest$quest[num]$input$suffix)
						WHERE quest$quest[num]$input$suffix IS NOT NULL AND $param IS NOT NULL
						GROUP BY $param, quest$quest[num]$input$suffix ";
			else
				$sql = "SELECT 0, quest$quest[num]$input$suffix, round(count(id_form) * 100
						/ (SELECT count(*) FROM `bulletin_data_$bulletin_id` WHERE quest$quest[num]$input$suffix IS NOT NULL), 2)
						FROM `bulletin_data_$bulletin_id`
						WHERE quest$quest[num]$input$suffix IS NOT NULL
						GROUP BY quest$quest[num]$input$suffix ";
			if($ind_where)
				$sql.= "UNION
						SELECT -1, quest$quest[num]$input$suffix, round(count(id_form) * 100
						/ (SELECT count(*) FROM `bulletin_data_$bulletin_id` WHERE quest$quest[num]$input$suffix IS NOT NULL AND $ind_where), 2)
						FROM `bulletin_data_$bulletin_id`
						WHERE quest$quest[num]$input$suffix IS NOT NULL
						AND $ind_where
						GROUP BY quest$quest[num]$input$suffix";
			break;
		case 'multi':
			for($i = 1; $i <= $quest['count']; ++$i) {
				if($param)
					$sql.= "SELECT $param, $i, round(count(quest$quest[num]_answ$i$suffix) / count(*) * 100, 2)
							FROM `bulletin_data_$bulletin_id`
							WHERE $param IS NOT NULL
							GROUP BY $param
							UNION ";
				else
					$sql.= "SELECT 0, $i, round(count(quest$quest[num]_answ$i$suffix) / count(*) * 100, 2)
							FROM `bulletin_data_$bulletin_id`
							UNION ";
				if($ind_where)
					$sql.= "SELECT -1, $i, round(count(quest$quest[num]_answ$i$suffix) / count(*) * 100, 2)
							FROM `bulletin_data_$bulletin_id`
							WHERE $ind_where
							UNION ";
			}
			$sql = substr($sql, 0, -6);
			break;
		case 'avg':
		case 'pct':
			if(is_array($quest['num'])) {
				$nums=$quest['num'];
				// if(!isset($quest['num'][0]))
				// 	$nums=array_keys($quest['num']);
			} else {
				$nums=range($quest['num'], $quest['count'] + $quest['num'] - 1);
			}
			for($i = 0; $i < count($nums); ++$i) {
				if($param)
					$sql.= "SELECT $param, $i + 1, round(avg(quest$nums[$i]$input$suffix), 2)
							FROM `bulletin_data_$bulletin_id`
							WHERE $param IS NOT NULL
							GROUP BY $param
							UNION ";
				else
					$sql.= "SELECT 0, $i + 1, round(avg(quest$nums[$i]$input$suffix), 2)
							FROM `bulletin_data_$bulletin_id`
							UNION ";
				if($ind_where)
					$sql.= "SELECT -1, $i + 1, round(avg(quest$nums[$i]$input$suffix), 2)
							FROM `bulletin_data_$bulletin_id`
							WHERE $ind_where
							UNION ";
			}
			$sql = substr($sql, 0, -6);
			break;
		case '1d':
			if(is_array($quest['num'])) {
				$nums=$quest['num'];
				// if(!isset($quest['num'][0]))
				// 	$nums=array_keys($quest['num']);
			} else {
				$nums=range($quest['num'], $quest['count'] + $quest['num'] - 1);
			}
			for($i = 0; $i < count($nums); ++$i) {
				$sql.= "SELECT quest$nums[$i]$input$suffix, $i + 1, round(count(id_form) * 100
						/ (SELECT count(*) FROM `bulletin_data_$bulletin_id` WHERE quest$nums[$i]$input$suffix IS NOT NULL), 2)
						FROM `bulletin_data_$bulletin_id`
						WHERE quest$nums[$i]$input$suffix IS NOT NULL
						GROUP BY quest$nums[$i]$input$suffix
						UNION ";
			}
			$sql = substr($sql, 0, -6);
			break;
	}
	return $sql;
}

function showTable($db, $quest, $param) {
	$sql = genSQL($quest, $param['name']);
	$result = query_or_die($db, $sql, [$quest, $param]);
	echo $db->error;
	$table = array();
	$vars = $param['vars'];
	global $ind_title;
	if($ind_title) {
		if($vars) $vars[-1] = $ind_title;
		else $vars = array(0 => 'Україна', -1 => $ind_title);
	}
	if($quest['type']=='1d') {
		$vars = $quest['params'];
	}
	if($vars) {
		$data_map = array();
		while ($dbrow = $result->fetch_array(MYSQLI_NUM))
			$data_map[$dbrow[1]][$dbrow[0]] = $dbrow[2];
		foreach ($data_map as $map_row) {
			if($ind_title && !$map_row[-1]) $map_row[-1] = '0.00';
			$row = array(array('d' => '&nbsp;', 't' => 'h'));
			foreach ($map_row as $p_key=>$_) {
				$f = array();
				$f['d'] = $vars[$p_key] ?: $p_key;
				$f['t'] = 'h';
				$row[] = $f;
			}
			$table[] = $row;
			break;
		}
		foreach ($data_map as $q_key=>$map_row) {
			if($ind_title && !$map_row[-1]) $map_row[-1] = '0.00';
			$row = array(array('d' => $quest['vars'][$q_key] ?: $q_key, 't' => 'h'));
			foreach ($map_row as $map_field) {
				$f = array();
				$f['d'] = $map_field;
				$f['t'] = 'd';
				$row[] = $f;
			}
			$table[] = $row;
		}
	}
	else {
		while ($dbrow = $result->fetch_array(MYSQLI_NUM)) {
			$row = array();
			$row[0]['d'] = $quest['vars'][$dbrow[1]] ?: $dbrow[1];
			$row[1]['d'] = $dbrow[2];
			$row[0]['t'] = 'h';
			$row[1]['t'] = 'd';
			$table[] = $row;
		}
	}

	echo "<table cellspacing=0 cellpadding=5 border=1>";
	foreach ($table as $row) {
		echo '<tr>';
		foreach ($row as $field) {
		    echo "<t$field[t]>$field[d]</t$field[t]>";
		}
		echo '</tr>';
	}
	echo '</table>';
	// if($quest['type']=='1d') {print_r($data_map);}
}

function convertOldTransform($transform) {
	if(!$transform) {
		return '$$$';
	}
	if(is_array($transform)) {
		if(!$transform[0])
			$transform[0]='$$';
		$res = '';
		for($i = 1; $i < count($transform); ++$i)
			if($transform[$i] === true) $res .= '$'.$transform[0];
			else $res .= $transform[$i];
		return $res;
	}
	return $transform;
}

function replaceTransform(&$array, $key, $param) {
	$old = $array[$key] ?: '$$$';
	$new = convertOldTransform($param);
	if($new!=='$$$')
		$array[$key] = $new;
	else
		$array[$key] = $old;
}

function positiveValuesTransform($values) {
	foreach($values as &$value) {
		$value .= '=$$$';
	}
	unset($value);
	$res = implode(' or ', $values);
	// $res = "IF($res,100,0)";
	$res = "($res)*100";
	return $res;
}

function query_or_die($db, $sql, $data = null) {
	$res = $db->query($sql);
	if(!$res)
		die('<xmp>' . print_r(array('error' => $db->error, 'sql' => $sql, 'data' => $data), true));
	return $res;
}

function prepareData($db, $quests, $params, $file_where, $last_quest) {
	global $bulletin_id;
	$keys = array();
	$keys_extra_types = array();
	$keys["quest0_school"] = '$$$';
	$keys["quest0_city"] = '$$$';
	$keys["quest0_region"] = '$$$';
	$indexes = array('id_worker','quest0_school','quest0_city','quest0_region');
	foreach($params as $param)
		if($param['name']){
			replaceTransform($keys, "$param[name]", $param['transform']);
			$indexes[] = "$param[name]";
		}
	foreach($quests as $quest) {
		$input = $quest['input'] ? "_input$quest[input]" : '';
		$suffix = $quest['transform_suffix'] ? "\$\$$quest[transform_suffix]" : '';
		switch($quest['type']) {
			case 'sql':
			case 'data':
			case 'one':
				replaceTransform($keys, "quest$quest[num]$input$suffix", $quest['transform']);
				if(array_key_exists('datatype', $quest)) {
					$keys_extra_types["quest$quest[num]$input$suffix"] = $quest['datatype'];
				}
				break;
			case 'multi':
				for($i = 1; $i <= $quest['count']; ++$i) {
					replaceTransform($keys, "quest$quest[num]_answ$i$suffix", $quest['transform']);
					$keys_extra_types["quest$quest[num]_answ$i$suffix"] = 'TINYINT';
				}
				break;
			case 'avg':
			case 'pct':
			case '1d':
				if(is_array($quest['num'])) {
					$nums=$quest['num'];
				} else {
					$nums=range($quest['num'], $quest['count'] + $quest['num'] - 1);
				}
				// if(is_array($quest['num'])) {
				// 	$nums_values=array_fill_keys($quest['num'], $quest['values']);
				// 	if(!isset($quest['num'][0]))
				// 		$nums_values=$quest['num'];
				// } else {
				// 	$nums_values=array_fill_keys(
				// 		range($quest['num'], $quest['count'] + $quest['num'] - 1), $quest['values']);
				// }
				foreach($nums as $i) {
					if($quest['type'] == 'pct') {
						$transform = $quest['transform'] ?: positiveValuesTransform($quest['values']);
					} else {
						$transform = $quest['transform'];
					}
					replaceTransform($keys, "quest$i$input$suffix", $transform);
				}
				break;
		}
	}

	$sql = "DROP TABLE IF EXISTS `bulletin_data_$bulletin_id`;";
	query_or_die($db, $sql);

	$sql = "CREATE TABLE `bulletin_data_$bulletin_id` (id_form INT KEY, id_worker INT";
	foreach($keys as $k=>$_)
		$sql.= ", $k ".($keys_extra_types[$k]?:'INT');
	foreach($indexes as $index)
			$sql.= ", INDEX ($index)";
	$sql.= ") ENGINE=MyISAM;";
	query_or_die($db, $sql);


	$sql = "SELECT count(*) 
			FROM frm_forms f
	  		WHERE $file_where 
	  		AND EXISTS (SELECT 1 FROM `frm_questions` WHERE `key` = '$last_quest' AND f.`id_form` = `id_form`)";
	$result = query_or_die($db, $sql);
	$dbrow = $result->fetch_array(MYSQLI_NUM);
	$count = $dbrow[0];

	$sql = "INSERT INTO `bulletin_data_$bulletin_id` SELECT `id_form`, id_worker";
	foreach($keys as $k=>$v){
		$template = function ($subst) { 
			$value = "(SELECT `value` FROM frm_questions 
					WHERE `key` = '$subst' AND f.id_form = id_form AND `value` != '' 
					ORDER BY `time` DESC LIMIT 1)"; 
			switch ($subst) {
				case 'quest0_school':
					$value = "COALESCE($value, (SELECT `school` FROM `reg2` WHERE code = f.id_worker LIMIT 1))";
					break;
				case 'quest0_city':
					$value = "COALESCE($value, (SELECT `city` FROM `reg2` WHERE code = f.id_worker LIMIT 1))";
					break;
				case 'quest0_region':
					$value = "COALESCE($value, (SELECT `region` FROM `reg2` WHERE code = f.id_worker LIMIT 1))";
					break;
			}
			return $value;
		};
		$orig_k = preg_replace('/\$\$.*?$/', '', $k);
		// var_dump($k);
		// var_dump($orig_k);
		// var_dump($v);
		$v = preg_replace('/(?<!\$)\$\$\$(?!\$)/', $template($orig_k), $v);
		// var_dump($v);
		$v = preg_replace_callback('/(?<!\$)\$(\??)(\w+)/', 
			function ($m) use ($template) {
				$res = $template($m[2]);
				if($m[1])
					return "COALESCE($res,0)";
				return $res;
			}, $v);
		// var_dump($v);
		$v = str_replace('$$', '$', $v);
		// var_dump($v);
		$sql.= ",\n($v) as `$k`";
	}
	$sql.= "\nFROM frm_forms f
	  		WHERE $file_where 
	  		AND EXISTS (SELECT 1 FROM `frm_questions` WHERE `key` = '$last_quest' AND f.`id_form` = `id_form`)\n";
	// print('<xmp>'.$sql);
	for($i = 0; $i < $count; $i += 500){
		$batch_sql = $sql . "LIMIT $i, 500";
		query_or_die($db, $batch_sql);
	}

	foreach($quests as $quest) {
		if($quest['sql']) {
			$sql = "UPDATE `bulletin_data_$bulletin_id`
			  		SET `quest$quest[num]` = ($quest[sql])";
			query_or_die($db, $sql, $quest);
		}
	}

	
}

function includeStatic($bulletin_id, $type) {
	if(file_exists("android_asset/${bulletin_id}/bulletin_${type}.html"))
		include("android_asset/${bulletin_id}/bulletin_${type}.html");
	else if(file_exists("bulletin_${bulletin_id}_${type}.html"))
		include("bulletin_${bulletin_id}_${type}.html");
	else if($type != "ref" && file_exists("android_asset/${bulletin_id}/bulletin.html"))
		include("android_asset/${bulletin_id}/bulletin.html");
	else if($type != "ref" && file_exists("bulletin_${bulletin_id}.html"))
		include("bulletin_${bulletin_id}.html");
	else if(file_exists("bulletin_${type}.html"))
		include("bulletin_${type}.html");
}

function loadHjsonFile($hjson_name) {
	$parser = new HJSONParser();
	$obj = $parser->parse(file_get_contents($hjson_name), array('assoc' => true));
	return array($obj['quests'], $obj['params'], $obj['file_where'], $obj['last_quest']);
}

function writeHjsonFile($filename, $quests, $params, $file_where, $last_quest) {
	$stringifier = new HJSONStringifier();
  $text = $stringifier->stringify(array('quests' => $quests, 'params' => $params, 'file_where' => $file_where, 'last_quest' => $last_quest), array('bracesSameLine' => true, 'emitRootBraces' => true));
  file_put_contents($filename, $text);
}

$bulletin_id = $db->escape_string($_GET['bulletin_id']);
$ind_code = $db->escape_string($_GET['ind_code']);
$ind_type = $db->escape_string($_GET['ind_type']);
$pass = $_GET['pass'];

switch($bulletin_id) {
	case '0': $bulletin_id = 'prest14_ukr'; break;
	case '1': $bulletin_id = 'nrk_ukr'; break;
	case '2': $bulletin_id = 'test_selfregulation_ukr'; break;
	case '3': $bulletin_id = 'media18_ukr'; break;
	case '4': $bulletin_id = 'media20_ukr_uv'; break;
	case '5': $bulletin_id = 'media20_ukr_b'; break;
	case '6': $bulletin_id = 'media21_ukr_vd'; break;
	case '7': $bulletin_id = '2022exam_po'; break;
	case '8': $bulletin_id = '2022exam_PA'; break;
	case '9': $bulletin_id = '2023exam_pk'; break;
	case '10': $bulletin_id = '2023exam_pv'; break;
	case '11': $bulletin_id = '2023exam_kp'; break;
	case '12': $bulletin_id = '2023exam_mv'; break;
	case '13': $bulletin_id = '2024_foto_sam'; break;
	case '14': $bulletin_id = '2024_foto_sam/en'; break;
	case '15': $bulletin_id = '2024_tdmttw'; break;
	case '16': $bulletin_id = '2024_mvdt'; break;
	case '17': $bulletin_id = '2024_ctdmtd8-10'; break;
	case '18': $bulletin_id = '2024_atdmt12-17'; break;
	case '19': $bulletin_id = '2024_media_lv_ukr'; break;
	case '20': $bulletin_id = '2024_exam_pk'; break;
}

$ind_where = '';
$ind_title = '';
switch($ind_type) {
	case 'self':
		if(strlen($ind_code) == 6 && is_numeric($ind_code) && is_int($ind_code * 1) && $ind_code != '000000') {
			$ind_where = "id_worker = '$ind_code'";
			$ind_title = "Я $ind_code";
		}
		else {
			echo 'Неправильний індивідуальний номер.<br><a href="bulletin.html">Повернутись назад</a>';
			exit;
		}
		includeStatic($bulletin_id, 'self');
		break;
	case 'school':
		if($pass === substr(md5($ind_code), 0, 6) || $pass === 'REDACTED_MASTER_PASSWORD') {
			$ind_where = "quest0_school = '$ind_code'";
			$ind_title = "Моя школа $ind_code";
		}
		else {
			echo 'Неправильний пароль. Зверніться до <a href="mailto:zapyt_parolya@profprestige.org.ua">керівника дослідження</a> або виберіть інший тип перегляду. <br><a href="bulletin.html">Повернутись назад</a>';
			exit;
		}
		includeStatic($bulletin_id, 'school');
		break;
	case 'city':
		if($pass === substr(md5($ind_code . 'city'), 0, 6) || $pass === 'REDACTED_MASTER_PASSWORD') {
			$ind_where = "quest0_city = '$ind_code'";
			$ind_title = "Мій нас. пункт $ind_code";
		}
		else {
			echo 'Неправильний пароль. Зверніться до <a href="mailto:zapyt_parolya@profprestige.org.ua">керівника дослідження</a> або виберіть інший тип перегляду. <br><a href="bulletin.html">Повернутись назад</a>';
			exit;
		}
		includeStatic($bulletin_id, 'city');
		break;
	case 'region':
		if($pass === substr(md5($ind_code . 'region'), 0, 6) || $pass === 'REDACTED_MASTER_PASSWORD') {
			$ind_where = "quest0_region = '$ind_code'";
			$ind_title = "Моя область $ind_code";
		}
		else {
			echo 'Неправильний пароль. Зверніться до <a href="mailto:zapyt_parolya@profprestige.org.ua">керівника дослідження</a> або виберіть інший тип перегляду. <br><a href="bulletin.html">Повернутись назад</a>';
			exit;
		}
		includeStatic($bulletin_id, 'region');
		break;
	default:
		includeStatic($bulletin_id, 'all');
		break;
}

if (is_numeric($bulletin_id)) {
	$hjson_name = 'bulletin_'.$bulletin_id.'.hjson';
} else {
	$hjson_name = "android_asset/${bulletin_id}/bulletin.hjson";
}
if(file_exists($hjson_name)) {
	list($quests, $params, $file_where, $last_quest) = loadHjsonFile($hjson_name);
} else {
	echo 'Немає такого бюлетня.<br><a href="bulletin.html">Повернутись назад</a>';
	exit;
}

if(isset($_GET['recalc']))
	prepareData($db, $quests, $params, $file_where, $last_quest);


foreach($quests as $quest) {
	if($quest['type']=='data') continue;
	echo "<h2>$quest[text]</h2>";
	echo "<div class='extra_html'>$quest[extra_html]</div>";
	foreach($params as $param) {
		echo "<h3>$param[text]</h3>";
		showTable($db, $quest, $param);
		if($quest['type']=='1d') break;
	}
}
includeStatic($bulletin_id, 'ref');
?>
<script src="/android_asset/js/jquery.js"> </script>
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.5.0/css/font-awesome.min.css">
<script>
	$('h2').prepend('<i class="fa fa-minus-square-o"> </i> ').click(function() {
		if($(this).find('.fa-minus-square-o').length)
			$(this).find('i').addClass('fa-plus-square-o').removeClass('fa-minus-square-o')
				.end().nextUntil('h2').hide();
		else
			$(this).find('i').addClass('fa-minus-square-o').removeClass('fa-plus-square-o')
				.end().nextUntil('h3').show().end().nextUntil('h2').filter('h3,.extra_html').show()
				.find('i').addClass('fa-plus-square-o').removeClass('fa-minus-square-o');
	});
	$('h3').prepend('<i class="fa fa-minus-square-o"> </i> ').click(function() {
		$(this).find('i').toggleClass('fa-plus-square-o').toggleClass('fa-minus-square-o')
			.end().nextUntil('h2,h3').toggle();
	});
	$('<span class="button"><i class="fa fa-minus-square"></i> Згорнути всі &nbsp; </span>')
		.insertBefore('h2:eq(0)').click(function(){
			$('h2:eq(0)').nextAll(':not(h2)').hide();
			$('h2 i').addClass('fa-plus-square-o').removeClass('fa-minus-square-o');
		});
	$('<span class="button"><i class="fa fa-plus-square"></i> Розгорнути всі </span>')
		.insertBefore('h2:eq(0)').click(function(){
			$('h2:eq(0)').nextAll(':not(h2)').show();
			$('h2 i, h3 i').addClass('fa-minus-square-o').removeClass('fa-plus-square-o');
		});
</script>
<style>
	h2, h3, .button { cursor: pointer; }
	h2:hover, h3:hover, .button:hover { text-decoration: underline; }
</style>