var formatBluetoothPercentage = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        batt_percent = col.text();
    if (batt_percent){
        var cls = batt_percent < 15 ? 'danger' : (batt_percent < 40 ? 'warning' : 'success');
        col.html($('<div class="progress">')
            .append($('<div class="progress-bar progress-bar-'+cls+'">')
                .css('width', batt_percent+'%')
                .text(batt_percent+'%')));
    }
}

var formatBluetoothSupported = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    colvar = colvar == '1' ? i18n.t('bluetooth.supported') :
        (colvar === '0' ? i18n.t('bluetooth.unsupported') : '')
    col.text(colvar)
}

var formatBluetoothChipset = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    colvar = colvar == 'THIRD_PARTY_DONGLE' ? i18n.t('bluetooth.third_party_dongle') :
        colvar = colvar
    col.text(colvar)
}
