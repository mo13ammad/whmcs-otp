# Changelog

## 2.0.0 - 2026-06-16

- Reworked the project from OTP login into a general WHMCS SMS notification module.
- Removed OTP login hooks and public OTP login UI.
- Added event-based SMS notifications for clients, invoices, orders, tickets, services, and domains.
- Added per-event templates, provider selection, pattern codes, admin numbers, and phone field selection.
- Added background queue, cron processor, and manual queue processing.
- Added bulk SMS sender for all, active, or inactive clients.
- Added event/recipient metadata to SMS logs.
- Added template tag renderer for common WHMCS entities.

## 1.0.0 - 2026-06-16

- Initial public release.
- Added WHMCS addon module for mobile OTP login.
- Added SMS providers: Kavenegar, SMS.ir, IPPanel/FarazSMS, Melipayamak, Ghasedak, and Generic URL.
- Added OTP sessions, rate limiting, SMS logs, missing-number tracking, and duplicate-phone protection.
- Added open templates and language files for Persian and English.
- Added Jalali/Gregorian date display in the admin area.
