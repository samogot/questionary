delimiter @@
drop procedure usr_proc_login_save_ip@@
create procedure usr_proc_login_save_ip(
  IN `v_id_user` INT UNSIGNED,
  IN `v_ip` VARCHAR(50)
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  declare v_id_IP int unsigned;

  insert ignore into bs_IP set IP = v_ip;
  select id_IP from bs_IP where IP = v_ip into v_id_ip;

  insert into usr_user_to_ip
    set id_IP = v_id_ip, id_user = v_id_user
    on duplicate key update last_access = current_timestamp;
END

