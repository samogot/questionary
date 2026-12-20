delimiter @@
drop procedure lng_proc_set_current_lang@@
create procedure lng_proc_set_current_lang(
  IN `lang` CHAR(2)
)
LANGUAGE SQL
READS SQL DATA
  SQL SECURITY DEFINER
BEGIN
  set @current_lang = lang;
END

