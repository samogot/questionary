delimiter @@
drop procedure
        usr_proc_get_user_resouce_relation@@
create procedure
        usr_proc_get_user_resouce_relation(
  IN `v_relation` VARCHAR(64),
  IN `v_resource_row_id` INT UNSIGNED,
  OUT  `v_result` BOOLEAN
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  set v_result = false;
END

