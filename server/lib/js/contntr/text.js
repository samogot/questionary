var textInput;
$(function () {
    textInput = $('<input type="text" class="input-overlay text"/>').appendTo('body').autoResize({
        maxWidth:1400
    }).change(function () {
            ajax(cmp + '/editCell/' + $(this).data('id'), {
                value:$(this).val()
            });
        });
    $(document).on('click', '.active-edit-mode .contenter-input.text', textInput, onValuableClick);
});