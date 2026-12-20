delimiter @@
drop procedure
        usr_proc_get_parent_action_resource_row_id@@
create procedure
        usr_proc_get_parent_action_resource_row_id(
  IN `v_id_action` INT UNSIGNED,
  INOUT `v_resource_row_id` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  set v_resource_row_id = null;
END

