<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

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
            'message_template' => 'کد ورود شما: {code}',
            'replace_login' => '',
            'show_login_link' => 'on',
            'prevent_duplicate_phone' => '',
            'otp_length' => '5',
            'otp_ttl' => '120',
            'resend_interval' => '60',
            'max_per_phone_hour' => '5',
            'max_per_ip_hour' => '20',
            'date_calendar' => 'jalali',
            'admin_username' => '',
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
}
