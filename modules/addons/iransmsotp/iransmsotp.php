<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Settings.php';
require_once __DIR__ . '/lib/Phone.php';
require_once __DIR__ . '/lib/DateHelper.php';
require_once __DIR__ . '/lib/SmsGateway.php';
require_once __DIR__ . '/lib/EventCatalog.php';
require_once __DIR__ . '/lib/TemplateRenderer.php';
require_once __DIR__ . '/lib/SmsService.php';
require_once __DIR__ . '/lib/Installer.php';

use IranSmsOtp\DateHelper;
use IranSmsOtp\EventCatalog;
use IranSmsOtp\Installer;
use IranSmsOtp\Phone;
use IranSmsOtp\Settings;
use IranSmsOtp\SmsGateway;
use IranSmsOtp\SmsService;
use IranSmsOtp\TemplateRenderer;
use WHMCS\Database\Capsule;

function iransmsotp_config()
{
    return array(
        'name' => 'Iran WHMCS SMS Notifications',
        'description' => 'ماژول پیامک و آگاه‌سازی WHMCS با ارسال رویدادی، صف پس‌زمینه، ارسال انبوه و پشتیبانی از پنل‌های ایرانی.',
        'version' => '2.0.0',
        'author' => 'WHMCS SMS',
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

function iransmsotp_upgrade($vars)
{
    return Installer::activate();
}

function iransmsotp_output($vars)
{
    Installer::activate();
    $settings = Settings::all();
    $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
    $message = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_token('WHMCS.admin.default');

        if (isset($_POST['iransmsotp_save_settings'])) {
            Settings::save($_POST);
            $settings = Settings::all();
            $message = '<div class="successbox">تنظیمات ذخیره شد.</div>';
        }

        if (isset($_POST['iransmsotp_save_events'])) {
            iransmsotp_save_events_from_post();
            $message = '<div class="successbox">تنظیمات رویدادها ذخیره شد.</div>';
        }

        if (isset($_POST['iransmsotp_bulk_send'])) {
            $count = iransmsotp_bulk_send($settings);
            $message = '<div class="successbox">' . (int) $count . ' پیام برای ارسال ثبت شد.</div>';
        }

        if (isset($_POST['iransmsotp_process_queue'])) {
            $service = new SmsService($settings);
            $sent = $service->sendQueued((int) $_POST['limit']);
            $message = '<div class="successbox">' . (int) $sent . ' پیام از صف ارسال شد.</div>';
        }
    }

    echo '<link rel="stylesheet" href="../modules/addons/iransmsotp/assets/css/admin.css">';
    echo '<div class="iransmsotp-admin" dir="rtl">';
    echo '<h2>Iran WHMCS SMS Notifications</h2>';
    echo '<p>ارسال پیامک خودکار، مدیریتی و انبوه برای WHMCS با پشتیبانی از پنل‌های پیامک ایرانی.</p>';
    echo '<nav class="iransmsotp-tabs">';
    foreach (array('dashboard' => 'داشبورد', 'settings' => 'تنظیمات', 'events' => 'رویدادها', 'bulk' => 'ارسال انبوه', 'queue' => 'صف ارسال', 'logs' => 'لاگ پیامک') as $key => $label) {
        $active = $page === $key ? ' active' : '';
        echo '<a class="' . $active . '" href="addonmodules.php?module=iransmsotp&page=' . $key . '">' . $label . '</a>';
    }
    echo '</nav>' . $message;

    if ($page === 'settings') {
        iransmsotp_render_settings($settings);
    } elseif ($page === 'events') {
        iransmsotp_render_events();
    } elseif ($page === 'bulk') {
        iransmsotp_render_bulk();
    } elseif ($page === 'queue') {
        iransmsotp_render_queue($settings);
    } elseif ($page === 'logs') {
        iransmsotp_render_logs($settings);
    } else {
        iransmsotp_render_dashboard($settings);
    }

    echo '</div>';
}

function iransmsotp_clientarea($vars)
{
    return array(
        'pagetitle' => 'SMS Notifications',
        'breadcrumb' => array('index.php?m=iransmsotp' => 'SMS Notifications'),
        'templatefile' => 'disabled',
        'requirelogin' => false,
        'forcessl' => true,
        'vars' => array(),
    );
}

function iransmsotp_render_dashboard(array $settings)
{
    $sms = Capsule::table('mod_iransmsotp_sms_logs')->count();
    $sent = Capsule::table('mod_iransmsotp_sms_logs')->where('status', 'sent')->count();
    $failed = Capsule::table('mod_iransmsotp_sms_logs')->where('status', 'failed')->count();
    $queued = Capsule::schema()->hasTable('mod_iransmsotp_queue') ? Capsule::table('mod_iransmsotp_queue')->where('status', 'queued')->count() : 0;

    echo '<div class="iransmsotp-grid">';
    foreach (array('کل پیامک‌ها' => $sms, 'ارسال موفق' => $sent, 'ارسال ناموفق' => $failed, 'در صف ارسال' => $queued) as $label => $value) {
        echo '<section><strong>' . (int) $value . '</strong><span>' . $label . '</span></section>';
    }
    echo '</div>';
    echo '<p><b>Cron ارسال پس‌زمینه:</b> <code>php modules/addons/iransmsotp/cron.php</code></p>';
    echo '<p><b>تگ‌های عمومی:</b> <code>{client_name}</code> <code>{client_email}</code> <code>{client_phone}</code> <code>{invoice_id}</code> <code>{invoice_total}</code> <code>{service_id}</code> <code>{domain}</code> <code>{ticket_id}</code> <code>{date}</code></p>';
}

function iransmsotp_render_settings(array $settings)
{
    echo '<form method="post" class="iransmsotp-form">';
    echo generate_token('plain');
    echo '<input type="hidden" name="iransmsotp_save_settings" value="1">';
    $providers = array('generic', 'kavenegar', 'smsir', 'ippanel', 'farazsms', 'melipayamak', 'ghasedak');
    echo '<label>درگاه پیش‌فرض<select name="provider">';
    foreach ($providers as $provider) {
        echo '<option value="' . $provider . '"' . ($settings['provider'] === $provider ? ' selected' : '') . '>' . $provider . '</option>';
    }
    echo '</select></label>';

    foreach (array(
        'api_key' => 'API Key',
        'username' => 'نام کاربری پنل',
        'password' => 'رمز عبور پنل',
        'sender' => 'شماره/خط ارسال کننده',
        'pattern_code' => 'کد پترن پیش‌فرض',
        'generic_url' => 'Generic URL',
        'admin_numbers' => 'شماره‌های مدیران، جدا شده با comma',
        'signature' => 'امضای انتهای پیام',
        'send_per_minute' => 'حداکثر ارسال در هر اجرای cron',
    ) as $key => $label) {
        echo '<label>' . $label . '<input type="text" name="' . $key . '" value="' . htmlspecialchars($settings[$key], ENT_QUOTES, 'UTF-8') . '"></label>';
    }

    echo '<label>Generic Method<select name="generic_method"><option value="POST"' . ($settings['generic_method'] === 'POST' ? ' selected' : '') . '>POST</option><option value="GET"' . ($settings['generic_method'] === 'GET' ? ' selected' : '') . '>GET</option></select></label>';
    echo '<label>فیلد موبایل پیش‌فرض<input type="text" name="default_phone_field" value="' . htmlspecialchars($settings['default_phone_field'], ENT_QUOTES, 'UTF-8') . '"></label>';
    echo '<label>نمایش تاریخ<select name="date_calendar"><option value="jalali"' . ($settings['date_calendar'] === 'jalali' ? ' selected' : '') . '>شمسی</option><option value="gregorian"' . ($settings['date_calendar'] === 'gregorian' ? ' selected' : '') . '>میلادی</option></select></label>';

    foreach (array('enabled' => 'فعال', 'background_send' => 'ارسال در پس‌زمینه', 'prevent_duplicate_phone' => 'جلوگیری از شماره تکراری در پروفایل') as $key => $label) {
        echo '<label class="check"><input type="checkbox" name="' . $key . '" value="on"' . ($settings[$key] === 'on' ? ' checked' : '') . '> ' . $label . '</label>';
    }

    echo '<button type="submit" class="btn btn-primary">ذخیره تنظیمات</button>';
    echo '</form>';
}

function iransmsotp_render_events()
{
    $events = Settings::eventSettings();
    $catalog = EventCatalog::events();
    $providers = array('' => 'پیش‌فرض', 'generic' => 'generic', 'kavenegar' => 'kavenegar', 'smsir' => 'smsir', 'ippanel' => 'ippanel', 'farazsms' => 'farazsms', 'melipayamak' => 'melipayamak', 'ghasedak' => 'ghasedak');

    echo '<form method="post">';
    echo generate_token('plain');
    echo '<input type="hidden" name="iransmsotp_save_events" value="1">';
    echo '<div class="iransmsotp-events">';
    foreach ($catalog as $key => $meta) {
        $event = $events[$key];
        echo '<section>';
        echo '<h3>' . htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') . '</h3>';
        echo '<label class="check"><input type="checkbox" name="events[' . $key . '][enabled]" value="1"' . (!empty($event['enabled']) ? ' checked' : '') . '> فعال</label>';
        echo '<label class="check"><input type="checkbox" name="events[' . $key . '][send_user]" value="1"' . (!empty($event['send_user']) ? ' checked' : '') . '> ارسال به کاربر</label>';
        echo '<label class="check"><input type="checkbox" name="events[' . $key . '][send_admin]" value="1"' . (!empty($event['send_admin']) ? ' checked' : '') . '> ارسال به مدیر</label>';
        echo '<label>Provider<select name="events[' . $key . '][provider]">';
        foreach ($providers as $provider => $label) {
            echo '<option value="' . $provider . '"' . ($event['provider'] === $provider ? ' selected' : '') . '>' . $label . '</option>';
        }
        echo '</select></label>';
        echo '<label>Pattern Code<input type="text" name="events[' . $key . '][pattern_code]" value="' . htmlspecialchars($event['pattern_code'], ENT_QUOTES, 'UTF-8') . '"></label>';
        echo '<label>فیلد موبایل<input type="text" name="events[' . $key . '][phone_field]" value="' . htmlspecialchars($event['phone_field'], ENT_QUOTES, 'UTF-8') . '"></label>';
        echo '<label>شماره مدیران اختصاصی<input type="text" name="events[' . $key . '][admin_numbers]" value="' . htmlspecialchars($event['admin_numbers'], ENT_QUOTES, 'UTF-8') . '"></label>';
        echo '<label>متن کاربر<textarea name="events[' . $key . '][user_template]">' . htmlspecialchars($event['user_template'], ENT_QUOTES, 'UTF-8') . '</textarea></label>';
        echo '<label>متن مدیر<textarea name="events[' . $key . '][admin_template]">' . htmlspecialchars($event['admin_template'], ENT_QUOTES, 'UTF-8') . '</textarea></label>';
        echo '</section>';
    }
    echo '</div><button type="submit" class="btn btn-primary">ذخیره رویدادها</button></form>';
}

function iransmsotp_render_bulk()
{
    echo '<form method="post" class="iransmsotp-form">';
    echo generate_token('plain');
    echo '<input type="hidden" name="iransmsotp_bulk_send" value="1">';
    echo '<label>گیرندگان<select name="target"><option value="active">مشتریان فعال</option><option value="all">همه مشتریان</option><option value="inactive">مشتریان غیرفعال</option></select></label>';
    echo '<label>Provider<select name="provider"><option value="">پیش‌فرض</option><option value="generic">generic</option><option value="kavenegar">kavenegar</option><option value="smsir">smsir</option><option value="ippanel">ippanel</option><option value="farazsms">farazsms</option><option value="melipayamak">melipayamak</option><option value="ghasedak">ghasedak</option></select></label>';
    echo '<label>Pattern Code<input type="text" name="pattern_code"></label>';
    echo '<label class="wide">متن پیام<textarea name="message" required>سلام {client_name}</textarea></label>';
    echo '<button type="submit" class="btn btn-primary">ثبت ارسال انبوه</button>';
    echo '</form>';
}

function iransmsotp_render_queue(array $settings)
{
    echo '<form method="post" class="iransmsotp-inline">';
    echo generate_token('plain');
    echo '<input type="hidden" name="iransmsotp_process_queue" value="1">';
    echo '<input type="number" name="limit" value="' . (int) $settings['send_per_minute'] . '" min="1">';
    echo '<button type="submit" class="btn btn-primary">ارسال دستی صف</button>';
    echo '</form>';

    $rows = Capsule::table('mod_iransmsotp_queue')->orderBy('id', 'desc')->limit(100)->get();
    iransmsotp_table(array('ID', 'رویداد', 'نوع', 'موبایل', 'درگاه', 'وضعیت', 'تلاش', 'تاریخ'), $rows, function ($row) use ($settings) {
        return array($row->id, $row->event_key, $row->recipient_type, $row->phone_norm, $row->provider, $row->status, $row->attempts, DateHelper::format($row->created_at, $settings['date_calendar']));
    });
}

function iransmsotp_render_logs(array $settings)
{
    $rows = Capsule::table('mod_iransmsotp_sms_logs')->orderBy('id', 'desc')->limit(150)->get();
    iransmsotp_table(array('ID', 'رویداد', 'نوع', 'موبایل', 'درگاه', 'وضعیت', 'متن', 'پاسخ خام', 'تاریخ'), $rows, function ($row) use ($settings) {
        return array($row->id, $row->event_key, $row->recipient_type, $row->phone_norm, $row->provider, $row->status, nl2br(htmlspecialchars($row->message, ENT_QUOTES, 'UTF-8')), '<pre>' . htmlspecialchars(substr($row->response_raw, 0, 500), ENT_QUOTES, 'UTF-8') . '</pre>', DateHelper::format($row->created_at, $settings['date_calendar']));
    });
}

function iransmsotp_save_events_from_post()
{
    $defaults = EventCatalog::defaults();
    $posted = isset($_POST['events']) && is_array($_POST['events']) ? $_POST['events'] : array();
    foreach ($defaults as $key => $event) {
        $input = isset($posted[$key]) ? $posted[$key] : array();
        $defaults[$key] = array(
            'enabled' => !empty($input['enabled']),
            'send_user' => !empty($input['send_user']),
            'send_admin' => !empty($input['send_admin']),
            'provider' => isset($input['provider']) ? (string) $input['provider'] : '',
            'pattern_code' => isset($input['pattern_code']) ? (string) $input['pattern_code'] : '',
            'phone_field' => isset($input['phone_field']) ? (string) $input['phone_field'] : 'phonenumber',
            'admin_numbers' => isset($input['admin_numbers']) ? (string) $input['admin_numbers'] : '',
            'user_template' => isset($input['user_template']) ? (string) $input['user_template'] : $event['user_template'],
            'admin_template' => isset($input['admin_template']) ? (string) $input['admin_template'] : $event['admin_template'],
        );
    }
    Settings::saveEventSettings($defaults);
}

function iransmsotp_bulk_send(array $settings)
{
    $query = Capsule::table('tblclients');
    if ($_POST['target'] === 'active') {
        $query->where('status', 'Active');
    } elseif ($_POST['target'] === 'inactive') {
        $query->where('status', 'Inactive');
    }

    $service = new SmsService($settings);
    $count = 0;
    foreach ($query->select('id', 'firstname', 'lastname', 'email', 'phonenumber', 'status')->get() as $client) {
        $phone = Phone::normalize($client->phonenumber);
        if ($phone === '') {
            continue;
        }
        $context = array('event' => 'bulk', 'userid' => $client->id);
        $message = TemplateRenderer::render($_POST['message'], $context);
        if ($service->dispatch('bulk', 'client', $phone, $message, $_POST['provider'], $_POST['pattern_code'], $context)) {
            $count++;
        }
    }
    return $count;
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
