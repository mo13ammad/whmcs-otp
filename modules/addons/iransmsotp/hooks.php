<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Settings.php';
require_once __DIR__ . '/lib/Phone.php';
require_once __DIR__ . '/lib/EventCatalog.php';
require_once __DIR__ . '/lib/TemplateRenderer.php';
require_once __DIR__ . '/lib/SmsGateway.php';
require_once __DIR__ . '/lib/SmsService.php';

use IranSmsOtp\EventCatalog;
use IranSmsOtp\Phone;
use IranSmsOtp\Settings;
use IranSmsOtp\SmsService;
use WHMCS\Database\Capsule;

foreach (EventCatalog::events() as $eventKey => $event) {
    add_hook($event['hook'], 1, function ($vars) use ($eventKey) {
        $service = new SmsService(Settings::all());
        $service->handleEvent($eventKey, is_array($vars) ? $vars : array());
    });
}

add_hook('DailyCronJob', 1, function ($vars) {
    $service = new SmsService(Settings::all());
    $service->sendQueued();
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
