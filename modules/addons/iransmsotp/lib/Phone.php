<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

class Phone
{
    public static function normalize($phone)
    {
        $map = array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        );
        $phone = strtr(trim((string) $phone), $map);
        $digits = preg_replace('/\D+/', '', $phone);

        if (strpos($digits, '0098') === 0) {
            $digits = substr($digits, 4);
        }
        if (strpos($digits, '98') === 0 && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        }
        if (strpos($digits, '9') === 0 && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public static function isValidIranMobile($phone)
    {
        return (bool) preg_match('/^09\d{9}$/', self::normalize($phone));
    }

    public static function findClients($phone)
    {
        $normalized = self::normalize($phone);
        $clients = Capsule::table('tblclients')
            ->select('id', 'firstname', 'lastname', 'email', 'phonenumber', 'status')
            ->whereIn('status', array('Active', 'Inactive'))
            ->get();

        $matches = array();
        foreach ($clients as $client) {
            if (self::normalize($client->phonenumber) === $normalized) {
                $matches[] = $client;
            }
        }

        return $matches;
    }
}
