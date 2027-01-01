<?php

namespace App\Services\WhatsApp;

use App\Services\BeyondWasenderService;
use App\WhatsApp\WhatsAppContact;
use App\WhatsApp\WhatsAppGroupParticipant;
use Illuminate\Support\Facades\Schema;

class GroupContactExportService
{
    protected $othersCache = null;

    protected $contactList = null;

    protected $contactNames = null;

    protected $memberCache = [];

    protected $removedCache = null;

    public function allRows()
    {
        $wasender = app(BeyondWasenderService::class);
        $listed = $wasender->listGroups();
        if (empty($listed['success'])) {
            return [
                'success' => false,
                'error' => isset($listed['error']) ? $listed['error'] : 'Could not list WhatsApp groups.',
                'rows' => [],
            ];
        }
        $groups = isset($listed['groups']) ? $listed['groups'] : [];
        $rows = [];
        foreach ($groups as $group) {
            $jid = isset($group['jid']) ? (string) $group['jid'] : '';
            $name = trim((string) (isset($group['name']) ? $group['name'] : ''));
            if ($name === '') {
                $name = $jid;
            }
            $fetched = $jid !== '' ? $wasender->groupParticipants($jid) : ['success' => false, 'participants' => []];
            $people = isset($fetched['participants']) ? $fetched['participants'] : [];
            if (! $people) {
                $rows[] = [
                    'group' => $name,
                    'phone' => '',
                    'name' => '',
                    'role' => '',
                    'whatsapp_id' => isset($fetched['error']) ? (string) $fetched['error'] : 'No members returned. Reconnect the Wasender session if this group should have contacts.',
                ];
                continue;
            }
            foreach ($people as $person) {
                $phone = isset($person['phone']) ? (string) $person['phone'] : '';
                $display = isset($person['name']) ? (string) $person['name'] : '';
                if ($display === '' && $phone !== '') {
                    $display = $this->knownName($phone);
                }
                $rows[] = [
                    'group' => $name,
                    'phone' => $phone,
                    'name' => $display,
                    'role' => isset($person['role']) ? $person['role'] : 'member',
                    'whatsapp_id' => isset($person['whatsapp_id']) ? $person['whatsapp_id'] : '',
                ];
            }
        }

        return ['success' => true, 'rows' => $rows, 'groups' => count($groups)];
    }

    public function memberships()
    {
        $local = app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->groups();
        if ($local !== null) {
            return $local;
        }
        $blocked = app(BeyondWasenderService::class)->customerSessionBlock();
        if ($blocked) {
            return [
                'success' => false,
                'error' => $blocked['error'],
                'groups' => [],
            ];
        }
        $wasender = app(BeyondWasenderService::class);
        $listed = $wasender->listGroups();
        if (empty($listed['success'])) {
            $saved = $this->readDirectory();
            if ($saved) {
                $rows = [];
                foreach ($saved as $jid => $known) {
                    $name = trim((string) (isset($known['name']) ? $known['name'] : ''));
                    if ($name === '') {
                        continue;
                    }
                    $rows[] = [
                        'name' => $name,
                        'jid' => (string) $jid,
                        'members' => isset($known['members']) ? (int) $known['members'] : null,
                        'known' => true,
                    ];
                }
                usort($rows, function ($a, $b) {
                    return strcasecmp($a['name'], $b['name']);
                });
                if ($rows) {
                    return ['success' => true, 'groups' => $rows];
                }
            }

            return [
                'success' => false,
                'error' => isset($listed['error']) ? $listed['error'] : 'Could not list WhatsApp groups.',
                'groups' => [],
            ];
        }
        $groups = isset($listed['groups']) ? $listed['groups'] : [];
        $saved = $this->readDirectory();
        $seen = [];
        $rows = [];
        $directoryChanged = false;
        foreach ($groups as $group) {
            $jid = isset($group['jid']) ? (string) $group['jid'] : '';
            $known = isset($saved[$jid]) ? $saved[$jid] : [];
            $name = trim((string) (isset($known['name']) ? $known['name'] : ''));
            if ($name === '') {
                $name = trim((string) (isset($group['name']) ? $group['name'] : ''));
            }
            $count = isset($known['members']) ? $known['members'] : (isset($group['member_count']) ? $group['member_count'] : null);
            $named = $name !== '' && strpos($name, '@g.us') === false;
            if ($jid !== '' && ! isset($saved[$jid])) {
                $saved[$jid] = ['attempted_at' => 0];
                $directoryChanged = true;
            }
            $seen[$jid] = true;
            $rows[] = [
                'name' => $named ? $name : '',
                'jid' => $jid,
                'members' => $count === null ? null : (int) $count,
                'known' => $named,
                'uses' => isset($known['uses']) ? (int) $known['uses'] : 0,
                'last_sent' => isset($known['last_sent_at']) ? (int) $known['last_sent_at'] : 0,
                'pin' => isset($known['pin']) ? (int) $known['pin'] : 0,
            ];
        }
        foreach ($saved as $jid => $known) {
            $jid = (string) $jid;
            if (isset($seen[$jid]) || substr($jid, -5) !== '@g.us') {
                continue;
            }
            $name = trim((string) (isset($known['name']) ? $known['name'] : ''));
            $named = $name !== '' && strpos($name, '@g.us') === false;
            $rows[] = [
                'name' => $named ? $name : '',
                'jid' => $jid,
                'members' => isset($known['members']) ? (int) $known['members'] : null,
                'known' => $named,
                'uses' => isset($known['uses']) ? (int) $known['uses'] : 0,
                'last_sent' => isset($known['last_sent_at']) ? (int) $known['last_sent_at'] : 0,
                'pin' => isset($known['pin']) ? (int) $known['pin'] : 0,
            ];
        }
        if ($directoryChanged) {
            $this->writeDirectory($saved);
        }
        usort($rows, function ($a, $b) {
            $pinA = isset($a['pin']) ? (int) $a['pin'] : 0;
            $pinB = isset($b['pin']) ? (int) $b['pin'] : 0;
            if ($pinA > 0 || $pinB > 0) {
                if ($pinA === 0) {
                    return 1;
                }
                if ($pinB === 0) {
                    return -1;
                }
                if ($pinA !== $pinB) {
                    return $pinA - $pinB;
                }
            }
            if ($a['uses'] !== $b['uses']) {
                return $b['uses'] - $a['uses'];
            }
            if ($a['known'] !== $b['known']) {
                return $a['known'] ? -1 : 1;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        return ['success' => true, 'groups' => $rows];
    }

    public function namedGroups()
    {
        $rows = [];
        foreach ($this->readDirectory() as $jid => $known) {
            $name = trim((string) (isset($known['name']) ? $known['name'] : ''));
            if ($name === '' || substr((string) $jid, -5) !== '@g.us') {
                continue;
            }
            $rows[] = [
                'jid' => (string) $jid,
                'name' => $name,
                'members' => isset($known['members']) ? (int) $known['members'] : null,
            ];
        }
        usort($rows, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });

        return $rows;
    }

    public function announcementGroups()
    {
        $this->backfillLastSent();
        $summary = $this->memberships();
        $groups = isset($summary['groups']) ? $summary['groups'] : [];
        if ($groups) {
            usort($groups, function ($a, $b) {
                $pinA = isset($a['pin']) ? (int) $a['pin'] : 0;
                $pinB = isset($b['pin']) ? (int) $b['pin'] : 0;
                if ($pinA > 0 || $pinB > 0) {
                    if ($pinA === 0) {
                        return 1;
                    }
                    if ($pinB === 0) {
                        return -1;
                    }
                    if ($pinA !== $pinB) {
                        return $pinA - $pinB;
                    }
                }
                $left = isset($a['last_sent']) ? (int) $a['last_sent'] : 0;
                $right = isset($b['last_sent']) ? (int) $b['last_sent'] : 0;
                if ($left !== $right) {
                    return $right - $left;
                }
                if ($a['known'] !== $b['known']) {
                    return $a['known'] ? -1 : 1;
                }

                return strcasecmp($a['name'], $b['name']);
            });

            return $groups;
        }
        $rows = [];
        foreach ($this->namedGroups() as $group) {
            $rows[] = [
                'name' => $group['name'],
                'jid' => $group['jid'],
                'members' => $group['members'],
                'known' => true,
            ];
        }

        return $rows;
    }

    public function enrich(array $jids)
    {
        $saved = $this->readDirectory();
        $rows = [];
        foreach ($jids as $jid) {
            $jid = trim((string) $jid);
            if ($jid === '' || empty($saved[$jid]['name'])) {
                continue;
            }
            $rows[] = [
                'jid' => $jid,
                'name' => $saved[$jid]['name'],
                'members' => isset($saved[$jid]['members']) ? (int) $saved[$jid]['members'] : null,
            ];
        }

        return [
            'success' => true,
            'groups' => $rows,
            'retry_after' => 15,
        ];
    }

    public function rememberUse($jid)
    {
        $jid = trim((string) $jid);
        if ($jid === '') {
            return;
        }
        $saved = $this->readDirectory();
        $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
        $row['uses'] = (isset($row['uses']) ? (int) $row['uses'] : 0) + 1;
        $saved[$jid] = $row;
        $this->writeDirectory($saved);
    }

    public function rememberSent($jid, $at = null)
    {
        $jid = trim((string) $jid);
        if (substr($jid, -5) !== '@g.us') {
            return;
        }
        $at = $at ? (int) $at : time();
        $saved = $this->readDirectory();
        $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
        $previous = isset($row['last_sent_at']) ? (int) $row['last_sent_at'] : 0;
        if ($at < $previous) {
            return;
        }
        $row['last_sent_at'] = $at;
        $row['uses'] = (isset($row['uses']) ? (int) $row['uses'] : 0) + 1;
        $saved[$jid] = $row;
        $this->writeDirectory($saved);
    }

    protected function backfillLastSent()
    {
        if (! \Illuminate\Support\Facades\Cache::add('wa_group_sent_backfill', 1, 86400)) {
            return;
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('wa_announcements')) {
            return;
        }
        $saved = $this->readDirectory();
        $changed = false;
        $rows = \App\WaAnnouncement::query()->orderByDesc('id')->limit(300)->get(['recipients_json', 'created_at', 'updated_at']);
        foreach ($rows as $announcement) {
            $people = json_decode((string) $announcement->recipients_json, true);
            if (! is_array($people)) {
                continue;
            }
            $at = strtotime((string) ($announcement->updated_at ?: $announcement->created_at)) ?: 0;
            if ($at <= 0) {
                continue;
            }
            foreach ($people as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $jid = isset($person['group_jid']) ? trim((string) $person['group_jid']) : '';
                if (substr($jid, -5) !== '@g.us') {
                    continue;
                }
                $previous = isset($saved[$jid]['last_sent_at']) ? (int) $saved[$jid]['last_sent_at'] : 0;
                if ($at <= $previous) {
                    continue;
                }
                $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
                $row['last_sent_at'] = $at;
                $saved[$jid] = $row;
                $changed = true;
            }
        }
        if ($changed) {
            $this->writeDirectory($saved);
        }
    }

    public function unresolvedJids()
    {
        $listed = app(BeyondWasenderService::class)->listGroups();
        if (empty($listed['success'])) {
            return null;
        }
        $groups = isset($listed['groups']) ? $listed['groups'] : [];
        $saved = $this->readDirectory();
        $pending = [];
        foreach ($groups as $group) {
            $jid = isset($group['jid']) ? (string) $group['jid'] : '';
            if ($jid === '') {
                continue;
            }
            $name = isset($saved[$jid]['name']) ? trim((string) $saved[$jid]['name']) : '';
            if ($name === '') {
                $pending[] = $jid;
            }
        }

        return $pending;
    }

    public function resolveNext($limit = 5)
    {
        $pending = $this->unresolvedJids();
        if ($pending === null) {
            return 1;
        }
        if (! $pending) {
            return 0;
        }
        $saved = $this->readDirectory();
        $now = time();
        $ready = [];
        foreach ($pending as $jid) {
            $attempted = isset($saved[$jid]['attempted_at']) ? (int) $saved[$jid]['attempted_at'] : 0;
            if ($now - $attempted >= 180) {
                $ready[] = $jid;
            }
        }
        if (! $ready) {
            return count($pending);
        }
        $wasender = app(BeyondWasenderService::class);
        $done = 0;
        foreach (array_slice($ready, 0, max(1, (int) $limit)) as $jid) {
            $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
            $row['attempted_at'] = $now;
            $profile = $wasender->groupProfile($jid);
            if (! empty($profile['rate_limited'])) {
                $saved[$jid] = $row;
                $this->writeDirectory($saved);
                break;
            }
            $name = trim((string) (isset($profile['name']) ? $profile['name'] : ''));
            if ($name !== '') {
                $row['name'] = $name;
                $row['members'] = isset($profile['members']) ? (int) $profile['members'] : null;
                $people = isset($profile['participants']) ? $profile['participants'] : [];
                $contacts = [];
                foreach ($people as $person) {
                    $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
                    if ($phone === '') {
                        continue;
                    }
                    $display = trim((string) (isset($person['name']) ? $person['name'] : ''));
                    if ($display === '') {
                        $display = $this->knownName($phone);
                    }
                    $contacts[] = [
                        'phone' => $phone,
                        'name' => $display,
                        'role' => isset($person['role']) ? $person['role'] : 'member',
                    ];
                }
                if ($contacts) {
                    $row['members'] = count($contacts);
                    $this->writeMembers($jid, $contacts);
                }
                $done++;
            }
            $saved[$jid] = $row;
        }
        $this->writeDirectory($saved);

        $left = $this->unresolvedJids();
        if ($left === null) {
            return 1;
        }

        return count($left);
    }

    public function syncMissingMembers($limit = 3)
    {
        $listed = app(BeyondWasenderService::class)->listGroups();
        if (empty($listed['success'])) {
            return 1;
        }
        $saved = $this->readDirectory();
        $missing = [];
        $groups = isset($listed['groups']) ? $listed['groups'] : [];
        foreach ($groups as $group) {
            $jid = isset($group['jid']) ? (string) $group['jid'] : '';
            if ($jid === '' || is_file($this->membersPath($jid))) {
                continue;
            }
            $missing[] = $jid;
        }
        if (! $missing) {
            return 0;
        }
        $now = time();
        $ready = [];
        foreach ($missing as $jid) {
            $attempted = isset($saved[$jid]['members_attempted_at']) ? (int) $saved[$jid]['members_attempted_at'] : 0;
            if ($now - $attempted >= 180) {
                $ready[] = $jid;
            }
        }
        if (! $ready) {
            return count($missing);
        }
        $wasender = app(BeyondWasenderService::class);
        foreach (array_slice($ready, 0, max(1, (int) $limit)) as $jid) {
            $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
            $row['members_attempted_at'] = $now;
            $profile = $wasender->groupProfile($jid);
            if (! empty($profile['rate_limited'])) {
                $saved[$jid] = $row;
                $this->writeDirectory($saved);

                return count($missing);
            }
            $name = trim((string) (isset($profile['name']) ? $profile['name'] : ''));
            if ($name !== '' && (empty($row['name']) || strpos((string) $row['name'], '@g.us') !== false)) {
                $row['name'] = $name;
            }
            $people = isset($profile['participants']) ? $profile['participants'] : [];
            $contacts = [];
            foreach ($people as $person) {
                $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
                if ($phone === '') {
                    continue;
                }
                $display = trim((string) (isset($person['name']) ? $person['name'] : ''));
                if ($display === '') {
                    $display = $this->knownName($phone);
                }
                $contacts[] = [
                    'phone' => $phone,
                    'name' => $display,
                    'role' => isset($person['role']) ? $person['role'] : 'member',
                ];
            }
            if ($contacts || ! empty($profile['success'])) {
                if ($contacts) {
                    $row['members'] = count($contacts);
                    $this->writeMembers($jid, $contacts);
                }
            }
            $saved[$jid] = $row;
        }
        $this->writeDirectory($saved);
        $left = 0;
        foreach ($missing as $jid) {
            if (! is_file($this->membersPath($jid))) {
                $left++;
            }
        }

        return $left;
    }

    public function scheduleResolve()
    {
        if (app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->applies()) {
            return;
        }
        $pending = $this->unresolvedJids();
        if ($pending === []) {
            return;
        }
        if (! \Illuminate\Support\Facades\Cache::add('wa_group_resolve', 1, 90)) {
            return;
        }
        \App\Jobs\ResolveWhatsAppGroupsJob::dispatch()
            ->onConnection('database')
            ->onQueue('whatsapp');
    }

    public function fetchNewGroups()
    {
        $local = app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->groups();
        if ($local !== null) {
            $groups = isset($local['groups']) ? $local['groups'] : [];

            return [
                'success' => ! empty($local['success']),
                'error' => isset($local['error']) ? $local['error'] : null,
                'added' => count($groups),
                'total' => count($groups),
            ];
        }
        $before = [];
        foreach ($this->readDirectory() as $jid => $row) {
            if (substr((string) $jid, -5) === '@g.us') {
                $before[(string) $jid] = true;
            }
        }
        $summary = $this->memberships();
        if (empty($summary['success'])) {
            return [
                'success' => false,
                'error' => isset($summary['error']) ? $summary['error'] : 'Could not fetch groups.',
                'added' => 0,
                'total' => count($before),
            ];
        }
        $groups = isset($summary['groups']) ? $summary['groups'] : [];
        $added = 0;
        foreach ($groups as $group) {
            $jid = isset($group['jid']) ? (string) $group['jid'] : '';
            if ($jid !== '' && ! isset($before[$jid])) {
                $added++;
            }
        }
        $this->scheduleResolve();

        return ['success' => true, 'added' => $added, 'total' => count($groups)];
    }

    public function importInvite($link)
    {
        $invited = app(BeyondWasenderService::class)->inviteGroup($link);
        if (empty($invited['success'])) {
            return [
                'success' => false,
                'error' => isset($invited['error']) && $invited['error'] !== '' ? $invited['error'] : 'That invite link could not be read.',
                'jid' => '',
                'name' => '',
            ];
        }
        $jid = (string) $invited['jid'];
        $name = trim((string) $invited['name']);
        $saved = $this->readDirectory();
        $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
        $row['name'] = $name;
        $row['members'] = isset($invited['members']) ? (int) $invited['members'] : (isset($row['members']) ? (int) $row['members'] : null);
        $saved[$jid] = $row;
        $this->writeDirectory($saved);
        $fetched = $this->fetchGroupContacts($jid);
        $total = ! empty($fetched['success']) ? (int) $fetched['total'] : 0;
        if ($total === 0 && ! empty($invited['participants'])) {
            $contacts = [];
            foreach ($invited['participants'] as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
                if ($phone === '') {
                    continue;
                }
                $contacts[] = [
                    'phone' => $phone,
                    'name' => isset($person['name']) ? (string) $person['name'] : '',
                    'role' => isset($person['role']) ? $person['role'] : 'member',
                ];
            }
            if ($contacts) {
                $this->writeMembers($jid, $contacts);
                $total = count($contacts);
                $saved = $this->readDirectory();
                $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
                $row['name'] = $name;
                $row['members'] = $total;
                $saved[$jid] = $row;
                $this->writeDirectory($saved);
            }
        }

        return ['success' => true, 'jid' => $jid, 'name' => $name, 'total' => $total];
    }

    public function fetchGroupContacts($jid)
    {
        $local = app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->groupRows($jid);
        if ($local !== null) {
            $rows = isset($local['rows']) ? $local['rows'] : [];

            return [
                'success' => ! empty($local['success']),
                'error' => isset($local['error']) ? $local['error'] : null,
                'added' => count($rows),
                'total' => count($rows),
            ];
        }
        $blocked = app(BeyondWasenderService::class)->customerSessionBlock();
        if ($blocked) {
            return ['success' => false, 'error' => $blocked['error'], 'added' => 0, 'total' => 0];
        }
        $jid = trim((string) $jid);
        if (substr($jid, -5) !== '@g.us') {
            return ['success' => false, 'error' => 'Choose a WhatsApp group.', 'added' => 0, 'total' => 0];
        }
        $profile = app(BeyondWasenderService::class)->groupProfile($jid);
        $people = isset($profile['participants']) ? $profile['participants'] : [];
        if (! $people && ! empty($profile['rate_limited'])) {
            $cached = $this->readMembers($jid);
            if ($cached) {
                return ['success' => true, 'added' => 0, 'total' => count($cached), 'busy' => true];
            }
        }
        if (! $people) {
            $listed = app(BeyondWasenderService::class)->groupParticipants($jid);
            $people = isset($listed['participants']) ? $listed['participants'] : [];
        }
        if (! $people && empty($profile['success'])) {
            $cached = $this->readMembers($jid);
            if ($cached) {
                return ['success' => true, 'added' => 0, 'total' => count($cached), 'busy' => true];
            }
            $error = isset($profile['error']) ? (string) $profile['error'] : 'Could not fetch contacts for this group.';
            if (! empty($profile['rate_limited'])) {
                $error = 'WhatsApp is busy. Wait a moment and fetch this group again.';
            }

            return ['success' => false, 'error' => $error, 'added' => 0, 'total' => 0];
        }
        $existing = $this->readMembers($jid);
        $byPhone = [];
        foreach ($existing as $person) {
            if (! is_array($person)) {
                continue;
            }
            $digits = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
            if ($digits === '') {
                continue;
            }
            $byPhone[$digits] = $person;
            if (strlen($digits) > 9) {
                $byPhone[substr($digits, -9)] = $person;
            }
        }
        $added = 0;
        foreach ($people as $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
            $digits = preg_replace('/\D+/', '', $phone);
            if ($digits === '' || $this->isRemoved($jid, $digits)) {
                continue;
            }
            $tail = strlen($digits) > 9 ? substr($digits, -9) : '';
            $current = isset($byPhone[$digits]) ? $byPhone[$digits] : ($tail !== '' && isset($byPhone[$tail]) ? $byPhone[$tail] : null);
            if ($current !== null) {
                continue;
            }
            $incoming = trim((string) (isset($person['name']) ? $person['name'] : ''));
            if (! $this->isPersonName($incoming, $digits)) {
                $incoming = $this->knownName($phone);
            }
            if ($current === null) {
                $row = [
                    'phone' => $phone,
                    'name' => $this->isPersonName($incoming, $digits) ? $incoming : '',
                    'role' => isset($person['role']) ? $person['role'] : 'member',
                ];
                $byPhone[$digits] = $row;
                if ($tail !== '') {
                    $byPhone[$tail] = $row;
                }
                $added++;
            }
        }
        $contacts = [];
        $seen = [];
        foreach ($byPhone as $person) {
            $digits = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
            if ($digits === '' || isset($seen[$digits])) {
                continue;
            }
            $seen[$digits] = true;
            $contacts[] = $person;
        }
        $this->writeMembers($jid, $contacts);
        $saved = $this->readDirectory();
        $row = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
        $name = trim((string) (isset($profile['name']) ? $profile['name'] : ''));
        if ($name !== '' && (empty($row['name']) || strpos((string) $row['name'], '@g.us') !== false)) {
            $row['name'] = $name;
        }
        $row['members'] = count($contacts);
        $saved[$jid] = $row;
        $this->writeDirectory($saved);

        return ['success' => true, 'added' => $added, 'total' => count($contacts)];
    }

    public function queueResolveGroup($jid)
    {
        $jid = trim((string) $jid);
        if (substr($jid, -5) !== '@g.us') {
            return 0;
        }
        $people = $this->readMembers($jid);
        $pending = 0;
        $dirty = false;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            $name = isset($person['name']) ? (string) $person['name'] : '';
            if (! empty($person['name_edited']) || $this->savedDisplayName($phone) !== '') {
                continue;
            }
            $source = isset($person['name_source']) ? (string) $person['name_source'] : '';
            if ($source === 'campay' && $this->isPersonName($name, $phone)) {
                continue;
            }
            unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
            $pending++;
            $dirty = true;
        }
        if ($dirty) {
            $this->writeMembers($jid, $people);
        }
        $pending = $this->resolveContactNames($jid, 0);
        if ($pending < 1) {
            return 0;
        }
        \Illuminate\Support\Facades\Cache::forget('wa_contact_names_'.$jid);
        \App\Jobs\ResolveWhatsAppContactNamesJob::dispatch($jid)
            ->onConnection('database')
            ->onQueue('whatsapp');

        return $pending;
    }

    public function resolveUnnamedByCampay($jid)
    {
        $jid = trim((string) $jid);
        $this->rewriteShortCameroonPhones($jid);
        $people = $this->readMembers($jid);
        $named = 0;
        $still = 0;
        $dirty = false;
        $asked = 0;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            $digits = preg_replace('/\D+/', '', $phone);
            $current = trim((string) (isset($person['name']) ? $person['name'] : ''));
            if (! empty($person['name_edited']) || $this->savedDisplayName($digits) !== '') {
                continue;
            }
            $source = isset($person['name_source']) ? (string) $person['name_source'] : '';
            if ($source === 'campay' && $this->isPersonName($current, $digits)) {
                continue;
            }
            if ($asked >= 5) {
                $still++;
                continue;
            }
            $asked++;
            $name = $this->campayPersonName($digits);
            if (! $this->isPersonName($name, $digits)) {
                $still++;
                continue;
            }
            $people[$i]['name'] = $name;
            $people[$i]['name_source'] = 'campay';
            unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
            $this->rememberContact($digits, $name);
            $named++;
            $dirty = true;
        }
        if ($dirty) {
            $this->writeMembers($jid, $people);
        }

        return ['named' => $named, 'still' => $still];
    }

    public function rewriteShortCameroonPhones($jid = null)
    {
        $jid = trim((string) $jid);
        $files = [];
        if (substr($jid, -5) === '@g.us') {
            $path = $this->membersPath($jid);
            if (is_file($path)) {
                $files[$jid] = $path;
            }
        } else {
            foreach ($this->readDirectory() as $id => $row) {
                if (substr((string) $id, -5) !== '@g.us') {
                    continue;
                }
                $path = $this->membersPath($id);
                if (is_file($path)) {
                    $files[(string) $id] = $path;
                }
            }
        }
        $updated = 0;
        foreach ($files as $groupJid => $path) {
            $people = json_decode((string) file_get_contents($path), true);
            if (! is_array($people)) {
                continue;
            }
            $dirty = false;
            foreach ($people as $i => $person) {
                if (! is_array($person)) {
                    continue;
                }
                $phone = isset($person['phone']) ? (string) $person['phone'] : '';
                $completed = $this->cameroonLookupDigits($phone);
                if ($completed === '') {
                    continue;
                }
                $people[$i]['phone'] = $completed;
                unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
                $updated++;
                $dirty = true;
            }
            if ($dirty) {
                $this->writeMembers($groupJid, $people);
            }
        }

        return $updated;
    }

    public function fetchMemberName($jid, $phone)
    {
        $jid = trim((string) $jid);
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (substr($jid, -5) !== '@g.us' || $digits === '') {
            throw new \InvalidArgumentException('Choose a person in this group.');
        }
        $people = $this->readMembers($jid);
        $index = null;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            $row = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
            $tail = strlen($digits) > 9 ? substr($digits, -9) : $digits;
            if ($row === $digits || ($tail !== '' && substr($row, -9) === $tail)) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            throw new \InvalidArgumentException('That number is not in this group.');
        }
        if (! empty($people[$index]['name_edited'])) {
            $kept = trim((string) (isset($people[$index]['name']) ? $people[$index]['name'] : ''));
            if ($this->isPersonName($kept, $digits)) {
                return ['success' => true, 'named' => true, 'kept' => true];
            }
        }
        $completed = $this->cameroonLookupDigits($digits);
        if ($completed !== '') {
            $people[$index]['phone'] = $completed;
            $digits = $completed;
        }
        unset($people[$index]['name_checked'], $people[$index]['name_attempts']);
        $campayName = $this->campayPersonName($digits);
        if ($this->isPersonName($campayName, $digits)) {
            $people[$index]['name'] = $campayName;
            $people[$index]['name_source'] = 'campay';
            unset($people[$index]['name_checked'], $people[$index]['name_attempts']);
            $this->rememberContact($digits, $campayName);
            $this->writeMembers($jid, $people);

            return ['success' => true, 'named' => true];
        }
        $resolved = $this->resolvePersonName($digits, $this->profileNames(false), $this->savedNames());
        if ($resolved === null) {
            $this->writeMembers($jid, $people);

            return ['success' => false, 'busy' => true, 'named' => false];
        }
        if ($this->isPersonName($resolved, $digits)) {
            $people[$index]['name'] = $resolved;
            $people[$index]['name_source'] = 'other';
            $people[$index]['name_checked'] = time();
            unset($people[$index]['name_attempts']);
            $this->rememberContact($digits, $resolved);
            $this->writeMembers($jid, $people);

            return ['success' => true, 'named' => true];
        }
        $people[$index]['name_checked'] = time();
        $people[$index]['name_attempts'] = 0;
        $this->writeMembers($jid, $people);

        return ['success' => true, 'named' => false];
    }

    public function excludeMember($jid, $phone)
    {
        return $this->setMemberExcluded($jid, $phone, true);
    }

    public function includeMember($jid, $phone)
    {
        return $this->setMemberExcluded($jid, $phone, false);
    }

    public function deleteMember($jid, $phone)
    {
        $jid = trim((string) $jid);
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (substr($jid, -5) !== '@g.us' || $digits === '') {
            throw new \InvalidArgumentException('Choose a person in this group.');
        }
        $people = $this->readMembers($jid);
        $kept = [];
        $found = false;
        foreach ($people as $person) {
            if (! is_array($person)) {
                continue;
            }
            if ($this->samePhone(isset($person['phone']) ? $person['phone'] : '', $digits)) {
                $found = true;
                continue;
            }
            $kept[] = $person;
        }
        if (! $found) {
            throw new \InvalidArgumentException('That number is not in this group.');
        }
        $this->rememberRemoved($jid, $digits);
        $this->writeMembers($jid, $kept);
        $saved = $this->readDirectory();
        if (isset($saved[$jid]) && is_array($saved[$jid])) {
            $saved[$jid]['members'] = count($kept);
            $this->writeDirectory($saved);
        }

        return count($kept);
    }

    public function deleteMembers($jid, array $phones)
    {
        $deleted = 0;
        foreach ($phones as $phone) {
            try {
                $this->deleteMember($jid, $phone);
                $deleted++;
            } catch (\InvalidArgumentException $e) {
            }
        }
        if ($deleted < 1) {
            throw new \InvalidArgumentException('Select at least one person in this group.');
        }

        return $deleted;
    }

    /**
     * Add one number to the saved group. A number already listed is left as it is.
     *
     * @return string added|already
     */
    public function addMember($jid, $phone, $name = '')
    {
        $jid = trim((string) $jid);
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 9 && isset($digits[0]) && $digits[0] === '6') {
            $digits = '237'.$digits;
        }
        $name = trim((string) $name);
        if (substr($jid, -5) !== '@g.us' || strlen($digits) < 8) {
            throw new \InvalidArgumentException('Enter a phone number to add to this group.');
        }
        foreach ($this->readMembers($jid) as $person) {
            if (is_array($person) && $this->samePhone(isset($person['phone']) ? $person['phone'] : '', $digits)) {
                return 'already';
            }
        }
        $this->forgetRemoved($jid, $digits);
        $people = $this->readMembers($jid);
        $row = [
            'phone' => $digits,
            'name' => $this->isPersonName($name, $digits) ? $name : '',
            'role' => 'member',
        ];
        if ($row['name'] !== '') {
            $row['name_edited'] = 1;
        }
        $people[] = $row;
        $this->writeMembers($jid, $people);
        $saved = $this->readDirectory();
        if (isset($saved[$jid]) && is_array($saved[$jid])) {
            $saved[$jid]['members'] = count($this->readMembers($jid));
            $this->writeDirectory($saved);
        }

        return 'added';
    }

    public function shouldNotify($jid, $phone)
    {
        $jid = trim((string) $jid);
        if ($this->isRemoved($jid, $phone) || $this->isExcluded($jid, $phone)) {
            return false;
        }

        return true;
    }

    public function skipsGroupBroadcast($jid)
    {
        $jid = trim((string) $jid);
        $removed = $this->removedMap();
        if ($jid !== '' && ! empty($removed[$jid])) {
            return true;
        }
        foreach ($this->membersFor($jid) as $person) {
            if (is_array($person) && ! empty($person['excluded'])) {
                return true;
            }
        }

        return false;
    }

    public function notifiableMembers($jid)
    {
        $out = [];
        $seen = [];
        foreach ($this->membersFor($jid) as $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = trim((string) (isset($person['phone']) ? $person['phone'] : ''));
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) < 8 || isset($seen[$digits]) || ! $this->shouldNotify($jid, $digits)) {
                continue;
            }
            $seen[$digits] = true;
            $name = trim((string) (isset($person['name']) ? $person['name'] : ''));
            $out[] = [
                'phone' => $digits,
                'name' => $this->isPersonName($name, $digits) ? $name : '',
            ];
        }

        return $out;
    }

    public function rowsForGroup($jid)
    {
        $local = app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->groupRows($jid);
        if ($local !== null) {
            return $local;
        }
        $jid = trim((string) $jid);
        $cached = $this->readMembers($jid);
        $saved = $this->readDirectory();
        $savedName = isset($saved[$jid]['name']) ? trim((string) $saved[$jid]['name']) : '';
        if ($cached && $savedName !== '') {
            $this->rememberUse($jid);
            $unique = $this->uniqueContacts($cached);
            if (count($unique) !== count($cached)) {
                $this->writeMembers($jid, $unique);
                $cached = $this->readMembers($jid);
            }
            $rows = [];
            foreach ($cached as $person) {
                $phone = isset($person['phone']) ? $person['phone'] : '';
                if ($this->isRemoved($jid, $phone)) {
                    continue;
                }
                $rows[] = [
                    'group' => $savedName,
                    'phone' => $phone,
                    'name' => isset($person['name']) ? $person['name'] : '',
                    'role' => isset($person['role']) ? $person['role'] : 'member',
                    'excluded' => ! empty($person['excluded']) ? 1 : 0,
                    'whatsapp_id' => '',
                ];
            }
            $named = $this->withRegisteredNames($rows);
            if ($this->namesChanged($cached, $named)) {
                $this->writeMembers($jid, $named);
            }
            $named = $this->creatorsFirst($named);

            return ['success' => true, 'rows' => $named, 'name' => $savedName];
        }
        $profile = app(BeyondWasenderService::class)->groupProfile($jid);
        $name = trim((string) $profile['name']);
        if ($name !== '') {
            $saved = $this->readDirectory();
            $existing = isset($saved[$jid]) && is_array($saved[$jid]) ? $saved[$jid] : [];
            $existing['name'] = $name;
            $existing['members'] = isset($profile['members']) ? (int) $profile['members'] : null;
            $saved[$jid] = $existing;
            $this->writeDirectory($saved);
        }
        if ($name === '') {
            $name = $jid;
        }
        $people = isset($profile['participants']) ? $profile['participants'] : [];
        if (! $people && empty($profile['success'])) {
            return [
                'success' => false,
                'error' => isset($profile['error']) ? $profile['error'] : 'Could not read this group.',
                'rows' => [],
                'name' => $name,
            ];
        }
        $rows = [];
        foreach ($people as $person) {
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            if ($this->isRemoved($jid, $phone)) {
                continue;
            }
            $display = isset($person['name']) ? (string) $person['name'] : '';
            if ($display === '' && $phone !== '') {
                $display = $this->knownName($phone);
            }
            $rows[] = [
                'group' => $name,
                'phone' => $phone,
                'name' => $display,
                'role' => isset($person['role']) ? $person['role'] : 'member',
                'excluded' => 0,
                'whatsapp_id' => isset($person['whatsapp_id']) ? $person['whatsapp_id'] : '',
            ];
        }
        $rows = $this->withRegisteredNames($rows);
        if ($rows && $name !== '' && strpos($name, '@g.us') === false) {
            $this->writeMembers($jid, $rows);
            $this->rememberUse($jid);
        }

        return ['success' => true, 'rows' => $rows, 'name' => $name];
    }

    /**
     * Prefer the name a person saved on their own WhatsApp profile.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function withRegisteredNames(array $rows)
    {
        $map = $this->profileNames(false);
        $others = $this->namesSavedByOthers();
        foreach ($rows as $i => $row) {
            $phone = isset($row['phone']) ? (string) $row['phone'] : '';
            $display = $this->savedDisplayName($phone);
            if ($display !== '') {
                $rows[$i]['name'] = $display;
                continue;
            }
            $current = trim((string) (isset($row['name']) ? $row['name'] : ''));
            if ($this->isPersonName($current, $phone)) {
                continue;
            }
            $registered = $this->registeredWhatsAppName($phone, $map);
            if ($this->isPersonName($registered, $phone)) {
                $rows[$i]['name'] = $registered;
                continue;
            }
            $digits = preg_replace('/\D+/', '', $phone);
            $tail = $digits !== '' ? substr($digits, -9) : '';
            if ($tail !== '' && isset($others[$tail]) && $this->isPersonName($others[$tail], $phone)) {
                $rows[$i]['name'] = $others[$tail];
                continue;
            }
            $known = $this->knownName($phone);
            if ($this->isPersonName($known, $phone)) {
                $rows[$i]['name'] = $known;
            }
        }

        return $rows;
    }

    public function scheduleContactNames($jid)
    {
        if (app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->applies()) {
            return;
        }
        $jid = trim((string) $jid);
        if (substr($jid, -5) !== '@g.us') {
            return;
        }
        if (! \Illuminate\Support\Facades\Cache::add('wa_contact_names_'.$jid, 1, 20)) {
            return;
        }
        \App\Jobs\ResolveWhatsAppContactNamesJob::dispatch($jid)
            ->onConnection('database')
            ->onQueue('whatsapp');
    }

    public function resolveContactNames($jid = null, $limit = 5)
    {
        $jid = trim((string) $jid);
        $files = [];
        if (substr($jid, -5) === '@g.us') {
            $path = $this->membersPath($jid);
            if (is_file($path)) {
                $files[$jid] = $path;
            }
        } else {
            foreach ($this->readDirectory() as $id => $row) {
                if (substr((string) $id, -5) !== '@g.us') {
                    continue;
                }
                $path = $this->membersPath($id);
                if (is_file($path)) {
                    $files[(string) $id] = $path;
                }
            }
        }
        $this->registerResolvedContacts();
        $others = $this->savedNames();
        $map = $this->profileNames(false);
        $used = 0;
        $remaining = 0;
        foreach ($files as $groupJid => $path) {
            $people = json_decode((string) file_get_contents($path), true);
            if (! is_array($people)) {
                continue;
            }
            $dirty = false;
            foreach ($people as $i => $person) {
                if (! is_array($person)) {
                    continue;
                }
                $phone = isset($person['phone']) ? (string) $person['phone'] : '';
                $completed = $this->cameroonLookupDigits($phone);
                if ($completed !== '') {
                    $people[$i]['phone'] = $completed;
                    unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
                    $phone = $completed;
                    $dirty = true;
                }
                $current = trim((string) (isset($person['name']) ? $person['name'] : ''));
                $display = $this->savedDisplayName($phone);
                if (! empty($people[$i]['name_edited'])) {
                    continue;
                }
                if ($display !== '') {
                    if ($current !== $display) {
                        $people[$i]['name'] = $display;
                        $people[$i]['name_edited'] = 1;
                        $dirty = true;
                    }
                    continue;
                }
                $source = isset($people[$i]['name_source']) ? (string) $people[$i]['name_source'] : '';
                $checked = isset($person['name_checked']) ? (int) $person['name_checked'] : 0;
                if ($source === 'campay' && $this->isPersonName($current, $phone)) {
                    continue;
                }
                if ($source === 'other' && $checked && (time() - $checked) < 6 * 3600 && $this->isPersonName($current, $phone)) {
                    continue;
                }
                if ($checked && (time() - $checked) < 30 * 60 && ! $this->isPersonName($current, $phone)) {
                    continue;
                }
                if ($used >= (int) $limit) {
                    $remaining++;
                    continue;
                }
                $used++;
                $campayName = $this->campayPersonName($phone);
                if ($this->isPersonName($campayName, $phone)) {
                    $people[$i]['name'] = $campayName;
                    $people[$i]['name_source'] = 'campay';
                    unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
                    $this->rememberContact($phone, $campayName);
                    $digits = preg_replace('/\D+/', '', $phone);
                    if ($digits !== '') {
                        $map[$digits] = $campayName;
                        if (strlen($digits) > 9) {
                            $map[substr($digits, -9)] = $campayName;
                        }
                        $others[substr($digits, -9)] = $campayName;
                    }
                    $this->othersCache = $others;
                    $dirty = true;
                    usleep(200000);
                    continue;
                }
                if ($this->isPersonName($current, $phone)) {
                    $people[$i]['name_source'] = 'other';
                    $people[$i]['name_checked'] = time();
                    $dirty = true;
                    usleep(200000);
                    continue;
                }
                $resolved = $this->resolvePersonName($phone, $map, $others);
                if ($resolved === null) {
                    $attempts = isset($person['name_attempts']) ? (int) $person['name_attempts'] : 0;
                    $attempts++;
                    $people[$i]['name_attempts'] = $attempts;
                    if ($attempts >= 4) {
                        $people[$i]['name_checked'] = time();
                        $people[$i]['name_attempts'] = 0;
                    }
                    $remaining++;
                    $dirty = true;
                    continue;
                }
                unset($people[$i]['name_attempts']);
                if ($resolved !== '') {
                    $people[$i]['name'] = $resolved;
                    $people[$i]['name_source'] = 'other';
                    $people[$i]['name_checked'] = time();
                    $this->rememberContact($phone, $resolved);
                    $digits = preg_replace('/\D+/', '', $phone);
                    if ($digits !== '') {
                        $map[$digits] = $resolved;
                        if (strlen($digits) > 9) {
                            $map[substr($digits, -9)] = $resolved;
                        }
                        $others[substr($digits, -9)] = $resolved;
                    }
                    $this->othersCache = $others;
                } else {
                    $people[$i]['name_checked'] = time();
                }
                $dirty = true;
                usleep(200000);
            }
            if ($dirty) {
                $this->writeMembers($groupJid, $people);
            }
        }
        if ($map) {
            $this->writeProfileNames($map);
        }
        $this->fillAnnouncementRecipients(null, false);

        return $remaining;
    }

    public function resolveUncheckedGroup($jid, $limit = 5)
    {
        $jid = trim((string) $jid);
        $people = $this->readMembers($jid);
        $dirty = false;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            $name = isset($person['name']) ? (string) $person['name'] : '';
            if ($this->isPersonName($name, $phone)) {
                continue;
            }
            unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
            $dirty = true;
        }
        if ($dirty) {
            $this->writeMembers($jid, $people);
        }
        $remaining = $this->resolveContactNames($jid, $limit);
        $this->fillAnnouncementRecipients(null, true);

        return $remaining;
    }

    public function localPersonName($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        try {
            $booked = app(\App\Services\ContactNameBook::class)->displayName($digits, 0);
            if ($booked !== '') {
                return $booked;
            }
        } catch (\Throwable $e) {
        }
        $display = $this->savedDisplayName($digits);
        if ($display !== '') {
            return $display;
        }
        $fromMap = $this->registeredWhatsAppName($phone, $this->profileNames(false));
        if ($this->isPersonName($fromMap, $digits)) {
            return $fromMap;
        }
        $tail = substr($digits, -9);
        $others = $this->savedNames();
        if ($tail !== '' && isset($others[$tail]) && $this->isPersonName($others[$tail], $digits)) {
            return $others[$tail];
        }
        $known = $this->knownName($phone);
        if ($this->isPersonName($known, $digits)) {
            return $known;
        }

        return '';
    }

    public function nameForPhone($phone, $live = false)
    {
        $local = $this->localPersonName($phone);
        if ($local !== '') {
            return $local;
        }
        if (! $live || $this->recentlyChecked($phone)) {
            return '';
        }
        $resolved = $this->resolvePersonName($phone, $this->profileNames(false), $this->savedNames());
        if (! is_string($resolved) || ! $this->isPersonName($resolved, $phone)) {
            return '';
        }
        $this->storeResolvedName($phone, $resolved);

        return $resolved;
    }

    public function fillAnnouncementRecipients($announcement = null, $live = false)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('wa_announcements')) {
            return 0;
        }
        $query = \App\WaAnnouncement::query()->where('status', '!=', 'deleted')->orderByDesc('updated_at');
        if ($announcement) {
            $query->where('id', $announcement->id);
        } else {
            $query->limit(120);
        }
        $updated = 0;
        $liveBudget = 20;
        foreach ($query->get() as $row) {
            $changed = false;
            foreach (['recipients_json', 'cc_json'] as $field) {
                $people = json_decode((string) $row->{$field}, true);
                if (! is_array($people)) {
                    continue;
                }
                foreach ($people as $i => $person) {
                    if (! is_array($person)) {
                        continue;
                    }
                    $phone = isset($person['phone']) ? (string) $person['phone'] : '';
                    $current = trim((string) (isset($person['name']) ? $person['name'] : ''));
                    if (! empty($person['name_edited']) && $this->isPersonName($current, $phone)) {
                        continue;
                    }
                    if ($this->isPersonName($current, $phone)) {
                        continue;
                    }
                    $label = $this->localPersonName($phone);
                    if ($label === '' && $live && $liveBudget > 0) {
                        $liveBudget--;
                        $label = $this->nameForPhone($phone, true);
                    }
                    if (! $this->isPersonName($label, $phone)) {
                        continue;
                    }
                    $people[$i]['name'] = $label;
                    $people[$i]['wa_name'] = $label;
                    $changed = true;
                }
                if ($changed) {
                    $row->{$field} = json_encode(array_values($people));
                }
            }
            if ($changed) {
                $row->save();
                $updated++;
            }
        }

        return $updated;
    }

    public function contactNameRows($jid)
    {
        $people = $this->readMembers($jid);
        $rows = [];
        foreach ($people as $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = isset($person['phone']) ? (string) $person['phone'] : '';
            $name = trim((string) (isset($person['name']) ? $person['name'] : ''));
            $checked = isset($person['name_checked']) ? (int) $person['name_checked'] : 0;
            $rows[] = [
                'phone' => $phone,
                'name' => $this->isPersonName($name, $phone) ? $name : '',
                'pending' => ! $this->isPersonName($name, $phone) && ! ($checked && (time() - $checked) < 6 * 3600),
            ];
        }

        return $rows;
    }

    protected function directoryPath()
    {
        return storage_path('app/whatsapp-group-directory.json');
    }

    protected function readDirectory()
    {
        $path = $this->directoryPath();
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function writeDirectory(array $saved)
    {
        $path = $this->directoryPath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode($saved));
    }

    protected function membersPath($jid)
    {
        return storage_path('app/whatsapp-group-members/'.md5($jid).'.json');
    }

    protected function readMembers($jid)
    {
        $path = $this->membersPath($jid);
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function membersFor($jid)
    {
        $jid = (string) $jid;
        if (! isset($this->memberCache[$jid])) {
            $this->memberCache[$jid] = $this->readMembers($jid);
        }

        return $this->memberCache[$jid];
    }

    protected function setMemberExcluded($jid, $phone, $excluded)
    {
        $jid = trim((string) $jid);
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (substr($jid, -5) !== '@g.us' || $digits === '') {
            throw new \InvalidArgumentException('Choose a person in this group.');
        }
        $people = $this->readMembers($jid);
        $found = false;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            if (! $this->samePhone(isset($person['phone']) ? $person['phone'] : '', $digits)) {
                continue;
            }
            if ($excluded) {
                $people[$i]['excluded'] = 1;
            } else {
                unset($people[$i]['excluded']);
            }
            $found = true;
        }
        if (! $found) {
            throw new \InvalidArgumentException('That number is not in this group.');
        }
        $this->writeMembers($jid, $people);

        return $excluded ? 'excluded' : 'included';
    }

    protected function samePhone($phone, $digits)
    {
        $row = preg_replace('/\D+/', '', (string) $phone);
        $digits = preg_replace('/\D+/', '', (string) $digits);
        if ($row === '' || $digits === '') {
            return false;
        }
        if ($row === $digits) {
            return true;
        }
        $tail = substr($digits, -9);

        return strlen($row) >= 8 && strlen($digits) >= 8 && $tail !== '' && substr($row, -9) === $tail;
    }

    public function isExcluded($jid, $phone)
    {
        foreach ($this->membersFor($jid) as $person) {
            if (! is_array($person) || empty($person['excluded'])) {
                continue;
            }
            if ($this->samePhone(isset($person['phone']) ? $person['phone'] : '', $phone)) {
                return true;
            }
        }

        return false;
    }

    public function isRemoved($jid, $phone)
    {
        $jid = trim((string) $jid);
        $map = $this->removedMap();
        if ($jid === '' || empty($map[$jid]) || ! is_array($map[$jid])) {
            return false;
        }
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits !== '' && isset($map[$jid][$digits])) {
            return true;
        }
        $tail = strlen($digits) >= 8 ? substr($digits, -9) : '';

        return $tail !== '' && isset($map[$jid][$tail]);
    }

    protected function withoutRemoved($jid, array $contacts)
    {
        $kept = [];
        foreach ($contacts as $person) {
            if (! is_array($person)) {
                continue;
            }
            $phone = isset($person['phone']) ? $person['phone'] : '';
            if ($this->isRemoved($jid, $phone)) {
                continue;
            }
            $kept[] = $person;
        }

        return $kept;
    }

    protected function rememberRemoved($jid, $digits)
    {
        $map = $this->removedMap();
        if (! isset($map[$jid]) || ! is_array($map[$jid])) {
            $map[$jid] = [];
        }
        $map[$jid][$digits] = 1;
        if (strlen($digits) > 9) {
            $map[$jid][substr($digits, -9)] = 1;
        }
        $this->writeRemovedMap($map);
    }

    protected function forgetRemoved($jid, $digits)
    {
        $map = $this->removedMap();
        if (empty($map[$jid]) || ! is_array($map[$jid])) {
            return;
        }
        unset($map[$jid][$digits]);
        if (strlen($digits) > 9) {
            unset($map[$jid][substr($digits, -9)]);
        }
        $this->writeRemovedMap($map);
    }

    protected function writeRemovedMap(array $map)
    {
        $this->removedCache = $map;
        $path = storage_path('app/whatsapp-group-removed.json');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode($map));
    }

    protected function removedMap()
    {
        if ($this->removedCache !== null) {
            return $this->removedCache;
        }
        $path = storage_path('app/whatsapp-group-removed.json');
        if (! is_file($path)) {
            $this->removedCache = [];

            return $this->removedCache;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        $this->removedCache = is_array($decoded) ? $decoded : [];

        return $this->removedCache;
    }

    protected function contactKey($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) >= 9) {
            return substr($digits, -9);
        }

        return $digits;
    }

    protected function creatorsFirst(array $rows)
    {
        $creators = [];
        $rest = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['role']) && $row['role'] === 'creator') {
                $creators[] = $row;
            } else {
                $rest[] = $row;
            }
        }

        return array_merge($creators, $rest);
    }

    protected function uniqueContacts(array $contacts)
    {
        $out = [];
        $index = [];
        foreach ($contacts as $person) {
            if (! is_array($person)) {
                continue;
            }
            $key = $this->contactKey(isset($person['phone']) ? $person['phone'] : '');
            if ($key === '') {
                continue;
            }
            if (! isset($index[$key])) {
                $index[$key] = count($out);
                $out[] = $person;
                continue;
            }
            $kept = $out[$index[$key]];
            if (! empty($person['name_edited']) && empty($kept['name_edited'])) {
                $kept['name'] = isset($person['name']) ? $person['name'] : '';
                $kept['name_edited'] = 1;
            } elseif (trim((string) (isset($kept['name']) ? $kept['name'] : '')) === '' && trim((string) (isset($person['name']) ? $person['name'] : '')) !== '') {
                $kept['name'] = $person['name'];
            }
            if (! empty($person['excluded'])) {
                $kept['excluded'] = 1;
            }
            if ((isset($person['role']) ? $person['role'] : '') === 'creator' || (isset($kept['role']) ? $kept['role'] : '') === 'creator') {
                $kept['role'] = 'creator';
            }
            $keptDigits = preg_replace('/\D+/', '', (string) (isset($kept['phone']) ? $kept['phone'] : ''));
            $nextDigits = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
            if (strlen($nextDigits) > strlen($keptDigits)) {
                $kept['phone'] = $person['phone'];
            }
            $out[$index[$key]] = $kept;
        }

        return array_values($out);
    }

    protected function writeMembers($jid, array $contacts)
    {
        $contacts = $this->uniqueContacts($this->withoutRemoved($jid, $contacts));
        unset($this->memberCache[$jid]);
        $path = $this->membersPath($jid);
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode(array_values($contacts)));
    }

    protected function namesChanged(array $before, array $after)
    {
        foreach ($after as $i => $row) {
            $previous = isset($before[$i]['name']) ? trim((string) $before[$i]['name']) : '';
            $next = isset($row['name']) ? trim((string) $row['name']) : '';
            if ($next !== '' && $next !== $previous) {
                return true;
            }
        }

        return false;
    }

    protected function profileNames($allowRefresh = true)
    {
        $path = storage_path('app/whatsapp-profile-names.json');
        $cached = [];
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $cached = $decoded;
            }
            if (! $allowRefresh || ($cached && (time() - filemtime($path)) < 12 * 3600)) {
                return $cached;
            }
        }
        if (! $allowRefresh) {
            return $cached;
        }
        $listed = app(BeyondWasenderService::class)->listContacts();
        if (empty($listed['success']) || empty($listed['contacts'])) {
            return $cached;
        }
        $map = [];
        foreach ($listed['contacts'] as $contact) {
            $digits = preg_replace('/\D+/', '', (string) (isset($contact['phone']) ? $contact['phone'] : ''));
            $label = trim((string) (isset($contact['wa_name']) ? $contact['wa_name'] : ''));
            if ($label === '') {
                $label = trim((string) (isset($contact['name']) ? $contact['name'] : ''));
            }
            if ($digits === '' || $label === '' || preg_match('/^\d+$/', $label) || strcasecmp($label, $digits) === 0) {
                continue;
            }
            $map[$digits] = $label;
            if (strlen($digits) > 9) {
                $map[substr($digits, -9)] = $label;
            }
        }
        if ($cached) {
            $map = array_merge($cached, $map);
        }
        if ($map) {
            $this->writeProfileNames($map);

            return $map;
        }

        return $cached;
    }

    protected function writeProfileNames(array $map)
    {
        $path = storage_path('app/whatsapp-profile-names.json');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode($map));
    }

    protected function profileMisses()
    {
        $path = storage_path('app/whatsapp-profile-misses.json');
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function writeProfileMisses(array $misses)
    {
        $path = storage_path('app/whatsapp-profile-misses.json');
        file_put_contents($path, json_encode($misses));
    }

    protected function lookupRegisteredName($phone)
    {
        $digits = ltrim(preg_replace('/\D+/', '', (string) $phone), '0');
        if ($digits === '' || ! app(BeyondWasenderService::class)->isConfigured()) {
            return '';
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.'/contacts/'.rawurlencode($digits));
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.config('services.whatsapp.wasender_api_key'),
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 20,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $http >= 400 || ! is_string($body)) {
            return null;
        }
        $decoded = json_decode($body, true);
        $data = is_array($decoded) && isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : (is_array($decoded) ? $decoded : []);
        foreach (['notify', 'pushName', 'pushname', 'verifiedName', 'name'] as $key) {
            $value = trim((string) (isset($data[$key]) ? $data[$key] : ''));
            if ($value !== '' && strcasecmp($value, $digits) !== 0 && ! preg_match('/^\d+$/', $value)) {
                return $value;
            }
        }

        return '';
    }

    protected function resolvePersonName($phone, array $map, array $others)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $completed = $this->cameroonLookupDigits($digits);
        $lookup = $completed !== '' ? $completed : $digits;
        $name = $this->resolveOneNumber($lookup, $map, $others);
        if ($this->isPersonName($name, $lookup) || $completed === '') {
            return $name;
        }
        $record = $this->lookupContactRecord($digits);
        if (is_array($record)) {
            if ($this->isPersonName($record['profile'], $digits)) {
                return $record['profile'];
            }
            if ($this->isPersonName($record['book'], $digits)) {
                return $record['book'];
            }
        }

        return $name === null && $record === null ? null : $name;
    }

    /**
     * WhatsApp sometimes drops the leading 6 from a Cameroon mobile.
     * 23778617129 is stored and resolved as 237678617129.
     */
    protected function cameroonLookupDigits($digits)
    {
        $digits = preg_replace('/\D+/', '', (string) $digits);
        if (strpos($digits, '237') !== 0) {
            return '';
        }
        $national = substr($digits, 3);
        if ($national === '' || strlen($national) >= 9 || $national[0] === '6') {
            return '';
        }

        return '2376'.$national;
    }

    protected function resolveOneNumber($digits, array $map, array $others)
    {
        $campayName = $this->campayPersonName($digits);
        if ($this->isPersonName($campayName, $digits)) {
            return $campayName;
        }
        $fromMap = $this->registeredWhatsAppName($digits, $map);
        if ($this->isPersonName($fromMap, $digits)) {
            return $fromMap;
        }
        $record = $this->lookupContactRecord($digits);
        if (is_array($record)) {
            if ($this->isPersonName($record['profile'], $digits)) {
                return $record['profile'];
            }
            if ($this->isPersonName($record['book'], $digits)) {
                return $record['book'];
            }
        }
        $tail = $digits !== '' ? substr($digits, -9) : '';
        if ($tail !== '' && isset($others[$tail]) && $this->isPersonName($others[$tail], $digits)) {
            return $others[$tail];
        }
        $known = $this->knownName($digits);
        if ($this->isPersonName($known, $digits)) {
            return $known;
        }
        $savedOnPhone = $this->uniqueAddressBookName($digits);
        if ($this->isPersonName($savedOnPhone, $digits)) {
            return $savedOnPhone;
        }
        if (! $this->isCameroon($digits)) {
            return $record === null ? null : '';
        }

        return $record === null ? null : '';
    }

    protected function campayPersonName($digits)
    {
        try {
            $hit = app(\App\Services\MobileMoneyHolderService::class)->lookup($digits, false, true);
        } catch (\Throwable $e) {
            return null;
        }
        if (! is_array($hit) || (isset($hit['source']) ? (string) $hit['source'] : '') !== 'campay') {
            return '';
        }

        return isset($hit['name']) ? trim((string) $hit['name']) : '';
    }

    protected function recentlyChecked($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $tail = strlen($digits) >= 8 ? substr($digits, -9) : '';
        if ($digits === '') {
            return false;
        }
        $paths = glob(storage_path('app/whatsapp-group-members/*.json'));
        if (! is_array($paths)) {
            return false;
        }
        $saw = false;
        foreach ($paths as $path) {
            $people = json_decode((string) file_get_contents($path), true);
            if (! is_array($people)) {
                continue;
            }
            foreach ($people as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $rowPhone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
                if ($rowPhone !== $digits && ($tail === '' || substr($rowPhone, -9) !== $tail)) {
                    continue;
                }
                $saw = true;
                $checked = isset($person['name_checked']) ? (int) $person['name_checked'] : 0;
                if (! $checked || (time() - $checked) >= 6 * 3600) {
                    return false;
                }
            }
        }

        return $saw;
    }

    protected function savedNames()
    {
        if ($this->othersCache === null) {
            $this->othersCache = $this->namesSavedByOthers();
        }

        return $this->othersCache;
    }

    protected function storeResolvedName($phone, $name)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $name = trim((string) $name);
        if ($digits === '' || ! $this->isPersonName($name, $digits)) {
            return;
        }
        $tail = substr($digits, -9);
        $paths = glob(storage_path('app/whatsapp-group-members/*.json'));
        if (is_array($paths)) {
            foreach ($paths as $path) {
                $people = json_decode((string) file_get_contents($path), true);
                if (! is_array($people)) {
                    continue;
                }
                $dirty = false;
                foreach ($people as $i => $person) {
                    if (! is_array($person)) {
                        continue;
                    }
                    $rowPhone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
                    if ($rowPhone !== $digits && ($tail === '' || substr($rowPhone, -9) !== $tail)) {
                        continue;
                    }
                    if ($this->isPersonName(isset($person['name']) ? $person['name'] : '', $rowPhone)) {
                        continue;
                    }
                    $people[$i]['name'] = $name;
                    unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
                    $dirty = true;
                }
                if ($dirty) {
                    file_put_contents($path, json_encode(array_values($people)));
                }
            }
        }
        $map = $this->profileNames(false);
        $map[$digits] = $name;
        if ($tail !== '') {
            $map[$tail] = $name;
        }
        $this->writeProfileNames($map);
        $this->rememberContact($phone, $name);
        $others = $this->savedNames();
        if ($tail !== '') {
            $others[$tail] = $name;
            $this->othersCache = $others;
        }
    }

    protected function uniqueAddressBookName($digits)
    {
        $digits = preg_replace('/\D+/', '', (string) $digits);
        $tail = strlen($digits) >= 8 ? substr($digits, -8) : '';
        if ($tail === '') {
            return '';
        }
        if ($this->contactList === null) {
            $listed = app(BeyondWasenderService::class)->listContacts();
            $this->contactList = (isset($listed['contacts']) && is_array($listed['contacts'])) ? $listed['contacts'] : [];
        }
        $exact = [];
        $suffix = [];
        foreach ($this->contactList as $contact) {
            if (! is_array($contact)) {
                continue;
            }
            $phone = preg_replace('/\D+/', '', (string) (isset($contact['phone']) ? $contact['phone'] : ''));
            $label = trim((string) (isset($contact['wa_name']) ? $contact['wa_name'] : ''));
            if (! $this->isPersonName($label, $phone)) {
                $label = trim((string) (isset($contact['name']) ? $contact['name'] : ''));
            }
            if (! $this->isPersonName($label, $phone)) {
                continue;
            }
            if ($phone === $digits) {
                $exact[$label] = true;
            } elseif (substr($phone, -8) === $tail) {
                $suffix[$label] = true;
            }
        }
        if (count($exact) === 1) {
            return (string) array_keys($exact)[0];
        }
        if (! $exact && count($suffix) === 1) {
            return (string) array_keys($suffix)[0];
        }

        return '';
    }

    protected function lookupContactRecord($phone)
    {
        $digits = ltrim(preg_replace('/\D+/', '', (string) $phone), '0');
        if ($digits === '' || ! app(BeyondWasenderService::class)->isConfigured()) {
            return ['profile' => '', 'book' => ''];
        }
        $base = rtrim(config('services.whatsapp.wasender_base_url', 'https://wasenderapi.com/api'), '/');
        $ch = curl_init($base.'/contacts/'.rawurlencode($digits));
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.config('services.whatsapp.wasender_api_key'),
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 15,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $http >= 400 || ! is_string($body)) {
            return null;
        }
        $decoded = json_decode($body, true);
        $data = is_array($decoded) && isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : [];
        $profile = '';
        foreach (['notify', 'pushName', 'pushname', 'verifiedName'] as $key) {
            $value = trim((string) (isset($data[$key]) ? $data[$key] : ''));
            if ($this->isPersonName($value, $digits)) {
                $profile = $value;
                break;
            }
        }
        $book = trim((string) (isset($data['name']) ? $data['name'] : ''));

        return [
            'profile' => $profile,
            'book' => $this->isPersonName($book, $digits) ? $book : '',
        ];
    }

    protected function namesSavedByOthers()
    {
        $map = [];
        $paths = glob(storage_path('app/whatsapp-group-members/*.json'));
        if (! is_array($paths)) {
            return $map;
        }
        foreach ($paths as $path) {
            $people = json_decode((string) file_get_contents($path), true);
            if (! is_array($people)) {
                continue;
            }
            foreach ($people as $person) {
                if (! is_array($person)) {
                    continue;
                }
                $phone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
                $name = trim((string) (isset($person['name']) ? $person['name'] : ''));
                if (! $this->isPersonName($name, $phone)) {
                    continue;
                }
                $tail = substr($phone, -9);
                if ($tail !== '' && ! isset($map[$tail])) {
                    $map[$tail] = $name;
                }
            }
        }

        return $map;
    }

    protected function isPersonName($name, $phone = '')
    {
        $name = trim((string) $name);
        if ($name === '' || preg_match('/^\d+$/', $name) || preg_match('/^\+?\d{8,}$/', $name)) {
            return false;
        }
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits !== '' && strcasecmp($name, $digits) === 0) {
            return false;
        }
        $upper = strtoupper($name);

        return ! in_array($upper, ['N/A', 'NA', 'NAN', 'NULL', 'NONE', 'NO WHATSAPP NAME', 'NO NAME'], true);
    }

    protected function isCameroon($digits)
    {
        $digits = preg_replace('/\D+/', '', (string) $digits);
        if (strpos($digits, '237') === 0 && strlen($digits) >= 11) {
            return true;
        }

        return strlen($digits) === 9 && isset($digits[0]) && $digits[0] === '6';
    }

    protected function registeredWhatsAppName($phone, array $map)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (isset($map[$digits]) && ! preg_match('/^\d+$/', (string) $map[$digits])) {
            return (string) $map[$digits];
        }
        $tail = substr($digits, -9);
        if ($tail !== '' && isset($map[$tail]) && ! preg_match('/^\d+$/', (string) $map[$tail])) {
            return (string) $map[$tail];
        }

        return '';
    }

    public function registerResolvedContacts($force = false)
    {
        if (! Schema::hasTable('whatsapp_contacts')) {
            return 0;
        }
        if (! $force && ! \Illuminate\Support\Facades\Cache::add('wa_contacts_registered', 1, 6 * 3600)) {
            return 0;
        }
        $saved = 0;
        $paths = glob(storage_path('app/whatsapp-group-members/*.json'));
        if (is_array($paths)) {
            foreach ($paths as $path) {
                $people = json_decode((string) file_get_contents($path), true);
                if (! is_array($people)) {
                    continue;
                }
                foreach ($people as $person) {
                    if (! is_array($person)) {
                        continue;
                    }
                    $phone = isset($person['phone']) ? (string) $person['phone'] : '';
                    $name = isset($person['name']) ? (string) $person['name'] : '';
                    if ($this->rememberContact($phone, $name)) {
                        $saved++;
                    }
                }
            }
        }
        foreach ($this->profileNames(false) as $phone => $name) {
            if ($this->rememberContact($phone, $name)) {
                $saved++;
            }
        }

        return $saved;
    }

    public function savedDisplayName($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        $saved = $this->readDisplayEdits();
        if (isset($saved[$digits]) && $this->isPersonName($saved[$digits], $digits)) {
            return $saved[$digits];
        }
        $tail = substr($digits, -9);
        if ($tail !== '' && isset($saved[$tail]) && $this->isPersonName($saved[$tail], $digits)) {
            return $saved[$tail];
        }

        return '';
    }

    public function saveDisplayName($jid, $phone, $name)
    {
        $jid = trim((string) $jid);
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $name = trim((string) $name);
        if (substr($jid, -5) !== '@g.us') {
            throw new \InvalidArgumentException('Choose a WhatsApp group.');
        }
        if ($digits === '' || ! $this->isPersonName($name, $digits)) {
            throw new \InvalidArgumentException('Enter the name this number should show. A phone number cannot be the display name.');
        }
        $people = $this->readMembers($jid);
        $found = false;
        foreach ($people as $i => $person) {
            if (! is_array($person)) {
                continue;
            }
            $rowPhone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
            $tail = substr($digits, -9);
            if ($rowPhone !== $digits && ($tail === '' || substr($rowPhone, -9) !== $tail)) {
                continue;
            }
            $people[$i]['name'] = $name;
            $people[$i]['name_edited'] = 1;
            unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
            $found = true;
        }
        if (! $found) {
            throw new \InvalidArgumentException('That number is not in this group.');
        }
        $this->writeMembers($jid, $people);
        $this->storeDisplayEdit($digits, $name);
        $this->applyDisplayToMemberFiles($digits, $name);
        $this->rememberContact($digits, $name, true);
        $this->applyDisplayToAnnouncements($digits, $name);

        return $name;
    }

    public function rememberContact($phone, $name, $force = false)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $name = trim((string) $name);
        if ($digits === '' || ! $this->isPersonName($name, $digits) || ! Schema::hasTable('whatsapp_contacts')) {
            return false;
        }
        try {
            $locked = app(\App\Services\ContactNameBook::class)->lockedName($phone, 0);
            if ($locked !== '') {
                $name = $locked;
                $force = true;
            }
        } catch (\Throwable $e) {
        }
        $map = $this->contactNameMap();
        if (! $force && isset($map[$digits]) && $this->isPersonName($map[$digits], $digits)) {
            return false;
        }
        $contact = WhatsAppContact::where('normalized_phone', $digits)->first();
        if (! $contact) {
            $contact = new WhatsAppContact();
            $contact->normalized_phone = $digits;
            $contact->display_phone = '+'.$digits;
        }
        $existing = trim((string) $contact->wa_name);
        if (! $force && $this->isPersonName($existing, $digits)) {
            $this->contactNames[$digits] = $existing;
            if (strlen($digits) > 9) {
                $this->contactNames[substr($digits, -9)] = $existing;
            }

            return false;
        }
        $contact->wa_name = $name;
        if (trim((string) $contact->display_phone) === '') {
            $contact->display_phone = '+'.$digits;
        }
        $contact->save();
        $this->contactNames[$digits] = $name;
        if (strlen($digits) > 9) {
            $this->contactNames[substr($digits, -9)] = $name;
        }

        return true;
    }

    protected function contactNameMap()
    {
        if ($this->contactNames !== null) {
            return $this->contactNames;
        }
        $this->contactNames = [];
        if (! Schema::hasTable('whatsapp_contacts')) {
            return $this->contactNames;
        }
        $rows = WhatsAppContact::query()->get(['normalized_phone', 'wa_name']);
        foreach ($rows as $row) {
            $digits = preg_replace('/\D+/', '', (string) $row->normalized_phone);
            $name = trim((string) $row->wa_name);
            if ($digits === '' || ! $this->isPersonName($name, $digits)) {
                continue;
            }
            $this->contactNames[$digits] = $name;
            if (strlen($digits) > 9) {
                $this->contactNames[substr($digits, -9)] = $name;
            }
        }

        return $this->contactNames;
    }

    protected function knownName($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        $map = $this->contactNameMap();
        if (isset($map[$digits]) && $this->isPersonName($map[$digits], $digits)) {
            return $map[$digits];
        }
        $tail = substr($digits, -9);
        if ($tail !== '' && isset($map[$tail]) && $this->isPersonName($map[$tail], $digits)) {
            return $map[$tail];
        }
        if (Schema::hasTable('whatsapp_group_participants')) {
            $saved = WhatsAppGroupParticipant::where('phone', $digits)->whereNotNull('display_name')->first();
            if ($saved && $this->isPersonName($saved->display_name, $digits)) {
                $name = trim((string) $saved->display_name);
                $this->rememberContact($digits, $name);

                return $name;
            }
        }

        return '';
    }

    protected function displayEditsPath()
    {
        return storage_path('app/whatsapp-display-names.json');
    }

    protected function readDisplayEdits()
    {
        $path = $this->displayEditsPath();
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function storeDisplayEdit($digits, $name)
    {
        $saved = $this->readDisplayEdits();
        $saved[$digits] = $name;
        if (strlen($digits) > 9) {
            $saved[substr($digits, -9)] = $name;
        }
        $path = $this->displayEditsPath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, json_encode($saved));
    }

    protected function applyDisplayToMemberFiles($digits, $name)
    {
        $tail = substr($digits, -9);
        $paths = glob(storage_path('app/whatsapp-group-members/*.json'));
        if (! is_array($paths)) {
            return;
        }
        foreach ($paths as $path) {
            $people = json_decode((string) file_get_contents($path), true);
            if (! is_array($people)) {
                continue;
            }
            $dirty = false;
            foreach ($people as $i => $person) {
                if (! is_array($person)) {
                    continue;
                }
                $rowPhone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
                if ($rowPhone !== $digits && ($tail === '' || substr($rowPhone, -9) !== $tail)) {
                    continue;
                }
                $people[$i]['name'] = $name;
                $people[$i]['name_edited'] = 1;
                unset($people[$i]['name_checked'], $people[$i]['name_attempts']);
                $dirty = true;
            }
            if ($dirty) {
                file_put_contents($path, json_encode(array_values($people)));
            }
        }
    }

    protected function applyDisplayToAnnouncements($digits, $name)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('wa_announcements')) {
            return;
        }
        $tail = substr($digits, -9);
        $rows = \App\WaAnnouncement::query()->where('status', '!=', 'deleted')->orderByDesc('id')->limit(200)->get();
        foreach ($rows as $row) {
            $changed = false;
            foreach (['recipients_json', 'cc_json'] as $field) {
                $people = json_decode((string) $row->{$field}, true);
                if (! is_array($people)) {
                    continue;
                }
                foreach ($people as $i => $person) {
                    if (! is_array($person)) {
                        continue;
                    }
                    $rowPhone = preg_replace('/\D+/', '', (string) (isset($person['phone']) ? $person['phone'] : ''));
                    if ($rowPhone !== $digits && ($tail === '' || substr($rowPhone, -9) !== $tail)) {
                        continue;
                    }
                    $people[$i]['name'] = $name;
                    $people[$i]['wa_name'] = $name;
                    $people[$i]['name_edited'] = true;
                    $changed = true;
                }
                if ($changed) {
                    $row->{$field} = json_encode(array_values($people));
                }
            }
            if ($changed) {
                $row->save();
            }
        }
    }
}
