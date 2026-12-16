<?php

namespace App\Services;

use App\Support\WhatsAppPhone;
use Illuminate\Support\Facades\Cache;

class BeyondWasenderService
{
    /** Wasender account protection: one outbound message every 6s, measured after the previous send finishes. */
    const SEND_INTERVAL_SECONDS = 6;

    private static $lastSendAt = 0.0;

    protected function sendIntervalSeconds()
    {
        $configured = ((int) config('services.whatsapp.min_send_interval_ms', 6000)) / 1000.0;

        return max(self::SEND_INTERVAL_SECONDS, $configured > 0 ? $configured : self::SEND_INTERVAL_SECONDS);
    }

    protected function beginOutboundSend()
    {
        $interval = $this->sendIntervalSeconds();
        $dir = storage_path('app');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $path = $dir.'/whatsapp-send.lock';
        $fp = @fopen($path, 'c+');
        if (! $fp) {
            $this->waitSince($interval, self::$lastSendAt);

            return null;
        }
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $last = is_numeric(trim((string) $raw)) ? (float) trim($raw) : self::$lastSendAt;
        $this->waitSince($interval, $last);

        return $fp;
    }

    protected function endOutboundSend($fp)
    {
        $now = microtime(true);
        if ($fp) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, sprintf('%.6f', $now));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
        }
        self::$lastSendAt = $now;
    }

    protected function waitSince($interval, $last)
    {
        if ($last <= 0) {
            return;
        }
        $wait = $interval - (microtime(true) - $last);
        if ($wait > 0) {
            usleep((int) round($wait * 1000000));
        }
    }

    protected function isProtectionError($error)
    {
        return is_string($error) && $error !== '' && preg_match(
            '/account protection|every 5 seconds|rate.?limit|too many messages/i',
            $error
        );
    }

    /**
     * A timeout after the request left this server can mean WhatsApp already
     * accepted the message. Retrying that sends it a second time.
     */
    protected function neverReachedWhatsApp(array $result)
    {
        $http = (int) (isset($result['http']) ? $result['http'] : 0);
        if ($http !== 0) {
            return false;
        }
        $error = isset($result['error']) ? (string) $result['error'] : '';

        return (bool) preg_match('/could not resolve|connection refused|failed to connect|network is unreachable/i', $error);
    }

    protected function isGatewayTimeout(array $result)
    {
        $http = (int) (isset($result['http']) ? $result['http'] : 0);
        if (in_array($http, [0, 502, 503, 520, 522, 524], true)) {
            return true;
        }
        $error = isset($result['error']) ? (string) $result['error'] : '';

        return (bool) preg_match('/timed out|522|520|524/i', $error);
    }

    /**
     * POST /send-message with a process-wide lock and one automatic retry on Wasender protection.
     *
     * @return array{success:bool,http?:int,decoded:?array,error?:string,body?:string}
     */
    protected function postSendMessage(array $payload, $timeout = 30, $retryGateway = true)
    {
        if ($this->usesMai()) {
            if (isset($payload['poll'])) {
                return ['success' => false, 'error' => 'Whats MAI does not send polls.', 'http' => 0, 'decoded' => null, 'body' => null];
            }
            $fields = ['to' => isset($payload['to']) ? $payload['to'] : ''];
            if (isset($payload['text'])) {
                $fields['text'] = $payload['text'];
            }
            foreach (['documentUrl', 'imageUrl', 'audioUrl', 'videoUrl', 'fileName'] as $key) {
                if (isset($payload[$key]) && $payload[$key] !== '') {
                    $fields[$key] = $payload[$key];
                }
            }
            if (isset($payload['purpose']) && $payload['purpose'] === 'otp') {
                $fields['purpose'] = 'otp';
                $fields['expires_in'] = 600;
                $fields['referenceId'] = 'otp-'.bin2hex(random_bytes(8));
            }

            return $this->maiPost($fields);
        }
        $fp = $this->beginOutboundSend();
        try {
            $result = $this->curlSendMessage($payload, $timeout);
            if ($this->isProtectionError(isset($result['error']) ? $result['error'] : '')) {
                usleep((int) round($this->sendIntervalSeconds() * 1000000));
                $result = $this->curlSendMessage($payload, $timeout);
            } elseif ($retryGateway && $this->neverReachedWhatsApp($result)) {
                usleep(1500000);
                $result = $this->curlSendMessage($payload, $timeout);
            }

            return $result;
        } finally {
            $this->endOutboundSend($fp);
        }
    }

    protected function curlSendMessage(array $payload, $timeout)
    {
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.'/send-message');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                $this->authorizationHeader(),
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err) {
            return ['success' => false, 'error' => $err, 'http' => $http, 'decoded' => null, 'body' => null];
        }
        $decoded = json_decode($body, true);
        $apiSuccess = is_array($decoded) ? ($decoded['success'] ?? null) : null;
        $apiMessage = is_array($decoded)
            ? (string) ($decoded['message'] ?? $decoded['error'] ?? '')
            : '';
        $looksFailed = $http >= 400
            || $apiSuccess === false
            || ($apiSuccess !== true && $apiMessage !== '' && preg_match(
                '/not connected|rejected|does not exist|rate|protection|failed|invalid|unauthorized/i',
                $apiMessage
            ));
        if ($looksFailed) {
            return [
                'success' => false,
                'error' => $apiMessage !== '' ? $apiMessage : ('HTTP '.$http),
                'http' => $http,
                'decoded' => $decoded,
                'body' => is_string($body) ? $body : null,
            ];
        }

        return [
            'success' => true,
            'http' => $http,
            'decoded' => $decoded,
            'error' => null,
            'body' => is_string($body) ? $body : null,
        ];
    }

    public function usesMai()
    {
        return strtolower(trim((string) config('services.whatsapp.provider', 'wasender'))) === 'mai';
    }

    public function isConfigured()
    {
        if ($this->usesMai()) {
            return $this->maiTokens() !== [];
        }
        $key = $this->bearerToken();
        if ($key === '' || strpos($key, 'your_') === 0) {
            return false;
        }
        if ($key === trim((string) config('services.whatsapp.wasender_api_key'))) {
            return trim((string) config('services.whatsapp.wasender_session_id')) !== '';
        }

        return true;
    }

    public function bearerToken()
    {
        if ($this->usesMai()) {
            $tokens = $this->maiTokens();

            return $tokens ? $tokens[0] : '';
        }
        $staff = trim((string) config('services.whatsapp.wasender_api_key'));
        $context = app(\App\Services\Cloud\CloudTenantContext::class);
        if (! $context->has()) {
            return $staff;
        }
        $tenant = $context->tenant();
        if (! $tenant || $tenant->type !== \App\Cloud\CloudTenantType::CUSTOMER) {
            return $staff;
        }
        $own = $this->customerSessionKey($tenant);

        return ($own !== '' && $own !== $staff) ? $own : '';
    }

    public function authorizationHeader()
    {
        return 'Authorization: Bearer '.$this->bearerToken();
    }

    protected function maiApiUrl()
    {
        $url = trim((string) config('services.whatsapp.mai_api_url', 'https://whatsmai.com/api/send-message'));

        return $url !== '' ? $url : 'https://whatsmai.com/api/send-message';
    }

    protected function maiTokens()
    {
        $tokens = [];
        foreach (['mai_access_token', 'mai_access_token_fallback'] as $key) {
            $token = trim((string) config('services.whatsapp.'.$key));
            if (preg_match('/^[a-f0-9]{64}$/', $token) && ! in_array($token, $tokens, true)) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    protected function maiPost(array $fields)
    {
        $tokens = $this->maiTokens();
        if ($tokens === []) {
            return ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0, 'decoded' => null, 'body' => null];
        }
        $last = null;
        $count = count($tokens);
        foreach ($tokens as $index => $token) {
            $attempt = $fields;
            $another = $index < $count - 1;
            // The backup line is only asked to send when this line did not deliver.
            // Tell this line not to keep a copy, so the same notice cannot leave from both numbers.
            if ($another) {
                $attempt['hold'] = 0;
            }
            $last = $this->maiPostWithToken($token, $attempt);
            if ($this->maiDelivered($last)) {
                return $last;
            }
            // A queued success means this line kept the message. Do not also send it from the backup.
            if (! empty($last['success']) && $this->maiQueued($last)) {
                return $last;
            }
            if (! $another || ! $this->maiShouldFallback($last)) {
                return $last;
            }
            \Log::warning('[beyond-whatsapp] Primary WhatsApp line did not send, trying the backup line');
        }

        return $last;
    }

    protected function maiDelivered(array $result)
    {
        if (empty($result['success']) || ! empty($result['uncertain']) || ! empty($result['queued'])) {
            return false;
        }

        return ! $this->maiQueued($result);
    }

    protected function maiQueued(array $result)
    {
        $decoded = isset($result['decoded']) && is_array($result['decoded']) ? $result['decoded'] : [];
        $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : [];
        $status = isset($data['status']) ? strtolower((string) $data['status']) : '';

        return $status === 'queued' || ! empty($decoded['queued']) || ! empty($data['queued']);
    }

    protected function maiShouldFallback(array $result)
    {
        if (! empty($result['uncertain'])) {
            return false;
        }
        $error = strtolower((string) (isset($result['error']) ? $result['error'] : ''));
        if (strpos($error, 'not confirmed') !== false || strpos($error, 'was not sent again') !== false) {
            return false;
        }

        return true;
    }

    protected function maiPostWithToken($token, array $fields)
    {
        $ch = curl_init($this->maiApiUrl());
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$token,
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($fields),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err) {
            return ['success' => false, 'error' => $err, 'http' => $http, 'decoded' => null, 'body' => null];
        }
        $decoded = json_decode($body, true);
        $apiSuccess = is_array($decoded) ? (isset($decoded['success']) ? $decoded['success'] : null) : null;
        $apiMessage = is_array($decoded)
            ? (string) (isset($decoded['message']) ? $decoded['message'] : (isset($decoded['error']) ? $decoded['error'] : ''))
            : '';
        if ($http >= 400 || $apiSuccess === false) {
            return [
                'success' => false,
                'uncertain' => $http === 202,
                'error' => $apiMessage !== '' ? $apiMessage : ('HTTP '.$http),
                'http' => $http,
                'decoded' => is_array($decoded) ? $decoded : null,
                'body' => is_string($body) ? $body : null,
            ];
        }

        return [
            'success' => true,
            'http' => $http,
            'decoded' => is_array($decoded) ? $decoded : null,
            'error' => null,
            'body' => is_string($body) ? $body : null,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
        ];
    }

    protected function maiSendText($to, $text)
    {
        $text = (string) $text;
        if (trim($text) === '') {
            return ['success' => false, 'error' => 'Write a text message.', 'http' => 0, 'decoded' => null, 'body' => null];
        }

        return $this->maiPost(['to' => $to, 'text' => $text]);
    }

    protected function maiPublicFile($path, $name)
    {
        $path = (string) $path;
        if (preg_match('#^https://#i', $path)) {
            return $path;
        }
        if (! is_file($path)) {
            return '';
        }
        $dir = base_path('public/uploads/mai-outbox');
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return '';
        }
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);
        $file = bin2hex(random_bytes(16)).($ext !== '' ? '.'.$ext : '');
        if (! @copy($path, $dir.'/'.$file)) {
            return '';
        }
        @chmod($dir.'/'.$file, 0644);

        // The site docroot is the Laravel project, so files in public/ are served under /public/.
        return rtrim(asset('public/uploads/mai-outbox/'.$file), '/');
    }

    protected function maiSendFile($to, $path, $kind, $name, $caption)
    {
        $url = $this->maiPublicFile($path, $name);
        if ($url === '') {
            return ['success' => false, 'error' => 'The file could not be read.'];
        }
        $field = $kind === 'image' ? 'imageUrl' : ($kind === 'audio' ? 'audioUrl' : ($kind === 'video' ? 'videoUrl' : 'documentUrl'));
        $posted = $this->maiPost([
            'to' => $to,
            'text' => (string) $caption,
            $field => $url,
            'fileName' => (string) $name,
        ]);
        if (empty($posted['success'])) {
            return $posted;
        }

        return [
            'success' => true,
            'http' => (int) (isset($posted['http']) ? $posted['http'] : 200),
            'publicUrl' => $url,
            'msg_id' => isset($posted['msg_id']) ? $posted['msg_id'] : null,
        ];
    }

    protected function customerSessionKey($tenant)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('cloud_whatsapp_connections')) {
            return '';
        }
        $connection = \App\Cloud\CloudWhatsAppConnection::where('cloud_tenant_id', $tenant->id)
            ->whereIn('status', ['ACTIVE', 'CONNECTED'])
            ->orderBy('id', 'desc')
            ->first();
        if (! $connection || $connection->credentials_reference !== 'wasender.session') {
            return '';
        }
        $internal = trim((string) config('services.whatsapp.wasender_session_id'));
        if ($internal !== '' && (string) $connection->provider_connection_id === $internal) {
            return '';
        }

        return $connection->sessionKey();
    }

    public function formatPhone($phone)
    {
        return WhatsAppPhone::forWasender($phone);
    }

    public function sendOtp($phone, $code, $label = 'login')
    {
        // Route through NotificationRouter (Twilio Content SID when configured, else Wasender).
        return app(\App\Services\Messaging\NotificationRouter::class)
            ->sendWhatsAppOtp($phone, $code, $label, 10);
    }

    /**
     * Public send — respects WHATSAPP_SERVICE (Wasender by default; Twilio templates when TWILIO).
     */
    public function sendText($phone, $message)
    {
        return app(\App\Services\Messaging\NotificationRouter::class)
            ->sendWhatsAppText($phone, $message);
    }

    /**
     * Direct WasenderAPI send (used only as NotificationRouter fallback).
     */
    public function sendPoll($phone, $question, array $options)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }
        $to = $this->formatPhone($phone);
        if (! $to || count($options) < 2) {
            return ['success' => false, 'error' => 'Invalid poll'];
        }
        $posted = $this->postSendMessage([
            'to' => $to,
            'poll' => [
                'question' => $question,
                'options' => array_values($options),
                'multiSelect' => false,
            ],
        ], 30);
        $decoded = isset($posted['decoded']) ? $posted['decoded'] : [];
        $msgId = is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : (isset($decoded['msgId']) ? $decoded['msgId'] : null);

        return [
            'success' => ! empty($posted['success']),
            'error' => isset($posted['error']) ? $posted['error'] : null,
            'msg_id' => $msgId,
        ];
    }

    public static function isOtpNotice($message)
    {
        return (bool) preg_match('/verification code/i', (string) $message);
    }

    public function sendTextRaw($phone, $message, $stampReference = true, $copyToAdmin = true, $timeout = 30, $retryGateway = true, $replyTo = null, $purpose = '')
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        $owned = $this->customerOutboundBlock();
        if ($owned) {
            return $owned;
        }
        if (! $this->isConfigured()) {
            if (app()->environment('local')) {
                \Log::info('[beyond-whatsapp] Wasender not configured — message: '.$message);

                return ['success' => true, 'dev' => true];
            }

            \Log::warning('[beyond-whatsapp] Wasender not configured (missing WASENDER_API_KEY or WASENDER_SESSION_ID)');

            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }

        try {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }
            $digits = preg_replace('/\D/', '', $to);
            if ($digits !== '' && Cache::has('wa-jid-missing:'.$digits)) {
                return ['success' => false, 'error' => 'This number is not on WhatsApp.'];
            }

            if ($stampReference) {
                $message = \App\Support\LetterReference::applyToMessage((string) $message, 'whatsapp');
            }
            $message = \App\Support\NoticeLocale::translateOutbound($phone, $message);
            $payload = ['to' => $to, 'text' => $message];
            if ($purpose === 'otp') {
                $payload['purpose'] = 'otp';
            }
            if ($replyTo !== null && $replyTo !== '' && preg_match('/^\d+$/', (string) $replyTo)) {
                $payload['replyTo'] = (int) $replyTo;
            }
            $posted = $this->postSendMessage($payload, $timeout, $retryGateway);
            $decoded = $posted['decoded'];
            $http = (int) ($posted['http'] ?? 0);
            if (empty($posted['success'])) {
                $failed = isset($posted['error']) ? (string) $posted['error'] : '';
                if ($digits !== '' && stripos($failed, 'does not exist') !== false) {
                    Cache::put('wa-jid-missing:'.$digits, 1, now()->addHours(12));
                }
                \Log::warning('[beyond-whatsapp] send failed', [
                    'error' => $posted['error'] ?? 'unknown',
                    'to' => $to,
                    'http' => $http,
                    'body' => isset($posted['body']) ? substr((string) $posted['body'], 0, 500) : null,
                ]);

                return ['success' => false, 'error' => $posted['error'] ?? 'send failed'];
            }

            return [
                'success' => true,
                'http' => $http,
                'msg_id' => is_array($decoded) ? ($decoded['data']['msgId'] ?? null) : null,
                'status' => is_array($decoded) ? ($decoded['data']['status'] ?? null) : null,
            ];
        } catch (\Throwable $e) {
            \Log::warning('[beyond-whatsapp] exception', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Change a message already on WhatsApp. Wasender only accepts this for a short time.
     *
     * @return array{success:bool,error?:string}
     */
    public function editSentMessage($msgId, $text)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! preg_match('/^\d+$/', (string) $msgId)) {
            return ['success' => false, 'error' => 'WhatsApp can no longer edit this message.'];
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }

        return $this->requestApi('PUT', '/messages/'.(int) $msgId, ['text' => (string) $text]);
    }

    /**
     * Remove a message from WhatsApp for everyone.
     *
     * @return array{success:bool,error?:string}
     */
    public function deleteSentMessage($msgId)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! preg_match('/^\d+$/', (string) $msgId)) {
            return ['success' => false, 'error' => 'WhatsApp can no longer delete this message for everyone.'];
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }

        return $this->requestApi('DELETE', '/messages/'.(int) $msgId, null);
    }

    /**
     * @return array{success:bool,error?:string,http?:int}
     */
    protected function requestApi($method, $path, $payload)
    {
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.$path);
        $headers = [
            $this->authorizationHeader(),
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        $options = [
            CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err) {
            return ['success' => false, 'error' => $err, 'http' => $http];
        }
        $decoded = json_decode((string) $body, true);
        $apiSuccess = is_array($decoded) ? ($decoded['success'] ?? null) : null;
        $apiMessage = is_array($decoded) ? (string) ($decoded['message'] ?? $decoded['error'] ?? '') : '';
        if ($http >= 400 || $apiSuccess === false) {
            return [
                'success' => false,
                'error' => $apiMessage !== '' ? $apiMessage : ('WhatsApp refused that (HTTP '.$http.').'),
                'http' => $http,
            ];
        }

        return ['success' => true, 'http' => $http, 'error' => null];
    }

    public function maskPhone($phone)
    {
        $formatted = $this->formatPhone($phone);
        if (strlen($formatted) < 8) {
            return $phone;
        }

        return substr($formatted, 0, 6).'****'.substr($formatted, -2);
    }

    /**
     * Upload a local file to Wasender and send it as a document attachment.
     *
     * @return array{success:bool,error?:string,msg_id?:mixed,publicUrl?:string}
     */
    public function sendDocument($phone, $localPath, $fileName = null, $caption = null, $plain = false)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            if (app()->environment('local')) {
                \Log::info('[beyond-whatsapp] Wasender not configured — skip document', [
                    'path' => $localPath,
                    'file' => $fileName,
                ]);

                return ['success' => true, 'dev' => true];
            }

            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }

        if (! is_file($localPath)) {
            return ['success' => false, 'error' => 'Document file not found.'];
        }

        $fileName = $fileName ?: basename($localPath);

        try {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }

            if ($this->usesMai()) {
                $captionText = (string) ($caption !== null && $caption !== '' ? $caption : $fileName);
                if (! $plain) {
                    $captionText = \App\Support\LetterReference::applyToMessage($captionText, 'whatsapp');
                }

                return $this->maiSendFile($to, $localPath, 'document', $fileName, $captionText);
            }

            $publicUrl = $this->uploadLocalFile($localPath);
            if (empty($publicUrl)) {
                return ['success' => false, 'error' => 'Wasender upload did not return a public URL.'];
            }

            $captionText = (string) ($caption !== null && $caption !== '' ? $caption : $fileName);
            if (! $plain) {
                $captionText = \App\Support\LetterReference::applyToMessage($captionText, 'whatsapp');
            }
            $caption = $captionText;
            $posted = $this->postSendMessage([
                'to' => $to,
                'documentUrl' => $publicUrl,
                'fileName' => $fileName,
                'text' => $caption !== null && $caption !== '' ? $caption : $fileName,
            ], 60);
            if (empty($posted['success'])) {
                return ['success' => false, 'error' => $posted['error'] ?? 'send failed'];
            }
            $decoded = $posted['decoded'];

            return [
                'success' => true,
                'http' => (int) ($posted['http'] ?? 0),
                'publicUrl' => $publicUrl,
                'msg_id' => is_array($decoded) ? ($decoded['data']['msgId'] ?? null) : null,
            ];
        } catch (\Throwable $e) {
            \Log::warning('[beyond-whatsapp] document send exception', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Upload a local image and send it as a WhatsApp image (not a document).
     *
     * @return array{success:bool,error?:string,msg_id?:mixed,publicUrl?:string}
     */
    public function sendImage($phone, $localPath, $caption = null, $plain = false)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            if (app()->environment('local')) {
                \Log::info('[beyond-whatsapp] Wasender not configured — skip image', [
                    'path' => $localPath,
                ]);

                return ['success' => true, 'dev' => true];
            }

            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }

        if (! is_file($localPath)) {
            return ['success' => false, 'error' => 'Image file not found.'];
        }

        try {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }

            if ($this->usesMai()) {
                $captionText = $caption !== null ? (string) $caption : '';
                if ($captionText !== '' && ! $plain) {
                    $captionText = \App\Support\LetterReference::applyToMessage($captionText, 'whatsapp');
                }

                return $this->maiSendFile($to, $localPath, 'image', basename($localPath), $captionText);
            }

            $publicUrl = $this->uploadLocalFile($localPath);
            if (empty($publicUrl)) {
                return ['success' => false, 'error' => 'Wasender upload did not return a public URL.'];
            }

            $payload = [
                'to' => $to,
                'imageUrl' => $publicUrl,
            ];
            if ($caption !== null && trim((string) $caption) !== '') {
                $payload['text'] = $plain
                    ? (string) $caption
                    : \App\Support\LetterReference::applyToMessage((string) $caption, 'whatsapp');
            }
            $posted = $this->postSendMessage($payload, 60);
            if (empty($posted['success'])) {
                return ['success' => false, 'error' => $posted['error'] ?? 'send failed'];
            }
            $decoded = $posted['decoded'];

            return [
                'success' => true,
                'http' => (int) ($posted['http'] ?? 0),
                'publicUrl' => $publicUrl,
                'msg_id' => is_array($decoded) ? ($decoded['data']['msgId'] ?? null) : null,
            ];
        } catch (\Throwable $e) {
            \Log::warning('[beyond-whatsapp] image send exception', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a voice note. $localPath should already be a WhatsApp-friendly audio file.
     *
     * @return array{success:bool,error?:string,msg_id?:mixed,publicUrl?:string}
     */
    public function sendAudio($phone, $localPath)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            if (app()->environment('local')) {
                return ['success' => true, 'dev' => true];
            }

            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }
        if (! is_file($localPath)) {
            return ['success' => false, 'error' => 'Voice note was not stored.'];
        }

        try {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }
            if ($this->usesMai()) {
                return $this->maiSendFile($to, $localPath, 'audio', basename($localPath), '');
            }
            $publicUrl = $this->uploadLocalFile($localPath);
            if (empty($publicUrl)) {
                return ['success' => false, 'error' => 'Wasender upload did not return a public URL.'];
            }
            $posted = $this->postSendMessage([
                'to' => $to,
                'audioUrl' => $publicUrl,
            ], 60);
            if (empty($posted['success'])) {
                return ['success' => false, 'error' => $posted['error'] ?? 'send failed'];
            }
            $decoded = $posted['decoded'];

            return [
                'success' => true,
                'publicUrl' => $publicUrl,
                'msg_id' => is_array($decoded) ? ($decoded['data']['msgId'] ?? null) : null,
            ];
        } catch (\Throwable $e) {
            \Log::warning('[beyond-whatsapp] audio send exception', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendGroupAudio($groupJid, $localPath)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! is_file($localPath)) {
            return ['success' => false, 'error' => 'Voice note was not stored.'];
        }
        $publicUrl = $this->uploadLocalFile($localPath);
        if (empty($publicUrl)) {
            return ['success' => false, 'error' => 'Wasender upload did not return a public URL.'];
        }
        $posted = $this->postSendMessage([
            'to' => (string) $groupJid,
            'audioUrl' => $publicUrl,
        ], 60);
        if (empty($posted['success'])) {
            return ['success' => false, 'error' => isset($posted['error']) ? $posted['error'] : 'send failed'];
        }
        $decoded = isset($posted['decoded']) ? $posted['decoded'] : [];

        return [
            'success' => true,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
        ];
    }

    protected function uploadLocalFile($path)
    {
        $mime = self::mimeTypeForPath($path);

        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $url = $base.'/upload';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                $this->authorizationHeader(),
                'Accept: application/json',
                'Content-Type: '.$mime,
            ],
            CURLOPT_POSTFIELDS => file_get_contents($path),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $lastError = 'Wasender upload failed.';
        for ($try = 0; $try < 2; $try++) {
            if ($try > 0) {
                usleep(1500000);
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => [
                        $this->authorizationHeader(),
                        'Accept: application/json',
                        'Content-Type: '.$mime,
                    ],
                    CURLOPT_POSTFIELDS => file_get_contents($path),
                    CURLOPT_CONNECTTIMEOUT => 12,
                    CURLOPT_TIMEOUT => 90,
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ]);
            }
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = json_decode((string) $body, true);
            if (! $err && ! empty($decoded['publicUrl'])) {
                return $decoded['publicUrl'];
            }
            $lastError = $err !== '' ? $err : (is_array($decoded) ? (string) ($decoded['message'] ?? $decoded['error'] ?? ('HTTP '.$http)) : ('HTTP '.$http));
            if (! preg_match('/522|520|524|502|503|timed out|timeout/i', $lastError)) {
                break;
            }
        }

        throw new \Exception($lastError);
    }

    /**
     * Wasender rejects application/octet-stream. Prefer extension mapping for Office docs
     * because mime_content_type often returns octet-stream for .docx on Linux.
     */
    public static function mimeTypeForPath($path, $fileName = null)
    {
        $name = $fileName ?: basename((string) $path);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $byExt = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ogg' => 'audio/ogg',
            'opus' => 'audio/ogg',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'wav' => 'audio/wav',
            'webm' => 'audio/webm',
            'txt' => 'text/plain',
            'csv' => 'text/csv',
            'zip' => 'application/zip',
        ];
        if (isset($byExt[$ext])) {
            return $byExt[$ext];
        }

        $detected = null;
        if (is_file($path) && function_exists('mime_content_type')) {
            $detected = @mime_content_type($path) ?: null;
        }
        if ($detected && $detected !== 'application/octet-stream') {
            return $detected;
        }

        return 'application/octet-stream';
    }

    /**
     * Resolve a WhatsApp display name for a phone (same Wasender contacts API used in voting).
     * Returns null when Wasender is unavailable or no name is found.
     */
    public function getContactName($phone): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return null;
            }
            $digits = ltrim(preg_replace('/\D+/', '', $to), '0');
            if ($digits === '') {
                return null;
            }

            $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
            $url = $base.'/contacts/'.rawurlencode($digits);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_HTTPGET => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    $this->authorizationHeader(),
                    'Accept: application/json',
                ],
                CURLOPT_TIMEOUT => 20,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($err || $http >= 400 || ! is_string($body)) {
                \Log::info('[beyond-whatsapp] contact lookup failed', [
                    'phone' => $digits,
                    'http' => $http,
                    'error' => $err ?: null,
                ]);

                return null;
            }

            $decoded = json_decode($body, true);
            $data = is_array($decoded) ? ($decoded['data'] ?? $decoded) : null;
            if (! is_array($data)) {
                return null;
            }

            foreach (['name', 'notify', 'verifiedName', 'verified_name', 'pushname', 'pushName'] as $key) {
                $value = trim((string) ($data[$key] ?? ''));
                if ($value !== '' && strcasecmp($value, $digits) !== 0) {
                    return $value;
                }
            }
        } catch (\Throwable $e) {
            \Log::info('[beyond-whatsapp] contact lookup exception', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * A customer company must not read BeyondTechWorld's WhatsApp session.
     *
     * @return array<string, mixed>|null
     */
    public function customerSessionBlock()
    {
        return $this->customerOutboundBlock();
    }

    public function sessionPhone()
    {
        if (! $this->isConfigured()) {
            return '';
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $info = $this->getJson($base.'/user');
        $id = isset($info['data']['id']) ? (string) $info['data']['id'] : '';
        if (! preg_match('/^(\d{8,15})/', $id, $match)) {
            return '';
        }
        $digits = $match[1];
        if (strpos($digits, '237') === 0 && strlen($digits) === 12) {
            return '+237 '.substr($digits, 3, 3).' '.substr($digits, 6, 3).' '.substr($digits, 9, 3);
        }

        return '+'.$digits;
    }

    public function inviteCode($value)
    {
        $value = trim((string) $value);
        if (preg_match('~chat\.whatsapp\.com/(?:invite/)?([A-Za-z0-9]{8,64})~', $value, $match)) {
            return $match[1];
        }
        if (preg_match('/^[A-Za-z0-9]{8,64}$/', $value)) {
            return $value;
        }

        return '';
    }

    public function inviteGroup($link)
    {
        $blocked = $this->customerSessionBlock();
        if ($blocked) {
            return ['success' => false, 'error' => $blocked['error']];
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp is not configured.'];
        }
        $code = $this->inviteCode($link);
        if ($code === '') {
            return ['success' => false, 'error' => 'Paste the invite link from the group.'];
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $meta = $this->getJson($base.'/groups/invite/'.rawurlencode($code));
        $error = isset($meta['error']) ? (string) $meta['error'] : '';
        if ($error !== '') {
            if (stripos($error, 'invalid') !== false || stripos($error, 'expired') !== false) {
                $error = 'That invite link is no longer valid. In the group, open Invite via link and copy a fresh link.';
            }

            return ['success' => false, 'error' => $error];
        }
        $payload = isset($meta['data']) && is_array($meta['data']) ? $meta['data'] : [];
        $jid = isset($payload['id']) ? (string) $payload['id'] : (isset($payload['jid']) ? (string) $payload['jid'] : '');
        $name = '';
        foreach (['subject', 'name', 'title'] as $key) {
            if (! empty($payload[$key]) && is_string($payload[$key])) {
                $name = trim($payload[$key]);
                break;
            }
        }
        $people = $this->participantRows(isset($payload['participants']) ? $payload['participants'] : []);
        $members = isset($payload['size']) && is_numeric($payload['size']) ? (int) $payload['size'] : count($people);
        if (substr($jid, -5) !== '@g.us' || $name === '') {
            return ['success' => false, 'error' => 'That link did not return a WhatsApp group.'];
        }

        return [
            'success' => true,
            'jid' => $jid,
            'name' => $name,
            'members' => $members,
            'participants' => $people,
        ];
    }

    public function listGroups()
    {
        $blocked = $this->customerSessionBlock();
        if ($blocked) {
            return ['success' => false, 'groups' => [], 'error' => $blocked['error']];
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'groups' => []];
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $full = $this->getJson($base.'/groups?paginated=false');
        if (empty($full['error'])) {
            $rows = $this->groupRows(isset($full['data']) ? $full['data'] : []);
            if ($rows) {
                return ['success' => true, 'groups' => array_values($rows)];
            }
        }
        $rows = [];
        $page = 1;
        $totalPages = 1;
        $limit = 50;
        do {
            $fetched = $this->getJson($base.'/groups?paginated=true&page='.$page.'&limit='.$limit);
            if (! empty($fetched['error'])) {
                if ($rows) {
                    break;
                }

                return ['success' => false, 'groups' => [], 'error' => $fetched['error']];
            }
            $data = isset($fetched['data']) && is_array($fetched['data']) ? $fetched['data'] : [];
            $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : $data;
            $reportedPages = isset($data['pagination']['totalPages']) ? (int) $data['pagination']['totalPages'] : 1;
            if ($reportedPages > $totalPages) {
                $totalPages = $reportedPages;
            }
            if (! is_array($items)) {
                break;
            }
            $before = count($rows);
            $rows = $this->groupRows($items, $rows);
            $onPage = count($rows) - $before;
            if ($onPage === 0) {
                break;
            }
            $page++;
            $more = $onPage >= $limit || $page <= $totalPages;
        } while ($more && $page <= 40);

        return ['success' => true, 'groups' => array_values($rows)];
    }

    protected function groupRows($items, array $rows = [])
    {
        if (isset($items['items']) && is_array($items['items'])) {
            $items = $items['items'];
        }
        if (! is_array($items)) {
            return $rows;
        }
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $jid = isset($row['id']) ? $row['id'] : (isset($row['jid']) ? $row['jid'] : '');
            if ($jid === '' || isset($rows[(string) $jid])) {
                continue;
            }
            $name = '';
            foreach (['subject', 'name', 'title'] as $key) {
                if (! empty($row[$key]) && is_string($row[$key])) {
                    $name = trim($row[$key]);
                    break;
                }
            }
            $count = null;
            foreach (['size', 'participantsCount', 'participantCount', 'memberCount'] as $key) {
                if (isset($row[$key]) && is_numeric($row[$key])) {
                    $count = (int) $row[$key];
                    break;
                }
            }
            $rows[(string) $jid] = [
                'jid' => (string) $jid,
                'name' => $name,
                'description' => isset($row['description']) ? $row['description'] : (isset($row['desc']) ? $row['desc'] : null),
                'member_count' => $count,
            ];
        }

        return $rows;
    }

    public function listContacts()
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'contacts' => [], 'error' => 'WhatsApp is not configured.'];
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $rows = [];
        $page = 1;
        $totalPages = 1;
        do {
            $fetched = $this->getJson($base.'/contacts?paginated=true&page='.$page.'&limit=100');
            if (! empty($fetched['error'])) {
                if ($rows) {
                    break;
                }

                return ['success' => false, 'contacts' => [], 'error' => $fetched['error']];
            }
            $data = isset($fetched['data']) && is_array($fetched['data']) ? $fetched['data'] : [];
            $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : $data;
            $totalPages = isset($data['pagination']['totalPages']) ? (int) $data['pagination']['totalPages'] : 1;
            if (! is_array($items)) {
                break;
            }
            foreach ($items as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $id = isset($row['jid']) ? (string) $row['jid'] : (isset($row['id']) ? (string) $row['id'] : '');
                if ($id === '' || substr($id, -5) === '@g.us') {
                    continue;
                }
                $phone = '';
                if (preg_match('/^(\d{6,15})@/i', $id, $m)) {
                    $phone = $m[1];
                } elseif (preg_match('/^(\d{8,15})$/', preg_replace('/\D+/', '', $id), $m)) {
                    $phone = $m[1];
                }
                if ($phone === '' || isset($rows[$phone])) {
                    continue;
                }
                $selfName = '';
                foreach (['notify', 'pushName', 'pushname', 'verifiedName'] as $key) {
                    if (! empty($row[$key]) && is_string($row[$key])) {
                        $selfName = trim($row[$key]);
                        break;
                    }
                }
                $bookName = ! empty($row['name']) && is_string($row['name']) ? trim($row['name']) : '';
                $name = $selfName !== '' ? $selfName : $bookName;
                $rows[$phone] = [
                    'id' => 'wa:'.$phone,
                    'kind' => 'contact',
                    'name' => $name !== '' ? $name : $phone,
                    'wa_name' => $name,
                    'phone' => $phone,
                    'email' => '',
                ];
            }
            $page++;
        } while ($page <= $totalPages && $page <= 40);

        return ['success' => true, 'contacts' => array_values($rows)];
    }

    public function groupParticipants($groupJid)
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'participants' => [], 'error' => 'WhatsApp is not configured.'];
        }
        $jid = rawurlencode((string) $groupJid);
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $listed = $this->getJson($base.'/groups/'.$jid.'/participants');
        $people = $this->participantRows(isset($listed['data']) ? $listed['data'] : []);
        if (! $people) {
            $meta = $this->getJson($base.'/groups/'.$jid.'/metadata');
            $payload = isset($meta['data']) ? $meta['data'] : [];
            $people = $this->participantRows(isset($payload['participants']) ? $payload['participants'] : []);
        }
        if (! empty($listed['error']) && ! $people && ! empty($meta['error'])) {
            return ['success' => false, 'participants' => [], 'error' => $listed['error']];
        }

        return ['success' => true, 'participants' => $people];
    }

    public function groupProfile($groupJid)
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'name' => '', 'members' => null, 'participants' => [], 'error' => 'WhatsApp is not configured.'];
        }
        $encoded = rawurlencode((string) $groupJid);
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $meta = $this->getJson($base.'/groups/'.$encoded.'/metadata');
        $error = isset($meta['error']) ? (string) $meta['error'] : '';
        if ($error !== '') {
            return [
                'success' => false,
                'name' => '',
                'members' => null,
                'participants' => [],
                'rate_limited' => stripos($error, 'longer than expected') !== false,
                'error' => $error,
            ];
        }
        $payload = isset($meta['data']) && is_array($meta['data']) ? $meta['data'] : [];
        $name = '';
        foreach (['subject', 'name', 'title'] as $key) {
            if (! empty($payload[$key]) && is_string($payload[$key])) {
                $name = trim($payload[$key]);
                break;
            }
        }
        $people = $this->participantRows(isset($payload['participants']) ? $payload['participants'] : []);
        $members = isset($payload['size']) && is_numeric($payload['size']) ? (int) $payload['size'] : count($people);

        return [
            'success' => $name !== '' || $members > 0,
            'name' => $name,
            'members' => $members,
            'participants' => $people,
            'rate_limited' => false,
            'error' => null,
        ];
    }

    /**
     * Phone for a Wasender chat id. Numeric ids and @s.whatsapp.net are used
     * directly. A privacy @lid is resolved once and remembered.
     */
    public function phoneForChatId($id)
    {
        $id = trim((string) $id);
        if ($id === '') {
            return null;
        }
        if (substr($id, -4) !== '@lid') {
            $digits = preg_replace('/\D+/', '', preg_replace('/@.+$/', '', $id));

            return $digits !== '' ? $digits : null;
        }
        $cacheKey = 'wa.lid.'.md5($id);
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        if (! $this->isConfigured()) {
            return null;
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $fetched = $this->getJson($base.'/pn-from-lid/'.rawurlencode($id));
        $pn = '';
        if (isset($fetched['data']['pn'])) {
            $pn = (string) $fetched['data']['pn'];
        } elseif (isset($fetched['data']['phone'])) {
            $pn = (string) $fetched['data']['phone'];
        }
        $digits = preg_replace('/\D+/', '', preg_replace('/@.+$/', '', $pn));
        if ($digits === '') {
            return null;
        }
        \Illuminate\Support\Facades\Cache::put($cacheKey, $digits, now()->addDays(30));

        return $digits;
    }

    public function markRead(array $key)
    {
        if (! $this->isConfigured() || empty($key['id']) || empty($key['remoteJid'])) {
            return false;
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.'/messages/read');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                $this->authorizationHeader(),
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode(['key' => [
                'id' => (string) $key['id'],
                'remoteJid' => (string) $key['remoteJid'],
                'fromMe' => false,
            ]]),
            CURLOPT_TIMEOUT => 8,
        ]);
        $body = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string) $body, true);

        return $http < 400 && is_array($decoded) && ! empty($decoded['success']);
    }

    public function sendPresence($phone, $type)
    {
        if (! $this->isConfigured()) {
            return;
        }
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '' || ! in_array($type, ['composing', 'recording'], true)) {
            return;
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.'/send-presence-update');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                $this->authorizationHeader(),
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'jid' => $digits.'@s.whatsapp.net',
                'type' => $type,
            ]),
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 6,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    protected function getJson($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                $this->authorizationHeader(),
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 20,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string) $body, true);
        if ($err || $http >= 400 || (is_array($decoded) && isset($decoded['success']) && $decoded['success'] === false)) {
            return [
                'error' => $err ?: (is_array($decoded) ? (string) ($decoded['message'] ?? ('HTTP '.$http)) : ('HTTP '.$http)),
                'data' => [],
            ];
        }
        $data = is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : $decoded;

        return ['error' => null, 'data' => $data];
    }

    protected function participantRows($data)
    {
        if (! is_array($data)) {
            return [];
        }
        $rows = [];
        foreach ($data as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = '';
            foreach (['jid', 'id', 'participant'] as $key) {
                if (! empty($row[$key])) {
                    $id = (string) $row[$key];
                    break;
                }
            }
            $phone = '';
            if (! empty($row['pn']) && preg_match('/^(\d{6,15})$/', (string) $row['pn'], $m)) {
                $phone = $m[1];
            } elseif (preg_match('/^(\d{6,15})@s\.whatsapp\.net$/i', $id, $m)) {
                $phone = $m[1];
            } elseif (preg_match('/^(\d{8,15})$/', $id)) {
                $phone = $id;
            }
            $name = '';
            foreach (['name', 'notify', 'pushName', 'pushname', 'verifiedName', 'display_name'] as $key) {
                if (! empty($row[$key]) && is_string($row[$key])) {
                    $name = trim($row[$key]);
                    break;
                }
            }
            $role = 'member';
            if (! empty($row['admin']) && is_string($row['admin'])) {
                $role = $row['admin'] === 'superadmin' ? 'owner' : $row['admin'];
            } elseif (! empty($row['isSuperAdmin'])) {
                $role = 'owner';
            } elseif (! empty($row['isAdmin'])) {
                $role = 'admin';
            }
            $rows[] = [
                'phone' => $phone,
                'name' => $name,
                'role' => $role,
                'whatsapp_id' => $id,
            ];
        }

        return $rows;
    }

    public function sendGroupText($groupJid, $message)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }
        $posted = $this->postSendMessage(['to' => $groupJid, 'text' => (string) $message], 30);
        if (empty($posted['success'])) {
            return ['success' => false, 'error' => isset($posted['error']) ? $posted['error'] : 'send failed'];
        }
        $decoded = isset($posted['decoded']) ? $posted['decoded'] : [];

        return [
            'success' => true,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
        ];
    }

    public function sendGroupDocument($groupJid, $localPath, $fileName = null, $caption = null)
    {
        $blocked = $this->messagingBlocked();
        if ($blocked) {
            return $blocked;
        }
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp messaging is not configured.'];
        }
        if (! is_file($localPath)) {
            return ['success' => false, 'error' => 'Document file not found.'];
        }
        $fileName = $fileName ?: basename($localPath);
        if ($this->usesMai()) {
            return $this->maiSendFile((string) $groupJid, $localPath, 'document', $fileName, $caption !== null ? (string) $caption : $fileName);
        }
        $publicUrl = $this->uploadLocalFile($localPath);
        if (empty($publicUrl)) {
            return ['success' => false, 'error' => 'Wasender upload did not return a public URL.'];
        }
        $posted = $this->postSendMessage([
            'to' => (string) $groupJid,
            'documentUrl' => $publicUrl,
            'fileName' => $fileName,
            'text' => $caption !== null && $caption !== '' ? (string) $caption : $fileName,
        ], 60);
        if (empty($posted['success'])) {
            return ['success' => false, 'error' => isset($posted['error']) ? $posted['error'] : 'send failed'];
        }

        return ['success' => true];
    }

    /**
     * CUSTOMER companies with an expired or missing Messaging entitlement
     * get a normal failure, not an exception, so provider retries do not storm.
     * INTERNAL companies and jobs with no company context are unchanged.
     */
    protected function messagingBlocked()
    {
        $context = app(\App\Services\Cloud\CloudTenantContext::class);
        if (! $context->has()) {
            return null;
        }
        $tenant = $context->tenant();
        if (! $tenant || $tenant->type !== \App\Cloud\CloudTenantType::CUSTOMER) {
            return null;
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('cloud_subscriptions')) {
            return null;
        }
        if (app(\App\Services\Cloud\CloudModuleAccessService::class)->canWriteCapability($tenant, 'messaging')) {
            return null;
        }

        return ['success' => false, 'error' => 'messaging_not_entitled', 'skipped' => true];
    }

    /**
     * A customer company never sends through the internal BeyondTechWorld session.
     */
    protected function customerOutboundBlock()
    {
        $context = app(\App\Services\Cloud\CloudTenantContext::class);
        if (! $context->has()) {
            return null;
        }
        $tenant = $context->tenant();
        if (! $tenant || $tenant->type !== \App\Cloud\CloudTenantType::CUSTOMER) {
            return null;
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('cloud_whatsapp_connections')) {
            return ['success' => false, 'error' => 'WhatsApp is not connected for this company.'];
        }
        if (! app(\App\Services\Cloud\WhatsAppCapacityService::class)->canSendWhatsApp($tenant)) {
            return ['success' => false, 'error' => 'WhatsApp is not connected for this company.'];
        }
        if ($this->customerSessionKey($tenant) === '') {
            return ['success' => false, 'error' => 'WhatsApp is not connected for this company.'];
        }

        return null;
    }

    /**
     * Names saved in the phone address book. WhatsApp Web shows these, not the profile name.
     *
     * @return array<string, string>
     */
    public function addressBookMap($allowFetch = true)
    {
        $key = 'wa.address_book.v2';
        $cached = \Illuminate\Support\Facades\Cache::get($key);
        if (is_array($cached) && $cached) {
            return $cached;
        }
        if (! $allowFetch || ! $this->isConfigured()) {
            return is_array($cached) ? $cached : [];
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $fetched = $this->getJson($base.'/contacts');
        $items = $this->contactItems($fetched);
        if (! $items) {
            $items = [];
            $page = 1;
            $totalPages = 1;
            $started = microtime(true);
            do {
                if ((microtime(true) - $started) > 20) {
                    break;
                }
                $pageFetch = $this->getJson($base.'/contacts?paginated=true&page='.$page.'&limit=100');
                if (! empty($pageFetch['error'])) {
                    break;
                }
                $data = isset($pageFetch['data']) && is_array($pageFetch['data']) ? $pageFetch['data'] : [];
                $totalPages = isset($data['pagination']['totalPages']) ? (int) $data['pagination']['totalPages'] : 1;
                $chunk = $this->contactItems($pageFetch);
                foreach ($chunk as $row) {
                    $items[] = $row;
                }
                $page++;
            } while ($page <= $totalPages && $page <= 40);
        }
        $full = $this->namesFromContactRows($items);
        if ($full) {
            \Illuminate\Support\Facades\Cache::put($key, $full, now()->addMinutes(15));
        }

        return $full;
    }

    /**
     * @param  array<string, mixed>  $fetched
     * @return array<int, array<string, mixed>>
     */
    protected function contactItems(array $fetched)
    {
        if (! empty($fetched['error'])) {
            return [];
        }
        $data = isset($fetched['data']) && is_array($fetched['data']) ? $fetched['data'] : [];
        if (isset($data['items']) && is_array($data['items'])) {
            return $data['items'];
        }
        if (isset($data['contacts']) && is_array($data['contacts'])) {
            return $data['contacts'];
        }
        if (isset($data[0]) && is_array($data[0])) {
            return $data;
        }

        return [];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<string, string>
     */
    protected function namesFromContactRows(array $items)
    {
        $full = [];
        $tails = [];
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $phone = $this->contactListPhone($row);
            $book = $this->savedBookName($row);
            if ($phone === '' || ! $this->isSavedContactName($book, $phone)) {
                continue;
            }
            $full[$phone] = $book;
            $tail = substr($phone, -9);
            if (! isset($tails[$tail])) {
                $tails[$tail] = $book;
            } elseif ($tails[$tail] !== $book) {
                $tails[$tail] = '';
            }
        }
        foreach ($tails as $tail => $book) {
            if ($book !== '' && ! isset($full[$tail])) {
                $full[$tail] = $book;
            }
        }

        return $full;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function contactListPhone(array $row)
    {
        $jid = isset($row['jid']) ? (string) $row['jid'] : (isset($row['id']) ? (string) $row['id'] : '');
        if ($jid !== '' && substr($jid, -5) === '@g.us') {
            return '';
        }
        if (substr($jid, -4) === '@lid') {
            foreach (['pn', 'phone', 'phoneNumber', 'number'] as $key) {
                if (empty($row[$key]) || ! is_string($row[$key])) {
                    continue;
                }
                $digits = preg_replace('/\D+/', '', preg_replace('/@.+$/', '', $row[$key]));
                if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                    return $digits;
                }
            }

            return '';
        }
        $raw = preg_replace('/@.+$/', '', $jid);
        $raw = preg_replace('/:.+$/', '', (string) $raw);
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (strlen($digits) >= 8 && strlen($digits) <= 15) {
            return $digits;
        }
        foreach (['pn', 'phone', 'phoneNumber', 'number'] as $key) {
            if (empty($row[$key]) || ! is_string($row[$key])) {
                continue;
            }
            $digits = preg_replace('/\D+/', '', preg_replace('/@.+$/', '', $row[$key]));
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                return $digits;
            }
        }

        return '';
    }

    /**
     * The name saved on the phone. The profile name in notify is not used.
     *
     * @param  array<string, mixed>  $row
     */
    protected function savedBookName(array $row)
    {
        foreach (['name', 'fullName', 'contactName', 'savedName', 'shortName'] as $key) {
            if (! empty($row[$key]) && is_string($row[$key])) {
                return trim($row[$key]);
            }
        }

        return '';
    }

    public function addressBookName($phone, $allowFetch = true)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        $map = $this->addressBookMap($allowFetch);
        if (isset($map[$digits])) {
            return $map[$digits];
        }
        $tail = substr($digits, -9);
        if (strlen($tail) >= 9 && isset($map[$tail])) {
            return $map[$tail];
        }

        return '';
    }

    protected function isSavedContactName($name, $phone)
    {
        $name = trim((string) $name);
        if ($name === '' || mb_strlen($name) < 2) {
            return false;
        }
        $nameDigits = preg_replace('/\D+/', '', $name);
        $phoneDigits = preg_replace('/\D+/', '', (string) $phone);
        if ($nameDigits !== '' && ($nameDigits === $phoneDigits || substr($phoneDigits, -strlen($nameDigits)) === $nameDigits && strlen($nameDigits) >= 8)) {
            return false;
        }
        if (preg_match('/^\+?\d[\d\s().-]{6,}$/', $name)) {
            return false;
        }

        return true;
    }
}
