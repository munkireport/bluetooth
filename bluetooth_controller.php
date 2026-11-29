<?php 

/**
 * Bluetooth module class
 *
 * @package munkireport
 * @author tuxudo
 **/
class Bluetooth_controller extends Module_controller
{
    /*** Protect methods with auth! ****/
    function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    /**
     * Default method
     * @author tuxudo
     *
     **/
    function index()
    {
        echo "You've loaded the bluetooth module!";
    }

    /**
    * Retrieve bluetooth power state data in json format
    *
    * @return void
    * @author tuxudo
    **/
    public function get_power_state()
    {
        jsonView(
            Bluetooth_model::selectRaw("COUNT(CASE WHEN `power` = '1' THEN 1 END) AS 'on'")
                ->selectRaw("COUNT(CASE WHEN `power` = '0' THEN 1 END) AS 'off'")
                ->filter()
                ->first()
                ->toLabelCount()
        );
    }

     /**
     * REST API for retrieving low battery for widget
     * @tuxudo
     *
     **/
     public function bluetooth_low_battery()
     {
        jsonView(
            Bluetooth_model::selectRaw('bluetooth.serial_number, batterypercent as percent, device_name')
                ->where('batterypercent', '<=', 15)
                ->filter()
                ->get()
                ->toArray()
        );
   }

    /**
     * Battery buckets for button widget (devices with a reported %).
     **/
    public function get_battery_stats()
    {
        jsonView(
            Bluetooth_model::selectRaw("COUNT(CASE WHEN batterypercent IS NOT NULL AND batterypercent <= 15 THEN 1 END) AS 'critical'")
                ->selectRaw("COUNT(CASE WHEN batterypercent > 15 AND batterypercent <= 30 THEN 1 END) AS 'low'")
                ->selectRaw("COUNT(CASE WHEN batterypercent > 30 THEN 1 END) AS 'ok'")
                ->selectRaw("COUNT(CASE WHEN batterypercent IS NULL AND device_address IS NOT NULL AND device_address != '' THEN 1 END) AS 'no_battery'")
                ->filter()
                ->first()
                ->toLabelCount()
        );
    }

    /**
     * Device type counts (paired/known devices).
     **/
    public function get_device_types()
    {
        $rows = Bluetooth_model::selectRaw('device_type, COUNT(*) AS count')
            ->whereNotNull('device_type')
            ->where('device_type', '!=', '')
            ->filter()
            ->groupBy('device_type')
            ->orderBy('count', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            if ((int) $row->count > 0) {
                $out[] = [
                    'device_type' => $row->device_type,
                    'count' => (int) $row->count,
                ];
            }
        }
        jsonView($out);
    }

    /**
     * Manufacturer counts (paired/known devices).
     * Aggregates after normalizing so "Logitech," / "Logitech, Inc." collapse.
     **/
    public function get_manufacturers()
    {
        $rows = Bluetooth_model::selectRaw('manufacturer, COUNT(*) AS count')
            ->whereNotNull('manufacturer')
            ->where('manufacturer', '!=', '')
            ->filter()
            ->groupBy('manufacturer')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $name = Bluetooth_model::normalizeManufacturer($row->manufacturer);
            if ($name === null || $name === '') {
                continue;
            }
            if (!isset($totals[$name])) {
                $totals[$name] = 0;
            }
            $totals[$name] += (int) $row->count;
        }

        arsort($totals);

        $out = [];
        foreach ($totals as $manufacturer => $count) {
            if ($count > 0) {
                $out[] = [
                    'manufacturer' => $manufacturer,
                    'count' => $count,
                ];
            }
        }
        jsonView($out);
    }

    /**
     * Controller chipset counts (one filled row per Mac typically).
     **/
    public function get_chipsets()
    {
        $rows = Bluetooth_model::selectRaw('controller_chipset, COUNT(*) AS count')
            ->whereNotNull('controller_chipset')
            ->where('controller_chipset', '!=', '')
            ->filter()
            ->groupBy('controller_chipset')
            ->orderBy('count', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            if ((int) $row->count > 0) {
                $label = $row->controller_chipset === 'THIRD_PARTY_DONGLE'
                    ? 'THIRD_PARTY_DONGLE'
                    : $row->controller_chipset;
                $out[] = [
                    'controller_chipset' => $label,
                    'count' => (int) $row->count,
                ];
            }
        }
        jsonView($out);
    }

    /**
     * Connected vs not-connected device rows.
     **/
    public function get_connection_state()
    {
        jsonView(
            Bluetooth_model::selectRaw("COUNT(CASE WHEN `isconnected` = '1' THEN 1 END) AS 'connected'")
                ->selectRaw("COUNT(CASE WHEN `isconnected` = '0' THEN 1 END) AS 'not_connected'")
                ->selectRaw("COUNT(CASE WHEN `isconnected` IS NULL AND device_address IS NOT NULL AND device_address != '' THEN 1 END) AS 'unknown'")
                ->filter()
                ->first()
                ->toLabelCount()
        );
    }

    /**
     * Remote Wake preference (controller rows).
     **/
    public function get_remote_wake()
    {
        jsonView(
            Bluetooth_model::selectRaw("COUNT(CASE WHEN `remotewake` = '1' THEN 1 END) AS 'on'")
                ->selectRaw("COUNT(CASE WHEN `remotewake` = '0' THEN 1 END) AS 'off'")
                ->selectRaw("COUNT(CASE WHEN `remotewake` IS NULL AND machine_address IS NOT NULL AND machine_address != '' THEN 1 END) AS 'unknown'")
                ->filter()
                ->first()
                ->toLabelCount()
        );
    }

    /**
     * Discoverable controller state.
     **/
    public function get_discoverable()
    {
        jsonView(
            Bluetooth_model::selectRaw("COUNT(CASE WHEN `discoverable` = '1' THEN 1 END) AS 'on'")
                ->selectRaw("COUNT(CASE WHEN `discoverable` = '0' THEN 1 END) AS 'off'")
                ->selectRaw("COUNT(CASE WHEN `discoverable` IS NULL AND machine_address IS NOT NULL AND machine_address != '' THEN 1 END) AS 'unknown'")
                ->filter()
                ->first()
                ->toLabelCount()
        );
    }

    /**
     * Retrieve data in json format
     *
     **/
    public function get_bluetooth_data($serial_number)
    {
        jsonView(
            Bluetooth_model::select()
                ->where('bluetooth.serial_number', $serial_number)
                ->filter()
                ->get()
                ->toArray()
        );
   }
} // End class Bluetooth_controller
