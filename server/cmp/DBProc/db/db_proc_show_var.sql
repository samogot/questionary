delimiter @@
drop procedure db_proc_show_var@@
create procedure db_proc_show_var(
  IN `varname` VARCHAR(64) CHARSET utf8
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  SET @s = CONCAT('SELECT @',varname);
  PREPARE stmt FROM @s;
  EXECUTE stmt;
  DEALLOCATE PREPARE stmt;
END

