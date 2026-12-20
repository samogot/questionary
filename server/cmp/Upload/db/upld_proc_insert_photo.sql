delimiter $$
drop procedure if exists upld_proc_insert_photo$$
create procedure upld_proc_insert_photo(
  v_id_device varchar(16),
  v_id_media int,
  v_id_form int,
  v_receive int,
  v_time long
)
begin
  insert ignore into frm_photos set internal_id_media = v_id_media,
          status = v_receive,
          name = v_time,
          time = from_unixtime(v_time/1000),
          id_form =
          (select id_form
            from frm_forms where internal_id=v_id_form and id_device=v_id_device);
end$$
delimiter ;