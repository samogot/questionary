delimiter @@
drop procedure contntr_proc_delete_row@@
create procedure contntr_proc_delete_row(
  IN `v_table_name` VARCHAR(64),
  IN `v_row_id` INT
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  select `COLUMN_NAME` from `INFORMATION_SCHEMA`.`KEY_COLUMN_USAGE`
    where `TABLE_SCHEMA` = database() && `TABLE_NAME` = v_table_name && CONSTRAINT_NAME = 'PRIMARY'
    into @table_pk;
  delete from lng_varchar
    where table_name=v_table_name && row_id=v_row_id;
  delete from lng_text
    where table_name=v_table_name && row_id=v_row_id;
  set @s = concat(
  'delete from ',v_table_name,
          ' where ',@table_pk,'=',v_row_id);
  prepare stmt from @s;
  execute stmt;
  deallocate prepare stmt;
END

