var siteURL = location.protocol+'//'+location.host+'/';

function ajax(url, data, onSuccess, onError, thisArg) {
    $.post(siteURL + url, $.extend({
        isAjax:true
    }, data), function (response) {
        if (response.error) {
            alert(response.error);
            if (onError)
                onError.call(thisArg, response);
        }
        else {
            jsData = $.extend(true, window.jsData, response.jsData);
            eval(response.script);
            $(thisArg || document).trigger('ajaxSuccess', response);
            if (onSuccess)
                onSuccess.call(thisArg, response);
        }
    }, 'json');
}


function setFont(factor) {
    var size = $('body').css('font-size');
    size = size.substr(0, size.length - 2) * factor;
    $('body').css('font-size', size + 'px');
}

function next() {
    $.mobile.changePage($('.answer,.apply', $.mobile.activePage).attr('href'));
}

function prev() {
    history.back();
}

var checkCounter, checkCurr;

$(document).on('click', '#pages', function () {
    if (window.android)
        android.menu();
});

$(document).on('click', '.answer', function () {
    $('[type="hidden"]', $.mobile.activePage).val($(this).val());
});

$(document).on('click', '.answer,.apply', function () {
	if($(this).attr('href')=='exit') {
		document.cookie='id_form=';
		location.href=siteURL+'android_asset';
	}
    else if($(this).attr('rel') == 'external') {
        location.href=$(this).attr('href');
    }
    else $.mobile.changePage($(this).attr('href'));
});

$(document).on('click', '.video,.audio', function (e) {
    if (window.android)
        android.showVideo($(this).val());
    else
        window.open($(this).val());
});

$(document).on('submit', 'form', function () {
    return false;
});

$(document)
    .on(
    'pageinit',
    '.ui-page',
    function () {
        if ($(this).attr('id') == 'iat') {
            iat_init();
        } else {
            checkCounter = $('#checkcounter', this).length == 1;
            if (checkCounter) {
                var arr = $('#checkcounter .ui-btn-text', this)
                    .text().split(' ');
                checkCurr = arr[0] * 1;
                $('#checkcounter .ui-btn-text', this).html(
                    '<span>' + arr[0] + '</span> ' + arr[1]
                        + ' ' + arr[2]);
                $(':checkbox', this)
                    .on(
                    'click',
                    function () {
                        if (this.checked) {
                            $(
                                '#checkcounter .ui-btn-text span',
                                $.mobile.activePage)
                                .text(--checkCurr);
                            if (checkCurr === 0)
                                $(
                                    ':checkbox:not(:checked)',
                                    $.mobile.activePage)
                                    .checkboxradio(
                                    "disable");
                        } else {
                            if (checkCurr === 0)
                                $(
                                    ':checkbox:not(:checked)',
                                    $.mobile.activePage)
                                    .checkboxradio(
                                    "enable");
                            $(
                                '#checkcounter .ui-btn-text span',
                                $.mobile.activePage)
                                .text(++checkCurr);
                        }
                    });
            }
            $('.questions :input', this).on(
                'click',
                function () {
                    $('.apply:disabled', $.mobile.activePage)
                        .button('enable');
                });
        }
    });

$(document).on('pagebeforeload', function () {
    savedata.call($.mobile.activePage);
});
$(document).on('pageloadfailed', function () {
    if (window.android)
        android.exit();
});

$(document).on('pageshow', '.ui-page', function () {
    if (window.android && $(this).attr('data-url').indexOf("quest") != -1) {
        android
            .showQuest($(this).attr('data-url')
            .split('quest')[1].split('.')[0] * 1);
    }
});
function getCookie(name) {
  var value = "; " + document.cookie;
  var parts = value.split("; " + name + "=");
  if (parts.length == 2) return parts.pop().split(";").shift();
}
function savedata() {
    var encoded_data = $(this).find('form').serialize();
    var data = decodeURIComponent(encoded_data);
    console.log(data);
    if ($(this).attr('data-url') && $(this).attr('data-url').split('quest')[1])
        if (window.android)
            android
                .savePageState(data, $(this).attr('data-url')
                .split('quest')[1].split('.')[0] * 1);
        else
            ajax('Run/save?' + encoded_data, {id_form:getCookie('id_form')});
}

