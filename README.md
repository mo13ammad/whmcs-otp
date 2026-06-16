# Iran WHMCS SMS Notifications

Open-source WHMCS SMS notification addon with Iranian SMS gateway support, event-based notifications, background queue, bulk messaging, admin alerts, message templates, logs, and Jalali date display.

این نسخه دیگر ماژول ورود OTP نیست. هدف نسخه ۲ تبدیل پروژه به یک ماژول عمومی پیامک و آگاه‌سازی WHMCS است.

## Features

- Event-based SMS notifications for WHMCS client, invoice, order, ticket, service, and domain events
- Separate client/admin message delivery
- Per-event enable/disable controls
- Per-event provider, pattern code, phone field, admin numbers, and message templates
- Background queue with cron processing
- Manual queue processing from admin area
- Bulk SMS to all, active, or inactive clients
- SMS logs with event key, recipient type, provider, message, request payload, and raw API response
- Global signature appended to outgoing messages
- Duplicate phone validation for client profiles
- Jalali/Gregorian date display in admin reports
- Editable Persian/English language files and template files

## Supported Providers

- Kavenegar
- SMS.ir
- IPPanel
- FarazSMS
- Melipayamak
- Ghasedak
- Generic URL for other SMS panels

## Supported WHMCS Events

- Client created
- Client login
- Client profile edited
- Client password changed
- Invoice created
- Invoice paid
- Invoice payment reminder
- Order paid
- Order cancelled
- Ticket opened
- Ticket admin reply
- Ticket user reply
- Ticket closed
- Service created
- Service suspended
- Service unsuspended
- Service terminated
- Domain registered
- Domain transferred
- Domain renewed

## Installation

1. Download the latest release zip.
2. Upload `modules/addons/iransmsotp` to your WHMCS root.
3. Go to `System Settings > Addon Modules`.
4. Activate `Iran WHMCS SMS Notifications`.
5. Open the addon from the WHMCS Addons menu.
6. Configure your SMS provider in `Settings`.
7. Enable and customize messages in `Events`.

## Cron

For background sending, add this cron job:

```bash
php /path/to/whmcs/modules/addons/iransmsotp/cron.php
```

The number of messages processed per run is controlled by `Send per cron run` in module settings.

## Template Tags

Common tags:

```text
{client_id}
{client_name}
{client_firstname}
{client_lastname}
{client_email}
{client_phone}
{client_company}
{client_city}
{client_state}
{client_country}
{invoice_id}
{invoice_total}
{invoice_status}
{invoice_duedate}
{service_id}
{service_domain}
{service_status}
{domain_id}
{domain}
{domain_status}
{ticket_id}
{ticket_tid}
{ticket_title}
{date}
```

## Custom Phone Fields

Default WHMCS phone field:

```text
phonenumber
```

Custom client field:

```text
customfield:12
```

Replace `12` with the WHMCS custom field ID.

## Generic Provider Placeholders

For unsupported providers, choose `generic` and define a URL using:

```text
{mobile} {code} {message} {api_key} {username} {password} {sender}
```

Example:

```text
https://example.com/sms?apikey={api_key}&to={mobile}&text={message}
```

## Upgrade From v1

Version 1 was focused on OTP login. Version 2 removes OTP login from hooks and public UI and adds a general SMS notification engine. Old database tables are not deleted automatically.

## Requirements

- WHMCS 8.x recommended
- PHP 7.4 or newer
- PHP cURL extension
- Active SMS provider account

## License

MIT

## References

Feature planning for v2 was based on publicly listed SMS notification capabilities from:

- https://vahabonline.ir/products/whmcs/modules/vahabonline-sms-module/

WHMCS developer references:

- https://developers.whmcs.com/addon-modules/
- https://developers.whmcs.com/addon-modules/hooks/
