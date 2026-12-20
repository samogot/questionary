<?php
if ($_GET['secure'] !== 'REDACTED_MASTER_PASSWORD') exit;

$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';

function query_or_die($db, $sql, $data = null) {
    $res = $db->query($sql);
    if(!$res)
        die('<xmp>' . print_r(array('error' => $db->error, 'sql' => $sql, 'data' => $data), true));
    return $res;
}

$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');
//mysql_query("SET NAMES 'utf8'");

if(!$_GET['file']) {
    echo 'You need to enter file name';
    die;
}
$rsrch_file = $db->escape_string($_GET['file']);
$file_cond = "rsrch_files.name='$rsrch_file' ";
//$file_cond .= " and id_worker!=585858";
//$file_cond .= " and id_form not in (31017,35294,32815,26581,29373,32858,32863,32870,32871,32872,32876,32877,32878,32879,32880,32881,31683,27516,29438,27341,28136)";
$from = $db->escape_string($_GET['from']);
$to = $db->escape_string($_GET['to']);
$res = query_or_die($db, "SELECT min(id_form), max(id_form) from frm_forms inner join rsrch_files using (id_file) where $file_cond and id_form > '$from' and (not '$to' or id_form < '$to');");
$res = $res->fetch_row();
// print_r($res);
$from = $res[0] ?: '0';
$to = $res[1] ?: '0';

$page_boundaries = array($from-1);
$res = query_or_die($db, "SELECT id_form 
from frm_forms 
inner join rsrch_files using (id_file) 
CROSS join (select @n:=0) x
where `id_form` between '$from' and ('$to' - 1) and $file_cond
and (@n:=@n+1)%1000=0");
while ($row = $res->fetch_array(MYSQLI_NUM)) 
    $page_boundaries[]=$row[0];
$page_boundaries[]=$to;
// var_dump('<xmp>', $page_boundaries);


$quests = array();
$res = query_or_die($db, "SELECT distinct `key`
FROM `frm_questions` q
inner join frm_forms f using (id_form)
left join rsrch_files using (id_file)
WHERE $file_cond
and value != ''
order by 
cast(replace(substring_index(`key`,'_',1),'quest','') as decimal), 
cast(replace(replace(replace(substring_index(`key`,'_',2),substring_index(`key`,'_',1),''),'_answ',''),'_input','') as decimal), 
cast(replace(replace(replace(substring_index(`key`,'_',3),substring_index(`key`,'_',2),''),'_answ',''),'_input','') as decimal),
`key`");
while ($row = $res->fetch_array(MYSQLI_NUM)) 
	$quests[]=$row[0];


$simple_quests_pairs=[];
for($i=1; $i<count($quests); ++$i) {
    if($i+1<count($quests) && strncmp($quests[$i+1], $quests[$i], strlen($quests[$i])) === 0){
        continue;
    }
    $is_q_1 = preg_match('/^quest(\d+)$/', $quests[$i-1], $m1);
    $is_q_2 = preg_match('/^quest(\d+)$/', $quests[$i], $m2);
    if($is_q_1 && $is_q_2 && $m2[1]-1==$m1[1]) {
        $simple_quests_pairs[]=[$quests[$i-1],$quests[$i]];
    }
}

//var_dump($sql);exit;
$sql = "select `id_form`, `rsrch_files`.`name` as form_name, `id_worker`,
        coalesce(w.name, (SELECT `name` FROM `reg_all` WHERE code = f.id_worker LIMIT 1)) as name, 
        (SELECT `code` FROM `reg_all` WHERE code_pair = f.id_worker LIMIT 1) as main_family_code,
        f.`id_device`, 
        -- `internal_id`,
        fe.start_time as `time`,
        timediff(fe.stop_time, fe.start_time) as `duration`,
        timediff(fe.start_time,
         frm_func_get_form_start_time((select id_form from frm_forms ft
                                       where ft.id_form<f.id_form and ft.id_device=f.id_device
                                       order by id_form desc limit 1))) as `space`,
        --  ifnull(concat('https://maps.google.com/maps?q=',latitude,',',longitude), concat('http://ua.smart-ip.net/geoip/',f.`id_device`,'/auto')) as `map`,
        -- `time` as `gps_time`, `real`, `inputter`, f.`address`, f.`phone`, photo `offitial_photo`,
        fe.quest_count, fe.quest_max, 
        replace(fe.status_PCT_1,'.',',') `status_PCT_1`, replace(fe.status_PCT_2,'.',',') `status_PCT_2`, replace(fe.status_PCT_3,'.',',') `status_PCT_3`, 
        fe.`status_num`, fe.`status_auto`,
        -- `status`, 
        replace(fe.iat_max_err,'.',',') iat_max_err, replace(fe.iat_max_PCT_300,'.',',') iat_max_PCT_300,
        (select replace(D_biep,'.',',') from iat_subjects inner join iat_data using(id_subject) where `id_form` = f.id_form limit 1) iat_d_biep,
        fe.`region`, fe.`city`, fe.`school`, fe.`class`, fe.`sex`,
        --  '' as `photo`, '' as `audio`,
        ";
foreach ($quests as $qu)
    $sql .= "(select `".($_GET['time']?'time':'value')."`
         from `frm_questions`
         where `key`='$qu'
         and f.`id_form`=`frm_questions`.`id_form`
         and `value`!=''
         order by `time` desc
         limit 1) as `$qu`,";
$sql .= "'' as `` from frm_forms f
        left join frm_forms_ext fe using (id_form)
        left join frm_locations on id_location=frm_func_get_form_closest_location_id(id_form)
        left join regn_workers w using (id_worker)
        left join rsrch_files using (id_file)
        where $file_cond and ";
$sql_suffix = " order by id_form";

// var_dump(count($page_boundaries));
$content = '';
for ($j = 1; $j < count($page_boundaries); $j++) {
    $b_from = $page_boundaries[$j-1]+1;
    $b_to = $page_boundaries[$j];
    $between = "id_form between $b_from and $b_to";
    // echo $between."\n";
    $result = query_or_die($db, $sql.$between.$sql_suffix);
	$finfo = $result->fetch_fields();
    while ($row = $result->fetch_array(MYSQLI_NUM)) {
        for ($i = 0; $i < count($row); ++$i) {
			//if(strpos($finfo[$i], 'input') !== false)
			//	$content .= '=';
            $content .= '"' . iconv('utf-8', 'cp1251', $row[$i]) . '";';
		}
        $content .= "\"\"\r\n";
    }
    // echo $result->num_rows."\n";
}

$header_line = '';
foreach ($result->fetch_fields() as $field)
    $header_line .= $field->name . ";";
$header_line .= "\"\"\r\n";
$content = $header_line.$content;

// echo $header_line;
// exit;

$fname = "data{$from}_{$to}";
if($_GET['file']) $fname .= "_{$_GET[file]}";
if($_GET['time']) $fname .= "_time";
$fname .= ".csv";
header('Content-Description: File Transfer');
header('Content-Type: text/csv');
header("Content-Disposition: attachment; filename=$fname");
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . strlen($content));
flush();
echo $content;