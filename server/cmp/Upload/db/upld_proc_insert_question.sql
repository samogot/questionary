delimiter $$
drop procedure if exists upld_proc_insert_question$$
create procedure upld_proc_insert_question(
  v_id_device varchar(16),
  v_id_form int,
  v_name varchar(32),
  v_value text,
  v_time long
)
begin
  insert ignore into frm_questions set `key` = v_name,
          `value` = v_value,
          time = from_unixtime(v_time/1000),
          id_form =
          (select id_form
            from frm_forms
            where internal_id=v_id_form and id_device=v_id_device);
end$$
delimiter ;