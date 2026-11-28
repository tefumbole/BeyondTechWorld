<?php

namespace App\Services\Mai;

use App\Contracts\Ai\AiProviderInterface;
use App\Services\Assistant\AssistantBriefService;
use App\WhatsApp\WhatsAppConversation;
use App\WhatsApp\WhatsAppMessage;
use App\WhatsApp\WhatsAppSetting;

/**
 * Personal MAI auto-replies use the owner's briefing notes and optional app data.
 */
class MaiAiReply
{
    public function answer(WhatsAppConversation $conversation, WhatsAppMessage $message)
    {
        $provider = app(AiProviderInterface::class);
        if (! $provider->isConfigured()) {
            return '';
        }
        $incoming = trim($message->hubText());
        if ($incoming === '') {
            $incoming = trim((string) $message->body);
        }
        if ($incoming === '') {
            return '';
        }
        $session = $conversation->mai_session_id ? \App\Mai\MaiSession::find((int) $conversation->mai_session_id) : null;
        $brief = '';
        try {
            $briefs = app(AssistantBriefService::class);
            $brief = $session
                ? trim((string) $briefs->promptTextForOwner($session->cloud_tenant_id, $session->user_id))
                : trim((string) $briefs->promptText());
        } catch (\Throwable $e) {
            $brief = '';
        }
        $appData = $this->appData($conversation);
        $system = 'You reply on WhatsApp for this one chat. The briefing notes are the main source. The recent messages show what was already said. '
            .'If the briefing and the chat do not contain the answer, say you will have someone follow up. '
            .'Do not invent prices, dates, or promises. Reply in the language the person is using.';
        if ($brief !== '') {
            $system .= "\n\nBriefing notes:\n".$brief;
        }
        if ($appData !== '') {
            $system .= "\n\nLinked application data:\n".$appData;
        }
        $result = $provider->complete($this->turns($conversation, $message, $system, $incoming), [
            'temperature' => 0.3,
            'max_tokens' => 400,
        ]);
        if (empty($result['ok'])) {
            return '';
        }

        return trim((string) (isset($result['content']) ? $result['content'] : ''));
    }

    protected function turns(WhatsAppConversation $conversation, WhatsAppMessage $message, $system, $incoming)
    {
        $turns = [['role' => 'system', 'content' => $system]];
        $rows = WhatsAppMessage::where('conversation_id', $conversation->id)->orderByDesc('id')->limit(12)->get()->reverse();
        foreach ($rows as $row) {
            $text = trim((string) $row->hubText());
            if ($text === '') {
                $text = trim((string) $row->body);
            }
            if ($text === '') {
                continue;
            }
            if (function_exists('mb_substr')) {
                $text = mb_substr($text, 0, 500);
            } else {
                $text = substr($text, 0, 500);
            }
            $turns[] = [
                'role' => $row->direction === WhatsAppMessage::DIR_IN ? 'user' : 'assistant',
                'content' => $text,
            ];
        }
        $last = $turns[count($turns) - 1];
        if (! isset($last['role']) || $last['role'] !== 'user' || trim((string) $last['content']) !== $incoming) {
            $turns[] = ['role' => 'user', 'content' => $incoming];
        }

        return $turns;
    }

    public function appData(WhatsAppConversation $conversation)
    {
        $sessionId = (int) $conversation->mai_session_id;
        $key = $sessionId > 0 ? (string) $sessionId : 'staff';
        $raw = WhatsAppSetting::getValue('mai_app_link_'.$key, '');
        if ($raw === '') {
            return '';
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return '';
        }
        $url = isset($decoded['url']) ? trim((string) $decoded['url']) : '';
        $cached = isset($decoded['snapshot']) ? trim((string) $decoded['snapshot']) : '';
        if ($cached !== '') {
            return function_exists('mb_substr') ? mb_substr($cached, 0, 6000) : substr($cached, 0, 6000);
        }
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return $this->pull($url, isset($decoded['token']) ? (string) $decoded['token'] : '', $key);
    }

    protected function pull($url, $token, $sessionId)
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '' || stripos($host, 'localhost') !== false || $host === '127.0.0.1') {
            return '';
        }
        $headers = ['Accept: application/json, text/plain, */*'];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer '.$token;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'WhatsMAI/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (! is_string($body) || $code < 200 || $code >= 300) {
            return '';
        }
        $text = trim($body);
        if (strlen($text) > 6000) {
            $text = substr($text, 0, 6000);
        }
        $raw = WhatsAppSetting::getValue('mai_app_link_'.$sessionId, '');
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $decoded = [];
        }
        $decoded['snapshot'] = $text;
        $decoded['fetched_at'] = date('c');
        WhatsAppSetting::putValue('mai_app_link_'.$sessionId, json_encode($decoded));

        return $text;
    }
}
