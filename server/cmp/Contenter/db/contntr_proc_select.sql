delimiter @@
drop procedure contntr_proc_select@@
create procedure contntr_proc_select(
  IN `v_table_name` VARCHAR(64),
  IN `v_field_name` VARCHAR(64),
  IN `v_output_table` VARCHAR(64)
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_type varchar(64);

  select `DATA_TYPE`
    from `INFORMATION_SCHEMA`.`COLUMNS`
    where table_schema = database() && table_name = v_table_name && column_name = v_field_name && column_comment like '%lang%'
    into v_type;
  if v_type is null
    then
    select `COLUMN_NAME` from `INFORMATION_SCHEMA`.`KEY_COLUMN_USAGE`
      where `TABLE_SCHEMA` = database() && `TABLE_NAME` = v_table_name && CONSTRAINT_NAME = 'PRIMARY'
      into @table_pk;
    set @s = concat(
    'select `',@table_pk,'` as id, `',v_field_name,'` as v ',
            'from `',v_table_name,'`');
    else
    set @s = concat(
    'select `row_id` as id, `',@current_lang,'` as v from `lng_',v_type,'` ',
            'where `table_name` = \'',v_table_name,'\' ',
            'and `field_name` = \'',v_field_name,'\';');
  end if;
  if v_output_table is not null
    then
    set @s = concat(
    'insert into `',v_output_table,'` ',
            @s);
  end if;
  prepare stmt from @s;
  execute stmt;
  deallocate prepare stmt;
END

