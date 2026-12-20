delimiter @@
drop procedure bs_proc_insert_event@@
create procedure bs_proc_insert_event(
  in `v_site` varchar(255),
  in `v_component` varchar(255),
  in `v_version` varchar(255),
  in `v_ip` varchar(255),
  in `v_message` varchar(255),
  in `v_type` int,
  in `v_url_from` varchar(255),
  in `v_url_to` varchar(255),
  in `v_notes` varchar(255)
)
language sql
reads sql data
  sql security definer
begin
  declare v_id_site int default null;
  declare v_id_url_from int default null;
  declare v_id_url_to int default null;
  declare v_id_component int default null;
  declare v_id_ip int default null;
  declare v_id_message int default null;

  if (v_site is not null) then
  insert ignore into `bs_site` (`id_site` , `site`) values ('',  `v_site`);
  select id_site
    from bs_site where site = v_site into v_id_site;
  end if;

  if (v_url_from is not null)
    then
    insert ignore into `bs_url` (`id_url` , `url`) values ('',  `v_url_from`);
    select id_url
      from bs_url where url = v_url_from into v_id_url_from;
  end if;

  if (v_url_to is not null) then
  insert ignore into `bs_url` (`id_url` , `url`) values ('',  `v_url_to`);
  select id_url
    from bs_url where url = v_url_to into v_id_url_to;
  end if;

  if (v_component is not null) then
  insert ignore into
          `bs_component`(`id_component`, `component`, `version`)
          values ('',  `v_component`, `v_version`);
  select id_component
    from `bs_component`
    where (component = v_component and version = v_version) into v_id_component;
  end if;

  if (v_ip is not null)
    then
    insert ignore into `bs_ip` (`id_ip` ,`ip`) values ('',  `v_ip`);
    select id_ip from bs_ip where ip = v_ip into v_id_ip;
  end if;

  if (v_message is not null) then
  insert ignore into
          `bs_message` (`id_message` ,`message`) values ('',  `v_message`);
  select id_message
    from bs_message where message = v_message into v_id_message;
  end if;

  insert into
          `bs_event` (`event_time`,`id_site` ,`id_component` ,`id_ip` ,`type` ,`id_message` ,`id_url_from` ,`id_url_to` ,`notes`)
          values (now(),  `v_id_site`,  `v_id_component`,  `v_id_ip`,  `v_type`,  `v_id_message`, `v_id_url_from`,  `v_id_url_to`, `v_notes`);
end$$

