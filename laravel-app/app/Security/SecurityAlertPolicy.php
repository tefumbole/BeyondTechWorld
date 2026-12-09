<?php

namespace App\Security;

/**
 * Turns raw signals into one alert or a suppressed repeat.
 * Routine blocked noise never leaves the counter.
 */
class SecurityAlertPolicy
{
    public static function rules()
    {
        return [
            'login_failed' => ['threshold' => 5, 'window' => 600, 'suppress' => 1800, 'escalate' => true],
            'tenant_denied' => ['threshold' => 5, 'window' => 600, 'suppress' => 1800, 'escalate' => true],
            'api_token_denied' => ['threshold' => 5, 'window' => 600, 'suppress' => 1800, 'escalate' => true],
            'webhook_rejected' => ['threshold' => 3, 'window' => 600, 'suppress' => 1800, 'escalate' => true],
            'privilege_change' => ['threshold' => 1, 'window' => 1800, 'suppress' => 1800, 'escalate' => true],
            'config_change' => ['threshold' => 1, 'window' => 1800, 'suppress' => 1800, 'escalate' => true],
            'firewall' => ['threshold' => 1, 'window' => 900, 'suppress' => 900, 'escalate' => false],
            'pipeline_stopped' => ['threshold' => 1, 'window' => 900, 'suppress' => 900, 'escalate' => true],
            'mai_down' => ['threshold' => 1, 'window' => 900, 'suppress' => 900, 'escalate' => true],
        ];
    }

    public static function decide(array $event, array $state, $now)
    {
        $type = isset($event['type']) ? (string) $event['type'] : '';
        $rules = self::rules();
        if (! isset($rules[$type])) {
            return ['send' => false, 'reason' => 'unknown', 'state' => $state, 'alert' => null];
        }
        $rule = $rules[$type];
        $class = isset($event['class']) ? (string) $event['class'] : 'blocked';
        if (! in_array($class, ['blocked', 'suspected', 'confirmed'], true)) {
            $class = 'blocked';
        }
        $buckets = isset($state['buckets']) && is_array($state['buckets']) ? $state['buckets'] : [];
        $bucket = isset($buckets[$type]) && is_array($buckets[$type])
            ? $buckets[$type]
            : ['window_start' => (int) $now, 'count' => 0, 'last_sent' => 0];
        if ((int) $now - (int) $bucket['window_start'] > (int) $rule['window']) {
            $bucket['window_start'] = (int) $now;
            $bucket['count'] = 0;
        }
        $bucket['count'] = (int) $bucket['count'] + 1;

        $send = false;
        $reason = 'aggregated';
        $severity = 'blocked';
        if ($class === 'confirmed') {
            $severity = 'confirmed';
            $send = ((int) $now - (int) $bucket['last_sent']) >= (int) $rule['suppress'];
            $reason = $send ? 'send' : 'suppressed';
        } elseif ($rule['escalate'] && (int) $bucket['count'] >= (int) $rule['threshold']) {
            $severity = $class === 'confirmed' ? 'confirmed' : 'suspected';
            $send = ((int) $now - (int) $bucket['last_sent']) >= (int) $rule['suppress'];
            $reason = $send ? 'send' : 'suppressed';
        } elseif (! $rule['escalate']) {
            $reason = 'noise';
        }
        if ($send) {
            $bucket['last_sent'] = (int) $now;
        }
        $buckets[$type] = [
            'window_start' => (int) $bucket['window_start'],
            'count' => (int) $bucket['count'],
            'last_sent' => (int) $bucket['last_sent'],
        ];
        $state['buckets'] = $buckets;
        $incident = 'SEC-'.strtoupper(substr(hash('sha256', $type.'|'.$buckets[$type]['window_start']), 0, 10));

        return [
            'send' => $send,
            'reason' => $reason,
            'state' => $state,
            'alert' => [
                'platform' => self::label(isset($event['platform']) ? $event['platform'] : 'BeyondTechWorld'),
                'environment' => self::label(isset($event['environment']) ? $event['environment'] : 'staging'),
                'severity' => $severity,
                'type' => $type,
                'time' => gmdate('Y-m-d\TH:i:s\Z', (int) $now),
                'incident_id' => $incident,
                'count' => $buckets[$type]['count'],
            ],
        ];
    }

    protected static function label($value)
    {
        $value = preg_replace('/[^A-Za-z0-9 ._-]/', '', (string) $value);

        return $value === '' ? 'BeyondTechWorld' : substr($value, 0, 40);
    }
}
