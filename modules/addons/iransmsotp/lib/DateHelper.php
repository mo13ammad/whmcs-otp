<?php

namespace IranSmsOtp;

class DateHelper
{
    public static function format($datetime, $calendar = 'jalali')
    {
        if (!$datetime) {
            return '';
        }

        $timestamp = is_numeric($datetime) ? (int) $datetime : strtotime($datetime);
        if ($calendar !== 'jalali') {
            return date('Y-m-d H:i:s', $timestamp);
        }

        list($jy, $jm, $jd) = self::gregorianToJalali(
            (int) date('Y', $timestamp),
            (int) date('m', $timestamp),
            (int) date('d', $timestamp)
        );

        return sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, date('H:i:s', $timestamp));
    }

    private static function gregorianToJalali($gy, $gm, $gd)
    {
        $gdm = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + (int) (($gy2 + 3) / 4)
            - (int) (($gy2 + 99) / 100) + (int) (($gy2 + 399) / 400)
            + $gd + $gdm[$gm - 1];
        $jy = -1595 + (33 * (int) ($days / 12053));
        $days %= 12053;
        $jy += 4 * (int) ($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int) ($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return array($jy, $jm, $jd);
    }
}
