delimiter @@
drop procedure emlpsath_proc_authenticate@@
create procedure emlpsath_proc_authenticate(
  IN `v_email` VARCHAR(255),
  IN `v_password` VARCHAR(255),
  OUT  `v_id_user` INT UNSIGNED
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  set @salt = 'pdzjnb';
  select id_user from emlpsath_user
    where password=md5(concat(v_password, @salt)) &&
            email=v_email into v_id_user;
END

