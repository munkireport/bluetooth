<?php

use CFPropertyList\CFPropertyList;
use munkireport\processors\Processor;

class Bluetooth_processor extends Processor
{
    /**
     * Process data sent by postflight
     *
     * @param string data
     * @author abn290
     **/
    public function run($plist)
    {
        // Check if we have data
        if ( ! $plist){
            throw new Exception("Error Processing Request: No property list found", 1);
        }

        // Delete previous set
        Bluetooth_model::where('serial_number', $this->serial_number)->delete();

        $parser = new CFPropertyList();
        $parser->parse($plist, CFPropertyList::FORMAT_XML);

        // Get fillable items
        $fillable = array_fill_keys((new Bluetooth_model)->getFillable(), null);
        $fillable['serial_number'] = $this->serial_number;
        $fillable['timestamp'] = time();

        $save_list = [];
        foreach ($parser->toArray() as $btdevice) {
            // Clean manufacturer name
            if (isset($btdevice['manufacturer']) && !empty($btdevice['manufacturer'])) {
                $btdevice['manufacturer'] = $this->clean_manufacturer_name($btdevice['manufacturer']);
            }

            // Set manufacturer from vendor ID if blank
            if ((!isset($btdevice['manufacturer']) || empty($btdevice['manufacturer']) || strtolower($btdevice['manufacturer']) == 'generic') 
                && isset($btdevice['device_vendorid']) && !empty($btdevice['device_vendorid'])) {
                $vendorName = $this->lookup_vendor_id($btdevice['device_vendorid']);
                if ($vendorName) {
                    $btdevice['manufacturer'] = $vendorName;
                }
            }

            // Lookup product name from vendor ID and product ID
            if (isset($btdevice['device_vendorid']) && isset($btdevice['device_productid']) 
                && !empty($btdevice['device_vendorid']) && !empty($btdevice['device_productid'])) {
                $productName = $this->lookup_product_id($btdevice['device_vendorid'], $btdevice['device_productid']);
                if ($productName) {
                    $btdevice['device_productid'] = $productName . ' (' . $btdevice['device_productid'] . ')';
                }
            }

            // Determine device type
            $btdevice['device_type'] = $this->determine_device_type($btdevice);

            $row = array_replace($fillable, array_intersect_key($btdevice, $fillable));
            // Never let client plist override the authenticated report serial
            $row['serial_number'] = $this->serial_number;
            $row['timestamp'] = $fillable['timestamp'];
            unset($row['id']);
            $save_list[] = $row;
        }

        Bluetooth_model::insertChunked($save_list);
    }

    /**
     * Determine device type based on name, minorclass, and manufacturer
     *
     * @param array device
     * @return string device type
     **/
    private function determine_device_type($device)
    {
        $device_name = isset($device['device_name']) ? strtolower($device['device_name']) : '';
        $minorclass = isset($device['minorclass']) ? strtolower($device['minorclass']) : '';
        $manufacturer = isset($device['manufacturer']) ? strtolower($device['manufacturer']) : '';

        // Device type mapping based on name patterns
        $device_types = array(
            'Keyboard' => 'keyboard|kbd|magic keyboard',
            'Mouse' => 'magic mouse|mouse|trackpad',
            'Headphones' => 'airpods|headphones|headset|earpods|earbuds',
            'Speaker' => 'speaker|homepod',
            'Phone' => 'iphone',
            'Tablet' => 'ipad',
            'Watch' => 'apple watch|watch',
            'Game Controller' => 'controller|gamepad|joystick',
            'Printer' => 'printer',
            'Camera' => 'camera',
            'Unknown' => ''
        );

        // Check device name first
        foreach ($device_types as $type => $pattern) {
            if (!empty($pattern) && preg_match('/' . $pattern . '/', $device_name)) {
                return $type;
            }
        }

        // Check minorclass
        if (!empty($minorclass)) {
            if (stripos($minorclass, 'keyboard') !== false) {
                return 'Keyboard';
            } elseif (stripos($minorclass, 'mouse') !== false || stripos($minorclass, 'pointing') !== false) {
                return 'Mouse';
            } elseif (stripos($minorclass, 'headphone') !== false || stripos($minorclass, 'headset') !== false) {
                return 'Headphones';
            } elseif (stripos($minorclass, 'speaker') !== false) {
                return 'Speaker';
            } elseif (stripos($minorclass, 'phone') !== false) {
                return 'Phone';
            } elseif (stripos($minorclass, 'tablet') !== false) {
                return 'Tablet';
            } elseif (stripos($minorclass, 'watch') !== false) {
                return 'Watch';
            }
        }

        return 'Unknown';
    }

    /**
     * Normalize manufacturer names (suffixes + hex parentheticals).
     *
     * @param string name
     * @return string cleaned name
     **/
    private function clean_manufacturer_name($name)
    {
        return Bluetooth_model::normalizeManufacturer($name);
    }

    /**
     * Lookup vendor name from vendor ID
     *
     * @param string vendor_id
     * @return string vendor name or empty string
     **/
    private function lookup_vendor_id($vendor_id)
    {
        // Extract hex code from vendor_id (handle formats like "0x004C" or "0x004C (Apple)")
        $hexCode = '';
        if (preg_match('/^(0x[0-9a-fA-F]{4})/i', $vendor_id, $matches)) {
            $hexCode = strtolower($matches[1]);
        } else {
            return '';
        }

        // Bluetooth Vendor ID lookup table
        $vendor_lookup = array(
            "0x004c" => "Apple Inc.",
            "0x05ac" => "Apple Inc.",
            "0x046d" => "Logitech, Inc.",
            "0x045e" => "Microsoft Corporation",
            "0x04f2" => "Chicony Electronics Co., Ltd.",
            "0x04e8" => "Samsung Electronics Co., Ltd.",
            "0x0bda" => "Realtek Semiconductor Corp.",
            "0x0781" => "SanDisk Corporation",
            "0x0951" => "Kingston Technology Company, Inc.",
            "0x0930" => "Toshiba Corporation",
            "0x04f3" => "Elan Microelectronics Corp.",
            "0x0cf3" => "Atheros Communications, Inc.",
            "0x0d8c" => "C-Media Electronics, Inc.",
            "0x14e4" => "Broadcom Corporation",
            "0x413c" => "Dell Inc.",
            "0x5986" => "Acer, Inc.",
            "0x0a5c" => "Broadcom Corporation",
            "0x0b05" => "ASUSTeK Computer Inc.",
            "0x0489" => "Foxconn / Hon Hai",
            "0x0e8d" => "MediaTek Inc."
        );

        $vendorName = isset($vendor_lookup[$hexCode]) ? $vendor_lookup[$hexCode] : '';
        
        // Remove common company suffixes
        return $this->clean_manufacturer_name($vendorName);
    }

    /**
     * Lookup product name from vendor ID and product ID
     *
     * @param string vendor_id
     * @param string product_id
     * @return string product name or empty string
     **/
    private function lookup_product_id($vendor_id, $product_id)
    {
        // Extract hex codes from vendor_id and product_id
        $vendorHex = '';
        $productHex = '';
        
        if (preg_match('/^(0x[0-9a-fA-F]{4})/i', $vendor_id, $matches)) {
            $vendorHex = strtolower($matches[1]);
        }
        
        if (preg_match('/^(0x[0-9a-fA-F]{4})/i', $product_id, $matches)) {
            $productHex = strtolower($matches[1]);
        }
        
        if (!$vendorHex || !$productHex) {
            return '';
        }
        
        // Bluetooth Product ID lookup table (vendor:product combinations)
        // Only verified product IDs from actual system_profiler output or confirmed sources
        $product_lookup = array(
            // Apple Inc. (0x004C) - Verified from system_profiler output
            "0x004c:0x0322" => "Magic Keyboard with Numeric Keypad",
            "0x004c:0x0323" => "Magic Mouse",
            "0x004c:0x030f" => "Magic Trackpad",
            "0x004c:0x030d" => "Magic Keyboard",
            "0x004c:0x030e" => "Magic Mouse",
            "0x004c:0x200a" => "AirPods Max (Lightning)",
            "0x004c:0x201b" => "AirPods 4 with Active Noise Cancellation",
            
            // Apple Inc. (0x05AC) - Verified from system_profiler output
            "0x05ac:0x0322" => "Magic Keyboard with Numeric Keypad",
            "0x05ac:0x0323" => "Magic Mouse",
            "0x05ac:0x030f" => "Magic Trackpad",
            "0x05ac:0x030d" => "Magic Keyboard",
            "0x05ac:0x030e" => "Magic Mouse",
            "0x05ac:0x0220" => "Bluetooth Keyboard",
            "0x05ac:0x200a" => "AirPods Max (Lightning)",
            "0x05ac:0x201b" => "AirPods 4 with Active Noise Cancellation",
        );
        
        $lookupKey = $vendorHex . ':' . $productHex;
        return isset($product_lookup[$lookupKey]) ? $product_lookup[$lookupKey] : '';
    }
}