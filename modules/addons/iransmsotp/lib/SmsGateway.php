<?php

namespace IranSmsOtp;

class SmsGateway
{
    private $settings;

    public function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    public function sendOtp($phone, $code)
    {
        $message = str_replace(array('{code}', '{mobile}'), array($code, $phone), $this->settings['message_template']);
        return $this->sendMessage($phone, $message, $this->settings['pattern_code'], array('code' => $code));
    }

    public function sendMessage($phone, $message, $patternCode = '', array $patternVars = array())
    {
        $provider = $this->settings['provider'];
        $patternCode = (string) $patternCode;

        switch ($provider) {
            case 'kavenegar':
                return $this->kavenegar($phone, $message, $patternCode, $patternVars);
            case 'smsir':
                return $this->smsir($phone, $message, $patternCode, $patternVars);
            case 'ippanel':
            case 'farazsms':
                return $this->ippanel($phone, $message, $patternCode, $patternVars);
            case 'melipayamak':
                return $this->melipayamak($phone, $message, $patternCode, $patternVars);
            case 'ghasedak':
                return $this->ghasedak($phone, $message, $patternCode, $patternVars);
            default:
                return $this->generic($phone, isset($patternVars['code']) ? $patternVars['code'] : '', $message);
        }
    }

    private function kavenegar($phone, $message, $patternCode, array $patternVars)
    {
        if ($patternCode !== '') {
            $url = 'https://api.kavenegar.com/v1/' . rawurlencode($this->settings['api_key'])
                . '/verify/lookup.json';
            return $this->request('GET', $url, array(
                'receptor' => $phone,
                'token' => isset($patternVars['code']) ? $patternVars['code'] : $message,
                'template' => $patternCode,
            ));
        }

        $url = 'https://api.kavenegar.com/v1/' . rawurlencode($this->settings['api_key']) . '/sms/send.json';
        return $this->request('POST', $url, array(
            'receptor' => $phone,
            'sender' => $this->settings['sender'],
            'message' => $message,
        ));
    }

    private function smsir($phone, $message, $patternCode, array $patternVars)
    {
        if ($patternCode !== '') {
            $parameters = array();
            foreach ($patternVars ?: array('CODE' => $message) as $name => $value) {
                $parameters[] = array('name' => strtoupper($name), 'value' => (string) $value);
            }
            return $this->request('POST', 'https://api.sms.ir/v1/send/verify', array(
                'mobile' => $phone,
                'templateId' => (int) $patternCode,
                'parameters' => $parameters,
            ), array('x-api-key: ' . $this->settings['api_key'], 'Content-Type: application/json'), true);
        }

        return $this->request('POST', 'https://api.sms.ir/v1/send/bulk', array(
            'lineNumber' => $this->settings['sender'],
            'messageText' => $message,
            'mobiles' => array($phone),
        ), array('x-api-key: ' . $this->settings['api_key'], 'Content-Type: application/json'), true);
    }

    private function ippanel($phone, $message, $patternCode, array $patternVars)
    {
        if ($patternCode !== '') {
            return $this->request('POST', 'https://ippanel.com/api/select', array(
                'op' => 'pattern',
                'user' => $this->settings['username'],
                'pass' => $this->settings['password'],
                'fromNum' => $this->settings['sender'],
                'toNum' => $phone,
                'patternCode' => $patternCode,
                'inputData' => array($patternVars ?: array('message' => $message)),
            ), array('Content-Type: application/json'), true);
        }

        return $this->request('POST', 'https://ippanel.com/services.jspd', array(
            'uname' => $this->settings['username'],
            'pass' => $this->settings['password'],
            'from' => $this->settings['sender'],
            'to' => json_encode(array($phone)),
            'message' => $message,
            'op' => 'send',
        ));
    }

    private function melipayamak($phone, $message, $patternCode, array $patternVars)
    {
        if ($patternCode !== '') {
            return $this->request('POST', 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', array(
                'username' => $this->settings['username'],
                'password' => $this->settings['password'],
                'text' => implode(';', array_values($patternVars ?: array($message))),
                'to' => $phone,
                'bodyId' => $patternCode,
            ));
        }

        return $this->request('POST', 'https://rest.payamak-panel.com/api/SendSMS/SendSMS', array(
            'username' => $this->settings['username'],
            'password' => $this->settings['password'],
            'from' => $this->settings['sender'],
            'to' => $phone,
            'text' => $message,
            'isflash' => false,
        ));
    }

    private function ghasedak($phone, $message, $patternCode, array $patternVars)
    {
        if ($patternCode !== '') {
            return $this->request('POST', 'https://api.ghasedak.me/v2/verification/send/simple', array(
                'receptor' => $phone,
                'template' => $patternCode,
                'type' => '1',
                'param1' => isset($patternVars['code']) ? $patternVars['code'] : $message,
            ), array('apikey: ' . $this->settings['api_key']));
        }

        return $this->request('POST', 'https://api.ghasedak.me/v2/sms/send/simple', array(
            'receptor' => $phone,
            'message' => $message,
            'linenumber' => $this->settings['sender'],
        ), array('apikey: ' . $this->settings['api_key']));
    }

    private function generic($phone, $code, $message)
    {
        $url = str_replace(
            array('{mobile}', '{code}', '{message}', '{api_key}', '{username}', '{password}', '{sender}'),
            array(
                rawurlencode($phone),
                rawurlencode($code),
                rawurlencode($message),
                rawurlencode($this->settings['api_key']),
                rawurlencode($this->settings['username']),
                rawurlencode($this->settings['password']),
                rawurlencode($this->settings['sender']),
            ),
            $this->settings['generic_url']
        );

        if ($url === '') {
            return array('success' => false, 'request' => array(), 'response' => 'Generic URL is empty.');
        }

        return $this->request($this->settings['generic_method'], $url, array());
    }

    private function request($method, $url, array $payload, array $headers = array(), $json = false)
    {
        $method = strtoupper($method);
        $ch = curl_init();
        if ($method === 'GET' && $payload) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($payload);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json ? json_encode($payload) : http_build_query($payload));
        }
        if ($headers) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $success = !$error && $httpCode >= 200 && $httpCode < 300;

        return array(
            'success' => $success,
            'http_code' => $httpCode,
            'request' => array('method' => $method, 'url' => $url, 'payload' => $payload),
            'response' => $error ?: (string) $response,
        );
    }
}
