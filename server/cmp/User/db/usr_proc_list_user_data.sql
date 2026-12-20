delimiter @@
drop procedure usr_proc_list_user_data@@
create procedure usr_proc_list_user_data()
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  SELECT `COLUMN_NAME`
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE TABLE_SCHEMA = DATABASE() && TABLE_NAME = 'usr_user' &&
            COLUMN_NAME != 'id_user';
END

