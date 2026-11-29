#!/usr/local/munkireport/munkireport-python3

import subprocess
import os
import plistlib
import sys
import re
import glob
import pwd

# Monterey+ system_profiler dropped several controller flags. Fill gaps from
# defaults / IOBluetooth when the profiler keys are absent.

def get_bluetooth_info():

    '''Uses system profiler to get memory info for this machine.'''
    cmd = ['/usr/sbin/system_profiler', 'SPBluetoothDataType', '-xml']
    proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                            stdin=subprocess.PIPE,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    (output, unused_error) = proc.communicate()
    try:

        plist = plistlib.loads(output)
        # system_profiler xml is an array
        sp_dict = plist[0]
        items = sp_dict['_items'][0]
        return (items)
    except Exception:
        return {}

def flatten_bluetooth_info(obj):
    '''Un-nest bluetooth information, return array with objects with relevant keys'''
    out = []
    i = 0

    # Check if there is Bluetooth hardware
    try:
        obj_device = []

        # Check for different types of output
        # Big Sur and older
        if 'device_title' in list(obj.keys()):
            obj_device.extend(obj['device_title'])

        # Monterey+, with connected devices
        if 'device_connected' in list(obj.keys()):
            for bt_item in obj['device_connected']:
                for bt_item_0 in bt_item:
                    bt_item[bt_item_0]["device_isconnected"] = "attrib_Yes"
            obj_device.extend(obj['device_connected'])

        # Monterey+, with previously connected devices
        if 'device_not_connected' in list(obj.keys()):
            for bt_item in obj['device_not_connected']:
                for bt_item_0 in bt_item:
                    bt_item[bt_item_0]["device_isconnected"] = "attrib_No"
            obj_device.extend(obj['device_not_connected'])

        # Monterey+, no devices connected
        if 'controller_properties' in list(obj.keys()) and 'devices_list' not in list(obj.keys()) and 'device_connected' not in list(obj.keys()) and 'device_not_connected' not in list(obj.keys()) and 'device_title' not in list(obj.keys()):
            obj_device = [{'blank_item':'blank_item'}]

        # If we have no Bluetooth
        if 'controller_properties' not in list(obj.keys()) and 'devices_list' not in list(obj.keys()) and 'device_connected' not in list(obj.keys()) and 'device_not_connected' not in list(obj.keys()) and 'device_title' not in list(obj.keys()):
            return [{'power':-1}]
    except:
        try:
            obj['local_device_title']
            obj_device = [{'blank_item':'blank_item'}]
        except:
            return [{'power':-1}]

    # Read in the com.apple.BezelServices.plist for battery level
    try:
        with open("/Library/Preferences/com.apple.BezelServices.plist", 'rb') as fp:
            bezel_plist = plistlib.load(fp)['BatteryHistory']
    except:
        bezel_plist = False

    for bt_device in obj_device:
        for item in bt_device:
            device = {}
            for item_att in bt_device[item]:

                # Set name of device
                if item != 'blank_item':
                    device['device_name'] = item

                if i == 0:
                    # We only want the first Bluetooth device to have all the extra controller info
                    i = 1

                    # Apple changed Bluetooth reporting in macOS 12
                    if 'apple_bluetooth_version' in list(obj.keys()):
                        device['apple_bluetooth_version'] = obj['apple_bluetooth_version']
                        obj_local = obj['local_device_title']
                    else:
                        obj_local = obj['controller_properties']

                    for item_local in obj_local:
                        if item_local == 'general_address' or item_local == 'controller_address':
                            if obj_local[item_local] != 'NULL':
                                device['machine_address'] = obj_local[item_local].replace('-', ":")
                            else:
                                bt_mac_address = get_bluetooth_address()
                                if bt_mac_address != "":
                                    device['machine_address'] = bt_mac_address
                        elif item_local == 'general_autoseek_keyboard' or item_local == 'controller_autoSeekKeyboard':
                            device['autoseek_keyboard'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_autoseek_pointing' or item_local == 'controller_autoSeekPointing':
                            device['autoseek_pointing'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_connectable' or item_local == 'controller_connectable':
                            device['connectable'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_discoverable' or item_local == 'device_discoverable' or item_local == 'controller_discoverable':
                            device['discoverable'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_hardware_transport' or item_local == 'controller_transport':
                            device['hardware_transport'] = obj_local[item_local]
                        elif item_local == 'general_name':
                            device['machine_name'] = obj_local[item_local]

                        elif item_local == 'general_power' or item_local == 'device_power' or item_local == 'controller_state':
                            device['power'] = to_bool(obj_local[item_local])

                        elif item_local == 'general_remoteWake' or item_local == 'controller_remoteWake':
                            device['remotewake'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_supports_handoff' or item_local == 'controller_supportHandoff':
                            device['supports_handoff'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_supports_instantHotspot' or item_local == 'controller_supportInstHotSpot':
                            device['supports_instanthotspot'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_supports_airDrop':
                            device['supports_airdrop'] = to_bool(obj_local[item_local])
                        elif item_local == 'general_supports_lowEnergy' or item_local == 'controller_supportLE':
                            device['supports_lowenergy'] = to_bool(obj_local[item_local])

                        elif item_local == 'general_vendorID' or item_local == 'controller_vendorID':
                            device['vendor_id'] = obj_local[item_local]
                        elif item_local == 'controller_chipset':
                            device['controller_chipset'] = obj_local[item_local]
                        elif item_local == 'controller_firmwareVersion':
                            device['controller_firmware'] = obj_local[item_local]
                        elif item_local == 'controller_productID':
                            device['controller_productID'] = obj_local[item_local]

                if item_att == 'device_addr' or item_att == 'device_address':
                    device['device_address'] = bt_device[item][item_att]
                elif item_att == 'device_RSSI' or item_att == 'device_rssi':
                    try:
                        device['rssi'] = int(bt_device[item][item_att])
                    except (ValueError, TypeError):
                        device['rssi'] = bt_device[item][item_att]
                elif item_att == 'device_serialNumber':
                    device['device_serialNumber'] = bt_device[item][item_att]
                elif item_att == 'device_caseVersion':
                    device['device_caseVersion'] = bt_device[item][item_att]
                elif item_att == 'device_batteryPercent' or item_att == 'device_batteryLevelMain':
                    device['batterypercent'] = re.sub('[^0-9-]','',bt_device[item][item_att])

                elif item_att == 'device_isNormallyConnectable':
                    device['isnormallyconnectable'] = to_bool(bt_device[item][item_att])
                elif item_att == 'device_isconfigured' or item_att == 'device_configured':
                    device['isconfigured'] = to_bool(bt_device[item][item_att])
                elif item_att == 'device_isconnected' or item_att == 'device_connected':
                    device['isconnected'] = to_bool(bt_device[item][item_att])
                elif item_att == 'device_ispaired' or item_att == 'device_paired':
                    device['ispaired'] = to_bool(bt_device[item][item_att])

                elif item_att == 'device_firmwareVersion':
                    device['device_firmware'] = bt_device[item][item_att]
                elif item_att == 'device_productID':
                    device['device_productid'] = bt_device[item][item_att]
                elif item_att == 'device_vendorID':
                    device['device_vendorid'] = bt_device[item][item_att]

                elif item_att == 'device_manufacturer':
                    device['manufacturer'] = bt_device[item][item_att]
                elif item_att == 'device_majorClassOfDevice_string' or item_att == 'device_majorType':
                    device['majorclass'] = bt_device[item][item_att]
                elif item_att == 'device_minorClassOfDevice_string' or item_att == 'device_minorType':
                    device['minorclass'] = bt_device[item][item_att]
                elif item_att == 'device_services' and " < " in bt_device[item][item_att]:
                    device['services'] = bt_device[item][item_att].split(" < ")[1].split(" >")[0]
                elif item_att == 'device_services' and " < " not in bt_device[item][item_att]:
                    device['services'] = bt_device[item][item_att]

            # Get battery level from other sources if missing
            if 'batterypercent' not in device and 'device_address' in device and bezel_plist:
                lower_address = device['device_address'].lower().replace(':', "-")
                if lower_address in bezel_plist:
                    device['batterypercent'] = bezel_plist[lower_address]

            out.append(device)

    # Monterey+ no longer reports these in SPBluetoothDataType; fill on first row
    if out and out[0].get('power') != -1:
        enrich_missing_controller_fields(out[0], obj)

    return out

def defaults_read_bool(args, current_host=False):
    '''Run defaults read; return 1/0/None if missing or unreadable.

    current_host places -currentHost before read (required by defaults).
    '''
    try:
        cmd = ['/usr/bin/defaults']
        if current_host:
            cmd.append('-currentHost')
        cmd.append('read')
        cmd.extend(args)
        proc = subprocess.Popen(
            cmd, shell=False, bufsize=-1,
            stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        output, unused_error = proc.communicate()
        if proc.returncode != 0:
            return None
        value = output.decode('utf-8', errors='replace').strip().lower()
        if value in ('1', 'true', 'yes'):
            return 1
        if value in ('0', 'false', 'no'):
            return 0
        return None
    except Exception:
        return None

def get_autoseek_from_defaults():
    '''Machine-wide Auto Seek from /Library/Preferences/com.apple.Bluetooth.'''
    domain = '/Library/Preferences/com.apple.Bluetooth'
    return (
        defaults_read_bool([domain, 'BluetoothAutoSeekKeyboard']),
        defaults_read_bool([domain, 'BluetoothAutoSeekPointingDevice']),
    )

def get_hardware_uuid():
    '''IOPlatformUUID for ByHost preference paths.'''
    try:
        proc = subprocess.Popen(
            ['/usr/sbin/ioreg', '-rd1', '-c', 'IOPlatformExpertDevice'],
            shell=False, bufsize=-1,
            stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        output, unused_error = proc.communicate()
        for line in output.decode('utf-8', errors='replace').splitlines():
            if 'IOPlatformUUID' in line and '=' in line:
                return line.split('=', 1)[1].strip().strip('"')
    except Exception:
        pass
    return None

def get_console_user_home():
    '''Home directory of the console user (MR scripts often run as root).'''
    try:
        proc = subprocess.Popen(
            ['/usr/bin/stat', '-f', '%Su', '/dev/console'],
            shell=False, bufsize=-1,
            stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        output, unused_error = proc.communicate()
        user = output.decode('utf-8', errors='replace').strip()
        if user and user not in ('root', 'loginwindow', '_mbsetupuser'):
            try:
                home = pwd.getpwnam(user).pw_dir
            except KeyError:
                home = os.path.join('/Users', user)
            if home and os.path.isdir(home):
                return home
    except Exception:
        pass
    home = os.path.expanduser('~')
    if home and home not in ('/var/root', '/'):
        return home
    return None

def read_bool_from_plist(path, key):
    '''Read a boolean preference from a plist file.'''
    try:
        with open(path, 'rb') as fp:
            data = plistlib.load(fp)
        if key not in data:
            return None
        value = data[key]
        if isinstance(value, bool):
            return 1 if value else 0
        if value in (1, '1', 'true', 'TRUE', 'yes', 'YES'):
            return 1
        if value in (0, '0', 'false', 'FALSE', 'no', 'NO'):
            return 0
    except Exception:
        pass
    return None

def get_remote_wake_from_defaults():
    '''Per-host RemoteWakeEnabled (UI removed in Monterey; key often absent).'''
    uuid = get_hardware_uuid()

    # Prefer console-user ByHost when running as root (avoid root's host domain)
    homes = []
    console_home = get_console_user_home()
    if console_home:
        homes.append(console_home)
    homes.extend(sorted(glob.glob('/Users/*')))
    seen = set()
    if uuid:
        for home in homes:
            if home in seen or not os.path.isdir(home):
                continue
            seen.add(home)
            path = os.path.join(
                home, 'Library', 'Preferences', 'ByHost',
                'com.apple.Bluetooth.%s.plist' % uuid)
            if os.path.isfile(path):
                value = read_bool_from_plist(path, 'RemoteWakeEnabled')
                if value is not None:
                    return value

    # Non-root: currentHost matches the logged-in user. Skip as root.
    if os.geteuid() != 0:
        value = defaults_read_bool(
            ['com.apple.Bluetooth', 'RemoteWakeEnabled'], current_host=True)
        if value is not None:
            return value
    return None

def get_iobluetooth_controller_flags():
    '''Optional IOBluetooth ObjC: remote wake + LE support.'''
    remotewake = None
    lowenergy = None
    try:
        import objc
        ns = {}
        objc.loadBundle(
            'IOBluetooth', ns,
            bundle_path='/System/Library/Frameworks/IOBluetooth.framework')
        try:
            prefs = objc.lookUpClass('IOBluetoothPreferences').sharedPreferences()
            remotewake = 1 if prefs.remoteWakeEnabled() else 0
        except Exception:
            pass
        try:
            ctrl = objc.lookUpClass('IOBluetoothHostController').defaultController()
            if ctrl is not None:
                lowenergy = 1 if ctrl.lowEnergySupported() else 0
        except Exception:
            pass
    except Exception:
        pass
    return remotewake, lowenergy

def infer_lowenergy_from_services(obj):
    '''Infer BLE from controller_supportedServices tokens (LE / LEA / GATT).'''
    try:
        services = obj.get('controller_properties', {}).get('controller_supportedServices', '')
        if not services or '<' not in services:
            return None
        token_blob = services.split('<', 1)[1]
        tokens = set(re.findall(r'[A-Za-z0-9]+', token_blob))
        if not tokens:
            return None
        if tokens & {'LE', 'LEA', 'GATT'}:
            return 1
        return 0
    except Exception:
        return None

def enrich_missing_controller_fields(device, obj):
    '''Fill controller flags dropped from SPBluetoothDataType on Monterey+.'''
    if 'autoseek_keyboard' not in device or 'autoseek_pointing' not in device:
        ask, asp = get_autoseek_from_defaults()
        if 'autoseek_keyboard' not in device and ask is not None:
            device['autoseek_keyboard'] = ask
        if 'autoseek_pointing' not in device and asp is not None:
            device['autoseek_pointing'] = asp

    need_wake = 'remotewake' not in device
    need_le = 'supports_lowenergy' not in device

    if need_wake:
        wake = get_remote_wake_from_defaults()
        if wake is not None:
            device['remotewake'] = wake
            need_wake = False

    # ObjC only when still missing wake and/or LE
    iob_wake, iob_le = (None, None)
    if need_wake or need_le:
        iob_wake, iob_le = get_iobluetooth_controller_flags()

    if need_wake and iob_wake is not None:
        device['remotewake'] = iob_wake

    if need_le:
        le = iob_le
        if le is None:
            le = infer_lowenergy_from_services(obj)
        if le is not None:
            device['supports_lowenergy'] = le

def get_bluetooth_address():
    cmd = ['/usr/sbin/ioreg', '-r', '-k', 'BD_ADDR']
    proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                            stdin=subprocess.PIPE,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    (output, unused_error) = proc.communicate()

    try:
        bt_addr = ""

        for item in output.decode().split("\n"):
            if '"BD_ADDR" = <' in item:
                addr = item.split(" <")[1].split(">")[0].strip()
                bt_addr = ':'.join(addr[i:i+2] for i in range(0,len(addr),2))

        return bt_addr.upper()
    except:
        return ""

def to_bool(s):
    if s == "attrib_Yes" or s == "attrib_On" or s == "attrib_on"  or s == "attrib_yes" or s == "Yes":
        return 1
    else:
        return 0

def main():
    """Main"""

    # Get results
    result = dict()
    result = flatten_bluetooth_info(get_bluetooth_info())

    # Write bluetooth results to cache

    cachedir = '%s/cache' % os.path.dirname(os.path.realpath(__file__))
    output_plist = os.path.join(cachedir, 'bluetoothinfo.plist')
    with open(output_plist, 'wb') as fp:
        plistlib.dump(result, fp, fmt=plistlib.FMT_XML)

if __name__ == "__main__":
    main()
