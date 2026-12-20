delimiter $$
drop procedure if exists upld_proc_insert_device$$
create procedure upld_proc_insert_device(
  v_id_device varchar(16)
)
begin
  insert ignore into regn_devices(id_device) values(v_id_device);
end$$
delimiter ;