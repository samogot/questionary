delimiter $$
drop procedure if exists upld_proc_insert_log$$
create procedure upld_proc_insert_log(
  v_id_device varchar(16),
  v_id_form int,
  v_question int,
  v_battery int,
  v_orientation int,
  v_action varchar(64),
  v_time long
)
begin
  insert ignore into frm_logs set question = v_question,
          battery = v_battery,
          orientation = v_orientation,
          action = v_action,
          time = from_unixtime(v_time/1000),
          id_form =
          (select id_form
            from frm_forms where internal_id=v_id_form and id_device=v_id_device);
end$$
delimiter ;