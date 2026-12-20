delimiter @@
drop procedure
        ipath_proc_regisrtation_callback@@
create procedure
        ipath_proc_regisrtation_callback(
  IN `v_unreg_id_user` INT UNSIGNED,
  IN `v_reg_id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  insert into ipath_uset
    set id_user=v_unreg_id_user, registered_id_user=v_reg_id_user
    on duplicate key update registered_id_user=v_reg_id_user;
END

