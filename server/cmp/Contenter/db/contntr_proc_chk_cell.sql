delimiter @@
drop procedure contntr_proc_chk_cell@@
create procedure contntr_proc_chk_cell(
  IN `v_table_name` VARCHAR(64),
  IN `v_field_name` VARCHAR(64),
  OUT  `v_row_id` INT,
  IN `v_value` TEXT
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  DECLARE v_type varchar(64);
  SELECT `DATA_TYPE`
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE TABLE_SCHEMA = DATABASE() && TABLE_NAME = v_table_name && COLUMN_NAME = v_field_name && COLUMN_COMMENT LIKE '%lang%'
    INTO v_type;
  SET @s = CONCAT(
  'SELECT row_id FROM lng_',v_type,' ',
          'WHERE `table_name` = \'',v_table_name,'\' ',
          'and `field_name` = \'',v_field_name,'\' ',
          'and `',@current_lang,'` = \'',v_value,'\' ',
          'INTO @v_row_id;');
  PREPARE stmt FROM @s;
  EXECUTE stmt;
  DEALLOCATE PREPARE stmt;
  SET `v_row_id` = @v_row_id;
END

