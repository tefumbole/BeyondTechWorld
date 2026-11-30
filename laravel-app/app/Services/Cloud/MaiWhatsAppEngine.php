<?php

namespace App\Services\Cloud;

/**
 * One WhatsApp session per phone, on Beyond's own link engine.
 * A company is not required. The phone must still approve the link.
 * This never uses Beyond's Wasender session.
 */
class MaiWhatsAppEngine
{
    public function open($phone)
    {
        $digits = $this->digits($phone);
        if ($digits === '') {
            return $this->blank('ERROR');
        }
        $payload = $this->request('POST', '/sessions', ['phone' => $digits], 20);

        return $this->shape($payload);
    }

    public function openGuest($sessionId)
    {
        if ($this->guestId($sessionId) === '') {
            return $this->blank('ERROR');
        }
        $payload = $this->request('POST', '/sessions', ['session_id' => $sessionId], 25);

        return $this->shape($payload);
    }

    public function statusGuest($sessionId, $withQr = false)
    {
        if ($this->guestId($sessionId) === '') {
            return $this->blank('ERROR');
        }
        $path = '/sessions/'.$sessionId;
        if ($withQr) {
            $path .= '?qr=1';
        }

        return $this->shape($this->request('GET', $path, null, $withQr ? 12 : 8));
    }

    public function refreshGuest($sessionId)
    {
        if ($this->guestId($sessionId) === '') {
            return $this->blank('ERROR');
        }
        $payload = $this->request('POST', '/sessions/'.$sessionId.'/qr', [], 30);

        return $this->shape($payload);
    }

    public function status($phone, $withQr = false)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return $this->blank('ERROR');
        }
        $path = '/sessions/'.$id;
        if ($withQr) {
            $path .= '?qr=1';
        }

        return $this->shape($this->request('GET', $path, null, $withQr ? 12 : 8));
    }

    public function pair($phone, $fresh = false)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return $this->blank('ERROR');
        }

        return $this->shape($this->request('POST', '/sessions/'.$id.'/pair', [
            'phone' => $this->digits($phone),
            'fresh' => $fresh ? 1 : 0,
        ], 25));
    }

    public function pairGuest($sessionId, $phone, $fresh = false)
    {
        if ($this->guestId($sessionId) === '') {
            return $this->blank('ERROR');
        }
        $digits = $this->digits($phone);
        if ($digits === '') {
            return $this->blank('ERROR');
        }

        return $this->shape($this->request('POST', '/sessions/'.$sessionId.'/pair', [
            'phone' => $digits,
            'fresh' => $fresh ? 1 : 0,
        ], 25));
    }

    public function refreshQr($phone)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return $this->blank('ERROR');
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/qr', [], 30);

        return $this->shape($payload);
    }

    public function statuses($phone)
    {
        return $this->sessionRows($phone, 'statuses', 'statuses');
    }

    public function calls($phone)
    {
        return $this->sessionRows($phone, 'calls', 'calls');
    }

    protected function sessionRows($phone, $path, $key)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/'.$path, null, 8);
        if (! is_array($payload) || empty($payload[$key]) || ! is_array($payload[$key])) {
            return [];
        }
        $rows = [];
        foreach ($payload[$key] as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    public function chats($phone)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/chats', null, 8);
        $this->phoneReadReady = is_array($payload) && ! empty($payload['read_ready']);
        if (! is_array($payload) || empty($payload['chats']) || ! is_array($payload['chats'])) {
            return [];
        }
        $rows = [];
        foreach ($payload['chats'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $phoneDigits = isset($row['phone']) ? preg_replace('/\D/', '', (string) $row['phone']) : '';
            $jid = isset($row['jid']) ? (string) $row['jid'] : '';
            if (! preg_match('/^([1-9][0-9]{6,16}@s\.whatsapp\.net|[0-9]+@lid|[0-9]+(-[0-9]+)?@g\.us)$/', $jid)) {
                continue;
            }
            $lid = isset($row['lid']) ? preg_replace('/\D/', '', (string) $row['lid']) : '';
            if ($lid === '' && substr($jid, -4) === '@lid') {
                $lid = preg_replace('/\D/', '', strtok($jid, '@'));
            }
            $rows[] = [
                'jid' => $jid,
                'name' => isset($row['name']) ? (string) $row['name'] : '',
                'saved_name' => isset($row['saved_name']) ? (string) $row['saved_name'] : '',
                'profile_name' => isset($row['profile_name']) ? (string) $row['profile_name'] : '',
                'phone' => $phoneDigits,
                'lid' => $lid,
                'preview' => isset($row['preview']) ? (string) $row['preview'] : '',
                'unread' => isset($row['unread']) ? (int) $row['unread'] : 0,
                'typing' => isset($row['typing']) ? (string) $row['typing'] : '',
                'at' => isset($row['at']) ? (int) $row['at'] : 0,
            ];
        }

        return $rows;
    }

    public function readReady()
    {
        return ! empty($this->phoneReadReady);
    }

    public function contacts($phone)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/contacts', null, 12);
        if (! is_array($payload) || empty($payload['contacts']) || ! is_array($payload['contacts'])) {
            return [];
        }
        $rows = [];
        foreach ($payload['contacts'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $digits = isset($row['phone']) ? preg_replace('/\D/', '', (string) $row['phone']) : '';
            if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
                continue;
            }
            $rows[] = [
                'phone' => $digits,
                'name' => ! empty($row['saved_name']) ? (string) $row['saved_name'] : (isset($row['name']) ? (string) $row['name'] : ''),
                'saved_name' => isset($row['saved_name']) ? (string) $row['saved_name'] : '',
                'profile_name' => isset($row['profile_name']) ? (string) $row['profile_name'] : '',
                'saved' => ! empty($row['saved']),
            ];
        }

        return $rows;
    }

    public function messages($phone)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/messages', null, 8);
        if (! is_array($payload) || empty($payload['messages']) || ! is_array($payload['messages'])) {
            return [];
        }
        $rows = [];
        foreach ($payload['messages'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $text = isset($row['text']) ? trim((string) $row['text']) : '';
            $type = isset($row['type']) ? strtoupper((string) $row['type']) : 'TEXT';
            if ($text === '' && $type === 'TEXT') {
                continue;
            }
            $rows[] = [
                'id' => isset($row['id']) ? (string) $row['id'] : '',
                'from' => isset($row['from']) ? (string) $row['from'] : '',
                'from_me' => ! empty($row['from_me']),
                'text' => function_exists('mb_substr') ? mb_substr($text, 0, 1000) : substr($text, 0, 1000),
                'at' => isset($row['at']) ? (string) $row['at'] : '',
                'receipt' => isset($row['receipt']) ? (int) $row['receipt'] : 0,
                'type' => $type,
                'file' => isset($row['file']) ? (string) $row['file'] : '',
                'unavailable' => ! empty($row['unavailable']),
                'reason' => isset($row['reason']) ? (string) $row['reason'] : '',
                'file_name' => isset($row['file_name']) ? (string) $row['file_name'] : '',
            ];
        }

        return $rows;
    }

    public function groups($phone)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/groups', null, 20);
        if (! is_array($payload) || empty($payload['groups']) || ! is_array($payload['groups'])) {
            return [];
        }
        $rows = [];
        foreach ($payload['groups'] as $row) {
            if (! is_array($row) || empty($row['jid'])) {
                continue;
            }
            $rows[] = [
                'jid' => (string) $row['jid'],
                'name' => isset($row['name']) && $row['name'] !== '' ? (string) $row['name'] : 'WhatsApp group',
                'members' => isset($row['members']) ? (int) $row['members'] : null,
            ];
        }

        return $rows;
    }

    public function groupPeople($phone, $jid)
    {
        $id = $this->id($phone);
        if ($id === '' || substr((string) $jid, -5) !== '@g.us') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/group?jid='.rawurlencode($jid), null, 20);
        if (! is_array($payload) || empty($payload['participants']) || ! is_array($payload['participants'])) {
            return [];
        }
        $rows = [];
        foreach ($payload['participants'] as $person) {
            if (! is_array($person)) {
                continue;
            }
            $digits = preg_replace('/\D/', '', isset($person['phone']) ? (string) $person['phone'] : '');
            if (strlen($digits) < 8) {
                continue;
            }
            $saved = isset($person['saved_name']) ? trim((string) $person['saved_name']) : '';
            $jid = isset($person['jid']) ? trim((string) $person['jid']) : '';
            if (strlen($digits) > 15) {
                if ($jid === '') {
                    continue;
                }
                $rows[] = [
                    'phone' => '',
                    'jid' => $jid,
                    'name' => $saved !== '' ? $saved : 'WhatsApp',
                    'saved_name' => $saved,
                ];
                continue;
            }
            $rows[] = [
                'phone' => $digits,
                'jid' => $jid,
                'name' => $saved !== '' ? $saved : '+'.$digits,
                'saved_name' => $saved,
            ];
        }

        return $rows;
    }

    public function events($phone, $after = 0, $timeout = 8)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return [];
        }
        $payload = $this->request('GET', '/sessions/'.$id.'/events?after='.(int) $after, null, (int) $timeout);

        return is_array($payload) ? $payload : [];
    }

    public function retrySync($phone)
    {
        $id = $this->id($phone);
        if ($id === '' || \App\Services\Mai\MaiBusinessLine::is($phone)) {
            return ['ok' => false];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/sync', [], 3);

        return is_array($payload) ? $payload : ['ok' => false];
    }

    public function syncOlder($phone)
    {
        $id = $this->id($phone);
        if ($id === '' || \App\Services\Mai\MaiBusinessLine::is($phone)) {
            return ['ok' => false];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/older', [], 3);

        return is_array($payload) ? $payload : ['ok' => false];
    }

    public function syncDay($phone)
    {
        $id = $this->id($phone);
        if ($id === '' || \App\Services\Mai\MaiBusinessLine::is($phone)) {
            return ['ok' => false];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/day', [], 2);

        return is_array($payload) ? $payload : ['ok' => false];
    }

    public function forgetSession($phone)
    {
        $id = $this->id($phone);
        if ($id === '' || \App\Services\Mai\MaiBusinessLine::is($phone)) {
            return ['ok' => false];
        }
        $payload = $this->request('DELETE', '/sessions/'.$id.'?forget=1', null, 8);

        return is_array($payload) ? $payload : ['ok' => false];
    }

    public function olderHistory($phone, $jid, array $oldest)
    {
        $id = $this->id($phone);
        if ($id === '' || $jid === '' || empty($oldest['id'])) {
            return ['state' => 'unavailable'];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/history', [
            'jid' => $jid,
            'id' => (string) $oldest['id'],
            'from_me' => ! empty($oldest['from_me']),
            'at' => isset($oldest['at']) ? (int) $oldest['at'] : 0,
        ], 12);
        if (! is_array($payload)) {
            return ['state' => 'unavailable'];
        }
        if (! empty($payload['unsupported'])) {
            return ['state' => 'unavailable'];
        }
        $state = isset($payload['state']) ? (string) $payload['state'] : '';
        if (! in_array($state, ['pending', 'received', 'failed', 'unavailable'], true)) {
            return ['state' => 'failed'];
        }

        return ['state' => $state];
    }

    public function markRead($phone, $to)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return ['success' => false];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/read', ['to' => trim((string) $to)], 12);

        return ['success' => is_array($payload) && ! empty($payload['success'])];
    }

    public function presence($phone, $to, $state)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return ['success' => false];
        }
        $payload = $this->request('POST', '/sessions/'.$id.'/presence', [
            'to' => preg_replace('/\D/', '', (string) $to),
            'state' => $state === 'recording' ? 'recording' : 'composing',
        ], 8);

        return ['success' => is_array($payload) && ! empty($payload['success'])];
    }

    public function editMessage($phone, $to, $key, $text)
    {
        return $this->changeMessage($phone, $to, $key, $text, false);
    }

    public function deleteMessage($phone, $to, $key)
    {
        return $this->changeMessage($phone, $to, $key, '', true);
    }

    protected function changeMessage($phone, $to, $key, $text, $delete)
    {
        $id = $this->id($phone);
        if ($id === '' || $key === '') {
            return ['success' => false, 'error' => 'This message cannot be changed on the phone yet.'];
        }
        $target = trim((string) $to);
        if (substr($target, -5) !== '@g.us') {
            $target = preg_replace('/\D/', '', $target);
        }
        $payload = $this->request('POST', '/sessions/'.$id.($delete ? '/delete' : '/edit'), [
            'to' => $target,
            'id' => substr((string) $key, 0, 128),
            'text' => function_exists('mb_substr') ? mb_substr((string) $text, 0, 1000) : substr((string) $text, 0, 1000),
        ], 20);
        if (! is_array($payload) || empty($payload['success'])) {
            $error = is_array($payload) && isset($payload['error']) ? (string) $payload['error'] : 'WhatsApp did not change that message.';

            return ['success' => false, 'error' => $error];
        }

        return ['success' => true];
    }

    public function sendStatus($phone, $text, $path = null)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return ['success' => false, 'error' => 'Enter a phone number.'];
        }
        $caption = function_exists('mb_substr') ? mb_substr(trim((string) $text), 0, 1000) : substr(trim((string) $text), 0, 1000);
        $payload = ['text' => $caption, 'caption' => $caption];
        if ($path && is_file($path)) {
            $raw = file_get_contents($path);
            if ($raw === false || \App\Services\Mai\MaiMediaLimit::tooLarge(strlen($raw))) {
                return ['success' => false, 'error' => 'Send a photo up to '.\App\Services\Mai\MaiMediaLimit::label().'.'];
            }
            $payload['data'] = base64_encode($raw);
            $payload['kind'] = 'image';
        }
        $result = $this->request('POST', '/sessions/'.$id.'/status', $payload, 40);
        if (! is_array($result) || empty($result['success'])) {
            $error = is_array($result) && isset($result['error']) ? (string) $result['error'] : 'The status was not posted.';

            return ['success' => false, 'error' => $error];
        }

        return ['success' => true];
    }

    public function send($phone, $to, $text)
    {
        $id = $this->id($phone);
        if ($id === '') {
            return ['success' => false, 'error' => 'Enter a phone number.'];
        }
        $body = function_exists('mb_substr') ? mb_substr(trim((string) $text), 0, 1000) : substr(trim((string) $text), 0, 1000);
        $target = $this->sendTarget($to);
        $payload = $this->request('POST', '/sessions/'.$id.'/send', [
            'to' => $target,
            'text' => $body,
        ], 20);
        if (! is_array($payload) || empty($payload['success'])) {
            $error = is_array($payload) && isset($payload['error']) ? (string) $payload['error'] : 'WhatsApp is not linked for this phone yet.';

            return ['success' => false, 'error' => $error];
        }

        return ['success' => true];
    }

    public function sendFile($phone, $to, $path, $kind, $mime, $name, $caption)
    {
        $id = $this->id($phone);
        if ($id === '' || ! is_file($path)) {
            return ['success' => false, 'error' => 'Choose a file to send.'];
        }
        $raw = file_get_contents($path);
        if ($raw === false || \App\Services\Mai\MaiMediaLimit::tooLarge(strlen($raw))) {
            return ['success' => false, 'error' => 'Send a file up to '.\App\Services\Mai\MaiMediaLimit::label().'.'];
        }
        $target = $this->sendTarget($to);
        $payload = $this->request('POST', '/sessions/'.$id.'/send-file', [
            'to' => $target,
            'kind' => $kind,
            'mime' => (string) $mime,
            'name' => (string) $name,
            'caption' => (string) $caption,
            'data' => base64_encode($raw),
        ], 40);
        if (! is_array($payload) || empty($payload['success'])) {
            $error = is_array($payload) && isset($payload['error']) ? (string) $payload['error'] : 'The file was not sent.';

            return ['success' => false, 'error' => $error];
        }
        $messageId = isset($payload['msg_id']) ? (string) $payload['msg_id'] : (isset($payload['id']) ? (string) $payload['id'] : null);

        return ['success' => true, 'msg_id' => $messageId];
    }

    protected function sendTarget($to)
    {
        $target = trim((string) $to);
        if (substr($target, -5) === '@g.us' || substr($target, -4) === '@lid' || substr($target, -15) === '@s.whatsapp.net') {
            return $target;
        }

        return preg_replace('/\D/', '', $target);
    }

    protected function digits($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
            return '';
        }

        return $digits;
    }

    protected function id($phone)
    {
        $digits = $this->digits($phone);

        return $digits === '' ? '' : 'p'.$digits;
    }

    protected function guestId($sessionId)
    {
        $id = strtolower((string) $sessionId);

        return preg_match('/^s[a-f0-9]{32}$/', $id) ? $id : '';
    }

    protected function blank($status)
    {
        return [
            'status' => $status,
            'phone' => null,
            'qr' => null,
            'qr_age_ms' => 0,
            'pairing_code' => null,
            'pairing_age_ms' => 0,
            'error' => null,
        ];
    }

    protected function shape($payload)
    {
        if (! is_array($payload) || empty($payload['status'])) {
            return $this->blank('NOT_CONNECTED');
        }
        $qr = isset($payload['qr']) ? (string) $payload['qr'] : '';
        if (strpos($qr, 'data:image/') !== 0) {
            $qr = '';
        }

        return [
            'status' => (string) $payload['status'],
            'phone' => isset($payload['phone']) ? (string) $payload['phone'] : null,
            'qr' => $qr !== '' ? $qr : null,
            'qr_age_ms' => isset($payload['qr_age_ms']) ? (int) $payload['qr_age_ms'] : 0,
            'pairing_code' => isset($payload['pairing_code']) && $payload['pairing_code'] !== '' ? (string) $payload['pairing_code'] : null,
            'pairing_age_ms' => isset($payload['pairing_age_ms']) ? (int) $payload['pairing_age_ms'] : 0,
            'error' => isset($payload['error']) && $payload['error'] !== '' ? (string) $payload['error'] : null,
        ];
    }

    protected function request($method, $path, $body, $timeout)
    {
        $transport = config('cloud.whatsapp.link_transport');
        if (is_callable($transport)) {
            return call_user_func($transport, $method, $path, $body);
        }
        if (app()->runningUnitTests()) {
            return null;
        }
        $token = $this->token();
        $base = rtrim((string) config('cloud.whatsapp.link_url', 'http://127.0.0.1:3921'), '/');
        $ch = curl_init($base.$path);
        $headers = [
            'Authorization: Bearer '.$token,
            'Accept: application/json',
        ];
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($body !== null) {
            $encoded = json_encode($body);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encoded);
        }
        $raw = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string) $raw, true);
        if ($raw === false || $http < 200 || $http >= 300) {
            if (is_array($decoded) && ! empty($decoded['error'])) {
                return $decoded;
            }

            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    protected function token()
    {
        $path = storage_path('app/whatsapp-link/token');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        if (! is_file($path)) {
            file_put_contents($path, bin2hex(random_bytes(32)));
            chmod($path, 0600);
        }

        return trim((string) file_get_contents($path));
    }
}
