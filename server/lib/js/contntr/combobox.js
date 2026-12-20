var comboboxInput;
$(function () {
    comboboxInput = $('<select class="input-overlay combobox"/>').appendTo('body')
        .change(function () {
            ajax(cmp + '/editCell/' + $(this).data('id'), {
                value:$(this).val()
            });
            $(this).hide();
        });
    $(document).on('click', '.active-edit-mode .contenter-input.combobox', function () {
        comboboxInput.empty();
        console.log($(this).attr('id'), jsData.input[$(this).attr('id')]);
        $.each(jsData.input[$(this).attr('id')].valueList, function () {
            comboboxInput.append('<option value="' + this.id + '">' + this.v + '</option>');
        });
        comboboxInput.show().height($(this).height()).offset({
            top:$(this).offset().top - 1,
            left:$(this).offset().left - 1
        })
            .css({
                font:$(this).css('font')
            }).val(jsData.input[$(this).attr('id')].selected).data({
                id:$(this).attr('id')
            }).focus();
        return false;
    });
});