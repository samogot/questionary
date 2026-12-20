delimiter $$
drop procedure if exists upld_proc_insert_iat_subject$$
create procedure upld_proc_insert_iat_subject(
  v_id_device varchar(16),
  v_id_form int,
  v_quest int,
  v_order int,
  v_attr1 int,
  v_attr2 int,
  v_targ1 int,
  v_targ2 int,
  v_time long
)
begin
  insert ignore into iat_subjects set quest = v_quest,
          `order` = v_order,
          attr1_id_pole=v_attr1,
          attr2_id_pole=v_attr2,
          targ1_id_pole=v_targ1,
          targ2_id_pole=v_targ2,
          time = from_unixtime(v_time/1000),
          id_form =
          (select id_form
            from frm_forms
            where internal_id=v_id_form and id_device=v_id_device);
end$$
delimiter ;