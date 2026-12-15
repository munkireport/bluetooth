<div id="bluetooth-tab"></div>

<h2 data-i18n="bluetooth.bluetooth"></h2>
<div style="clear: both"></div>

<!-- Sub-tabs for Online and Offline Bluetooth Devices -->
<div id="bluetooth-tab-content">
    <style>
        /* Prevent text selection cursor on tabs */
        .nav-tabs > li > a {
            cursor: pointer;
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }
    </style>
    <ul class="nav nav-tabs">
        <li class="active">
            <a data-toggle="tab" data-target="#bluetooth-online-subtab" title="View currently connected Bluetooth devices"><span data-i18n="bluetooth.online"></span></a>
        </li>
        <li>
            <a data-toggle="tab" data-target="#bluetooth-offline-subtab" title="View previously connected Bluetooth devices"><span data-i18n="bluetooth.offline"></span></a>
        </li>
    </ul>
    <div class="tab-content" style="margin-top: 15px;">
        <div id="bluetooth-online-subtab" class="tab-pane fade in active">
            <div id="bluetooth-msg-online" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
        </div>
        <div id="bluetooth-offline-subtab" class="tab-pane fade">
            <div id="bluetooth-msg-offline" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
        </div>
    </div>
</div>

<script>
$(document).on('appReady', function(){
    // Handle sub-tab clicks
    $('#bluetooth-tab-content .nav-tabs a').on('click', function (e) {
        e.preventDefault();
        $(this).tab('show');
        // Ensure the hash is set to the bluetooth tab
        history.pushState(null, null, '#tab_bluetooth-tab');
    });

    // Escape client supplied values before adding them to HTML strings
    var escapeHtml = function(value){
        return String(value).replace(/[&<>"']/g, function(c){
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    };

    $.getJSON(appUrl + '/module/bluetooth/get_bluetooth_data/' + serialNumber, function(data){

        // Check if we have data
        if( data == "" || ! data || data.length == 0 || data.length == "0"){
            $('#bluetooth-msg-online').text(i18n.t('no_data'));
            $('#bluetooth-msg-offline').text(i18n.t('no_data'));
        } else {

            // Hide loading messages
            $('#bluetooth-msg-online').text('');
            $('#bluetooth-msg-offline').text('');

            // Separate devices into online and offline, and controller info
            var onlineDevices = [];
            var offlineDevices = [];
            var controllerInfo = null;

            $.each(data, function(i,d){
                // First device usually contains controller info
                if (i == 0 && d.machine_address) {
                    controllerInfo = d;
                }
                
                // Separate devices by connection status
                if(d.device_name){
                    if(d.isconnected == 1){
                        onlineDevices.push(d);
                    } else {
                        offlineDevices.push(d);
                    }
                }
            });

            // Client-tab badge: Bluetooth power state (on/off), not device count
            var powerState = null;
            $.each(data, function(i, d){
                if (typeof d.power !== 'undefined' && d.power !== null && d.power !== '') {
                    powerState = parseInt(d.power, 10);
                    return false;
                }
            });
            var $badge = $('#bluetooth-cnt');
            $badge.removeClass('alert-success alert-warning alert-danger alert-info');
            if (powerState === 1) {
                $badge.text(i18n.t('on')).show();
            } else if (powerState === 0) {
                $badge.text(i18n.t('off')).show();
            } else if (powerState === -1) {
                $badge.text(i18n.t('bluetooth.no_bluetooth')).show();
            } else {
                $badge.empty().hide();
            }

            // Function to generate controller info HTML
            function generateControllerHTML(d){
                var inforows = '';

                for (var prop in d){
                    // Skip device-specific fields and empty values
                    if(d[prop] !== 0 && (d[prop] == '' || d[prop] == null || prop == 'device_name' || prop == 'device_address' || prop == 'rssi' || prop == 'batterypercent' || prop == 'isnormallyconnectable' || prop == 'isconfigured' || prop == 'isconnected' || prop == 'ispaired' || prop == 'manufacturer' || prop == 'majorclass' || prop == 'minorclass' || prop == 'services' || prop == 'device_firmware' || prop == 'device_productid' || prop == 'device_vendorid' || prop == 'device_type' || prop == 'device_serialNumber' || prop == 'device_caseVersion' || prop == 'timestamp')){
                        continue;
                    }

                    if(prop == 'controller_chipset' && d[prop] == 'THIRD_PARTY_DONGLE' ){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td>'+i18n.t('bluetooth.third_party_dongle')+'</td></tr>';
                    }
                    else if(prop == 'machine_address' || prop == 'hardware_transport' || prop == 'machine_name' || prop == 'vendor_id' || prop == 'controller_chipset' || prop == 'controller_firmware' || prop == 'controller_productID'){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td>'+escapeHtml(d[prop])+'</td></tr>';
                    } 
                    else if( prop == 'power' && d[prop] == -1){
                       return '<div class="alert alert-warning">'+i18n.t('bluetooth.no_bluetooth')+'</div>';
                    }
                    else if((prop == 'power') && d[prop] == 1){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-success">'+i18n.t('on')+'</span></td></tr>';
                    }
                    else if((prop == 'power') && d[prop] == 0){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('off')+'</span></td></tr>';
                    }
                    else if((prop == 'autoseek_keyboard' || prop == 'autoseek_pointing' || prop == 'connectable' || prop == 'discoverable' || prop == 'remotewake') && d[prop] == 1){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-success">'+i18n.t('yes')+'</span></td></tr>';
                    }
                    else if((prop == 'autoseek_keyboard' || prop == 'autoseek_pointing' || prop == 'connectable' || prop == 'discoverable' || prop == 'remotewake') && d[prop] == 0){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('no')+'</span></td></tr>';
                    }
                    else if((prop == 'supports_handoff' || prop == 'supports_instanthotspot' || prop == 'supports_airdrop' || prop == 'supports_lowenergy') && d[prop] == 1){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-success">'+i18n.t('bluetooth.supported')+'</span></td></tr>';
                    }
                    else if((prop == 'supports_handoff' || prop == 'supports_instanthotspot' || prop == 'supports_airdrop' || prop == 'supports_lowenergy') && d[prop] == 0){
                       inforows = inforows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('bluetooth.unsupported')+'</span></td></tr>';
                    }
                }

                if(inforows){
                    return '<h3><i class="fa fa-bluetooth"></i> <span data-i18n="bluetooth.controller"></span></h3>' +
                           '<div style="max-width:500px;" class="table-responsive">' +
                           '<table class="table table-striped table-condensed">' +
                           '<tbody>' + inforows + '</tbody>' +
                           '</table></div>';
                }
                return '';
            }

            // Function to generate device HTML
            function generateDeviceHTML(d){
                var devicerows = '';

                for (var prop in d){
                    // Skip controller info and empty values
                    if(d[prop] !== 0 && (d[prop] == '' || d[prop] == null || prop == 'serial_number' || prop == 'machine_address' || prop == 'autoseek_keyboard' || prop == 'autoseek_pointing' || prop == 'connectable' || prop == 'discoverable' || prop == 'hardware_transport' || prop == 'machine_name' || prop == 'power' || prop == 'remotewake' || prop == 'supports_handoff' || prop == 'supports_instanthotspot' || prop == 'supports_airdrop' || prop == 'supports_lowenergy' || prop == 'vendor_id' || prop == 'apple_bluetooth_version' || prop == 'controller_chipset' || prop == 'controller_firmware' || prop == 'controller_productID')){
                        continue;
                    }

                    if(prop == 'device_address' || prop == 'manufacturer' || prop == 'majorclass' || prop == 'minorclass' || prop == 'services' || prop == 'device_firmware' || prop == 'device_productid' || prop == 'device_vendorid' || prop == 'device_type' || prop == 'device_serialNumber' || prop == 'device_caseVersion'){
                       devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td>'+escapeHtml(d[prop])+'</td></tr>';
                    }
                    else if(prop == 'rssi' && d[prop] != null && d[prop] !== ''){
                       // Format RSSI with signal quality indicator
                       var rssiValue = parseInt(d[prop]);
                       var rssiClass = rssiValue > -50 ? 'success' : (rssiValue > -70 ? 'warning' : 'danger');
                       var rssiLabel = rssiValue > -50 ? i18n.t('bluetooth.rssi_excellent') : (rssiValue > -70 ? i18n.t('bluetooth.rssi_good') : i18n.t('bluetooth.rssi_poor'));
                       devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td>'+escapeHtml(d[prop])+' dBm <span class="label label-'+rssiClass+'">'+rssiLabel+'</span></td></tr>';
                    }
                    else if(prop == 'batterypercent'){
                        var cls = d[prop] > 39 ? 'success' : (d[prop] > 14 ? 'warning' : 'danger');
                        devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><div class="progress"><div class="progress-bar progress-bar-'+cls+'" style="width: '+escapeHtml(d[prop])+'%;">'+escapeHtml(d[prop])+'%</div></div></td></tr>';
                    }
                    else if((prop == 'isnormallyconnectable' || prop == 'isconfigured' || prop == 'isconnected' || prop == 'ispaired') && d[prop] == 1){
                       devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-success">'+i18n.t('yes')+'</span></td></tr>';
                    }
                    else if((prop == 'isnormallyconnectable' || prop == 'isconfigured' || prop == 'isconnected' || prop == 'ispaired') && d[prop] == 0){
                       devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('no')+'</span></td></tr>';
                    }
                    else if(prop == 'timestamp' && d[prop] > 0){
                       var date = new Date(d[prop] * 1000);
                       devicerows = devicerows + '<tr><th>'+i18n.t('bluetooth.'+prop)+'</th><td><span title="'+date+'">'+moment(date).fromNow()+'</td></tr>';
                    }
                }

                var deviceIcon = 'fa-bluetooth';
                if(d.device_type == 'Keyboard') deviceIcon = 'fa-keyboard-o';
                else if(d.device_type == 'Mouse') deviceIcon = 'fa-hand-o-up';
                else if(d.device_type == 'Headphones') deviceIcon = 'fa-headphones';
                else if(d.device_type == 'Speaker') deviceIcon = 'fa-volume-up';
                else if(d.device_type == 'Phone') deviceIcon = 'fa-mobile';
                else if(d.device_type == 'Tablet') deviceIcon = 'fa-tablet';
                else if(d.device_type == 'Watch') deviceIcon = 'fa-clock-o';

                return '<h4><i class="fa '+deviceIcon+'"></i> '+escapeHtml(d.device_name)+(d.device_type && d.device_type != 'Unknown' ? ' <small class="text-muted">('+escapeHtml(d.device_type)+')</small>' : '')+'</h4>' +
                       '<div style="max-width:500px;" class="table-responsive">' +
                       '<table class="table table-striped table-condensed">' +
                       '<tbody>' + devicerows + '</tbody>' +
                       '</table></div>';
            }

            // Display controller info in both tabs
            if(controllerInfo){
                var controllerHTML = generateControllerHTML(controllerInfo);
                if(controllerHTML){
                    $('#bluetooth-online-subtab').prepend(controllerHTML);
                    $('#bluetooth-offline-subtab').prepend(controllerHTML);
                }
            }

            // Populate online devices
            if(onlineDevices.length > 0){
                $.each(onlineDevices, function(i, d){
                    $('#bluetooth-online-subtab').append(generateDeviceHTML(d));
                    
                    // Also populate the detail widget with battery info for online devices
                    if(d.batterypercent != null && d.batterypercent !== ''){
                        var cls = d.batterypercent > 39 ? 'success' : (d.batterypercent > 14 ? 'warning' : 'danger');
                        $('#mr-bluetooth-table').append('<tr><th>'+escapeHtml(d.device_name)+'</th><td><div class="progress"><div class="progress-bar progress-bar-'+cls+'" style="width: '+escapeHtml(d.batterypercent)+'%;">'+escapeHtml(d.batterypercent)+'%</div></div></td></tr>');
                    } else {
                        $('#mr-bluetooth-table').append('<tr><th>'+escapeHtml(d.device_name)+'</th><td><span class="label label-success">'+i18n.t('yes')+'</span></td></tr>');
                    }
                });
            } else {
                $('#bluetooth-msg-online').text(i18n.t('bluetooth.no_online'));
            }

            // Populate offline devices
            if(offlineDevices.length > 0){
                $.each(offlineDevices, function(i, d){
                    $('#bluetooth-offline-subtab').append(generateDeviceHTML(d));
                });
            } else {
                $('#bluetooth-msg-offline').text(i18n.t('bluetooth.no_offline'));
            }
        }
    });
});
</script>
