<?php

namespace App\Security;

/**
 * Records an alert when WhatsApp is off, refused, or not confirmed.
 * The file remains if mail delivery is unavailable.
 */
class FileAlertFallback
{
    protected $path;
    protected $config;

    public function __construct($path, array $config)
    {
        $this->path = (string) $path;
        $this->config = $config;
    }

    public function __invoke($text)
    {
        return $this->send($text);
    }

    public function send($text)
    {
        $dir = dirname($this->path);
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $line = json_encode([
            'at' => gmdate('c'),
            'text' => (string) $text,
        ]);
        $written = file_put_contents($this->path, ($line === false ? '{}' : $line)."\n", FILE_APPEND | LOCK_EX);
        if ($written === false) {
            return ['ok' => false, 'reason' => 'fallback_failed'];
        }
        @chmod($this->path, 0600);
        $mail = isset($this->config['fallback_mail']) ? trim((string) $this->config['fallback_mail']) : '';
        if ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $sent = @mail($mail, 'BeyondTechWorld security alert', (string) $text, "Content-Type: text/plain; charset=UTF-8\r\n");
            if (! $sent) {
                return ['ok' => true, 'reason' => 'logged_mail_failed'];
            }

            return ['ok' => true, 'reason' => 'logged_and_mailed'];
        }

        return ['ok' => true, 'reason' => 'logged'];
    }
}
