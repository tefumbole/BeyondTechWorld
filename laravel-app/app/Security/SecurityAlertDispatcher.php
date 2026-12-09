<?php

namespace App\Security;

/**
 * Sends one aggregated alert. WhatsApp is optional and replaceable.
 * A failed or unconfirmed WhatsApp send uses the fallback channel.
 * This class does not call Whats MAI.
 */
class SecurityAlertDispatcher
{
    protected $store;
    protected $whatsapp;
    protected $fallback;
    protected $config;

    public function __construct(SecurityAlertStore $store, $whatsapp, $fallback, array $config)
    {
        $this->store = $store;
        $this->whatsapp = $whatsapp;
        $this->fallback = $fallback;
        $this->config = $config;
    }

    public function accept(array $event)
    {
        $started = microtime(true);
        $state = $this->store->read();
        $event['platform'] = isset($event['platform']) ? $event['platform'] : $this->configValue('platform', 'BeyondTechWorld');
        $event['environment'] = isset($event['environment']) ? $event['environment'] : $this->configValue('environment', 'staging');
        $decision = SecurityAlertPolicy::decide($event, $state, time());
        if (empty($decision['send']) || ! is_array($decision['alert'])) {
            $this->store->write($decision['state']);

            return $decision;
        }
        $text = SecurityAlertText::render($decision['alert'], $this->configValue('details_url', ''));
        $whatsapp = $this->call($this->whatsapp, $text);
        $fallback = null;
        if (empty($whatsapp['ok'])) {
            $fallback = $this->call($this->fallback, $text);
        }
        $record = $decision['alert'];
        $record['whatsapp_ok'] = ! empty($whatsapp['ok']);
        $record['whatsapp_reason'] = isset($whatsapp['reason']) ? (string) $whatsapp['reason'] : '';
        $record['fallback_ok'] = is_array($fallback) ? ! empty($fallback['ok']) : false;
        $record['fallback_reason'] = is_array($fallback) && isset($fallback['reason']) ? (string) $fallback['reason'] : '';
        $record['latency_ms'] = (int) round((microtime(true) - $started) * 1000);
        $state = $decision['state'];
        $deliveries = isset($state['deliveries']) && is_array($state['deliveries']) ? $state['deliveries'] : [];
        array_unshift($deliveries, $record);
        $state['deliveries'] = array_slice($deliveries, 0, 200);
        $this->store->write($state);
        $decision['state'] = $state;
        $decision['delivery'] = $record;

        return $decision;
    }

    public function pulse($now = null)
    {
        $now = $now === null ? time() : (int) $now;
        $stale = (int) $this->configValue('pipeline_stale_seconds', 900);
        $state = $this->store->read();
        $previous = isset($state['heartbeat']) ? (int) $state['heartbeat'] : 0;
        $state['heartbeat'] = $now;
        $this->store->write($state);
        if ($previous > 0 && ($now - $previous) > $stale) {
            return $this->accept([
                'type' => 'pipeline_stopped',
                'class' => 'confirmed',
            ]);
        }

        return ['send' => false, 'reason' => 'heartbeat', 'state' => $this->store->read(), 'alert' => null];
    }

    protected function call($transport, $text)
    {
        if (! is_callable($transport)) {
            return ['ok' => false, 'reason' => 'unconfigured'];
        }
        try {
            $result = call_user_func($transport, $text);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'failed'];
        }
        if (! is_array($result) || empty($result['ok'])) {
            return [
                'ok' => false,
                'reason' => is_array($result) && isset($result['reason']) ? (string) $result['reason'] : 'failed',
            ];
        }

        return [
            'ok' => true,
            'reason' => isset($result['reason']) ? (string) $result['reason'] : 'sent',
            'id' => isset($result['id']) ? (string) $result['id'] : '',
        ];
    }

    protected function configValue($key, $default)
    {
        return isset($this->config[$key]) ? $this->config[$key] : $default;
    }
}
