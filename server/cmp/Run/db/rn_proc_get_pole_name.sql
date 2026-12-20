delimiter $$
drop procedure if exists rn_proc_get_pole_name$$
create procedure rn_proc_get_pole_name(
  v_id_pole int,
  v_lang char(3)
)
begin
  select name
    from iat_stimuls
    where lang=v_lang and type = '$CATNAME$' and id_pole=v_id_pole
    limit 1;
end$$
delimiter ;