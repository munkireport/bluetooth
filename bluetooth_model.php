<?php

use munkireport\models\MRModel as Eloquent;

class Bluetooth_model extends Eloquent
{
    protected $table = 'bluetooth';

    protected $fillable = [
        'serial_number',
        'machine_address',
        'autoseek_keyboard',
        'autoseek_pointing',
        'connectable',
        'discoverable',
        'hardware_transport',
        'machine_name',
        'power',
        'remotewake',
        'supports_handoff',
        'supports_instanthotspot',
        'supports_airdrop',
        'supports_lowenergy',
        'vendor_id',
        'apple_bluetooth_version',
        'device_name',
        'device_address',
        'rssi',
        'batterypercent',
        'isnormallyconnectable',
        'isconfigured',
        'isconnected',
        'ispaired',
        'manufacturer',
        'majorclass',
        'minorclass',
        'services',
        'controller_chipset',
        'controller_firmware',
        'controller_productID',
        'device_firmware',
        'device_productid',
        'device_vendorid',
        'device_type',
        'device_serialNumber',
        'device_caseVersion',
        'timestamp',
    ];

    public $timestamps = false;

    /**
     * Normalize manufacturer labels for storage and widget aggregation.
     * Strips legal suffixes and trailing Bluetooth company-id parentheticals.
     *
     * @param string|null $name
     * @return string|null
     */
    public static function normalizeManufacturer($name)
    {
        if ($name === null || $name === '') {
            return $name;
        }

        $cleaned = trim($name);

        // Apple/Broadcom style: "Apple (0x9, 0x7700)" / "Unknown (0x6, 0x470A)"
        $cleaned = preg_replace(
            '/\s*\((?:0x[0-9a-fA-F]+(?:\s*,\s*0x[0-9a-fA-F]+)*)\)\s*$/i',
            '',
            $cleaned
        );

        // Strip legal suffixes repeatedly (handles "Co., Ltd.").
        // Require comma or whitespace before the suffix so brands like Cisco/Orico stay intact.
        $suffix = '/(?:,\s*|\s+)(?:Inc\.?|Incorporated|Corporation|Corp\.?|L\.?L\.?C\.?|Ltd\.?|Limited|Company|Co\.?)\.?\s*$/i';
        $prev = null;
        while ($prev !== $cleaned) {
            $prev = $cleaned;
            $cleaned = preg_replace($suffix, '', $cleaned);
            $cleaned = rtrim($cleaned, " \t,");
        }

        return trim($cleaned);
    }
}
