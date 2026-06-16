# Iran SMS OTP Login for WHMCS

ماژول ورود با رمز یکبار مصرف پیامکی برای WHMCS. این افزونه به مشتری اجازه می‌دهد به جای ایمیل و رمز عبور، با شماره موبایل ثبت‌شده در حساب خود OTP دریافت کند و وارد ناحیه کاربری شود.

## Features

- ورود مشتری با شماره موبایل و OTP
- ثبت شماره‌هایی که در WHMCS وجود ندارند برای تحلیل امنیتی و پیگیری فروش
- گزارش کامل پیامک‌ها شامل متن، وضعیت ارسال، payload درخواست و پاسخ خام API
- مدیریت OTP Sessions شامل وضعیت، انقضا، تعداد تلاش، IP و rate limit
- پشتیبانی از پنل‌های پیامک ایرانی و حالت Generic URL
- تشخیص شماره تکراری و جلوگیری از ورود ناامن به چند حساب
- امکان جلوگیری از ثبت‌نام یا ویرایش پروفایل با شماره تکراری
- امکان جایگزینی صفحه ورود اصلی WHMCS یا نمایش به عنوان روش ورود موازی
- فایل‌های قالب و زبان کاملاً قابل ویرایش
- زبان فارسی و انگلیسی
- نمایش تاریخ شمسی یا میلادی در پنل مدیریت

## Supported SMS Providers

- Kavenegar
- SMS.ir
- IPPanel
- FarazSMS
- Melipayamak
- Ghasedak
- Generic URL for other providers

## Installation

1. Download the latest release zip.
2. Upload the `modules/addons/iransmsotp` directory to your WHMCS root.
3. In WHMCS Admin Area, go to `System Settings > Addon Modules`.
4. Activate `Iran SMS OTP Login`.
5. Open the addon page from the Addons menu and configure your SMS provider.
6. Mobile OTP login page is available at:

```text
index.php?m=iransmsotp
```

## WHMCS Requirements

- WHMCS 8.x recommended
- PHP 7.4 or newer
- PHP cURL extension
- Active SMS provider account

## Generic Provider Placeholders

For unsupported providers, select `generic` and set a URL with these placeholders:

```text
{mobile} {code} {message} {api_key} {username} {password} {sender}
```

Example:

```text
https://example.com/sms?apikey={api_key}&to={mobile}&text={message}
```

## Security Behavior

- OTP codes are stored as password hashes.
- OTP sessions expire automatically based on your configured TTL.
- Requests are rate-limited by mobile number and IP address.
- Unknown mobile numbers are logged but no OTP is sent.
- If one mobile number belongs to multiple WHMCS clients, OTP login is blocked and the user must log in once with email/password.
- Duplicate phone prevention can be enabled for client profile validation.

## Automatic Login

The module uses WHMCS `CreateSsoToken` through `localAPI` to complete login after OTP verification.

If your WHMCS installation requires an admin username for `localAPI`, set `Admin username for localAPI` in the module settings.

## Customization

Editable files:

```text
modules/addons/iransmsotp/templates/login.tpl
modules/addons/iransmsotp/lang/farsi.php
modules/addons/iransmsotp/lang/english.php
modules/addons/iransmsotp/assets/css/client.css
modules/addons/iransmsotp/assets/css/admin.css
```

## Notes

- Test on a staging WHMCS installation before using on production.
- Provider APIs can change over time. If a provider changes its endpoint or payload, update `lib/SmsGateway.php`.
- Delivery report callbacks are not enabled by default; the module stores provider responses for debugging.

## License

MIT

## WHMCS References

- https://developers.whmcs.com/addon-modules/
- https://developers.whmcs.com/addon-modules/hooks/
- https://developers.whmcs.com/api-reference/createssotoken/
