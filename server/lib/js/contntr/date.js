var dateInput;
$(function () {
    dateInput = $('<input type="text" class="input-overlay date"/>').appendTo('body').datepicker({
        changeMonth:true,
        changeYear:true,
        dateFormat:'yy-mm-dd'
    }).change(function () {
            ajax(cmp + '/editCell/' + $(this).data('id'), {
                value:$(this).val()
            });
        });
    $(document).on('click', '.active-edit-mode .contenter-input.date', dateInput, onValuableClick);
});