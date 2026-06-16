<?php

use IranSmsOtp\Settings;
use IranSmsOtp\SmsService;

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/lib/Settings.php';
require_once __DIR__ . '/lib/Phone.php';
require_once __DIR__ . '/lib/SmsGateway.php';
require_once __DIR__ . '/lib/EventCatalog.php';
require_once __DIR__ . '/lib/TemplateRenderer.php';
require_once __DIR__ . '/lib/SmsService.php';

$settings = Settings::all();
$service = new SmsService($settings);
$sent = $service->sendQueued((int) $settings['send_per_minute']);

if (PHP_SAPI === 'cli') {
    echo 'Sent: ' . (int) $sent . PHP_EOL;
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Sent: ' . (int) $sent;
}
