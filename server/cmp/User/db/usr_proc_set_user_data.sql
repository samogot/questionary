delimiter @@
drop procedure usr_proc_set_user_data@@
create procedure usr_proc_set_user_data(
  IN `v_id_user` INT,
  IN `v_key` VARCHAR(68) CHARSET utf8,
  IN `v_value` TEXT CHARSET utf8
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  SET @s = CONCAT('update `usr_user` set `',v_key,
          '` = '',v_value,'' where `id_user` = ',v_id_user,';');
  PREPARE stmt FROM @s;
  EXECUTE stmt;
  DEALLOCATE PREPARE stmt;
END

