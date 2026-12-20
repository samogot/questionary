delimiter @@
drop procedure usr_proc_create_user@@
create procedure usr_proc_create_user(
  OUT  `v_id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  insert into usr_user() value ();
  set v_id_user = last_insert_id();
END

