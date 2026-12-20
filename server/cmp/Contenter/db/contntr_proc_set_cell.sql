delimiter @@
drop procedure contntr_proc_set_cell@@
create procedure contntr_proc_set_cell(
  IN `v_table_name` VARCHAR(64),
  IN `v_field_name` VARCHAR(64),
  IN `v_row_id` INT,
  IN `v_value` TEXT
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_type varchar(64);

  select `DATA_TYPE`
    from `INFORMATION_SCHEMA`.`COLUMNS`
    where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name && COLUMN_NAME = v_field_name && COLUMN_COMMENT like '%lang%'
    into v_type;

  if
          (@current_lang = 'ru') or (v_type is null and (select count(*)
            from `INFORMATION_SCHEMA`.`COLUMNS`
            where table_schema = database() &&
                    table_name = v_table_name &&
                    column_name = v_field_name) = 1)
    then
    select `COLUMN_NAME` from `INFORMATION_SCHEMA`.`KEY_COLUMN_USAGE`
      where `TABLE_SCHEMA` = database() && `TABLE_NAME` = v_table_name && CONSTRAINT_NAME = 'PRIMARY'
      into @table_pk;

    set @s = concat(
    'update `',v_table_name,'`',
            'set `',v_field_name,'` = \'',v_value,'\' ',
            'where `',@table_pk,'` = ',v_row_id,';');
    prepare stmt from @s;
    execute stmt;
    deallocate prepare stmt;
  end if;

  if v_type is not null then
  set @s = concat(
  'insert into lng_',v_type,
          '(`table_name`, `field_name`, `row_id`, `',@current_lang,'`) ',
          'value(\'',v_table_name,'\', \'',v_field_name,'\', ',v_row_id,', \'',v_value,'\') ',
          'on duplicate key update `',@current_lang,'`=\'',v_value,'\';');
  prepare stmt from @s;
  execute stmt;
  deallocate prepare stmt;
  end if;
END

