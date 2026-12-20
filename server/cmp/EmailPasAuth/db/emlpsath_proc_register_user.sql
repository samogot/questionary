delimiter @@
drop procedure emlpsath_proc_register_user@@
create procedure emlpsath_proc_register_user(
  IN `v_email` VARCHAR(255),
  IN `v_password` VARCHAR(255),
  INOUT `v_id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_old_id_user int unsigned;

  if
          (select count(*)
            from emlpsath_user where email=v_email) = 0
    then
    set @salt = 'pdzjnb';
    set v_old_id_user = v_id_user;
    call usr_proc_create(v_id_user);
    call ipath_proc_regisrtation_callback(v_old_id_user, v_id_user);
    call usr_proc_add_user_into_group(v_id_user, 'registered');
    insert into emlpsath_user
            values (v_id_user, v_email, md5(concat(v_password, @salt)));
  end if;
END

