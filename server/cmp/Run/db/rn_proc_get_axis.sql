delimiter $$
drop procedure if exists rn_proc_get_axis$$
create procedure rn_proc_get_axis(
  v_id_pole1 int,
  v_id_pole2 int,
  v_lang char(3)
)
begin
  delete from iat_temp_axis;
  insert ignore into iat_temp_axis select p1.name, p2.name, p1.id_stimul, p2.id_stimul
    from iat_stimuls as p1 inner join iat_stimuls as p2 using(type)
    where p1.lang=v_lang
            and p2.lang=v_lang
            and p1.id_pole=v_id_pole1
            and p2.id_pole=v_id_pole2
            and not type = '$CATNAME$'
    order by rand();
  select * from iat_temp_axis limit 6;
  delete from iat_temp_axis;
end$$
delimiter ;