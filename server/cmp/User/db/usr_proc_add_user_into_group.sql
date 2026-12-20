delimiter @@
drop procedure usr_proc_add_user_into_group@@
create procedure usr_proc_add_user_into_group(
  IN `v_id_user` INT UNSIGNED,
  IN `v_group_name` VARCHAR(64) CHARSET utf8
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_id_group int unsigned;
  select id_group
    from usr_group
    where name = v_group_name
    into v_id_group;
  if v_id_group is not null
    then
    insert ignore into usr_group_to_user
            values (v_id_group, v_id_user);
  end if;
END

