delimiter @@
drop procedure usr_proc_set_current_id_user@@
create procedure usr_proc_set_current_id_user(
  IN `id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  set @current_id_user = id_user;
END

