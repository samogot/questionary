delimiter @@
drop procedure ipath_proc_get_user_by_ip@@
create procedure ipath_proc_get_user_by_ip(
  IN `v_ip` VARCHAR(50),
  OUT  `v_id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  select id_user from usr_user
          inner join usr_group_to_user using(id_user)
          inner join usr_group g using(id_group)
          inner join usr_user_to_ip using(id_user)
          inner join bs_IP ip using(id_IP)
    where g.name='unregistred' && IP=v_ip
    order by last_access desc
    limit 1
    into v_id_user;

  if v_id_user is null
    then
    call `usr_proc_create_user`(v_id_user);
    call usr_proc_add_user_into_group(v_id_user, 'unregistred');
  end if;
  call usr_proc_login_save_ip(v_id_user, v_ip);
END

