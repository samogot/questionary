delimiter @@
drop procedure contntr_proc_get_cell@@
create procedure contntr_proc_get_cell(
  IN `v_table_name` VARCHAR(64),
  IN `v_field_name` VARCHAR(64),
  IN `v_row_id` INT,
  OUT  `v_value` TEXT
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_type varchar(64);

  select `DATA_TYPE`
    from `INFORMATION_SCHEMA`.`COLUMNS`
    where table_schema = database() &&  table_name = v_table_name &&  column_name = v_field_name &&  column_comment like '%lang%'
    into v_type;
  if
          v_type is null and (select count(*)
            from `INFORMATION_SCHEMA`.`COLUMNS`
            where table_schema = database() &&
                    table_name = v_table_name &&
                    column_name = v_field_name) = 1
    then
    select `COLUMN_NAME` from `INFORMATION_SCHEMA`.`KEY_COLUMN_USAGE`
      where `TABLE_SCHEMA` = database() && `TABLE_NAME` = v_table_name && CONSTRAINT_NAME = 'PRIMARY'
      into @table_pk;
    set @s = concat(
    'select `',v_field_name,'` ',
            'from `',v_table_name,'` ',
            'where `',@table_pk,'` = ',v_row_id,' ',
            'into @v_value;');
    else
    set @s = concat('select `',@current_lang,'` ',
            'from lng_',v_type,' ',
            'where `table_name` = \'',v_table_name,'\' ',
            'and `field_name` = \'',v_field_name,'\' ',
            'and `row_id` = ',v_row_id,' ',
            'into @v_value;');
  end if;
  prepare stmt from @s;
  execute stmt;
  deallocate prepare stmt;
  if
          @v_value is null and v_type is not null then
  set v_value = '';
    else
    set v_value = @v_value;
  end if;
END

