delimiter @@
drop procedure usr_proc_check_permission@@
create procedure usr_proc_check_permission(
  IN `v_resource` VARCHAR(64) CHARSET utf8,
  IN `v_action` VARCHAR(64) CHARSET utf8,
  IN `v_resource_row_id` INT UNSIGNED,
  OUT  `v_result` BOOLEAN
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_id_resource,
  v_id_action int unsigned;
  declare v_relation varchar(64);
  declare v_done int default false;
  declare cur cursor for select distinct `value`, resource_row_id from usr_permission
          inner join usr_group_to_user using(id_group)
          inner join vtbl_action using(id_action)
          inner join vtbl_resource using(id_resource)
    where id_user = @current_id_user &&
            `value` != 'ALL' && `value` != 'BAN';
  declare continue handler for not found set v_done = true;

  set v_result = false;

  select id_resource
    from usr_resource where title = v_resource into v_id_resource;
  select id_action
    from usr_action where title = v_action into v_id_action;

  create temporary table vtbl_resource(
    id_resource int unsigned
  );
  create temporary table vtbl_action(
    id_action int unsigned,
    resource_row_id int unsigned
  );

    proc: begin
    insert into vtbl_resource values (v_id_resource);
    while
            (select parent_id_resource
              from usr_resource
              where id_resource = v_id_resource) is not null do
    select parent_id_resource
      from usr_resource
      where id_resource = v_id_resource into v_id_resource;
    insert into vtbl_resource values (v_id_resource);
    end while;

    insert into vtbl_action
            values (v_id_action, v_resource_row_id);
    while
            (select parent_id_action
              from usr_action
              where id_action = v_id_action) is not null do
    select parent_id_action
      from usr_action
      where id_action = v_id_action into v_id_action;
    if v_resource_row_id is not null
      then
      call usr_proc_get_parent_action_resource_row_id(v_id_action, v_resource_row_id);
    end if;
    insert into vtbl_action
            values (v_id_action, v_resource_row_id);
    end while;

    if
            (select count(`value`) from usr_permission
                    inner join usr_group_to_user using(id_group)
                    inner join vtbl_action using(id_action)
                    inner join vtbl_resource using(id_resource)
              where id_user = v_id_user &&
                      `value` = 'BAN') > 0
      then
      set v_result = false;
      leave proc;
    end if;

    if
            (select count(`value`) from usr_permission
                    inner join usr_group_to_user using(id_group)
                    inner join vtbl_action using(id_action)
                    inner join vtbl_resource using(id_resource)
              where id_user = v_id_user &&
                      `value` = 'ALL') > 0
      then
      set v_result = true;
      leave proc;
    end if;

    if v_resource_row_id is null then
    if (select count(`value`) from usr_permission
            inner join usr_group_to_user using(id_group)
            inner join vtbl_action using(id_action)
            inner join vtbl_resource using(id_resource)
      where id_user = v_id_user) > 0
      then
      set @is_relative = true;
    end if;
    leave proc;
    end if;

    open cur;
    loop
    fetch cur
      into v_relation, v_resource_row_id;
    if v_done then
    leave proc;
    end if;
    call usr_proc_get_user_resouce_relation(v_relation, v_resource_row_id, v_result);
    if v_result = true then
    leave proc;
    end if;
    end loop;
  end proc;

  drop temporary table vtbl_action;
  drop temporary table vtbl_resource;
END

