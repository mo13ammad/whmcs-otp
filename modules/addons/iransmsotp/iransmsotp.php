<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Settings.php';
require_once __DIR__ . '/lib/Phone.php';
require_once __DIR__ . '/lib/DateHelper.php';
require_once __DIR__ . '/lib/SmsGateway.php';
require_once __DIR__ . '/lib/OtpService.php';
require_once __DIR__ . '/lib/Installer.php';

use IranSmsOtp\DateHelper;
use IranSmsOtp\Installer;
use IranSmsOtp\OtpService;
use IranSmsOtp\Phone;
use IranSmsOtp\Settings;
use WHMCS\Database\Capsule;

function iransmsotp_config()
{
    return array(
        'name' => 'Iran SMS OTP Login',
        'description' => 'ورود مشتریان WHMCS با رمز یکبار مصرف پیامکی و شماره موبایل.',
        'version' => '1.0.0',
        'author' => 'WHMCS SMS OTP',
        'language' => 'farsi',
        'fields' => array(),
    );
}

function iransmsotp_activate()
{
    return Installer::activate();
}

function iransmsotp_deactivate()
{
    return Installer::deactivate();
}

function iransmsotp_output($vars)
{
    $settings = Settings::all();
    $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
    $message = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['iransmsotp_save_settings'])) {
        check_token('WHMCS.admin.default');
        Settings::save($_POST);
        $settings = Settings::all();
        $message = '<div class="successbox">تنظیمات ذخیره شد.</div>';
    }

    echo '<link rel="stylesheet" href="../modules/addons/iransmsotp/assets/css/admin.css">';
    echo '<div class="iransmsotp-admin" dir="rtl">';
    echo '<h2>Iran SMS OTP Login</h2>';
    echo '<p>مدیریت ورود پیامکی، گزارش ارسال‌ها، شماره‌های ناموجود و نشست‌های OTP.</p>';
    echo '<nav class="iransmsotp-tabs">';
    foreach (array('dashboard' => 'داشبورد', 'settings' => 'تنظیمات', 'logs' => 'لاگ پیامک', 'missing' => 'شماره‌های ناموجود', 'sessions' => 'OTP Sessions') as $key => $label) {
        $active = $page === $key ? ' active' : '';
        echo '<a class="' . $active . '" href="addonmodules.php?module=iransmsotp&page=' . $key . '">' . $label . '</a>';
    }
    echo '</nav>' . $message;

    if ($page === 'settings') {
        iransmsotp_render_settings($settings);
    } elseif ($page === 'logs') {
        iransmsotp_render_logs($settings);
    } elseif ($page === 'missing') {
        iransmsotp_render_missing($settings);
    } elseif ($page === 'sessions') {
        iransmsotp_render_sessions($settings);
    } else {
        iransmsotp_render_dashboard($settings);
    }

    echo '</div>';
}

function iransmsotp_clientarea($vars)
{
    $settings = Settings::all();
    $lang = iransmsotp_lang($vars);
    $step = 'phone';
    $alert = '';
    $phone = isset($_POST['phone']) ? Phone::normalize($_POST['phone']) : '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $service = new OtpService($settings);
        if (isset($_POST['send_otp'])) {
            if (function_exists('validate_token')) {
                validate_token('WHMCS.default');
            }
            $result = $service->request($_POST['phone'], $_SERVER['REMOTE_ADDR'], isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '');
            if ($result['success']) {
                $step = 'verify';
                $alert = $lang['otp_sent'];
                $phone = $result['phone'];
            } else {
                $alert = isset($lang[$result['message']]) ? $lang[$result['message']] : $lang['request_failed'];
            }
        } elseif (isset($_POST['verify_otp'])) {
            if (function_exists('validate_token')) {
                validate_token('WHMCS.default');
            }
            $step = 'verify';
            $result = $service->verify($_POST['phone'], $_POST['otp'], $_SERVER['REMOTE_ADDR']);
            if ($result['success']) {
                $url = $service->createLoginUrl($result['client_id']);
                if ($url !== '') {
                    header('Location: ' . $url);
                    exit;
                }
                $alert = $lang['sso_failed'];
            } else {
                $alert = isset($lang[$result['message']]) ? $lang[$result['message']] : $lang['request_failed'];
            }
        }
    }

    return array(
        'pagetitle' => $lang['page_title'],
        'breadcrumb' => array('index.php?m=iransmsotp' => $lang['page_title']),
        'templatefile' => 'login',
        'requirelogin' => false,
        'forcessl' => true,
        'vars' => array(
            'iransmsotp_lang' => $lang,
            'iransmsotp_step' => $step,
            'iransmsotp_alert' => $alert,
            'iransmsotp_phone' => $phone,
            'iransmsotp_settings' => $settings,
        ),
    );
}

function iransmsotp_render_dashboard(array $settings)
{
    $sms = Capsule::table('mod_iransmsotp_sms_logs')->count();
    $missing = Capsule::table('mod_iransmsotp_missing_numbers')->count();
    $pending = Capsule::table('mod_iransmsotp_otps')->where('status', 'pending')->count();
    $verified = Capsule::table('mod_iransmsotp_otps')->where('status', 'verified')->count();

    echo '<div class="iransmsotp-grid">';
    foreach (array('کل پیامک‌ها' => $sms, 'شماره‌های ناموجود' => $missing, 'نشست‌های فعال' => $pending, 'ورودهای موفق' => $verified) as $label => $value) {
        echo '<section><strong>' . (int) $value . '</strong><span>' . $label . '</span></section>';
    }
    echo '</div>';
    echo '<p><b>آدرس ورود موبایلی:</b> <code>index.php?m=iransmsotp</code></p>';
}

function iransmsotp_render_settings(array $settings)
{
    echo '<form method="post" class="iransmsotp-form">';
    echo generate_token('plain');
    echo '<input type="hidden" name="iransmsotp_save_settings" value="1">';
    $providers = array('generic', 'kavenegar', 'smsir', 'ippanel', 'farazsms', 'melipayamak', 'ghasedak');
    echo '<label>درگاه پیامک<select name="provider">';
    foreach ($providers as $provider) {
        $selected = $settings['provider'] === $provider ? ' selected' : '';
        echo '<option value="' . $provider . '"' . $selected . '>' . $provider . '</option>';
    }
    echo '</select></label>';

    foreach (array(
        'api_key' => 'API Key',
        'username' => 'نام کاربری پنل',
        'password' => 'رمز عبور پنل',
        'sender' => 'شماره/خط ارسال کننده',
        'pattern_code' => 'کد پترن',
        'generic_url' => 'Generic URL با placeholder ها',
        'message_template' => 'متن پیامک',
        'admin_username' => 'نام کاربری ادمین برای localAPI',
        'otp_length' => 'طول کد',
        'otp_ttl' => 'انقضا کد به ثانیه',
        'resend_interval' => 'فاصله ارسال مجدد به ثانیه',
        'max_per_phone_hour' => 'حداکثر ارسال هر شماره در ساعت',
        'max_per_ip_hour' => 'حداکثر ارسال هر IP در ساعت',
    ) as $key => $label) {
        $value = htmlspecialchars($settings[$key], ENT_QUOTES, 'UTF-8');
        echo '<label>' . $label . '<input type="text" name="' . $key . '" value="' . $value . '"></label>';
    }

    echo '<label>Generic Method<select name="generic_method"><option value="POST"' . ($settings['generic_method'] === 'POST' ? ' selected' : '') . '>POST</option><option value="GET"' . ($settings['generic_method'] === 'GET' ? ' selected' : '') . '>GET</option></select></label>';
    echo '<label>نمایش تاریخ<select name="date_calendar"><option value="jalali"' . ($settings['date_calendar'] === 'jalali' ? ' selected' : '') . '>شمسی</option><option value="gregorian"' . ($settings['date_calendar'] === 'gregorian' ? ' selected' : '') . '>میلادی</option></select></label>';

    foreach (array('enabled' => 'فعال', 'replace_login' => 'جایگزین صفحه ورود اصلی', 'show_login_link' => 'نمایش لینک در صفحه ورود', 'prevent_duplicate_phone' => 'جلوگیری از ثبت شماره تکراری') as $key => $label) {
        echo '<label class="check"><input type="checkbox" name="' . $key . '" value="on"' . ($settings[$key] === 'on' ? ' checked' : '') . '> ' . $label . '</label>';
    }

    echo '<button type="submit" class="btn btn-primary">ذخیره تنظیمات</button>';
    echo '</form>';
}

function iransmsotp_render_logs(array $settings)
{
    $rows = Capsule::table('mod_iransmsotp_sms_logs')->orderBy('id', 'desc')->limit(100)->get();
    iransmsotp_table(array('ID', 'موبایل', 'درگاه', 'وضعیت', 'متن', 'پاسخ خام', 'تاریخ'), $rows, function ($row) use ($settings) {
        return array($row->id, $row->phone_norm, $row->provider, $row->status, $row->message, '<pre>' . htmlspecialchars(substr($row->response_raw, 0, 500), ENT_QUOTES, 'UTF-8') . '</pre>', DateHelper::format($row->created_at, $settings['date_calendar']));
    });
}

function iransmsotp_render_missing(array $settings)
{
    $rows = Capsule::table('mod_iransmsotp_missing_numbers')->orderBy('last_attempt_at', 'desc')->limit(100)->get();
    iransmsotp_table(array('ID', 'موبایل', 'IP', 'تعداد تلاش', 'آخرین تلاش', 'User Agent'), $rows, function ($row) use ($settings) {
        return array($row->id, $row->phone_norm, $row->ip_address, $row->attempts, DateHelper::format($row->last_attempt_at, $settings['date_calendar']), htmlspecialchars($row->user_agent, ENT_QUOTES, 'UTF-8'));
    });
}

function iransmsotp_render_sessions(array $settings)
{
    $rows = Capsule::table('mod_iransmsotp_otps')->orderBy('id', 'desc')->limit(100)->get();
    iransmsotp_table(array('ID', 'موبایل', 'Client ID', 'وضعیت', 'تلاش', 'IP', 'انقضا', 'ایجاد'), $rows, function ($row) use ($settings) {
        return array($row->id, $row->phone_norm, $row->client_id, $row->status, $row->attempts, $row->ip_address, DateHelper::format($row->expires_at, $settings['date_calendar']), DateHelper::format($row->created_at, $settings['date_calendar']));
    });
}

function iransmsotp_table(array $headers, $rows, $mapper)
{
    echo '<div class="tablebg"><table class="datatable" width="100%"><thead><tr>';
    foreach ($headers as $header) {
        echo '<th>' . $header . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($mapper($row) as $cell) {
            echo '<td>' . $cell . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function iransmsotp_lang($vars = array())
{
    $language = isset($vars['language']) ? $vars['language'] : (isset($_SESSION['Language']) ? $_SESSION['Language'] : 'farsi');
    $file = __DIR__ . '/lang/' . basename($language) . '.php';
    if (!file_exists($file)) {
        $file = __DIR__ . '/lang/english.php';
    }

    $_ADDONLANG = array();
    require $file;
    return $_ADDONLANG;
}
