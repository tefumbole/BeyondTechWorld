<?php

namespace App\Services\Mai;

use App\Mai\MaiSession;
use App\Services\Cloud\CloudTenantContext;
use App\Services\Cloud\MaiWhatsAppEngine;
use App\User;
use App\WhatsApp\WhatsAppConversation;
use App\WhatsApp\WhatsAppMessage;
use Carbon\Carbon;

/**
 * The phone linked at signup is the same hub as BeyondTechWorld.
 * Chats are stored on that session, never on the business line.
 */
class PersonalHub
{
    public function ensure(User $user)
    {
        $digits = preg_replace('/\D/', '', (string) $user->phone);
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits) || MaiBusinessLine::is($digits)) {
            return null;
        }
        $worker = 'p'.$digits;
        $session = MaiSession::where('worker_session_id', $worker)->first();
        if ($session && (int) $session->user_id !== (int) $user->id) {
            return null;
        }
        if (! $session) {
            $session = new MaiSession();
            $session->public_id = 'c'.bin2hex(random_bytes(16));
            $session->user_id = $user->id;
            $session->provider = MaiProviderRouter::MAI;
            $session->worker_session_id = $worker;
            $session->ai_enabled = 0;
        }
        $session->expected_phone = $digits;
        $session->phone_number = $digits;
        if (! $session->exists) {
            $session->status = 'PENDING';
        }
        $this->issueKey($session, false);
        $session->save();

        return $session;
    }

    public function sync(MaiSession $session, $lookupNames = true)
    {
        $phone = $session->phone_number ?: $session->expected_phone;
        $engine = app(MaiWhatsAppEngine::class);
        $outbound = app(MaiOutboundService::class);
        try {
            app(MaiSync::class)->pull($session->fresh() ?: $session);
        } catch (\Throwable $e) {
        }
        $session = $session->fresh() ?: $session;
        app(CloudTenantContext::class)->withoutIsolation(function () use ($session, $phone, $engine, $outbound, $lookupNames) {
            $identity = app(MaiIdentity::class);
            $phoneChats = $engine->chats($phone);
            $stillUnread = [];
            $incoming = $engine->messages($phone);
            if (! $lookupNames && count($incoming) > 60) {
                $incoming = array_slice($incoming, -60);
            }
            foreach ($incoming as $row) {
                $from = (string) $row['from'];
                if (substr($from, -5) === '@g.us') {
                    continue;
                }
                $digits = $identity->chatPhone($session, preg_replace('/\D/', '', strtok($from, '@')));
                if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
                    continue;
                }
                if ($row['at'] === '' || ! is_numeric($row['at'])) {
                    continue;
                }
                $stampValue = (int) $row['at'];
                if ($stampValue > 1000000000000) {
                    $stampValue = (int) floor($stampValue / 1000);
                }
                $providerId = isset($row['id']) ? substr((string) $row['id'], 0, 128) : '';
                $status = $this->receiptStatus($row);
                $conversation = $outbound->conversation($session, $digits);
                if ($providerId !== '') {
                    $existing = WhatsAppMessage::where('provider_message_id', $providerId)->first();
                    if ($existing) {
                        if ((int) $existing->conversation_id === (int) $conversation->id) {
                            $this->raiseStatus($existing, $status);
                            $this->keepHistoryFile($session, $existing, $row);
                        }
                        continue;
                    }
                }
                $stamp = Carbon::createFromTimestamp($stampValue);
                $same = WhatsAppMessage::where('conversation_id', $conversation->id)
                    ->where('body', $row['text'])
                    ->where('direction', ! empty($row['from_me']) ? WhatsAppMessage::DIR_OUT : WhatsAppMessage::DIR_IN)
                    ->where('created_at', '>=', $stamp->copy()->subMinutes(2))
                    ->orderByDesc('id')
                    ->first();
                if ($same) {
                    if ($providerId !== '' && ! $same->provider_message_id && ! WhatsAppMessage::where('provider_message_id', $providerId)->exists()) {
                        $same->provider_message_id = $providerId;
                        $same->save();
                    }
                    $this->raiseStatus($same, $status);
                    $this->keepHistoryFile($session, $same, $row);
                    continue;
                }
                $key = 'mai-live:'.$session->id.':'.substr(sha1($from.'|'.$row['text'].'|'.$row['at']), 0, 40);
                if (WhatsAppMessage::where('provider_message_id', $key)->exists()) {
                    continue;
                }
                $message = new WhatsAppMessage();
                $message->timestamps = false;
                $message->conversation_id = $conversation->id;
                $message->contact_id = $conversation->contact_id;
                $message->direction = ! empty($row['from_me']) ? WhatsAppMessage::DIR_OUT : WhatsAppMessage::DIR_IN;
                $message->type = $this->historyType($row);
                $message->provider_message_id = $providerId !== '' ? $providerId : $key;
                $message->body = $row['text'];
                $stored = $this->historyFile($session, $row);
                $media = [];
                if ($stored !== '') {
                    $media['stored'] = $stored;
                    $media['name'] = $row['text'] !== '' ? $row['text'] : $message->type;
                } elseif ($message->type !== 'TEXT') {
                    $media['unavailable'] = true;
                    $media['reason'] = ! empty($row['reason'])
                        ? substr((string) $row['reason'], 0, 180)
                        : 'WhatsApp did not send this file to MAI. It is still on the phone.';
                }
                if (! empty($row['file_name'])) {
                    $media['file_name'] = substr((string) $row['file_name'], 0, 180);
                }
                if ($media) {
                    $message->media_json = json_encode($media);
                }
                $message->status = $status;
                $message->sender_type = ! empty($row['from_me']) ? 'ECHO' : 'CONTACT';
                $message->created_at = $stamp;
                $message->updated_at = $stamp;
                try {
                    $message->save();
                } catch (\Illuminate\Database\QueryException $e) {
                    continue;
                }
                $preview = function_exists('mb_substr') ? mb_substr($row['text'], 0, 191) : substr($row['text'], 0, 191);
                $conversation->last_message = $preview;
                if (! $conversation->last_activity_at || $stamp->gt($conversation->last_activity_at)) {
                    $conversation->last_activity_at = $stamp;
                }
                if (empty($row['from_me'])) {
                    $conversation->last_incoming_at = $stamp;
                }
                $conversation->save();
            }
            foreach ($phoneChats as $chat) {
                if (substr($chat['jid'], -5) === '@g.us' || (int) $chat['at'] <= 0) {
                    continue;
                }
                $store = $chat['phone'] !== '' ? $chat['phone'] : '';
                if ($store === '' && ! empty($chat['lid'])) {
                    $alias = $identity->aliasPhone($session, $chat['lid'].'@lid');
                    $store = $alias !== '' ? $alias : $chat['lid'];
                }
                $store = $identity->chatPhone($session, $store);
                if ($store === '' || strlen($store) < 8 || strlen($store) > 15) {
                    continue;
                }
                $conversation = $outbound->conversation($session, $store);
                $contact = $conversation->contact;
                $identity->remember($session, $chat);
                $saved = $identity->display($conversation, $contact);
                if ($saved !== '' && $saved !== 'WhatsApp' && \Illuminate\Support\Facades\Schema::hasColumn('whatsapp_conversations', 'peer_label')) {
                    $label = function_exists('mb_substr') ? mb_substr($saved, 0, 191) : substr($saved, 0, 191);
                    if ((string) $conversation->peer_label !== $label) {
                        $conversation->peer_label = $label;
                    }
                }
                if ($lookupNames && $chat['preview'] !== '' && (string) $conversation->last_message !== $chat['preview']) {
                    $conversation->last_message = $chat['preview'];
                }
                $unread = (int) $chat['unread'];
                if ($unread < 0) {
                    $unread = 1;
                }
                if ((int) $conversation->unread_count !== $unread) {
                    $conversation->unread_count = $unread;
                }
                $typing = isset($chat['typing']) ? (string) $chat['typing'] : '';
                $typer = app(\App\Services\WhatsApp\WhatsAppTyping::class);
                if ($typing === 'composing' || $typing === 'recording') {
                    $typer->remember($store, $typing);
                }
                if ($unread > 0) {
                    $stillUnread[$store] = true;
                }
                if ($lookupNames) {
                    $at = (int) $chat['at'];
                    if ($at > 1000000000000) {
                        $at = (int) floor($at / 1000);
                    }
                    if ($at > 0) {
                        $when = Carbon::createFromTimestamp($at);
                        if (! $conversation->last_activity_at || $when->gt($conversation->last_activity_at)) {
                            $conversation->last_activity_at = $when;
                        }
                    }
                }
                if ($conversation->isDirty()) {
                    $conversation->save();
                }
            }
            $book = [];
            foreach ($engine->contacts($phone) as $person) {
                if (empty($person['saved'])) {
                    continue;
                }
                $digits = isset($person['phone']) ? preg_replace('/\D/', '', (string) $person['phone']) : '';
                $savedName = isset($person['saved_name']) ? trim((string) $person['saved_name']) : '';
                if ($savedName === '' || ! preg_match('/^[1-9][0-9]{7,14}$/', $digits) || MaiBusinessLine::is($digits)) {
                    continue;
                }
                $book[$digits] = $person;
            }
            if ($book) {
                $known = WhatsAppConversation::where('mai_session_id', $session->id)
                    ->with('contact')
                    ->get();
                $byPhone = [];
                foreach ($known as $row) {
                    $digits = preg_replace('/\D/', '', (string) optional($row->contact)->normalized_phone);
                    if ($digits !== '') {
                        $byPhone[$digits] = $row;
                    }
                }
                foreach ($book as $digits => $person) {
                    $savedName = trim((string) $person['saved_name']);
                    $identity->remember($session, [
                        'jid' => $digits.'@s.whatsapp.net',
                        'phone' => $digits,
                        'saved_name' => $savedName,
                        'profile_name' => isset($person['profile_name']) ? $person['profile_name'] : '',
                    ]);
                    $conversation = isset($byPhone[$digits]) ? $byPhone[$digits] : $outbound->conversation($session, $digits);
                    $next = $identity->display($conversation, $conversation->contact);
                    if (\Illuminate\Support\Facades\Schema::hasColumn('whatsapp_conversations', 'peer_label') && $next !== '' && (string) $conversation->peer_label !== $next) {
                        $conversation->peer_label = $next;
                        $conversation->save();
                    }
                }
            }
            $this->foldDuplicates($session);
            if ($engine->readReady()) {
                $open = WhatsAppConversation::where('mai_session_id', $session->id)
                    ->where('unread_count', '>', 0)
                    ->with('contact')
                    ->get();
                foreach ($open as $row) {
                    $digits = preg_replace('/\D/', '', (string) optional($row->contact)->normalized_phone);
                    if ($digits !== '' && isset($stillUnread[$digits])) {
                        continue;
                    }
                    $row->unread_count = 0;
                    $row->save();
                }
            }
        });
    }

    /**
     * One saved person is one chat. A thread stored under a lid moves onto the
     * phone number that lid is already tied to, and the extra row is removed.
     */
    public function foldDuplicates(MaiSession $session)
    {
        app(CloudTenantContext::class)->withoutIsolation(function () use ($session) {
            $identity = app(MaiIdentity::class);
            $outbound = app(MaiOutboundService::class);
            $rows = WhatsAppConversation::where('mai_session_id', $session->id)->with('contact')->get();
            foreach ($rows as $row) {
                $fresh = WhatsAppConversation::where('mai_session_id', $session->id)->where('id', $row->id)->first();
                if (! $fresh) {
                    continue;
                }
                $digits = preg_replace('/\D/', '', (string) optional($fresh->contact)->normalized_phone);
                $canonical = $identity->chatPhone($session, $digits);
                if ($canonical === '' || $canonical === $digits || MaiBusinessLine::is($canonical)) {
                    continue;
                }
                $keeper = $outbound->conversation($session, $canonical);
                if (! $keeper || (int) $keeper->id === (int) $fresh->id) {
                    continue;
                }
                $this->moveInto($fresh, $keeper);
            }
        });
    }

    protected function moveInto(WhatsAppConversation $from, WhatsAppConversation $keeper)
    {
        $messages = WhatsAppMessage::where('conversation_id', $from->id)->orderBy('id')->get();
        foreach ($messages as $message) {
            $providerId = (string) $message->provider_message_id;
            if ($providerId !== '' && WhatsAppMessage::where('conversation_id', $keeper->id)->where('provider_message_id', $providerId)->where('id', '!=', $message->id)->exists()) {
                $message->delete();
                continue;
            }
            $message->conversation_id = $keeper->id;
            $message->contact_id = $keeper->contact_id;
            $message->save();
        }
        if ($from->last_activity_at && (! $keeper->last_activity_at || $from->last_activity_at->gt($keeper->last_activity_at))) {
            $keeper->last_activity_at = $from->last_activity_at;
            if (trim((string) $from->last_message) !== '') {
                $keeper->last_message = $from->last_message;
            }
        }
        if ($from->last_incoming_at && (! $keeper->last_incoming_at || $from->last_incoming_at->gt($keeper->last_incoming_at))) {
            $keeper->last_incoming_at = $from->last_incoming_at;
        }
        if ((int) $from->unread_count > (int) $keeper->unread_count) {
            $keeper->unread_count = (int) $from->unread_count;
        }
        $label = app(MaiIdentity::class)->display($keeper->fresh() ?: $keeper, $keeper->contact);
        if ($label !== '' && $label !== 'WhatsApp' && \Illuminate\Support\Facades\Schema::hasColumn('whatsapp_conversations', 'peer_label')) {
            $keeper->peer_label = function_exists('mb_substr') ? mb_substr($label, 0, 191) : substr($label, 0, 191);
        }
        $keeper->save();
        $from->delete();
    }

    public function groups(MaiSession $session)
    {
        $phone = $session->phone_number ?: $session->expected_phone;
        $listed = app(MaiWhatsAppEngine::class)->groups($phone);
        if ($listed) {
            return $listed;
        }
        $groups = [];
        foreach (app(MaiWhatsAppEngine::class)->chats($phone) as $chat) {
            if (substr($chat['jid'], -5) !== '@g.us') {
                continue;
            }
            $groups[] = [
                'jid' => $chat['jid'],
                'name' => $chat['name'] !== '' ? $chat['name'] : 'WhatsApp group',
                'members' => null,
            ];
        }

        return $groups;
    }

    public function issueKey(MaiSession $session, $save = true)
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('mai_sessions', 'api_key')) {
            return $session;
        }
        if (preg_match('/^[a-f0-9]{64}$/', (string) $session->api_key)) {
            return $session;
        }
        $session->api_key = bin2hex(random_bytes(32));
        if ($save && $session->exists) {
            $session->save();
        }

        return $session;
    }

    protected function historyType(array $row)
    {
        $type = isset($row['type']) ? strtoupper((string) $row['type']) : 'TEXT';
        if (! in_array($type, ['TEXT', 'IMAGE', 'STICKER', 'AUDIO', 'VIDEO', 'DOCUMENT'], true)) {
            return 'TEXT';
        }

        return $type;
    }

    protected function historyFile($session, array $row)
    {
        if (empty($row['file'])) {
            return '';
        }

        return app(MaiInboxStore::class)->storeMedia($session, $row['file']);
    }

    protected function keepHistoryFile($session, WhatsAppMessage $message, array $row)
    {
        $type = $this->historyType($row);
        $stored = $this->historyFile($session, $row);
        $changed = false;
        if ($type !== 'TEXT' && strtoupper((string) $message->type) === 'TEXT') {
            $message->type = $type;
            $changed = true;
        }
        if ($stored !== '') {
            $media = $message->media();
            if (empty($media['stored'])) {
                $media['stored'] = $stored;
                $media['name'] = isset($row['text']) && $row['text'] !== '' ? $row['text'] : $type;
                unset($media['unavailable'], $media['reason']);
                $message->media_json = json_encode($media);
                $changed = true;
            }
        } elseif ($type !== 'TEXT') {
            $media = $message->media();
            if (empty($media['stored']) && empty($media['unavailable'])) {
                $media['unavailable'] = true;
                $media['reason'] = ! empty($row['reason'])
                    ? substr((string) $row['reason'], 0, 180)
                    : 'WhatsApp did not send this file to MAI. It is still on the phone.';
                $message->media_json = json_encode($media);
                $changed = true;
            }
        }
        if ($changed) {
            $message->save();
        }
    }

    public function label($contact, $conversation = null)
    {
        $phone = preg_replace('/\D/', '', (string) optional($contact)->normalized_phone);
        $sessionId = $conversation && $conversation->mai_session_id ? (int) $conversation->mai_session_id : 0;
        try {
            $locked = app(\App\Services\ContactNameBook::class)->lockedName($phone !== '' ? $phone : optional($contact)->normalized_phone, $sessionId);
            if ($locked !== '') {
                return $locked;
            }
        } catch (\Throwable $e) {
        }
        if ($conversation && $conversation->mai_session_id && \Illuminate\Support\Facades\Schema::hasTable('mai_peers')) {
            $name = app(MaiIdentity::class)->display($conversation, $contact);
            $own = trim((string) $conversation->peer_label);
            $best = app(MaiIdentity::class)->prefer($name, $own);
            if ($best !== '' && $best !== 'WhatsApp') {
                return $best;
            }

            return $name;
        }
        $own = $conversation ? trim((string) $conversation->peer_label) : '';
        if ($own !== '') {
            return $own;
        }
        if ($conversation && $conversation->mai_session_id) {
            if ($phone !== '' && strlen($phone) <= 13) {
                return '+'.$phone;
            }

            return 'WhatsApp';
        }
        $name = $this->savedName(optional($contact)->wa_name, $phone);
        if ($name !== '') {
            return $name;
        }
        $shown = preg_replace('/\D/', '', (string) optional($contact)->display_phone);
        if ($shown !== '' && strlen($shown) <= 13) {
            return (string) $contact->display_phone;
        }
        if ($phone !== '' && strlen($phone) <= 13) {
            return '+'.$phone;
        }

        return 'WhatsApp';
    }

    public function phoneLabel($contact)
    {
        $phone = preg_replace('/\D/', '', (string) optional($contact)->normalized_phone);
        if ($phone !== '' && strlen($phone) <= 13) {
            return '+'.$phone;
        }

        return '';
    }

    protected function receiptStatus(array $row)
    {
        if (empty($row['from_me'])) {
            return WhatsAppMessage::STATUS_DELIVERED;
        }
        $receipt = isset($row['receipt']) ? (int) $row['receipt'] : 0;
        if ($receipt >= 5) {
            return WhatsAppMessage::STATUS_PLAYED;
        }
        if ($receipt >= 4) {
            return WhatsAppMessage::STATUS_READ;
        }
        if ($receipt >= 3) {
            return WhatsAppMessage::STATUS_DELIVERED;
        }

        return WhatsAppMessage::STATUS_SENT;
    }

    protected function raiseStatus(WhatsAppMessage $message, $status)
    {
        $rank = [
            WhatsAppMessage::STATUS_QUEUED => 1,
            WhatsAppMessage::STATUS_SENT => 2,
            WhatsAppMessage::STATUS_DELIVERED => 3,
            WhatsAppMessage::STATUS_READ => 4,
            WhatsAppMessage::STATUS_PLAYED => 5,
        ];
        $current = isset($rank[$message->status]) ? $rank[$message->status] : 0;
        $next = isset($rank[$status]) ? $rank[$status] : 0;
        if ($next <= $current) {
            return;
        }
        $message->status = $status;
        if ($status === WhatsAppMessage::STATUS_DELIVERED && ! $message->delivered_at) {
            $message->delivered_at = Carbon::now();
        }
        if ($status === WhatsAppMessage::STATUS_READ && ! $message->read_at) {
            $message->read_at = Carbon::now();
        }
        $message->save();
    }

    protected function savedName($name, $phone)
    {
        $name = trim((string) $name);
        $digits = preg_replace('/\D/', '', $name);
        $phone = preg_replace('/\D/', '', (string) $phone);
        if ($name === '' || $digits === $phone || $name === '+'.$phone) {
            return '';
        }

        return $name;
    }
}
