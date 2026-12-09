<?php

namespace App\Security;

/**
 * Direct Wasender send for security alerts.
 * It does not use a Whats MAI session or the staff inbox sender.
 * Live delivery stays off until SECURITY_ALERTS_LIVE is set.
 */
class WasenderAlertTransport
{
    protected $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function __invoke($text)
    {
        return $this->send($text);
    }

    public function send($text)
    {
        if (empty($this->config['live'])) {
            return ['ok' => false, 'reason' => 'live_off'];
        }
        $token = isset($this->config['token']) ? trim((string) $this->config['token']) : '';
        $to = isset($this->config['to']) ? trim((string) $this->config['to']) : '';
        $url = isset($this->config['url']) ? trim((string) $this->config['url']) : '';
        if ($token === '' || $to === '' || $url === '') {
            return ['ok' => false, 'reason' => 'not_configured'];
        }
        $body = json_encode(['to' => $to, 'text' => (string) $text]);
        $attempt = 0;
        $last = ['ok' => false, 'reason' => 'failed'];
        while ($attempt < 2) {
            $attempt++;
            $last = $this->post($url, $token, $body);
            if (! empty($last['ok']) || empty($last['retry'])) {
                break;
            }
            usleep(200000);
        }
        unset($last['retry']);

        return $last;
    }

    protected function post($url, $token, $body)
    {
        $handle = curl_init($url);
        if ($handle === false) {
            return ['ok' => false, 'reason' => 'failed', 'retry' => false];
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer '.$token,
            ],
        ]);
        $raw = curl_exec($handle);
        $errno = curl_errno($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($errno === 28) {
            return ['ok' => false, 'reason' => 'timeout', 'retry' => false];
        }
        if ($raw === false || $status === 0) {
            return ['ok' => false, 'reason' => 'failed', 'retry' => true];
        }
        $decoded = json_decode((string) $raw, true);
        $accepted = $status >= 200 && $status < 300 && is_array($decoded) && ! empty($decoded['success']);
        if ($accepted) {
            $id = '';
            if (isset($decoded['data']) && is_array($decoded['data']) && isset($decoded['data']['msgId'])) {
                $id = (string) $decoded['data']['msgId'];
            }

            return ['ok' => true, 'reason' => 'sent', 'id' => $id, 'retry' => false];
        }
        $retry = $status === 429 || $status >= 500;

        return ['ok' => false, 'reason' => 'http_'.$status, 'retry' => $retry];
    }
}
