<?php
/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Bluetooth_model::class, function (Faker\Generator $faker) {
    $devices = [
        ['MX Master 3S', 'Logitech', 1, null],
        ['Magic Keyboard', 'Apple', 0, 87],
        ['Magic Mouse', 'Apple', 0, 64],
        ['AirPods Pro', 'Apple', 0, null],
        [null, null, null, null], // controller-only row like real Macs
    ];
    list($name, $mfr, $connected, $batt) = $faker->randomElement($devices);

    return [
        'machine_address' => sprintf('02:%02X:%02X:%02X:%02X:%02X', $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255)),
        'autoseek_keyboard' => 0,
        'autoseek_pointing' => 0,
        'connectable' => 1,
        'discoverable' => 0,
        'hardware_transport' => $name ? null : 'PCIe',
        'machine_name' => '',
        'power' => 1,
        'remotewake' => 1,
        'supports_handoff' => 1,
        'supports_instanthotspot' => 1,
        'supports_airdrop' => 1,
        'supports_lowenergy' => 1,
        'vendor_id' => '',
        'apple_bluetooth_version' => '',
        'device_name' => $name,
        'device_address' => $name ? sprintf('02:%02X:%02X:%02X:%02X:%02X', $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255)) : null,
        'rssi' => $connected ? $faker->numberBetween(-70, -40) : null,
        'batterypercent' => $batt,
        'isnormallyconnectable' => $name ? 1 : null,
        'isconfigured' => $name ? 1 : null,
        'isconnected' => $connected,
        'ispaired' => $name ? 1 : null,
        'manufacturer' => $mfr,
        'majorclass' => '',
        'minorclass' => '',
        'services' => '',
        'controller_chipset' => '',
        'controller_firmware' => '',
        'controller_productID' => '',
        'device_firmware' => '',
        'device_productid' => '',
        'device_vendorid' => '',
        'device_type' => $name ? $faker->randomElement(['Keyboard', 'Mouse', 'Headset', 'Other']) : null,
        'device_serialNumber' => $name ? strtoupper($faker->bothify('??########')) : null,
        'device_caseVersion' => ($name === 'AirPods Pro') ? $faker->numerify('#.#.#') : null,
        'timestamp' => $faker->unixTime(),
    ];
});
