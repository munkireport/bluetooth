<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Add Bluetooth improvement columns and normalize manufacturer labels.
 */
class BluetoothAddFieldsAndNormalizeManufacturers extends Migration
{
    private $tableName = 'bluetooth';

    public function up()
    {
        $capsule = new Capsule();

        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->integer('timestamp')->nullable();
            $table->string('device_type')->nullable();
            $table->string('device_serialNumber')->nullable();
            $table->string('device_caseVersion')->nullable();
            $table->string('controller_productID')->nullable();

            $table->index('timestamp');
            $table->index('device_type');
            $table->index('device_serialNumber');
        });

        // Normalize manufacturer labels in place (trailing commas / hex parentheticals).
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }
        if (!$capsule::schema()->hasColumn($this->tableName, 'manufacturer')) {
            return;
        }

        $conn = $capsule::connection();
        $names = $conn->table($this->tableName)
            ->whereNotNull('manufacturer')
            ->where('manufacturer', '!=', '')
            ->distinct()
            ->pluck('manufacturer');

        foreach ($names as $name) {
            $normalized = $this->normalizeManufacturer($name);
            if ($normalized === null || $normalized === '' || $normalized === $name) {
                continue;
            }
            $conn->table($this->tableName)
                ->where('manufacturer', $name)
                ->update(['manufacturer' => $normalized]);
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropIndex(['timestamp']);
            $table->dropIndex(['device_type']);
            $table->dropIndex(['device_serialNumber']);

            $table->dropColumn('timestamp');
            $table->dropColumn('device_type');
            $table->dropColumn('device_serialNumber');
            $table->dropColumn('device_caseVersion');
            $table->dropColumn('controller_productID');
        });
        // Manufacturer backfill is non-destructive; originals are not restored.
    }

    /**
     * Keep in sync with Bluetooth_model::normalizeManufacturer().
     *
     * @param string|null $name
     * @return string|null
     */
    private function normalizeManufacturer($name)
    {
        if ($name === null || $name === '') {
            return $name;
        }

        $cleaned = trim($name);
        $cleaned = preg_replace(
            '/\s*\((?:0x[0-9a-fA-F]+(?:\s*,\s*0x[0-9a-fA-F]+)*)\)\s*$/i',
            '',
            $cleaned
        );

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
