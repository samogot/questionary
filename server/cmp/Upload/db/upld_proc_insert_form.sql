delimiter $$
drop procedure if exists upld_proc_insert_form$$
create procedure upld_proc_insert_form(
  v_id_device varchar(16),
  v_id_form int,
  v_file varchar(64),
  v_device varchar(16),
  v_worker int,
  v_real tinyint,
  v_inputter  tinyint,
  v_address  text,
  v_phone  varchar(20),
  v_photo  bigint
)
begin
  declare v_id_file int;
  insert ignore into rsrch_files set name = v_file;
  select id_file
    from rsrch_files where name = v_file into v_id_file;
  insert ignore into frm_forms set internal_id = v_id_form,
          id_file = v_id_file,
          id_device = v_device,
          id_worker = v_worker,
          address = v_address,
          inputter = v_inputter,
          phone = v_phone,
          photo = v_photo,
          `real` = v_real;
end$$
delimiter ;