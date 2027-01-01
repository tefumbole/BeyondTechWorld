<?php

namespace App\Services;

use App\Support\CameroonPhone;
use App\WaAnnouncement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AnnouncementCampaignQueue
{
    const BATCH = 6;
    const PART = 50;
    const PACE_SECONDS = 6;
    const REST_SECONDS = 120;
    const MAX_ATTEMPTS = 3;
    const DRAIN_LOCK_SECONDS = 240;
    const STALE_SENDING_SECONDS = 180;

    public function enqueue(WaAnnouncement $announcement, array $people, array $ccs = [])
    {
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return false;
        }
        $book = app(ContactNameBook::class);
        $sessionId = (int) $announcement->mai_session_id;
        $excluded = $book->excludedPhones($sessionId ?: null);
        foreach ($this->excludeList($announcement) as $phone) {
            $excluded[$phone] = true;
        }
        $seen = [];
        $selected = 0;
        $eligible = 0;
        $skipped = 0;
        foreach ([['to', $people], ['cc', $ccs]] as $pair) {
            foreach ($pair[1] as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $kind = isset($person['kind']) ? (string) $person['kind'] : '';
                if ($kind === 'group' || $kind === 'status') {
                    continue;
                }
                $phone = CameroonPhone::digits(isset($person['phone']) ? $person['phone'] : '');
                $jid = isset($person['jid']) ? (string) $person['jid'] : '';
                if ($phone === '' && $jid === '') {
                    continue;
                }
                $selected++;
                $key = $phone !== '' ? $phone : $jid;
                if (isset($seen[$pair[0].'|'.$key])) {
                    $skipped++;
                    continue;
                }
                $seen[$pair[0].'|'.$key] = true;
                if ($phone !== '' && isset($excluded[$phone])) {
                    $skipped++;
                    $this->put($announcement->id, $phone, $pair[0], $person, 'excluded', 'Excluded from this account');
                    continue;
                }
                $eligible++;
                if ($phone !== '') {
                    try {
                        $booked = $book->displayName($phone, $sessionId ?: 0);
                        if ($booked !== '') {
                            $person['name'] = $booked;
                        }
                    } catch (\Throwable $e) {
                    }
                }
                $this->put($announcement->id, $phone !== '' ? $phone : $jid, $pair[0], $person, 'queued', null);
            }
        }
        $announcement->status = 'sending';
        $announcement->whatsapp_status = 'sending';
        $announcement->campaign_status = 'queued';
        $announcement->is_scheduled = false;
        $parts = max(1, (int) ceil($eligible / self::PART));
        $announcement->campaign_note = 'Selected '.$selected.', eligible '.$eligible.', excluded '.$skipped.'. Sending in '.$parts.' part'.($parts === 1 ? '' : 's').' of '.self::PART.', with a safety pause between parts.';
        $announcement->save();
        Cache::forget($this->partKey($announcement->id));

        return true;
    }

    public function drain($limit = null)
    {
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return 0;
        }
        if ($this->priorityTrafficWaiting()) {
            return 0;
        }
        $limit = $limit === null ? self::BATCH : max(1, (int) $limit);
        $sent = 0;
        $campaigns = WaAnnouncement::query()
            ->whereIn('status', ['sending', 'queued'])
            ->where(function ($query) {
                $query->whereNull('campaign_status')
                    ->orWhereIn('campaign_status', ['queued', 'sending']);
            })
            ->orderBy('updated_at')
            ->limit(8)
            ->get();
        foreach ($campaigns as $announcement) {
            if ($sent >= $limit) {
                break;
            }
            $sent += $this->drainOne($announcement, $limit - $sent);
        }

        return $sent;
    }

    public function drainOne(WaAnnouncement $announcement, $limit = null)
    {
        $limit = $limit === null ? self::BATCH : max(1, (int) $limit);
        $announcement = $announcement->fresh() ?: $announcement;
        if ($this->stopped($announcement)) {
            return 0;
        }
        if (! $this->acquireDrainLock($announcement->id)) {
            return 0;
        }
        try {
            return $this->drainClaimed($announcement, $limit);
        } finally {
            $this->releaseDrainLock($announcement->id);
        }
    }

    public function drainLocked($id)
    {
        return Cache::has($this->drainLockKey($id));
    }

    protected function drainClaimed(WaAnnouncement $announcement, $limit)
    {
        $announcement = $announcement->fresh() ?: $announcement;
        if ($this->stopped($announcement)) {
            return 0;
        }
        $this->reclaimStaleSending($announcement->id);
        if ($this->restricted()) {
            $this->suspend($announcement, 'WhatsApp restricted delivery on this line.');

            return 0;
        }
        if ($this->resting($announcement)) {
            return 0;
        }
        $state = $this->partState($announcement->id);
        $limit = min($limit, max(0, self::PART - $state['sent_in_part']));
        if ($limit < 1) {
            $this->beginRest($announcement);

            return 0;
        }
        $announcement->campaign_status = 'sending';
        $announcement->status = 'sending';
        $announcement->save();
        $rows = DB::table('wa_announcement_deliveries')
            ->where('announcement_id', $announcement->id)
            ->whereIn('status', ['queued', 'retry'])
            ->orderBy('id')
            ->limit($limit)
            ->get();
        $notify = app(AnnouncementNotificationService::class);
        $done = 0;
        foreach ($rows as $row) {
            $announcement = $announcement->fresh() ?: $announcement;
            if ($this->stopped($announcement)) {
                break;
            }
            if ($this->priorityTrafficWaiting()) {
                break;
            }
            if (! $this->claim($row->id)) {
                continue;
            }
            $person = [
                'id' => 'wa:'.$row->phone,
                'kind' => 'contact',
                'name' => $row->name,
                'phone' => $row->phone,
                'jid' => $row->jid,
            ];
            $ok = false;
            $error = '';
            try {
                if (! empty($announcement->simulate) || app()->environment('testing')) {
                    $ok = true;
                } else {
                    $ok = $notify->deliverQueuedPerson($announcement, $person, $row->kind === 'cc');
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
                $ok = false;
            }
            $attempts = (int) $row->attempts + 1;
            if ($ok) {
                DB::table('wa_announcement_deliveries')->where('id', $row->id)->update([
                    'status' => 'sent',
                    'attempts' => $attempts,
                    'error' => null,
                    'sent_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $retry = $attempts < self::MAX_ATTEMPTS && $this->retryable($error);
                DB::table('wa_announcement_deliveries')->where('id', $row->id)->update([
                    'status' => $retry ? 'retry' : 'failed',
                    'attempts' => $attempts,
                    'error' => substr($error !== '' ? $error : 'Delivery failed', 0, 255),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                if ($this->restricted($error)) {
                    $this->suspend($announcement, $error);
                    $this->advancePart($announcement->fresh(), $done + 1);
                    $this->refresh($announcement->fresh());

                    return $done + 1;
                }
            }
            $done++;
            if (empty($announcement->simulate) && ! app()->environment('testing')) {
                sleep(self::PACE_SECONDS);
            }
        }
        $this->advancePart($announcement->fresh(), $done);
        $this->refresh($announcement->fresh());

        return $done;
    }

    public function restSecondsLeft(WaAnnouncement $announcement)
    {
        $state = $this->partState($announcement->id);
        $left = $state['rest_until'] - time();

        return $left > 0 ? $left : 0;
    }

    public function clearRest(WaAnnouncement $announcement)
    {
        $state = $this->partState($announcement->id);
        $state['rest_until'] = 0;
        Cache::put($this->partKey($announcement->id), $state, 86400);
    }

    public function pause($id)
    {
        return $this->setStatus($id, 'paused', 'paused');
    }

    public function resume($id)
    {
        $row = WaAnnouncement::find($id);
        if (! $row) {
            return null;
        }
        $this->reclaimStaleSending($id);
        $row->campaign_status = 'queued';
        $row->status = 'sending';
        $left = 0;
        if (Schema::hasTable('wa_announcement_deliveries')) {
            $left = DB::table('wa_announcement_deliveries')
                ->where('announcement_id', $id)
                ->whereIn('status', ['queued', 'retry', 'sending'])
                ->count();
        }
        $row->campaign_note = $left > 0
            ? substr('Continuing with '.$left.' still waiting. Already sent messages stay sent.', 0, 255)
            : $row->campaign_note;
        $row->save();

        return $row;
    }

    public function cancel($id)
    {
        $row = WaAnnouncement::find($id);
        if (! $row) {
            return null;
        }
        if (Schema::hasTable('wa_announcement_deliveries')) {
            DB::table('wa_announcement_deliveries')
                ->where('announcement_id', $id)
                ->whereIn('status', ['queued', 'retry'])
                ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $row->campaign_status = 'cancelled';
        $row->status = 'cancelled';
        $row->save();
        $this->notifyOwner($row, 'cancelled');

        return $row;
    }

    public function retryFailed($id)
    {
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return 0;
        }
        $count = DB::table('wa_announcement_deliveries')
            ->where('announcement_id', $id)
            ->where('status', 'failed')
            ->update(['status' => 'retry', 'updated_at' => date('Y-m-d H:i:s')]);
        $row = WaAnnouncement::find($id);
        if ($row) {
            $row->campaign_status = 'queued';
            $row->status = 'sending';
            $row->save();
        }

        return $count;
    }

    public function progress($id)
    {
        $counts = [
            'selected' => 0,
            'eligible' => 0,
            'queued' => 0,
            'sent' => 0,
            'failed' => 0,
            'excluded' => 0,
            'cancelled' => 0,
        ];
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return $counts;
        }
        $rows = DB::table('wa_announcement_deliveries')->where('announcement_id', $id)->get(['status']);
        foreach ($rows as $row) {
            $counts['selected']++;
            $status = (string) $row->status;
            if ($status === 'excluded') {
                $counts['excluded']++;
                continue;
            }
            $counts['eligible']++;
            if ($status === 'sent') {
                $counts['sent']++;
            } elseif ($status === 'failed') {
                $counts['failed']++;
            } elseif ($status === 'cancelled') {
                $counts['cancelled']++;
            } else {
                $counts['queued']++;
            }
        }
        $done = $counts['sent'] + $counts['failed'] + $counts['excluded'] + $counts['cancelled'];
        $counts['percent'] = $counts['selected'] > 0 ? (int) floor(($done / $counts['selected']) * 100) : 0;
        $left = $counts['queued'];
        $partsLeft = $left > 0 ? (int) ceil($left / self::PART) : 0;
        $restsLeft = max(0, $partsLeft - 1);
        $counts['part_size'] = self::PART;
        $counts['parts'] = $counts['eligible'] > 0 ? (int) ceil($counts['eligible'] / self::PART) : 0;
        $counts['part'] = min($counts['parts'], (int) floor($counts['sent'] / self::PART) + ($left > 0 ? 1 : 0));
        $state = $this->partState($id);
        $counts['rest_seconds'] = max(0, $state['rest_until'] - time());
        $counts['eta_seconds'] = ($left * self::PACE_SECONDS) + ($restsLeft * self::REST_SECONDS) + $counts['rest_seconds'];
        $counts['eta'] = $left < 1 ? 'Done' : gmdate($counts['eta_seconds'] >= 3600 ? 'H:i:s' : 'i:s', $counts['eta_seconds']);

        return $counts;
    }

    public function report($id)
    {
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return [];
        }

        return DB::table('wa_announcement_deliveries')->where('announcement_id', $id)->orderBy('id')->get();
    }

    protected function stopped(WaAnnouncement $announcement)
    {
        return in_array((string) $announcement->campaign_status, ['paused', 'cancelled', 'suspended'], true);
    }

    protected function drainLockKey($id)
    {
        return 'announcement.campaign.drain.'.$id;
    }

    protected function acquireDrainLock($id)
    {
        return Cache::add($this->drainLockKey($id), time(), self::DRAIN_LOCK_SECONDS);
    }

    protected function releaseDrainLock($id)
    {
        Cache::forget($this->drainLockKey($id));
    }

    protected function claim($id)
    {
        return DB::table('wa_announcement_deliveries')
            ->where('id', $id)
            ->whereIn('status', ['queued', 'retry'])
            ->update([
                'status' => 'sending',
                'updated_at' => date('Y-m-d H:i:s'),
            ]) > 0;
    }

    protected function reclaimStaleSending($id)
    {
        if (! Schema::hasTable('wa_announcement_deliveries')) {
            return;
        }
        DB::table('wa_announcement_deliveries')
            ->where('announcement_id', $id)
            ->where('status', 'sending')
            ->where('updated_at', '<', date('Y-m-d H:i:s', time() - self::STALE_SENDING_SECONDS))
            ->update([
                'status' => 'queued',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    protected function partKey($id)
    {
        return 'announcement.campaign.part.'.$id;
    }

    protected function partState($id)
    {
        $state = Cache::get($this->partKey($id), []);
        if (! is_array($state)) {
            $state = [];
        }

        return [
            'part' => isset($state['part']) ? max(1, (int) $state['part']) : 1,
            'sent_in_part' => isset($state['sent_in_part']) ? max(0, (int) $state['sent_in_part']) : 0,
            'rest_until' => isset($state['rest_until']) ? (int) $state['rest_until'] : 0,
        ];
    }

    protected function resting(WaAnnouncement $announcement)
    {
        return $this->restSecondsLeft($announcement) > 0;
    }

    protected function beginRest(WaAnnouncement $announcement)
    {
        $state = $this->partState($announcement->id);
        $state['part'] = $state['part'] + 1;
        $state['sent_in_part'] = 0;
        $state['rest_until'] = time() + self::REST_SECONDS;
        Cache::put($this->partKey($announcement->id), $state, 86400);
    }

    protected function advancePart(WaAnnouncement $announcement, $done)
    {
        if ($done < 1) {
            return;
        }
        $state = $this->partState($announcement->id);
        $state['sent_in_part'] += (int) $done;
        $left = 0;
        if (Schema::hasTable('wa_announcement_deliveries')) {
            $left = DB::table('wa_announcement_deliveries')
                ->where('announcement_id', $announcement->id)
                ->whereIn('status', ['queued', 'retry', 'sending'])
                ->count();
        }
        if ($state['sent_in_part'] >= self::PART && $left > 0) {
            $state['part'] = $state['part'] + 1;
            $state['sent_in_part'] = 0;
            $state['rest_until'] = time() + self::REST_SECONDS;
        }
        Cache::put($this->partKey($announcement->id), $state, 86400);
    }

    protected function refresh(WaAnnouncement $announcement)
    {
        $announcement = $announcement->fresh() ?: $announcement;
        $progress = $this->progress($announcement->id);
        $announcement->sent_count = $progress['sent'];
        if ($this->stopped($announcement)) {
            $announcement->save();

            return;
        }
        if ($progress['queued'] > 0) {
            $announcement->status = 'sending';
            $announcement->whatsapp_status = 'sending';
            $announcement->campaign_status = 'sending';
            $note = 'Part '.$progress['part'].' of '.$progress['parts'].'. Sent '.$progress['sent'].', queued '.$progress['queued'].'.';
            if ($progress['rest_seconds'] > 0) {
                $note .= ' Safety pause '.$progress['rest_seconds'].'s before the next part.';
            } else {
                $note .= ' '.self::PART.' messages per part, then a pause before the next part.';
            }
            $announcement->campaign_note = substr($note, 0, 255);
            $announcement->save();

            return;
        }
        $announcement->status = 'sent';
        $announcement->whatsapp_status = $progress['failed'] > 0 ? ($progress['sent'] > 0 ? 'partial' : 'pending') : 'sent';
        $announcement->campaign_status = $progress['failed'] > 0 ? 'attention' : 'completed';
        $announcement->is_scheduled = false;
        $announcement->save();
        $this->notifyOwner($announcement, $progress['failed'] > 0 ? 'attention' : 'completed');
    }

    protected function suspend(WaAnnouncement $announcement, $reason)
    {
        $announcement->campaign_status = 'suspended';
        $announcement->status = 'sending';
        $announcement->campaign_note = substr((string) $reason, 0, 255);
        $announcement->save();
        $this->notifyOwner($announcement, 'suspended');
    }

    protected function notifyOwner(WaAnnouncement $announcement, $state)
    {
        $progress = $this->progress($announcement->id);
        if (! empty($announcement->simulate) || app()->environment('testing')) {
            return;
        }
        $text = 'Announcement '.$announcement->reference.' is '.$state.'. Sent '.$progress['sent'].', failed '.$progress['failed'].', queued '.$progress['queued'].'.';
        try {
            app(BeyondWasenderService::class)->sendTextRaw('237675321739', $text, false, false);
        } catch (\Throwable $e) {
            Log::warning('Campaign notice to 1739 failed: '.$e->getMessage());
        }
    }

    protected function put($announcementId, $phone, $kind, array $person, $status, $error)
    {
        $exists = DB::table('wa_announcement_deliveries')
            ->where('announcement_id', $announcementId)
            ->where('phone', $phone)
            ->where('kind', $kind)
            ->exists();
        if ($exists) {
            return;
        }
        DB::table('wa_announcement_deliveries')->insert([
            'announcement_id' => $announcementId,
            'phone' => $phone,
            'jid' => isset($person['jid']) ? $person['jid'] : null,
            'name' => isset($person['name']) ? substr((string) $person['name'], 0, 191) : null,
            'kind' => $kind,
            'status' => $status,
            'attempts' => 0,
            'error' => $error,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function excludeList(WaAnnouncement $announcement)
    {
        $raw = $announcement->exclude_json ? json_decode($announcement->exclude_json, true) : [];
        $out = [];
        foreach ((array) $raw as $phone) {
            $digits = CameroonPhone::digits($phone);
            if ($digits !== '') {
                $out[] = $digits;
            }
        }

        return $out;
    }

    protected function setStatus($id, $campaign, $status)
    {
        $row = WaAnnouncement::find($id);
        if (! $row) {
            return null;
        }
        $row->campaign_status = $campaign;
        $row->status = $status;
        $row->save();

        return $row;
    }

    protected function priorityTrafficWaiting()
    {
        if (! Schema::hasTable('mai_outbound_messages')) {
            return false;
        }
        try {
            return DB::table('mai_outbound_messages')
                ->whereIn('status', ['queue', 'pending'])
                ->where(function ($query) {
                    $query->where('priority', '<=', 1)
                        ->orWhere('reference_id', 'like', 'otp:%');
                })
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function restricted($error = '')
    {
        $text = strtolower((string) $error);
        foreach (['restricted', 'rate-overlimit', 'rate limit', 'not authorized', 'account quality', 'spam', 'blocked from sending'] as $needle) {
            if ($text !== '' && strpos($text, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    protected function retryable($error)
    {
        $text = strtolower((string) $error);
        foreach (['reconnect', 'timeout', 'temporar', 'try again', '429', 'not connected', 'was not sent'] as $needle) {
            if (strpos($text, $needle) !== false) {
                return true;
            }
        }

        return $error === '';
    }
}
