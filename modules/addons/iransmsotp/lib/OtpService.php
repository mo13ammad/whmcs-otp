<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

class OtpService
{
    private $settings;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    public function request($rawPhone, $ip, $userAgent)
    {
        $phone = Phone::normalize($rawPhone);
        if (!Phone::isValidIranMobile($phone)) {
            return array('success' => false, 'message' => 'invalid_phone');
        }

        $clients = Phone::findClients($phone);
        if (count($clients) === 0) {
            $this->recordMissingNumber($phone, $rawPhone, $ip, $userAgent);
            return array('success' => false, 'message' => 'phone_not_found');
        }
        if (count($clients) > 1) {
            return array('success' => false, 'message' => 'duplicate_phone');
        }

        $limit = $this->checkRateLimit($phone, $ip);
        if (!$limit['ok']) {
            return array('success' => false, 'message' => $limit['message']);
        }

        $client = $clients[0];
        $code = $this->makeCode();
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + (int) $this->settings['otp_ttl']);

        Capsule::table('mod_iransmsotp_otps')->insert(array(
            'phone_norm' => $phone,
            'client_id' => $client->id,
            'otp_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'send_count' => 1,
            'ip_address' => $ip,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ));

        $gateway = new SmsGateway($this->settings);
        $result = $gateway->sendOtp($phone, $code);
        $this->logSms($phone, $result['success'] ? 'sent' : 'failed', $code, $result);

        if (!$result['success']) {
            return array('success' => false, 'message' => 'sms_failed');
        }

        return array('success' => true, 'message' => 'otp_sent', 'phone' => $phone);
    }

    public function verify($rawPhone, $code, $ip)
    {
        $phone = Phone::normalize($rawPhone);
        $session = Capsule::table('mod_iransmsotp_otps')
            ->where('phone_norm', $phone)
            ->where('status', 'pending')
            ->orderBy('id', 'desc')
            ->first();

        if (!$session) {
            return array('success' => false, 'message' => 'otp_not_found');
        }
        if (strtotime($session->expires_at) < time()) {
            Capsule::table('mod_iransmsotp_otps')->where('id', $session->id)->update(array(
                'status' => 'expired',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return array('success' => false, 'message' => 'otp_expired');
        }
        if ((int) $session->attempts >= 5) {
            Capsule::table('mod_iransmsotp_otps')->where('id', $session->id)->update(array(
                'status' => 'blocked',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return array('success' => false, 'message' => 'too_many_attempts');
        }

        Capsule::table('mod_iransmsotp_otps')->where('id', $session->id)->increment('attempts');

        if (!password_verify(trim((string) $code), $session->otp_hash)) {
            return array('success' => false, 'message' => 'invalid_otp');
        }

        Capsule::table('mod_iransmsotp_otps')->where('id', $session->id)->update(array(
            'status' => 'verified',
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        return array('success' => true, 'client_id' => (int) $session->client_id);
    }

    public function createLoginUrl($clientId)
    {
        $postData = array(
            'client_id' => $clientId,
            'destination' => 'clientarea:home',
        );
        $admin = trim($this->settings['admin_username']);
        $result = function_exists('localAPI')
            ? localAPI('CreateSsoToken', $postData, $admin !== '' ? $admin : null)
            : array('result' => 'error', 'message' => 'localAPI is not available');

        if (isset($result['result']) && $result['result'] === 'success' && !empty($result['redirect_url'])) {
            return $result['redirect_url'];
        }

        return '';
    }

    private function makeCode()
    {
        $length = max(4, min(8, (int) $this->settings['otp_length']));
        $min = (int) pow(10, $length - 1);
        $max = (int) pow(10, $length) - 1;
        return (string) random_int($min, $max);
    }

    private function checkRateLimit($phone, $ip)
    {
        $hourAgo = date('Y-m-d H:i:s', time() - 3600);
        $phoneCount = Capsule::table('mod_iransmsotp_otps')
            ->where('phone_norm', $phone)
            ->where('created_at', '>=', $hourAgo)
            ->count();
        if ($phoneCount >= (int) $this->settings['max_per_phone_hour']) {
            return array('ok' => false, 'message' => 'phone_rate_limited');
        }

        $ipCount = Capsule::table('mod_iransmsotp_otps')
            ->where('ip_address', $ip)
            ->where('created_at', '>=', $hourAgo)
            ->count();
        if ($ipCount >= (int) $this->settings['max_per_ip_hour']) {
            return array('ok' => false, 'message' => 'ip_rate_limited');
        }

        $last = Capsule::table('mod_iransmsotp_otps')
            ->where('phone_norm', $phone)
            ->orderBy('id', 'desc')
            ->first();
        if ($last && strtotime($last->created_at) > time() - (int) $this->settings['resend_interval']) {
            return array('ok' => false, 'message' => 'resend_rate_limited');
        }

        return array('ok' => true, 'message' => '');
    }

    private function recordMissingNumber($phone, $rawPhone, $ip, $userAgent)
    {
        $existing = Capsule::table('mod_iransmsotp_missing_numbers')->where('phone_norm', $phone)->first();
        if ($existing) {
            Capsule::table('mod_iransmsotp_missing_numbers')->where('id', $existing->id)->update(array(
                'attempts' => (int) $existing->attempts + 1,
                'ip_address' => $ip,
                'user_agent' => substr((string) $userAgent, 0, 255),
                'last_attempt_at' => date('Y-m-d H:i:s'),
            ));
            return;
        }

        Capsule::table('mod_iransmsotp_missing_numbers')->insert(array(
            'phone_norm' => $phone,
            'raw_phone' => substr((string) $rawPhone, 0, 64),
            'ip_address' => $ip,
            'user_agent' => substr((string) $userAgent, 0, 255),
            'attempts' => 1,
            'last_attempt_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function logSms($phone, $status, $code, array $result)
    {
        Capsule::table('mod_iransmsotp_sms_logs')->insert(array(
            'phone_norm' => $phone,
            'provider' => $this->settings['provider'],
            'status' => $status,
            'message' => str_replace('{code}', $code, $this->settings['message_template']),
            'request_payload' => json_encode($result['request']),
            'response_raw' => $result['response'],
            'delivery_status' => '',
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
