<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-118775467-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-118775467-1');
</script>
<?php
if ($_GET['secure'] !== 'REDACTED_MASTER_PASSWORD' && $_GET['pass'] !== 'REDACTED_MASTER_PASSWORD' 
     && !($_GET['pass']===substr(md5($_GET['data']),0,6) && $_GET['action']==='9.1')) die('Wrong password');
$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';
$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');

$sql;
$data = $db->escape_string($_GET['data']);
switch ($_GET['action']) {
    case 1:
        $sql = "select id_worker, name `Имя`, id_region `Маршрут`,
                (select count(*) from frm_forms where id_worker=w.id_worker and `real` >= 0) `Все количевство`,
                (select count(*) from frm_forms where id_worker=w.id_worker and `real` = 1) `Количевство реальных`
                from regn_workers w
                left join regn_interviewers using(id_worker)
                group by name;";
        break;
    case 2:
        $sql = "select * from (select name `Маршрут`, count(distinct id_worker) `Людей`,
                sum((select count(*) from frm_forms where `real` >= 0 and id_worker=i.id_worker)) `Все количевство`,
                sum((select count(*) from frm_forms where `real` = 1 and id_worker=i.id_worker)) `Количевство реальных`
                from rsrch_region_list
                inner join regn_regions using(id_region_list_item)
                inner join regn_interviewers i using(id_region)
                group by name
                order by id_region) t
                union
                select 'Сумма', count(distinct id_worker) `Людей`,
                sum((select count(*) from frm_forms where `real` >= 0 and id_worker=i.id_worker)) `Все количевство`,
                sum((select count(*) from frm_forms where `real` = 1 and id_worker=i.id_worker)) `Количевство реальных`
                from rsrch_region_list
                inner join regn_regions using(id_region_list_item)
                inner join regn_interviewers i using(id_region);";
        break;
    case 3:
        $sql = "select `id_form`, id_worker, f.`id_device` `Пристрый`, `internal_id`,
                frm_func_get_form_start_time(id_form) as `Час`,
                timediff(frm_func_get_form_stop_time(id_form),
                 frm_func_get_form_start_time(id_form)) as `duration`, `real`, `inputter`, f.`address`, `phone`,
                (select max(question) from frm_logs where id_form = f.id_form) `Кількість питань`,
                (select `value`
                 from `frm_questions`
                 where `key`='quest3_input1'
                 and f.`id_form`=`frm_questions`.`id_form`
                 order by `time` desc
                 limit 1) as `вік`,
                (select `value`
                 from `frm_questions`
                 where `key`='quest4'
                 and f.`id_form`=`frm_questions`.`id_form`
                 order by `time` desc
                 limit 1) as `стать`,
                (select `value`
                 from `frm_questions`
                 where `key`='quest6'
                 and f.`id_form`=`frm_questions`.`id_form`
                 order by `time` desc
                 limit 1) as `освіта`
                from frm_forms f
                left join frm_locations on id_location=frm_func_get_form_closest_location_id(id_form)
                where `id_worker`='$data';";
        break;
    case 4:
    case 5:
        $where='true';
        $group='id_region, id_quota';
        $select='rsrch_region_list.name `Область`,';
        if($_GET['action']==4 && $data)  $where="id_region = '$data'+100";
        elseif($_GET['action']==5) {$group='id_quota';$select='';}
        $sql = "select $select group_concat(distinct rsrch_rule_ranges.name order by id_rule separator ' ') as `Вибірка`,
                  count as `Треба`,
                  count(distinct quotas_real.id_form) as `Разом`,
                  count(distinct if((select `value`=1 from frm_questions where id_form=quotas_real.id_form and  `key`='quest4' order by time desc limit 1), quotas_real.id_form, null)) as `Хлопців`,
                  count(distinct if((select `value`=2 from frm_questions where id_form=quotas_real.id_form and  `key`='quest4' order by time desc limit 1), quotas_real.id_form, null)) as `Дівчат`
                from regn_quotas_assignment
                inner join regn_regions using(id_region)
                inner join rsrch_region_list using(id_region_list_item)
                inner join rsrch_quota_rules using(id_quota)
                inner join rsrch_rule_ranges using(id_range)
                left join (select id_form, (select value from `frm_questions` where `key`='quest0_region' and f.id_form=id_form order by `time` desc limit 1)+100 id_region, id_quota
                  from rsrch_quota_rules
                  inner join rsrch_rule_ranges using(id_range)
                  inner join rsrch_rules using(id_rule)
                  cross join frm_forms f
                  left join frm_questions q using(id_form, `key`)
                  where time<=>(select time from frm_questions where id_form=q.id_form and `value`!='' && `key`=q.`key` order by time desc limit 1)
                  and f.`status`  = 1 and id_file=515
                  and exists(select 1 from `frm_questions` where `key`='quest186' and f.id_form=id_form order by `time` desc limit 1)
                  group by id_quota, id_form
                  having sum(`value` between min_value and max_value)=count(*)) quotas_real using(id_region, id_quota)
                where id_research=2 and $where
                group by $group";
        break;
    case 6:
		$quests = array();
		$res = $db->query("SELECT distinct `key`
		FROM `frm_questions` 
		WHERE `id_form`>'$from'
		order by 
		cast(replace(substring_index(`key`,'_',1),'quest','') as decimal), 
		cast(replace(replace(replace(substring_index(`key`,'_',2),substring_index(`key`,'_',1),''),'_answ',''),'_input','') as decimal), 
		cast(replace(replace(replace(substring_index(`key`,'_',3),substring_index(`key`,'_',2),''),'_answ',''),'_input','') as decimal)");
		while ($row = $res->fetch_array(MYSQLI_NUM)) 
			$quests[]=$row[0];


        $sql = "select `id_form`, `id_worker`, w.name, f.`id_device`, `internal_id`,
                    frm_func_get_form_start_time(id_form) as `time`,
                    timediff(frm_func_get_form_stop_time(id_form),
                     frm_func_get_form_start_time(id_form)) as `duration`,
                    timediff(frm_func_get_form_start_time(id_form),
                     frm_func_get_form_start_time((select id_form from frm_forms ft
                     where ft.id_form<f.id_form and ft.id_device=f.id_device
                     order by id_form desc limit 1))) as `space`,
                    concat('https://maps.google.com/maps?q=',latitude,',',longitude) as `map`,
                    `time` as `gps_time`, `real`, f.`address`, f.`phone`,
                    (select max(question) from frm_logs where id_form = f.id_form) `quest_count`,
                    (select replace(avg(err),'.',',') from iat_subjects inner join iat_data using(id_subject) where `id_form` = f.id_form) iat_err,
                     (select D_biep from iat_subjects inner join iat_data using(id_subject) where `id_form` = f.id_form limit 1) iat_d_biep,";
        foreach ($quests as $qu)
            $sql .= "(select `value`
                     from `frm_questions`
                     where `key`='$qu'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) as `$qu`,";
        $sql .= "'' as `` from frm_forms f
                left join frm_locations on id_location=frm_func_get_form_closest_location_id(id_form)
                left join regn_workers w using (id_worker)
                where `id_form`>='$data';";
        break;
    case 7:
		$sql="SELECT id_form `id анкети`,id_worker `id користувача`,(select `value` from `frm_questions` `q` where `key` = 'quest9_input1' and `q`.`id_form` = `f`.`id_form` order by `time` desc limit 1) as  `код продукції`, 
		if(a18,'18',if(a16,'16',if(a12,'12',if(a9,'9',if(a6,'6','all'))))) `вік` , vi `насильство`,ho `жахи`,ab `брутальна мова`,se `секс`,di `дискримінація`,dr `наркотики` 
		FROM `tg_code` inner join frm_forms f using(id_form) 
		WHERE id_form>6515  and `real` = 1";
        break;
    case 8:
		if($data=='clear') {
			$db->query("update frm_forms set `real`=0 where `id_file`=519");
			$sql="select 'Данні приховані' `info`;";
		}
		else $sql="select n `Ім'я`, c `Відповідей враховано` from (SELECT 'Вавiлова Альона' as n, sum((select `value`
                     from `frm_questions`
                     where `key`='quest1'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1)) r, count((select `value`
                     from `frm_questions`
                     where `key`='quest1'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) ) c
FROM `frm_forms` f
WHERE `id_file`=519 and (`real`!=0 or `real` is null)
union 
SELECT 'Какуша Лiна', sum((select `value`
                     from `frm_questions`
                     where `key`='quest2'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1)), count((select `value`
                     from `frm_questions`
                     where `key`='quest2'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) )
FROM `frm_forms` f
WHERE `id_file`=519 and (`real`!=0 or `real` is null)
union 
SELECT 'Коваль Руслана', sum((select `value`
                     from `frm_questions`
                     where `key`='quest3'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1)), count((select `value`
                     from `frm_questions`
                     where `key`='quest3'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) )
FROM `frm_forms` f
WHERE `id_file`=519 and (`real`!=0 or `real` is null)
union 
SELECT 'Мироненко Юля', sum((select `value`
                     from `frm_questions`
                     where `key`='quest4'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1)), count((select `value`
                     from `frm_questions`
                     where `key`='quest4'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) )
FROM `frm_forms` f
WHERE `id_file`=519 and (`real`!=0 or `real` is null)
union 
SELECT 'Цызман Вера', sum((select `value`
                     from `frm_questions`
                     where `key`='quest5'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1)), count((select `value`
                     from `frm_questions`
                     where `key`='quest5'
                     and f.`id_form`=`frm_questions`.`id_form`
                     order by `time` desc
                     limit 1) )
FROM `frm_forms` f
WHERE `id_file`=519 and (`real`!=0 or `real` is null)) z
order by r";
        break;
    case 9.1:
    case 9.2:
    case 9.3:
    case 9.4:
    case 9.5:
        switch ($_GET['action']) {
            case 9.1:
                $where="school='$data'";
                break;
            case 9.2:
                $where="city='$data'";
                break;
            case 9.3:
                $where="region='$data'";
                break;
            case 9.4:
                $where="true";
                break;
            case 9.5:
                $where="rsrch_files.name='$data'";
                break;
        }
        $sql="SELECT rsrch_files.name                                               `Анкета`
     , region                                                         `Область`
     , city                                                           `Місто`
     , school                                                         `Школа`
     , id_worker                                                      `Індивід. код`
     , count(*)                                                       `Стартів`
     , sum(quest_max <=> (SELECT max(quest_max)
                          FROM frm_forms_ext
                                   INNER JOIN frm_forms USING (id_form)
                          WHERE id_file = f.id_file))                 `Завершених`
     , sum(quest_max <=> (SELECT max(quest_max)
                          FROM frm_forms_ext
                                   INNER JOIN frm_forms USING (id_form)
                          WHERE id_file = f.id_file) AND status_auto) `Валідних`
     , sum(iat_max_PCT_300 < 10)                                      `ІАТ`
FROM frm_forms f
         LEFT JOIN frm_forms_ext USING (id_form)
         INNER JOIN rsrch_files USING (id_file)
WHERE $where
GROUP BY id_file, region, city, school, id_worker
ORDER BY id_file, region, city, school, id_worker";
        break;
}
$result = $db->query($sql);
echo $db->error;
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