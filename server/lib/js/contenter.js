$(function () {
    cmp = location.href.substr(location.href.indexOf(jsData.baseUrl) + jsData.baseUrl.length).split('/')[0];
    $('.edit-mode-switcher').click(function () {
        $('body').toggleClass('active-edit-mode').toggleClass('active-view-mode');
        return false;
    });
    $('body').addClass('active-view-mode');
    $(document).on('click', '.active-edit-mode .contenter-input.button', function () {
        var button = $(this);
        ajax(cmp + '/editCell/' + $(this).attr('id'), null, null, button);
    });
    $(document).on('blur', '.input-overlay',function () {
        $(this).hide();
    }).on('keydown', '.input-overlay', 'esc', function () {
            $(this).hide();
        });
});

function onValuableClick(e) {
    e.data.show().height($(this).height()).width($(this).width()).offset({
        top:$(this).offset().top - 1,
        left:$(this).offset().left - 1
    })
        .css({
            font:$(this).css('font')
        }).val($(this).html() == '&nbsp;' ? '' : $(this).text()).data({
            id:$(this).attr('id')
        }).focus().trigger('keyup');
    return false;
}
