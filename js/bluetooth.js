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

var bluetoothPowerFilter = function(colNumber, d){
    if (d.search.value == 'bluetooth_power_on') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_power_off') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
}

var bluetoothDiscoverableFilter = function(colNumber, d){
    if (d.search.value == 'bluetooth_discoverable_on') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_discoverable_off') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_discoverable_unknown') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var bluetoothRemoteWakeFilter = function(colNumber, d){
    if (d.search.value == 'bluetooth_remotewake_on') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_remotewake_off') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_remotewake_unknown') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var bluetoothConnectedFilter = function(colNumber, d){
    if (d.search.value == 'bluetooth_connected') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_not_connected') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_connection_unknown') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var bluetoothBatteryFilter = function(colNumber, d){
    if (d.search.value == 'bluetooth_battery_critical') {
        d.columns[colNumber].search.value = '<= 15';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_battery_low') {
        d.columns[colNumber].search.value = 'BETWEEN 16 AND 30';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_battery_ok') {
        d.columns[colNumber].search.value = '> 30';
        d.search.value = '';
    } else if (d.search.value == 'bluetooth_battery_none') {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}
