$.fn.mColorPicker.init.showLogo = false;
$.fn.mColorPicker.init.allowTransparency = false;
var colorInput;
$(function () {
    colorInput = $('<span class="input-overlay color" />').appendTo('body')
        .append('<input type="color" data-hex="true"/>').find('input')
        .change(function () {
            console.log(1);
            ajax(cmp + '/editCell/' + $(this).data('id'), {
                value:$(this).val()
            });
        }).mColorPicker({
            swatches:[
                "#ffffff",
                "#ffff00",
                "#00ff00",
                "#00ffff",
                "#0000ff",
                "#ff00ff",
                "#ff0000",
                "#4c2b11",
                "#3b3b3b",
                "#000000"
            ]
        }).end();
    $(document).on('click', '.active-edit-mode .contenter-input.color', colorInput, function onValuableClick(e) {
        colorInput.show().offset({
            top:$(this).offset().top - 1,
            left:$(this).offset().left - 1
        })
            .css({
                font:$(this).css('font')
            }).find('input').val($(this).html() == '&nbsp;' ? '' : $(this).text()).data({
                id:$(this).attr('id')
            }).width($(this).width()).height($(this).height()).focus();
        return false;
    });
    $(document).on('DOMUpdated', function () {
        $('.contenter-input.color:not(:has(.color-box))').each(function () {
            $(this).html('<span class="color-box" style="background-color: ' + $(this).text() + '"></span>' + $(this).text())
        });
    });
//$(document).trigger('DOMUpdated');
});