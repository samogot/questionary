delimiter @@
drop procedure contntr_proc_select_all@@
create procedure contntr_proc_select_all(
  IN `v_table_name` VARCHAR(64),
  IN `v_output_table` VARCHAR(64)
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_type varchar(64);

  set @s = concat('select ',
          (select group_concat(sel_f) from (select
                  concat('`',COLUMN_NAME,'`') as sel_f, ORDINAL_POSITION
            from INFORMATION_SCHEMA.COLUMNS
            where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name &&
                    COLUMN_COMMENT not like '%lang%'
                  union
                    select
                            concat(COLUMN_NAME,'_table.ru as `',COLUMN_NAME,'`'), ORDINAL_POSITION
            from INFORMATION_SCHEMA.COLUMNS
            where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name && COLUMN_COMMENT like '%lang%'
            order by ORDINAL_POSITION)as t1),
          ' from ',v_table_name,' ',
          (select group_concat('inner join lng_',
                  (select DATA_TYPE
                    from INFORMATION_SCHEMA.COLUMNS c
                    where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name &&
                            c.COLUMN_NAME=COLUMNS.COLUMN_NAME),
                  ' as ', COLUMN_NAME,'_table on ',
                  (select COLUMN_NAME
                    from INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                    where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name && CONSTRAINT_NAME = 'PRIMARY'),
                  '=',COLUMN_NAME,'_table.row_id' separator ' ')
            from INFORMATION_SCHEMA.COLUMNS
            where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name && COLUMN_COMMENT like '%lang%'),
          ' where ',
          (select group_concat(COLUMN_NAME,'_table.table_name=\'',v_table_name,'\' && ',
                  COLUMN_NAME,'_table.field_name=\'',COLUMN_NAME,'\'' separator ' && ')
            from INFORMATION_SCHEMA.COLUMNS
            where TABLE_SCHEMA = database() && TABLE_NAME = v_table_name && COLUMN_COMMENT like '%lang%'));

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

