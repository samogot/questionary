delimiter @@
drop procedure usr_proc_cache_permissions@@
create procedure usr_proc_cache_permissions()
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_id_resource,
  v_id_action int unsigned;
  declare v_resource,
  v_action,
  v_value varchar(64);
  declare v_done,
  v_check int default false;
  declare cur cursor for
            select id_resource, id_action, resource, action, value
    from vtbl_temp_chache;
  declare continue handler for not found set v_done = true;

  create temporary table vtbl_full_chache(
    id_resource int unsigned,
    id_action int unsigned,
    resource varchar(64),
    action varchar(64),
    value varchar(64)
  );
  create temporary table vtbl_temp_chache(
    id_resource int unsigned,
    id_action int unsigned,
    resource varchar(64),
    action varchar(64),
    value varchar(64)
  );
  insert into vtbl_temp_chache
            select id_resource, id_action,
                    r.title as resource,
                    a.title as `action`, value
    from usr_permission
            inner join usr_action a using(id_action)
            inner join usr_resource r using(id_resource)
            inner join usr_group_to_user using(id_group)
    where id_user = @current_id_user && value in ('ALL', 'BAN');

  while
          (select count(*) from vtbl_temp_chache) > 0 do
  open cur;
  insert into vtbl_full_chache select * from vtbl_temp_chache;
  delete from vtbl_temp_chache;
  iter_loop: loop
  fetch cur into v_id_resource, v_id_action, v_resource, v_action, v_value;
  if v_done
    then
    leave iter_loop;
  end if;
  insert into vtbl_temp_chache
            select id_resource, id_action, r.title, a.title, v_value
    from usr_action a cross join usr_resource r
    where !(id_resource = v_id_resource && id_action = v_id_action) &&
            (parent_id_resource = v_id_resource || id_resource = v_id_resource) &&
            (parent_id_action = v_id_action || id_action = v_id_action);
  end loop;
  close cur;
  set v_done = false;
  end while;
  select resource, action,
          max(case value
            when 'BAN' then 2
            when 'ALL' then 1
                  else 0 end) as value
    from vtbl_full_chache
    group by resource, action;
  drop temporary table vtbl_full_chache;
  drop temporary table vtbl_temp_chache;
END

