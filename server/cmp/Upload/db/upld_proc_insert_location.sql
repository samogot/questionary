delimiter $$
drop procedure if exists upld_proc_insert_location$$
create procedure upld_proc_insert_location(
  v_id_device varchar(16),
  v_latitude double,
  v_longitude double,
  v_accuracy double,
  v_provider varchar(16),
  v_time long
)
begin
  insert ignore into frm_locations set id_device = v_id_device,
          latitude = v_latitude,
          longitude = v_longitude,
          accuracy = v_accuracy,
          provider = v_provider,
          time = from_unixtime(v_time/1000);
end$$
delimiter ;