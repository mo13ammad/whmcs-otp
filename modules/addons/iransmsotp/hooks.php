<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Settings.php';
require_once __DIR__ . '/lib/Phone.php';

use IranSmsOtp\Phone;
use IranSmsOtp\Settings;
use WHMCS\Database\Capsule;

add_hook('ClientAreaPageLogin', 1, function ($vars) {
    $settings = Settings::all();
    if ($settings['enabled'] !== 'on') {
        return array();
    }

    if ($settings['replace_login'] === 'on' && empty($_POST)) {
        header('Location: index.php?m=iransmsotp');
        exit;
    }

    return array(
        'iransmsotp_login_url' => 'index.php?m=iransmsotp',
        'iransmsotp_show_login_link' => $settings['show_login_link'] === 'on',
    );
});

add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    $settings = Settings::all();
    if ($settings['enabled'] !== 'on' || $settings['show_login_link'] !== 'on') {
        return '';
    }
    if (!isset($vars['templatefile']) || $vars['templatefile'] !== 'login') {
        return '';
    }

    return '<script>
document.addEventListener("DOMContentLoaded",function(){
  var forms=document.querySelectorAll("form");
  if(!forms.length){return;}
  var link=document.createElement("a");
  link.href="index.php?m=iransmsotp";
  link.className="btn btn-default btn-block";
  link.style.marginTop="10px";
  link.textContent="ورود با رمز یکبار مصرف پیامکی";
  forms[0].appendChild(link);
});
</script>';
});

add_hook('ClientDetailsValidation', 1, function ($vars) {
    $settings = Settings::all();
    if ($settings['enabled'] !== 'on' || $settings['prevent_duplicate_phone'] !== 'on') {
        return array();
    }

    $phone = isset($vars['phonenumber']) ? Phone::normalize($vars['phonenumber']) : '';
    if ($phone === '') {
        return array();
    }

    $currentClientId = isset($vars['userid']) ? (int) $vars['userid'] : 0;
    $clients = Capsule::table('tblclients')->select('id', 'phonenumber')->get();
    foreach ($clients as $client) {
        if ((int) $client->id !== $currentClientId && Phone::normalize($client->phonenumber) === $phone) {
            return array('این شماره موبایل قبلاً برای یک حساب دیگر ثبت شده است.');
        }
    }

    return array();
});
