﻿var blocks, blocknum, trialnum, data, curdata, order, showtime, id_attr_1, id_attr_2, id_targ_1, id_targ_2;
﻿var blocks, blocknum, trialnum, data, curdata, order, showtime, id_attr_1, id_attr_2, id_targ_1, id_targ_2;

function genBlockDataItem(index, axis) {
    var n = Math.floor(Math.random() * 2);
    var m = Math.floor(Math.random() * this[axis + '_' + (n ? 'l' : 'r')].stimuls.length);
    this.data[index] = {
        l:n,
        s:this[axis + '_' + (n ? 'l' : 'r')].stimuls[m],
        id:this[axis + '_' + (n ? 'l' : 'r')].ids[m],
        a:axis == 'attr'
    }
}
function iat_init() {

    if (window.android)
        android.iat(true);
    order = Math.floor(Math.random() * 2);
    curdata = {
        blocknum:0,
        trialnum:-1,
        latency:0,
        response:1,
        correct:1,
        test:0,
        pairing:0
    };
    data = [];

    disableRightClick(document);

    var attr = API.getAxis(id_attr_1, id_attr_2);
    var targ = API.getAxis(id_targ_1, id_targ_2);

    for (var j = 0; j < attr.length; j++)
        for (var i = 0; i < targ[j].stimuls.length; i++)
            if (targ[j].stimuls[i].substr(0, 1) == '/') {
                targ[j].stimuls[i] = "<img src='image" + targ[j].stimuls[i] + "'/>";
                $('#preload').append(
                    $(targ[j].stimuls[i]).attr('width', 1).attr('height', 1));
            }
    for (var i = 0; i < instructions.length; i++) {
        instructions[i] = instructions[i].replace(/\$targ1/g, targ[0].name)
            .replace(/\$targ2/g, targ[1].name).replace(/\$attr1/g, attr[0].name)
            .replace(/\$attr2/g, attr[1].name);
    }
    $('#bottom_instr').text(bottom_instr);
    $('.or').text(or_instr);

    var ATTRIB_practice = (function () {
        this.test = 0;
        this.pairing = 0;
        this.attr_l = attr[0];
        this.attr_r = attr[1];
        this.data = [];
        var size = 20;
        for (var i = 0; i < size; i++)
            genBlockDataItem.call(this, i, 'attr');
        return this;
    }).call({});

    var Target1_practice = (function () {
        this.test = 0;
        this.pairing = 0;
        this.targ_l = targ[0];
        this.targ_r = targ[1];
        this.data = [];
        var size = 20;
        for (var i = 0; i < size; i++)
            genBlockDataItem.call(this, i, 'targ');
        return this;
    }).call({});

    var Target1_practice_Pairing2_1st = (function () {
        this.test = 0;
        this.pairing = 0;
        this.targ_l = targ[0];
        this.targ_r = targ[1];
        this.data = [];
        var size = 30;
        for (var i = 0; i < size; i++)
            genBlockDataItem.call(this, i, 'targ');
        return this;
    }).call({});

    var Target2_practice = (function () {
        this.test = 0;
        this.pairing = 0;
        this.targ_l = targ[1];
        this.targ_r = targ[0];
        this.data = [];
        var size = 20;
        for (var i = 0; i < size; i++)
            genBlockDataItem.call(this, i, 'targ');
        return this;
    }).call({});

    var Target2_practice_Pairing1_1st = (function () {
        this.test = 0;
        this.pairing = 0;
        this.targ_l = targ[1];
        this.targ_r = targ[0];
        this.data = [];
        var size = 30;
        for (var i = 0; i < size; i++)
            genBlockDataItem.call(this, i, 'targ');
        return this;
    }).call({});

    var Pairing1_practice = (function () {
        this.test = 1;
        this.pairing = 1;
        this.targ_l = targ[0];
        this.targ_r = targ[1];
        this.attr_l = attr[0];
        this.attr_r = attr[1];
        this.data = [];
        var size = 24;
        for (var i = 0; i < size; i += 2)
            genBlockDataItem.call(this, i, 'targ');
        for (var i = 1; i < size; i += 2)
            genBlockDataItem.call(this, i, 'attr');
        return this;
    }).call({});

    var Pairing1_test = (function () {
        this.test = 2;
        this.pairing = 1;
        this.targ_l = targ[0];
        this.targ_r = targ[1];
        this.attr_l = attr[0];
        this.attr_r = attr[1];
        this.data = [];
        var size = 40;
        for (var i = 0; i < size; i += 2)
            genBlockDataItem.call(this, i, 'targ');
        for (var i = 1; i < size; i += 2)
            genBlockDataItem.call(this, i, 'attr');
        return this;
    }).call({});

    var Pairing2_practice = (function () {
        this.test = 1;
        this.pairing = 2;
        this.targ_l = targ[1];
        this.targ_r = targ[0];
        this.attr_l = attr[0];
        this.attr_r = attr[1];
        this.data = [];
        var size = 24;
        for (var i = 0; i < size; i += 2)
            genBlockDataItem.call(this, i, 'targ');
        for (var i = 1; i < size; i += 2)
            genBlockDataItem.call(this, i, 'attr');
        return this;
    }).call({});

    var Pairing2_test = (function () {
        this.test = 2;
        this.pairing = 2;
        this.targ_l = targ[1];
        this.targ_r = targ[0];
        this.attr_l = attr[0];
        this.attr_r = attr[1];
        this.data = [];
        var size = 40;
        for (var i = 0; i < size; i += 2)
            genBlockDataItem.call(this, i, 'targ');
        for (var i = 1; i < size; i += 2)
            genBlockDataItem.call(this, i, 'attr');
        return this;
    }).call({});

    if (order)
        blocks = [ Target1_practice, ATTRIB_practice, Pairing1_practice,
            Pairing1_test, Target2_practice_Pairing1_1st,
            Pairing2_practice, Pairing2_test ];
    else
        blocks = [ Target2_practice, ATTRIB_practice, Pairing2_practice,
            Pairing2_test, Target1_practice_Pairing2_1st,
            Pairing1_practice, Pairing1_test ];
    blocknum = 0;
    showblock();

    $(document).on('mousedown', function (e) {
        handle(e.button);
    });
}
function showblock() {
    if (blocks[blocknum].targ_l && blocks[blocknum].attr_l)
        $('.or').show();
    else
        $('.or').hide();
    $('#left .targ').text(
        blocks[blocknum].targ_l ? blocks[blocknum].targ_l.name : '');
    $('#left .attr').text(
        blocks[blocknum].attr_l ? blocks[blocknum].attr_l.name : '');
    $('#right .targ').text(
        blocks[blocknum].targ_r ? blocks[blocknum].targ_r.name : '');
    $('#right .attr').text(
        blocks[blocknum].attr_r ? blocks[blocknum].attr_r.name : '');
    curdata.blocknum = blocknum + 1;
    trialnum = -1;
    show();
}

function show() {
    curdata.trialnum = trialnum + 2;
    curdata.correct = 1;
    $('#error').hide();
    if (trialnum === -1) {
        curdata.test = 0;
        curdata.pairing = 0;
        $('#stimul td').empty();
        $('#instructions td').empty();
        setTimeout(function () {
            $('#instructions td').html(instructions[blocknum]);
            showtime = new Date();
        }, 100);
    } else {
        curdata.test = blocks[blocknum].test;
        curdata.pairing = blocks[blocknum].pairing;
        $('#stimul td').removeClass('targ').removeClass('attr').addClass(
            blocks[blocknum].data[trialnum].a ? 'attr' : 'targ');
        $('#instructions td').empty();
        $('#stimul td').empty();
        setTimeout(function () {
            $('#stimul td').html(blocks[blocknum].data[trialnum].s);
            showtime = new Date();
        }, 100);
    }
}

function nextTrial() {
    if (++trialnum < blocks[blocknum].data.length)
        show();
    else {
        blocknum++;
        if (blocknum < blocks.length)
            showblock();
        else
            complete();
    }
}

function handle(button) {
    if (trialnum === -1) {
        if (button === 1) {
            curdata.latency = new Date() - showtime;
            curdata.response = button;
            data.push($.extend({}, curdata));
            nextTrial();
        }
    } else {
        if ((trialnum > -1 && button === 2 && blocks[blocknum].data[trialnum].l)
            || (trialnum > -1 && button === 0 && !blocks[blocknum].data[trialnum].l)) {
            curdata.latency = new Date() - showtime;
            curdata.response = button;
            data.push($.extend({}, curdata));
            nextTrial();
        } else {
            curdata.correct = 0;
            $('#error').show();
        }
    }
}

function complete() {
    var quest = $($.mobile.activePage).attr('data-url').split('quest')[1]
        .split('.')[0] * 1;
    if (window.android) {
        android.saveiat(JSON.stringify(data), quest, order, id_attr_1,
            id_attr_2, id_targ_1, id_targ_2);
        android.iat(false);
    }
	else
		ajax('Run/save_iat', {id_form:getCookie('id_form'), data:JSON.stringify(data), quest:quest, order:order, attr1:id_attr_1,
            attr2:id_attr_2, targ1:id_targ_1, targ2:id_targ_2});
    $(document).off('mousedown');
    $.mobile.changePage('quest' + (quest + 1) + '.html');
}

function disableRightClick(element) {
    function preventer(event) {
        event.preventDefault();
        event.stopPropagation();
        event.cancelBubble = true;
    }

    if (element.addEventListener) {
        element.addEventListener('contextmenu', preventer, false);
    } else if (document.attachEvent) {
        element.attachEvent('oncontextmenu', preventer);
    }
}