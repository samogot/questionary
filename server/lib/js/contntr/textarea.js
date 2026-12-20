var textareaInput;
$(function () {
    textareaInput = $('<textarea class="input-overlay textarea"/>').appendTo('body').autoResize({
        maxWidth:1400
    }).change(function () {
            ajax(cmp + '/editCell/' + $(this).data('id'), {
                value:$(this).val()
            });
        });
    $(document).on('click', '.active-edit-mode .contenter-input.textarea', textareaInput, onValuableClick);
});