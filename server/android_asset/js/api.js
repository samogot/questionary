var API = {
    getQuestValue:function (key_id, suffix) {
        var real_key = $('.load-key[name="' + key_id + '"]:parent:first').text();
        if (suffix)
            real_key += '_' + suffix;
        if (window.android)
            return android.getQuestValue(real_key);
        else {
			var jqXHR = $.ajax(siteURL + 'Run/getQuestValue/' + real_key + '/' + getCookie('id_form'), {
                async:false,
                data:{
                    isAjax:1
                },
                type:'post',
                dataType:'json'
            });
            console.log(JSON.parse(jqXHR.responseText));
            return JSON.parse(jqXHR.responseText).questValue;
		}
    },
    getAxis:function (id_pole1, id_pole2) {
        if (window.android)
            return JSON.parse(android.getAxis(id_pole1 * 1, id_pole2 * 1, $('div[lang]:first').attr('lang')));
        else {
            var jqXHR = $.ajax(siteURL + 'Run/getAxis/' + $('div[lang]:first').attr('lang') + '/' + id_pole1 + '/' + id_pole2, {
                async:false,
                data:{
                    isAjax:1
                },
                type:'post',
                dataType:'json'
            });
            console.log(JSON.parse(jqXHR.responseText));
            return JSON.parse(jqXHR.responseText).axis;
        }
    },
    removeAnsw:function (index) {
        $('button[value="' + index + '"]').remove().closest('.ui-btn').remove();
        $('label:has(input[type="radio"][value="' + index + '"])').remove().closest('.ui-radio').remove();
        $('label:has(input[type="checkbox"][name$="answ' + index + '"])').remove().closest('.ui-checkbox').remove();
    },
    fillAxisReview:function (a1, a2, t1, t2, dest) {
        var axis = API.getAxis(a1, a2);
        axis = axis.concat(API.getAxis(t1, t2));
        for (var i = 0; i < 4; i++) {
            var html = "<tr><th>" + axis[i].name + "</th><td>";
            for (var j = 0; j < axis[i].stimuls.length; j++)
                if (axis[i].stimuls[j].substr(0, 1) != '/')
                    html += axis[i].stimuls[j] + ", ";
                else
                    html += "<img src='image" + axis[i].stimuls[j] + "' style='height: 4ex;' />, ";
            html = html.substr(0, html.length - 2) + "</td></tr>";
            $(dest).append(html);
        }
    },
    getStimul:function (id_pole, type) {
        if (window.android)
            return android.getStimul(id_pole * 1, type, $('div[lang]:first').attr('lang'));

    },
    goto:function (quest) {
        var key = $('.load-key[name="' + quest + '"]:parent:first').text()
        $('[data-role="page"]:not(.ui-page)').children().empty();
        $.mobile.changePage(key + ".html");
    }
};
function getCookie(name) {
  var matches = document.cookie.match(new RegExp(
    "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
  ));
  return matches ? decodeURIComponent(matches[1]) : undefined;
}
