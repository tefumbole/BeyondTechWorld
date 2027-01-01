<?php

namespace App\Services;

use App\Http\Controllers\Controller;
use App\Services\Messaging\NotificationRouter;
use App\Services\WhatsApp\GroupContactExportService;
use App\Support\AnnouncementPersonalization;
use App\Support\SchoolMerge;
use App\Support\TwilioAdminCopy;
use App\WaAnnouncement;
use Illuminate\Support\Facades\Log;

class AnnouncementNotificationService extends Controller
{
    protected $whatsappNames = null;

    protected $savedNames = null;

    protected $sending;

    /**
     * @param  array{title?:string,name?:string,message?:string,reference?:string,details?:string}  $statusVars
     */
    protected function sendOnSession(WaAnnouncement $announcement, $to, $message)
    {
        $session = \App\Mai\MaiSession::find((int) $announcement->mai_session_id);
        $phone = $session ? ($session->phone_number ?: $session->expected_phone) : '';
        if ($phone === '' || trim((string) $message) === '') {
            return false;
        }
        try {
            $result = app(\App\Services\Cloud\MaiWhatsAppEngine::class)->send($phone, $to, $message);

            return ! empty($result['success']);
        } catch (\Exception $e) {
            Log::warning('Announcement on linked phone failed: '.$e->getMessage());

            return false;
        }
    }

    protected function sendPhone($phone, $message, array $statusVars = [])
    {
        if (empty(trim((string) $phone))) {
            return false;
        }
        $announcement = $this->sending;
        if ($announcement && ! empty($announcement->mai_session_id)) {
            return $this->sendOnSession($announcement, $phone, $message);
        }
        try {
            $router = app(NotificationRouter::class);
            $statusVars['kind'] = $this->noticeKind($statusVars);
            $statusVars['message'] = $this->noticeText($statusVars);
            $result = $router->sendWhatsAppAnnouncement($phone, $message, $statusVars);

            return ! empty($result['success']);
        } catch (\Exception $e) {
            Log::warning('Announcement WhatsApp failed: ' . $e->getMessage());

            return false;
        }
    }

    protected function noticeKind(array $statusVars)
    {
        $subject = \App\Support\WhatsAppMessage::plainLine($statusVars['subject'] ?? $statusVars['title'] ?? '');
        if ($subject === '' || strcasecmp($subject, 'Announcement') === 0 || strcasecmp($subject, 'Notice') === 0) {
            return 'a notice';
        }

        return $subject;
    }

    protected function noticeText(array $statusVars)
    {
        $header = \App\Support\WhatsAppMessage::plainLine($statusVars['header'] ?? '');
        $body = \App\Support\WhatsAppMessage::plainLine($statusVars['body'] ?? $statusVars['message'] ?? '');
        if ($header !== '' && strcasecmp($header, $body) !== 0) {
            $body = trim($header.'. '.$body);
        }

        return \App\Support\WhatsAppMessage::withEmoji('📢', $body);
    }

    /**
     * Send one announcement by the channels selected on the form.
     */
    protected function deliverPerson(WaAnnouncement $announcement, array $person, $phone, $isCc)
    {
        $msg = AnnouncementPersonalization::buildMessage($announcement, $person, $isCc);
        $ok = false;
        $target = trim((string) $phone);
        if ($target === '' && ! empty($person['jid'])) {
            $target = (string) $person['jid'];
        }
        if ($announcement->send_whatsapp) {
            $vars = $this->twilioVars($announcement, $person, $isCc);
            if ($this->sendPhone($target, $msg, $vars)) {
                if (SchoolMerge::matchesAnnouncement($announcement)) {
                    $this->pauseBetweenRecipients($announcement);
                    $this->sendSchoolLetter($phone, $announcement, $person);
                }
                if (! empty($announcement->attachment_path)) {
                    $this->pauseBetweenRecipients($announcement);
                    $this->sendAttachment($target, $announcement);
                }
                $ok = true;
            }
        }
        if ($announcement->send_sms && $this->sendSmsPhone($phone, $msg)) {
            $ok = true;
        }

        return $ok;
    }

    protected function sendSmsPhone($phone, $message)
    {
        $phone = trim((string) $phone);
        if ($phone === '' || strpos($phone, '@') !== false) {
            return false;
        }
        $text = trim(preg_replace('/\*+|_+/', '', (string) $message));
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));
        if ($text === '') {
            return false;
        }
        if (function_exists('mb_strlen') && mb_strlen($text) > 900) {
            $text = rtrim(mb_substr($text, 0, 899)).'…';
        }

        try {
            $result = app(NotificationRouter::class)->sendSms($phone, $text, 'Beyond Ltd');

            return ! empty($result['success']) && empty($result['skipped']);
        } catch (\Exception $e) {
            Log::warning('Announcement SMS failed: '.$e->getMessage());

            return false;
        }
    }

    protected function pauseBetweenRecipients(WaAnnouncement $announcement)
    {
        if (app()->environment('testing')) {
            return;
        }
        if ($announcement->send_whatsapp) {
            usleep(5000000);

            return;
        }
        if ($announcement->send_sms) {
            usleep(200000);
        }
    }

    /**
     * Map announcement fields into beyond_notice variables:
     * {{1}} headline, {{2}} name, {{3}} message, {{4}} reference, {{5}} extra.
     */
    protected function twilioVars(WaAnnouncement $announcement, array $person, $isCc = false)
    {
        $name = AnnouncementPersonalization::usableName(isset($person['name']) ? $person['name'] : '', isset($person['phone']) ? $person['phone'] : '');
        $subject = trim((string) ($announcement->subject ?? ''));
        $reference = trim((string) ($announcement->reference ?? ''));
        $header = trim((string) ($announcement->header ?? ''));

        $vars = AnnouncementPersonalization::recipientVars($person, $reference, $header !== '' ? $header : $subject);
        $subject = trim(AnnouncementPersonalization::personalize($subject, $vars));
        $header = trim(AnnouncementPersonalization::personalize($header, $vars));
        $vars = AnnouncementPersonalization::recipientVars($person, $reference, $header !== '' ? $header : $subject);
        $body = trim(AnnouncementPersonalization::personalize($announcement->body ?: '', $vars));
        $body = preg_replace('/^\s*Dear\s+[^,\n]*,\s*/iu', '', $body);
        $body = trim(preg_replace('/\*+|_+/', '', (string) $body));
        if ($isCc) {
            $body = "You have been copied on this notice.\n\n".$body;
        }
        $footer = trim(AnnouncementPersonalization::personalize($announcement->footer ?: '', $vars));
        $footer = trim(preg_replace('/\*+|_+/', '', $footer));
        if ($footer === '') {
            $footer = $header !== '' ? $header : \App\Support\WhatsAppMessage::companyName();
        }
        if ($subject === '') {
            $subject = $header !== '' ? $header : 'Notice';
        }
        if ($header === '') {
            $header = $subject;
        }

        return [
            'title' => $subject,
            'subject' => $subject,
            'header' => $header,
            'name' => $name !== '' ? $name : 'Friend',
            'body' => $body !== '' ? $body : '-',
            'footer' => $footer,
            'message' => $body !== '' ? $body : '-',
            'reference' => $reference !== '' ? $reference : '-',
            'details' => $header,
        ];
    }

    protected function sendSchoolLetter($phone, WaAnnouncement $announcement, array $person)
    {
        if ($phone === '' || ! SchoolMerge::matchesAnnouncement($announcement)) {
            return;
        }
        $path = SchoolMerge::writePdf($announcement, $person);
        if (! $path) {
            Log::warning('School letter PDF was not created for '.$phone);

            return;
        }
        $caption = trim((string) ($announcement->subject ?: 'School letter'));
        $this->sendAttachmentViaWasender($phone, $path, SchoolMerge::fileName($person), $caption);
    }

    protected function sendAttachment($phone, WaAnnouncement $announcement)
    {
        if (empty($announcement->attachment_path) || empty($phone)) {
            return;
        }
        $full = public_path($announcement->attachment_path);
        if (! is_file($full)) {
            return;
        }
        $fileName = $announcement->attachment_name ?: basename($full);
        $caption = $announcement->subject ?: $fileName;
        if (! empty($announcement->mai_session_id)) {
            $this->sendSessionFile($announcement, $phone, $full, $fileName, $caption);

            return;
        }
        $this->sendAttachmentViaWasender($phone, $full, $fileName, $caption);
    }

    protected function sendSessionFile(WaAnnouncement $announcement, $to, $full, $fileName, $caption)
    {
        $session = \App\Mai\MaiSession::find((int) $announcement->mai_session_id);
        $phone = $session ? ($session->phone_number ?: $session->expected_phone) : '';
        if ($phone === '' || ! is_file($full)) {
            return;
        }
        $ext = strtolower(pathinfo((string) $full, PATHINFO_EXTENSION));
        $images = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $videos = ['mp4', 'mov', 'webm', '3gp'];
        $audio = ['ogg', 'mp3', 'm4a', 'wav'];
        if (in_array($ext, $images, true)) {
            $kind = 'image';
        } elseif (in_array($ext, $videos, true) || in_array($ext, $audio, true)) {
            $kind = in_array($ext, $audio, true) ? 'audio' : 'document';
        } else {
            $kind = 'document';
        }
        $mime = function_exists('mime_content_type') ? mime_content_type($full) : 'application/octet-stream';
        try {
            app(\App\Services\Cloud\MaiWhatsAppEngine::class)->sendFile($phone, $to, $full, $kind, $mime ?: 'application/octet-stream', $fileName, $caption);
        } catch (\Exception $e) {
            Log::warning('Announcement file on linked phone failed: '.$e->getMessage());
        }
    }

    protected function sendAttachmentViaWasender($phone, $full, $fileName, $caption)
    {
        try {
            $wasender = app(BeyondWasenderService::class);
            $ext = strtolower(pathinfo((string) $full, PATHINFO_EXTENSION));
            $images = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $sent = in_array($ext, $images, true)
                ? $wasender->sendImage($phone, $full, $caption, true)
                : $wasender->sendDocument($phone, $full, $fileName, $caption, true);
            if (empty($sent['success'])) {
                Log::warning('Announcement attachment Wasender failed: '.(isset($sent['error']) ? $sent['error'] : 'not sent'));
            }
        } catch (\Exception $e) {
            Log::warning('Announcement attachment Wasender failed: '.$e->getMessage());
        }
    }

    /**
     * Send to all recipients + CC. No action required from recipient.
     */
    public function dispatchAnnouncement(WaAnnouncement $announcement)
    {
        $this->sending = $announcement;
        $recipients = $announcement->recipients();
        foreach ($recipients as $person) {
            if (isset($person['kind']) && $person['kind'] === 'status') {
                return $this->dispatchStatus($announcement);
            }
        }
        $groups = [];
        $people = [];
        foreach ($recipients as $person) {
            if (! is_array($person)) {
                continue;
            }
            $kind = isset($person['kind']) ? (string) $person['kind'] : '';
            $jid = isset($person['group_jid']) ? trim((string) $person['group_jid']) : '';
            $phone = isset($person['phone']) ? trim((string) $person['phone']) : '';
            if ($kind === 'group' || ($phone === '' && substr($jid, -5) === '@g.us')) {
                $groups[] = $person;
                continue;
            }
            $people[] = $person;
        }
        if ($groups) {
            if (! empty($announcement->mai_session_id) && $people === []) {
                $people = $this->sessionMembers($announcement, $groups);
            }
            $posted = $this->dispatchGroups($announcement, $groups, $people === []);
            if ($people === []) {
                return $posted;
            }
            $existing = $announcement->send_results_json ? json_decode($announcement->send_results_json, true) : [];

            return $this->deliverPeople($announcement, $people, $announcement->ccRecipients(), true, is_array($existing) ? $existing : []);
        }

        return $this->deliverPeople($announcement, $people, $announcement->ccRecipients(), true);
    }

    public function deliverQueuedPerson(WaAnnouncement $announcement, array $person, $isCc = false)
    {
        $this->sending = $announcement;
        $phone = isset($person['phone']) ? (string) $person['phone'] : '';
        $person['name'] = $this->greetingName($announcement, $person);

        return $this->deliverPerson($announcement, $person, $phone, $isCc);
    }

    /**
     * Send the next slice of a large contact list. Returns how many people are still waiting.
     */
    public function deliverContactBatch(WaAnnouncement $announcement, $limit = 5)
    {
        $done = [];
        $existing = $announcement->send_results_json ? json_decode($announcement->send_results_json, true) : [];
        if (! is_array($existing)) {
            $existing = [];
        }
        foreach ($existing as $row) {
            if (! empty($row['phone'])) {
                $done[(string) $row['phone']] = true;
            }
        }
        $pending = [];
        foreach ($announcement->recipients() as $person) {
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            if ($phone === '' || isset($done[$phone])) {
                continue;
            }
            $pending[] = $person;
        }
        $batch = array_slice($pending, 0, max(1, (int) $limit));
        $sentNow = $this->deliverPeople($announcement, $batch, [], false, $existing);

        return count($pending) - count($batch);
    }

    protected function dispatchStatus(WaAnnouncement $announcement)
    {
        $session = \App\Mai\MaiSession::find((int) $announcement->mai_session_id);
        $phone = $session ? ($session->phone_number ?: $session->expected_phone) : '';
        $caption = trim((string) $announcement->body);
        $ok = false;
        if ($phone !== '') {
            try {
                $path = $announcement->attachment_path ? public_path($announcement->attachment_path) : null;
                $result = app(\App\Services\Cloud\MaiWhatsAppEngine::class)->sendStatus($phone, $caption, $path);
                $ok = ! empty($result['success']);
            } catch (\Exception $e) {
                Log::warning('Status on linked phone failed: '.$e->getMessage());
            }
        }
        $announcement->sent_count = $ok ? 1 : 0;
        $announcement->status = 'sent';
        $announcement->whatsapp_status = $ok ? 'sent' : 'pending';
        $announcement->is_scheduled = false;
        $announcement->send_results_json = json_encode([['type' => 'status', 'ok' => $ok]]);
        $announcement->save();

        return ['sent' => $ok ? 1 : 0, 'cc' => 0, 'whatsapp_status' => $announcement->whatsapp_status];
    }

    protected function dispatchGroups(WaAnnouncement $announcement, array $groups, $finalize = true)
    {
        $wasender = app(BeyondWasenderService::class);
        $export = app(GroupContactExportService::class);
        $results = [];
        $sent = 0;
        $private = [];
        $broadcast = [];
        foreach (array_values($groups) as $group) {
            $jid = isset($group['group_jid']) ? (string) $group['group_jid'] : '';
            if ($jid !== '' && empty($announcement->mai_session_id) && $export->skipsGroupBroadcast($jid)) {
                foreach ($export->notifiableMembers($jid) as $member) {
                    $private[] = [
                        'id' => 'wa:'.$member['phone'],
                        'kind' => 'contact',
                        'name' => $member['name'],
                        'wa_name' => $member['name'],
                        'phone' => $member['phone'],
                        'email' => '',
                        'group_jid' => $jid,
                        'group' => isset($group['name']) ? $group['name'] : '',
                    ];
                }
                continue;
            }
            $broadcast[] = $group;
        }
        foreach (array_values($broadcast) as $index => $group) {
            if ($index > 0) {
                usleep(5000000);
            }
            $person = [
                'name' => isset($group['name']) ? $group['name'] : 'everyone',
                'phone' => '',
                'email' => '',
                'kind' => 'group',
            ];
            $msg = AnnouncementPersonalization::buildMessage($announcement, $person, false);
            $jid = isset($group['group_jid']) ? (string) $group['group_jid'] : '';
            $ok = false;
            $error = 'Missing group';
            if ($announcement->send_whatsapp && $jid !== '') {
                if (! empty($announcement->mai_session_id)) {
                    $ok = $this->sendOnSession($announcement, $jid, $msg);
                    $posted = ['success' => $ok, 'error' => $ok ? '' : 'Could not post in the group'];
                } else {
                    $posted = $wasender->sendGroupText($jid, $msg);
                    $ok = ! empty($posted['success']);
                }
                $error = $ok ? '' : (isset($posted['error']) ? $posted['error'] : 'Could not post in the group');
            }
            if ($ok && ! empty($announcement->attachment_path)) {
                $this->pauseBetweenRecipients($announcement);
                $full = public_path($announcement->attachment_path);
                if (is_file($full)) {
                    $fileName = $announcement->attachment_name ?: basename($full);
                    $caption = $announcement->subject ?: 'Announcement';
                    if (! empty($announcement->mai_session_id)) {
                        $this->sendSessionFile($announcement, $jid, $full, $fileName, $caption);
                    } else {
                        $wasender->sendGroupDocument($jid, $full, $fileName, $caption);
                    }
                }
            }
            if ($announcement->send_sms && $jid !== '') {
                $smsSent = 0;
                foreach ($export->notifiableMembers($jid) as $member) {
                    $memberPerson = [
                        'name' => isset($member['name']) ? $member['name'] : '',
                        'phone' => isset($member['phone']) ? $member['phone'] : '',
                    ];
                    $smsMsg = AnnouncementPersonalization::buildMessage($announcement, $memberPerson, false);
                    if ($this->sendSmsPhone($memberPerson['phone'], $smsMsg)) {
                        $smsSent++;
                    }
                    usleep(200000);
                }
                if (! $announcement->send_whatsapp) {
                    $ok = $smsSent > 0;
                    $error = $ok ? '' : 'No SMS could be sent to this group';
                }
            }
            if ($ok) {
                $sent++;
            }
            $results[] = [
                'type' => 'group',
                'id' => $jid,
                'name' => $person['name'],
                'phone' => '',
                'ok' => $ok,
                'error' => $error,
            ];
        }
        if (! $finalize) {
            $announcement->sent_count = $sent;
            $announcement->cc_sent_count = 0;
            $announcement->send_results_json = json_encode($results);
            $announcement->save();

            return ['sent' => $sent, 'cc' => 0, 'whatsapp_status' => 'sending'];
        }
        if ($private) {
            $announcement->sent_count = $sent;
            $announcement->cc_sent_count = 0;
            $announcement->send_results_json = json_encode($results);
            if (count($private) > 5) {
                $announcement->recipients_json = json_encode($private);
                $announcement->status = 'sending';
                $announcement->whatsapp_status = 'sending';
                $announcement->is_scheduled = false;
                $announcement->save();
                \App\Jobs\SendWaAnnouncementBatchJob::dispatch($announcement->id)
                    ->onConnection('database')
                    ->onQueue('whatsapp');

                return ['sent' => $sent, 'cc' => 0, 'whatsapp_status' => 'sending'];
            }

            return $this->deliverPeople($announcement, $private, [], true, $results);
        }
        $total = count($broadcast);
        $announcement->sent_count = $sent;
        $announcement->cc_sent_count = 0;
        $announcement->send_results_json = json_encode($results);
        $announcement->status = 'sent';
        $announcement->whatsapp_status = $broadcast === [] ? 'sent' : ($sent === 0 ? 'pending' : ($sent < $total ? 'partial' : 'sent'));
        $announcement->is_scheduled = false;
        $announcement->save();

        return ['sent' => $sent, 'cc' => 0, 'whatsapp_status' => $announcement->whatsapp_status];
    }

    protected function dispatchGroup(WaAnnouncement $announcement, array $group)
    {
        return $this->dispatchGroups($announcement, [$group]);
    }

    protected function deliverPeople(WaAnnouncement $announcement, array $recipients, array $ccs, $finalize, array $existingResults = [])
    {
        $results = $existingResults;
        $sent = (int) $announcement->sent_count;
        $ccSent = (int) $announcement->cc_sent_count;
        $audience = array_merge($announcement->recipients(), $announcement->ccRecipients());
        $broadcast = count($audience) > 1;
        if ($broadcast) {
            TwilioAdminCopy::hold();
            $results = $this->ensureAdminList($announcement, $results, 'announcement', $audience);
        }

        try {
        foreach ($recipients as $person) {
            $phone = $person['phone'] ?? '';
            $groupJid = isset($person['group_jid']) ? (string) $person['group_jid'] : '';
            if ($groupJid !== '' && ! app(GroupContactExportService::class)->shouldNotify($groupJid, $phone)) {
                continue;
            }
            $person['name'] = $this->greetingName($announcement, $person);
            $ok = $this->deliverPerson($announcement, $person, $phone, false);
            if ($ok) {
                $sent++;
            }
            $results[] = [
                'type' => 'to',
                'id' => $person['id'] ?? null,
                'name' => $person['name'] ?? '',
                'phone' => $phone,
                'ok' => $ok,
            ];
            $this->pauseBetweenRecipients($announcement);
        }

        foreach ($ccs as $person) {
            $phone = $person['phone'] ?? '';
            $person['name'] = $this->greetingName($announcement, $person);
            $ok = $this->deliverPerson($announcement, $person, $phone, true);
            if ($ok) {
                $ccSent++;
            }
            $results[] = [
                'type' => 'cc',
                'id' => $person['id'] ?? null,
                'name' => $person['name'] ?? '',
                'phone' => $phone,
                'ok' => $ok,
            ];
            $this->pauseBetweenRecipients($announcement);
        }

        $announcement->sent_count = $sent;
        $announcement->cc_sent_count = $ccSent;
        $announcement->send_results_json = json_encode($results);
        if ($finalize) {
            $total = 0;
            $export = app(GroupContactExportService::class);
            foreach (array_merge($announcement->recipients(), $announcement->ccRecipients()) as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $groupJid = isset($person['group_jid']) ? (string) $person['group_jid'] : '';
                $personPhone = isset($person['phone']) ? (string) $person['phone'] : '';
                if ($groupJid !== '' && ! $export->shouldNotify($groupJid, $personPhone)) {
                    continue;
                }
                $total++;
            }
            $okCount = $sent + $ccSent;
            $whatsappStatus = 'sent';
            if ($okCount === 0 && $total > 0) {
                $whatsappStatus = 'pending';
            } elseif ($okCount < $total) {
                $whatsappStatus = 'partial';
            }
            $announcement->status = 'sent';
            $announcement->whatsapp_status = $whatsappStatus;
            $announcement->is_scheduled = false;
        }
        $announcement->save();

        return ['sent' => $sent, 'cc' => $ccSent, 'whatsapp_status' => $announcement->whatsapp_status];
        } finally {
            if ($broadcast) {
                TwilioAdminCopy::release();
            }
        }
    }

    /**
     * One admin message: the announcement text and the people who will receive it.
     */
    protected function ensureAdminList(WaAnnouncement $announcement, array $results, $kind, array $audience)
    {
        foreach ($results as $row) {
            if (isset($row['type']) && $row['type'] === 'admin_copy') {
                return $results;
            }
        }

        $lines = [];
        foreach ($audience as $person) {
            if (! is_array($person)) {
                continue;
            }
            $name = trim((string) (isset($person['name']) ? $person['name'] : ''));
            $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
            $label = trim($name.($phone !== '' ? ' '.$phone : ''));
            if ($label !== '') {
                $lines[$label] = $label;
            }
        }
        $lines = array_values($lines);
        if ($lines === []) {
            return $results;
        }

        $sample = AnnouncementPersonalization::buildMessage($announcement, ['name' => '', 'phone' => ''], false);
        if ($kind === 'reminder') {
            $sample = "Reminder\n\n".$sample;
        }
        $shown = array_slice($lines, 0, 60);
        $text = trim($sample)."\n\nRecipients (".count($lines)."):\n".implode("\n", $shown);
        if (count($lines) > 60) {
            $text .= "\n... and ".(count($lines) - 60).' more';
        }
        $ok = false;
        try {
            $ok = TwilioAdminCopy::sendSummary($text);
        } catch (\Exception $e) {
            Log::warning('Announcement admin copy failed: '.$e->getMessage());
        }
        $results[] = [
            'type' => 'admin_copy',
            'name' => 'Admin',
            'phone' => TwilioAdminCopy::PHONE,
            'ok' => $ok,
        ];

        return $results;
    }

    protected function greetingName(WaAnnouncement $announcement, array $person)
    {
        $phone = isset($person['phone']) ? (string) $person['phone'] : '';
        if ($phone !== '' && empty($person['name_edited'])) {
            try {
                $booked = app(\App\Services\ContactNameBook::class)->displayName($phone, ! empty($announcement->mai_session_id) ? (int) $announcement->mai_session_id : 0);
                if ($booked !== '') {
                    return $booked;
                }
            } catch (\Throwable $e) {
            }
        }
        if (! empty($announcement->mai_session_id) && empty($person['name_edited'])) {
            $saved = $this->phoneSavedName($announcement, isset($person['phone']) ? $person['phone'] : '');
            if ($saved !== '') {
                return $saved;
            }
        }
        if (SchoolMerge::matchesAnnouncement($announcement) && empty($person['name_edited'])) {
            $parent = trim((string) (isset($person['parent']) ? $person['parent'] : ''));
            if ($parent !== '') {
                return $parent;
            }
        }
        if (! empty($announcement->broadcast) && empty($announcement->personalized)) {
            return '';
        }
        if (! empty($announcement->personalized)) {
            return $this->personalName($person);
        }
        $stored = AnnouncementPersonalization::usableName(isset($person['name']) ? $person['name'] : '', isset($person['phone']) ? $person['phone'] : '');
        if ($stored !== '') {
            return $stored;
        }

        return $this->personalName($person);
    }

    protected function personalName(array $person)
    {
        $phone = isset($person['phone']) ? (string) $person['phone'] : '';
        $groups = app(GroupContactExportService::class);
        if (! empty($person['name_edited'])) {
            $edited = AnnouncementPersonalization::usableName(isset($person['name']) ? $person['name'] : '', $phone);
            if ($edited !== '') {
                return $edited;
            }
        }
        $display = $groups->savedDisplayName($phone);
        if ($display !== '') {
            return $display;
        }
        $resolved = $groups->nameForPhone($phone, true);
        if ($resolved !== '') {
            return $resolved;
        }
        $self = AnnouncementPersonalization::usableName(isset($person['wa_name']) ? $person['wa_name'] : '', $phone);
        if ($self === '' && $phone !== '') {
            $self = AnnouncementPersonalization::usableName($this->whatsappProfileName($phone), $phone);
        }
        if ($self !== '') {
            return $self;
        }

        return AnnouncementPersonalization::usableName(isset($person['name']) ? $person['name'] : '', $phone);
    }

    /**
     * The name stored on this linked phone, not the WhatsApp profile name.
     */
    protected function phoneSavedName(WaAnnouncement $announcement, $phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '' || empty($announcement->mai_session_id)) {
            return '';
        }
        if ($this->savedNames === null) {
            $this->savedNames = [];
            $session = \App\Mai\MaiSession::find((int) $announcement->mai_session_id);
            if ($session && \Illuminate\Support\Facades\Schema::hasTable('mai_peers')) {
                foreach (\App\Mai\MaiPeer::where('mai_session_id', $session->id)->get() as $peer) {
                    $saved = AnnouncementPersonalization::usableName($peer->saved_name, $peer->phone_digits);
                    $peerDigits = preg_replace('/\D+/', '', (string) $peer->phone_digits);
                    if ($saved !== '' && strlen($peerDigits) >= 8) {
                        $this->savedNames[$peerDigits] = $saved;
                    }
                }
            }
            $owner = $session ? ($session->phone_number ?: $session->expected_phone) : '';
            if ($owner !== '') {
                foreach (app(\App\Services\Cloud\MaiWhatsAppEngine::class)->contacts($owner) as $row) {
                    if (empty($row['phone']) || isset($this->savedNames[$row['phone']])) {
                        continue;
                    }
                    $saved = AnnouncementPersonalization::usableName(isset($row['saved_name']) ? $row['saved_name'] : '', $row['phone']);
                    if ($saved === '' && ! empty($row['saved'])) {
                        $saved = AnnouncementPersonalization::usableName(isset($row['name']) ? $row['name'] : '', $row['phone']);
                    }
                    if ($saved !== '') {
                        $this->savedNames[$row['phone']] = $saved;
                    }
                }
            }
        }
        if (isset($this->savedNames[$digits])) {
            return $this->savedNames[$digits];
        }
        $tail = substr($digits, -9);
        foreach ($this->savedNames as $key => $name) {
            if ($tail !== '' && substr($key, -9) === $tail) {
                return $name;
            }
        }

        return '';
    }

    /**
     * Each group member, addressed by the name saved on the linked phone.
     */
    protected function sessionMembers(WaAnnouncement $announcement, array $groups)
    {
        $session = \App\Mai\MaiSession::find((int) $announcement->mai_session_id);
        $owner = $session ? ($session->phone_number ?: $session->expected_phone) : '';
        if ($owner === '') {
            return [];
        }
        $engine = app(\App\Services\Cloud\MaiWhatsAppEngine::class);
        $byKey = [];
        foreach ($groups as $group) {
            $jid = isset($group['group_jid']) ? trim((string) $group['group_jid']) : '';
            if (substr($jid, -5) !== '@g.us') {
                continue;
            }
            foreach ($engine->groupPeople($owner, $jid) as $row) {
                $phone = isset($row['phone']) ? (string) $row['phone'] : '';
                $sendJid = isset($row['jid']) ? (string) $row['jid'] : '';
                $key = $phone !== '' ? $phone : $sendJid;
                if ($key === '' || isset($byKey[$key])) {
                    continue;
                }
                $saved = AnnouncementPersonalization::usableName(isset($row['saved_name']) ? $row['saved_name'] : '', $phone);
                if ($saved === '') {
                    $saved = AnnouncementPersonalization::usableName(isset($row['name']) ? $row['name'] : '', $phone);
                }
                $byKey[$key] = [
                    'id' => $phone !== '' ? 'wa:'.$phone : $sendJid,
                    'kind' => 'contact',
                    'name' => $saved,
                    'saved_name' => $saved,
                    'wa_name' => $saved,
                    'phone' => $phone,
                    'jid' => $sendJid,
                    'email' => '',
                    'group_jid' => $jid,
                    'group' => isset($group['name']) ? $group['name'] : '',
                ];
            }
        }

        return array_values($byKey);
    }

    protected function whatsappProfileName($phone)
    {
        if ($this->whatsappNames === null) {
            $this->whatsappNames = [];
            $listed = app(BeyondWasenderService::class)->listContacts();
            foreach ((isset($listed['contacts']) ? $listed['contacts'] : []) as $contact) {
                $digits = preg_replace('/\D+/', '', (string) (isset($contact['phone']) ? $contact['phone'] : ''));
                if (strlen($digits) < 8) {
                    continue;
                }
                $this->whatsappNames[substr($digits, -9)] = trim((string) (isset($contact['wa_name']) ? $contact['wa_name'] : ''));
            }
        }
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 8) {
            return '';
        }
        $tail = substr($digits, -9);

        return isset($this->whatsappNames[$tail]) ? $this->whatsappNames[$tail] : '';
    }

    public function sendReminder(WaAnnouncement $announcement)
    {
        if (! $this->acquireReminderLock($announcement->id)) {
            return 0;
        }

        try {
            return $this->deliverReminder($announcement);
        } finally {
            $this->releaseReminderLock($announcement->id);
        }
    }

    protected function deliverReminder(WaAnnouncement $announcement)
    {
        $this->sending = $announcement;

        $groups = [];
        $phones = [];
        foreach (array_merge($announcement->recipients(), $announcement->ccRecipients()) as $person) {
            if (! is_array($person)) {
                continue;
            }
            $jid = isset($person['group_jid']) ? trim((string) $person['group_jid']) : '';
            $kind = isset($person['kind']) ? (string) $person['kind'] : '';
            $phone = isset($person['phone']) ? trim((string) $person['phone']) : '';
            if ($kind === 'group' || ($phone === '' && substr($jid, -5) === '@g.us') || strpos($phone, '@g.us') !== false) {
                if (substr($jid, -5) === '@g.us') {
                    $groups[$jid] = $person;
                } elseif (strpos($phone, '@g.us') !== false) {
                    $groups[$phone] = $person;
                }
                continue;
            }
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) < 8 || isset($phones[$digits])) {
                continue;
            }
            if ($jid !== '' && ! app(GroupContactExportService::class)->shouldNotify($jid, $digits)) {
                continue;
            }
            $phones[$digits] = $person;
        }

        $sent = 0;
        if (! $announcement->personalized && $groups !== []) {
            foreach ($groups as $jid => $person) {
                if ($this->postGroupReminder($announcement, $jid, $person)) {
                    $sent++;
                }
                usleep(5000000);
            }
        }

        $people = array_values($phones);
        if ($people === []) {
            return $sent;
        }
        $broadcast = count($people) > 1;
        if ($broadcast) {
            TwilioAdminCopy::hold();
            $this->ensureAdminList($announcement, [], 'reminder', $people);
        }
        try {
            foreach ($people as $person) {
                $phone = $person['phone'] ?? '';
                $person['kind'] = 'contact';
                $vars = $this->twilioVars($announcement, $person, false);
                $vars['kind'] = 'a reminder';
                $msg = $this->reminderText($announcement, $person);
                $ok = false;
                if ($announcement->send_whatsapp && $this->sendPhone($phone, $msg, $vars)) {
                    if (SchoolMerge::matchesAnnouncement($announcement)) {
                        $this->pauseBetweenRecipients($announcement);
                        $this->sendSchoolLetter($phone, $announcement, $person);
                    }
                    $ok = true;
                }
                if ($announcement->send_sms && $this->sendSmsPhone($phone, $msg)) {
                    $ok = true;
                }
                if ($ok) {
                    $sent++;
                }
                $this->pauseBetweenRecipients($announcement);
            }
        } finally {
            if ($broadcast) {
                TwilioAdminCopy::release();
            }
        }

        return $sent;
    }

    protected function acquireReminderLock($announcementId)
    {
        $row = \Illuminate\Support\Facades\DB::select('SELECT GET_LOCK(?, 0) AS locked', [$this->reminderLockName($announcementId)]);

        return isset($row[0]) && (int) $row[0]->locked === 1;
    }

    protected function releaseReminderLock($announcementId)
    {
        \Illuminate\Support\Facades\DB::select('SELECT RELEASE_LOCK(?)', [$this->reminderLockName($announcementId)]);
    }

    protected function reminderLockName($announcementId)
    {
        return 'wa_rem_'.substr(md5((string) $announcementId), 0, 24);
    }

    protected function postGroupReminder(WaAnnouncement $announcement, $jid, array $person = [])
    {
        $person['kind'] = 'group';
        $person['name'] = '';
        $person['phone'] = '';
        $msg = $this->reminderText($announcement, $person);
        $export = app(GroupContactExportService::class);
        if ($export->skipsGroupBroadcast($jid)) {
            $delivered = 0;
            $members = $export->notifiableMembers($jid);
            $broadcast = count($members) > 1;
            if ($broadcast) {
                TwilioAdminCopy::hold();
                $this->ensureAdminList($announcement, [], 'reminder', $members);
            }
            try {
            foreach ($members as $index => $member) {
                if ($index > 0) {
                    $this->pauseBetweenRecipients($announcement);
                }
                $memberPerson = $person;
                $memberPerson['kind'] = 'contact';
                $memberPerson['name'] = $member['name'] ?? '';
                $memberPerson['phone'] = $member['phone'] ?? '';
                $memberMsg = $this->reminderText($announcement, $memberPerson);
                $vars = $this->twilioVars($announcement, $memberPerson, false);
                $vars['kind'] = 'a reminder';
                $ok = false;
                if ($announcement->send_whatsapp && $this->sendPhone($member['phone'], $memberMsg, $vars)) {
                    $ok = true;
                }
                if ($announcement->send_sms && $this->sendSmsPhone($member['phone'], $memberMsg)) {
                    $ok = true;
                }
                if ($ok) {
                    $delivered++;
                }
            }

            return $members === [] || $delivered > 0;
            } finally {
                if ($broadcast) {
                    TwilioAdminCopy::release();
                }
            }
        }
        $ok = false;
        if ($announcement->send_whatsapp) {
            if (! empty($announcement->mai_session_id)) {
                $ok = $this->sendOnSession($announcement, $jid, $msg);
            } else {
                $posted = app(BeyondWasenderService::class)->sendGroupText($jid, $msg);
                $ok = ! empty($posted['success']);
            }
        }
        if ($announcement->send_sms) {
            $smsSent = 0;
            foreach ($export->notifiableMembers($jid) as $member) {
                $memberPerson = [
                    'kind' => 'contact',
                    'name' => isset($member['name']) ? $member['name'] : '',
                    'phone' => isset($member['phone']) ? $member['phone'] : '',
                ];
                $memberMsg = $this->reminderText($announcement, $memberPerson);
                if ($this->sendSmsPhone($memberPerson['phone'], $memberMsg)) {
                    $smsSent++;
                }
                usleep(200000);
            }
            if (! $announcement->send_whatsapp) {
                $ok = $smsSent > 0;
            }
        }

        return $ok;
    }

    protected function reminderText(WaAnnouncement $announcement, array $person)
    {
        if (isset($person['kind']) && $person['kind'] === 'group') {
            $person['name'] = '';
        } else {
            $person['name'] = $this->greetingName($announcement, $person);
        }

        return AnnouncementPersonalization::reminderMessage($announcement, $person);
    }
}
