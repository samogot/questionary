function ajax(url, data, onSuccess, onError, thisArg) {
    $.post(jsData.baseUrl + url, $.extend({
        isAjax:true
    }, data), function (response) {
        console.log(response);
        if (response.error) {
            alert(response.error);
            if (onError)
                onError.call(thisArg, response);
        }
        else {
            for (i in response.updatedViews) {
                var id = $(response.updatedViews[i]).attr('id');
                $('#' + id).replaceWith(response.updatedViews[i]);
            }
//			if(response.updatedViews && updateHandlers)
//				updateHandlers();
            jsData = $.extend(true, jsData, response.jsData);
            eval(response.script);
            $(thisArg || document).trigger('ajaxSuccess', response)
            if (onSuccess)
                onSuccess.call(thisArg, response);
        }
    }, 'json');
}


function updateView(newHtml) {
    var id = $(newHtml).attr('id');
    $('#' + id).replaceWith(newHtml);
    updateHandlers();
}