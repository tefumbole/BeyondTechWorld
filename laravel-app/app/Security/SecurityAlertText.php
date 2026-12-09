<?php

namespace App\Security;

class SecurityAlertText
{
    public static function labels()
    {
        return [
            'login_failed' => 'repeated failed admin login',
            'tenant_denied' => 'repeated tenant access denial',
            'api_token_denied' => 'suspicious API token activity',
            'webhook_rejected' => 'rejected webhook',
            'privilege_change' => 'privilege change',
            'config_change' => 'configuration change',
            'firewall' => 'firewall event',
            'pipeline_stopped' => 'monitoring pipeline stopped',
            'mai_down' => 'Whats MAI outage',
        ];
    }

    public static function render(array $alert, $detailsBase)
    {
        $labels = self::labels();
        $type = isset($alert['type']) ? (string) $alert['type'] : '';
        $label = isset($labels[$type]) ? $labels[$type] : 'security event';
        $base = rtrim((string) $detailsBase, '/');
        $id = isset($alert['incident_id']) ? (string) $alert['incident_id'] : '';
        $link = ($base !== '' && $id !== '') ? $base.'/security/incidents/'.$id : '';
        $lines = [
            isset($alert['platform']) ? $alert['platform'] : 'BeyondTechWorld',
            'Environment: '.(isset($alert['environment']) ? $alert['environment'] : 'staging'),
            'Severity: '.(isset($alert['severity']) ? $alert['severity'] : 'suspected'),
            'Event: '.$label,
            'Time: '.(isset($alert['time']) ? $alert['time'] : ''),
            'Incident: '.$id,
        ];
        if ($link !== '') {
            $lines[] = 'Details: '.$link;
        }

        return implode("\n", $lines);
    }
}
