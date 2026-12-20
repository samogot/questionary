delimiter $$
drop procedure if exists upld_proc_insert_iat_trial$$
create procedure upld_proc_insert_iat_trial(
  v_id_device varchar(16),
  v_id_form int,
  v_quest int,
  v_blocknum int,
  v_trialnum int,
  v_latency int,
  v_response int,
  v_correct int,
  v_test int,
  v_pairing int,
  v_id_stimul int,
  v_time long
)
begin
  insert ignore into iat_trials set id_stimul = v_id_stimul,
          blocknum=v_blocknum,
          trialnum=v_trialnum,
          latency=v_latency,
          response=v_response,
          correct=v_correct,
          test=v_test,
          pairing=v_pairing,
          id_subject=
          (select id_subject
            from iat_subjects
            where time = from_unixtime(v_time/1000)
                    and quest=v_quest and
                    id_form=(select id_form
                      from frm_forms
                      where internal_id=v_id_form and id_device=v_id_device));
end$$
delimiter ;