<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

require_once __DIR__ . '/EventCatalog.php';

class Settings
{
    const TABLE = 'mod_iransmsotp_settings';

    public static function defaults()
    {
        return array(
            'enabled' => 'on',
            'provider' => 'generic',
            'api_key' => '',
            'username' => '',
            'password' => '',
            'sender' => '',
            'pattern_code' => '',
            'generic_url' => '',
            'generic_method' => 'POST',
            'message_template' => '',
            'background_send' => 'on',
            'send_per_minute' => '60',
            'admin_numbers' => '',
            'signature' => '',
            'default_phone_field' => 'phonenumber',
            'event_settings' => json_encode(EventCatalog::defaults()),
            'prevent_duplicate_phone' => '',
            'date_calendar' => 'jalali',
        );
    }

    public static function all()
    {
        $settings = self::defaults();

        if (!Capsule::schema()->hasTable(self::TABLE)) {
            return $settings;
        }

        $rows = Capsule::table(self::TABLE)->get();
        foreach ($rows as $row) {
            $settings[$row->setting_key] = $row->setting_value;
        }

        return $settings;
    }

    public static function get($key, $default = null)
    {
        $settings = self::all();
        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    public static function eventSettings()
    {
        $events = EventCatalog::defaults();
        $saved = json_decode(self::get('event_settings', ''), true);
        if (!is_array($saved)) {
            return $events;
        }

        foreach ($saved as $key => $config) {
            if (isset($events[$key]) && is_array($config)) {
                $events[$key] = array_merge($events[$key], $config);
            }
        }

        return $events;
    }

    public static function event($key)
    {
        $events = self::eventSettings();
        return isset($events[$key]) ? $events[$key] : array();
    }

    public static function save(array $input)
    {
        $defaults = self::defaults();
        foreach ($defaults as $key => $default) {
            $value = isset($input[$key]) ? $input[$key] : '';
            Capsule::table(self::TABLE)->updateOrInsert(
                array('setting_key' => $key),
                array('setting_value' => is_array($value) ? json_encode($value) : (string) $value)
            );
        }
    }

    public static function saveEventSettings(array $events)
    {
        Capsule::table(self::TABLE)->updateOrInsert(
            array('setting_key' => 'event_settings'),
            array('setting_value' => json_encode($events))
        );
    }
}
