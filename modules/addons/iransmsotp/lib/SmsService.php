<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

class SmsService
{
    private $settings;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    public function handleEvent($eventKey, array $context)
    {
        if ($this->settings['enabled'] !== 'on') {
            return;
        }

        $event = Settings::event($eventKey);
        if (empty($event['enabled'])) {
            return;
        }

        $context['event'] = $eventKey;
        $provider = $event['provider'] !== '' ? $event['provider'] : $this->settings['provider'];
        $pattern = isset($event['pattern_code']) ? $event['pattern_code'] : '';

        if (!empty($event['send_user'])) {
            $phone = TemplateRenderer::clientPhone($context, $event['phone_field']);
            if ($phone !== '') {
                $message = TemplateRenderer::render($event['user_template'], $context);
                $this->dispatch($eventKey, 'client', $phone, $message, $provider, $pattern, $context);
            }
        }

        if (!empty($event['send_admin'])) {
            foreach ($this->adminNumbers($event) as $phone) {
                $message = TemplateRenderer::render($event['admin_template'], $context);
                $this->dispatch($eventKey, 'admin', $phone, $message, $provider, $pattern, $context);
            }
        }
    }

    public function dispatch($eventKey, $recipientType, $phone, $message, $provider = '', $pattern = '', array $context = array())
    {
        $phone = Phone::normalize($phone);
        if ($phone === '') {
            return false;
        }

        $message = trim($message . "\n" . $this->settings['signature']);
        $payload = array(
            'event_key' => $eventKey,
            'recipient_type' => $recipientType,
            'phone_norm' => $phone,
            'provider' => $provider ?: $this->settings['provider'],
            'pattern_code' => $pattern,
            'message' => $message,
            'context_json' => json_encode($context),
            'status' => 'queued',
            'attempts' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($this->settings['background_send'] === 'on') {
            Capsule::table('mod_iransmsotp_queue')->insert($payload);
            return true;
        }

        return $this->sendNow($payload);
    }

    public function sendQueued($limit = null)
    {
        $limit = $limit ?: max(1, (int) $this->settings['send_per_minute']);
        $rows = Capsule::table('mod_iransmsotp_queue')
            ->where('status', 'queued')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        $sent = 0;
        foreach ($rows as $row) {
            Capsule::table('mod_iransmsotp_queue')->where('id', $row->id)->update(array(
                'status' => 'sending',
                'attempts' => (int) $row->attempts + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ));

            $payload = (array) $row;
            if ($this->sendNow($payload)) {
                $sent++;
                Capsule::table('mod_iransmsotp_queue')->where('id', $row->id)->update(array(
                    'status' => 'sent',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            } else {
                Capsule::table('mod_iransmsotp_queue')->where('id', $row->id)->update(array(
                    'status' => ((int) $row->attempts >= 2) ? 'failed' : 'queued',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
        }

        return $sent;
    }

    private function sendNow(array $payload)
    {
        $settings = $this->settings;
        $settings['provider'] = $payload['provider'] ?: $settings['provider'];
        $gateway = new SmsGateway($settings);
        $result = $gateway->sendMessage($payload['phone_norm'], $payload['message'], $payload['pattern_code']);

        Capsule::table('mod_iransmsotp_sms_logs')->insert(array(
            'phone_norm' => $payload['phone_norm'],
            'provider' => $settings['provider'],
            'status' => $result['success'] ? 'sent' : 'failed',
            'event_key' => $payload['event_key'],
            'recipient_type' => $payload['recipient_type'],
            'message' => $payload['message'],
            'request_payload' => json_encode($result['request']),
            'response_raw' => $result['response'],
            'delivery_status' => '',
            'created_at' => date('Y-m-d H:i:s'),
        ));

        return (bool) $result['success'];
    }

    private function adminNumbers(array $event)
    {
        $numbers = trim($event['admin_numbers']) !== '' ? $event['admin_numbers'] : $this->settings['admin_numbers'];
        $items = preg_split('/[\s,;]+/', (string) $numbers, -1, PREG_SPLIT_NO_EMPTY);
        return array_unique(array_map(array('IranSmsOtp\\Phone', 'normalize'), $items));
    }
}
