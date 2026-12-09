<?php

namespace App\Security;

class SecurityAlertStore
{
    protected $dir;

    public function __construct($dir)
    {
        $this->dir = rtrim((string) $dir, '/');
    }

    public function read()
    {
        $path = $this->path();
        if (! is_file($path)) {
            return ['buckets' => [], 'heartbeat' => 0, 'deliveries' => []];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            return ['buckets' => [], 'heartbeat' => 0, 'deliveries' => []];
        }
        if (! isset($decoded['buckets']) || ! is_array($decoded['buckets'])) {
            $decoded['buckets'] = [];
        }
        if (! isset($decoded['deliveries']) || ! is_array($decoded['deliveries'])) {
            $decoded['deliveries'] = [];
        }

        return $decoded;
    }

    public function write(array $state)
    {
        if (! is_dir($this->dir)) {
            mkdir($this->dir, 0700, true);
        }
        $payload = json_encode($state);
        $path = $this->path();
        $handle = fopen($path, 'c+');
        if ($handle === false) {
            return false;
        }
        flock($handle, LOCK_EX);
        ftruncate($handle, 0);
        fwrite($handle, $payload === false ? '{}' : $payload);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        @chmod($path, 0600);

        return true;
    }

    public function find($incidentId)
    {
        $state = $this->read();
        foreach ($state['deliveries'] as $row) {
            if (is_array($row) && isset($row['incident_id']) && $row['incident_id'] === $incidentId) {
                return $row;
            }
        }

        return null;
    }

    protected function path()
    {
        return $this->dir.'/state.json';
    }
}
