<?php

namespace App\Services;

use App\Support\AnnouncementPersonalization;
use App\Support\CameroonPhone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContactNameBook
{
    public function scope($sessionId = null)
    {
        $tenant = 0;
        try {
            $id = app(\App\Services\Cloud\CloudTenantContext::class)->id();
            $tenant = $id ? (int) $id : 0;
        } catch (\Throwable $e) {
            $tenant = 0;
        }
        if ($sessionId === null) {
            $sessionId = 0;
            if (Auth::check()) {
                try {
                    $session = app(\App\Services\Mai\PersonalHub::class)->ensure(Auth::user());
                    if ($session && (\App\Support\MaiHost::is(request()) || ! \App\Services\Mai\MaiBusinessLine::is(Auth::user()->phone))) {
                        $sessionId = (int) $session->id;
                    }
                } catch (\Throwable $e) {
                    $sessionId = 0;
                }
            }
        }

        return [(int) $tenant, (int) $sessionId];
    }

    public function displayName($phone, $sessionId = null)
    {
        $row = $this->row($phone, $sessionId);
        $digits = CameroonPhone::digits($phone);
        if ($row && ! empty($row->name_locked) && $this->usable($row->manual_name, $digits) !== '') {
            return $this->usable($row->manual_name, $digits);
        }
        $campay = $row ? $this->usable($row->campay_name, $digits) : '';
        if ($campay === '') {
            $campay = $this->cachedCampayName($digits);
        }
        if ($campay !== '') {
            return $campay;
        }
        $saved = $row ? $this->usable($row->saved_name, $digits) : '';
        if ($saved === '') {
            $saved = $this->phoneSavedName($digits, $sessionId);
        }
        if ($saved !== '') {
            return $saved;
        }
        $wa = $row ? $this->usable($row->wa_name, $digits) : '';
        if ($wa === '') {
            $wa = $this->whatsappName($digits);
        }

        return $wa;
    }

    public function saveManual($phone, $name, $sessionId = null)
    {
        $digits = CameroonPhone::digits($phone);
        $name = trim((string) $name);
        if ($digits === '' || $name === '' || preg_match('/^\+?[\d\s\-()]+$/', $name)) {
            throw new \InvalidArgumentException('Enter the name this number should show.');
        }
        $row = $this->touch($digits, $sessionId);
        $row->manual_name = substr($name, 0, 191);
        $row->name_locked = 1;
        $row->save();
        $this->applyLockedName($digits, $name, $sessionId);

        return $row;
    }

    public function phonesMatching($term, $sessionId = null)
    {
        $term = strtolower(trim((string) $term));
        if ($term === '' || ! Schema::hasTable('account_contact_names')) {
            return [];
        }
        list($tenant, $session) = $this->scope($sessionId);
        $phones = [];
        $query = DB::table('account_contact_names')->where('mai_session_id', $session)->where('name_locked', 1);
        if ($tenant) {
            $query->where(function ($inner) use ($tenant) {
                $inner->where('cloud_tenant_id', $tenant)->orWhere('cloud_tenant_id', 0);
            });
        }
        foreach ($query->get(['phone', 'manual_name']) as $row) {
            $name = strtolower(trim((string) $row->manual_name));
            if ($name === '' || strpos($name, $term) === false) {
                continue;
            }
            $digits = CameroonPhone::digits($row->phone);
            if ($digits !== '') {
                $phones[$digits] = $digits;
            }
        }

        return array_values($phones);
    }

    public function setExcluded($phone, $excluded, $sessionId = null)
    {
        $digits = CameroonPhone::digits($phone);
        if ($digits === '') {
            return null;
        }
        $row = $this->touch($digits, $sessionId);
        $row->excluded = $excluded ? 1 : 0;
        $row->save();

        return $row;
    }

    public function isExcluded($phone, $sessionId = null)
    {
        $row = $this->row($phone, $sessionId);

        return $row && ! empty($row->excluded);
    }

    public function excludedPhones($sessionId = null)
    {
        if (! Schema::hasTable('account_contact_names')) {
            return [];
        }
        list($tenant, $session) = $this->scope($sessionId);
        $out = [];
        foreach (DB::table('account_contact_names')->where('cloud_tenant_id', $tenant)->where('mai_session_id', $session)->where('excluded', 1)->pluck('phone') as $phone) {
            $out[CameroonPhone::digits($phone)] = true;
        }

        return $out;
    }

    public function directory($search = '', $sessionId = null, $page = 1, $perPage = 80, $groupJid = '', $nameFilter = '')
    {
        $people = $this->collect($sessionId, $groupJid);
        $nameFilter = trim((string) $nameFilter);
        if ($nameFilter === 'named' || $nameFilter === 'unnamed') {
            $people = array_values(array_filter($people, function ($row) use ($nameFilter) {
                $named = $this->hasPersonName($row);

                return $nameFilter === 'named' ? $named : ! $named;
            }));
        }
        $term = strtolower(trim((string) $search));
        if ($term !== '') {
            $people = array_values(array_filter($people, function ($row) use ($term) {
                return strpos(strtolower($row['name'].' '.$row['phone'].' '.$row['saved_name'].' '.$row['wa_name'].' '.$row['campay_name']), $term) !== false;
            }));
        }
        usort($people, function ($a, $b) {
            $namedA = $this->hasPersonName($a) ? 0 : 1;
            $namedB = $this->hasPersonName($b) ? 0 : 1;
            if ($namedA !== $namedB) {
                return $namedA - $namedB;
            }

            return strcasecmp($a['name'], $b['name']);
        });
        $total = count($people);
        $page = max(1, (int) $page);
        $groupJid = trim((string) $groupJid);
        $perPage = $groupJid !== '' ? max(20, min(1024, max((int) $perPage, $total))) : max(20, min(200, (int) $perPage));
        $slice = array_slice($people, ($page - 1) * $perPage, $perPage);

        return [
            'rows' => $slice,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / max(1, $perPage))),
        ];
    }

    public function groups($sessionId = null)
    {
        list($tenant, $session) = $this->scope($sessionId);
        if ($session) {
            $row = \App\Mai\MaiSession::find($session);
            $groups = $row ? app(\App\Services\Mai\PersonalHub::class)->groups($row) : [];

            return $this->uniqueListedGroups($groups, $session);
        }

        try {
            $groups = app(\App\Services\WhatsApp\GroupContactExportService::class)->announcementGroups();
        } catch (\Throwable $e) {
            $groups = [];
        }

        return $this->uniqueListedGroups($groups, 0);
    }

    public function uniqueListedGroups(array $groups, $sessionId = null)
    {
        $rows = [];
        $seenJid = [];
        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }
            $jid = trim((string) (isset($group['jid']) ? $group['jid'] : ''));
            if ($jid === '' || isset($seenJid[$jid])) {
                continue;
            }
            $seenJid[$jid] = true;
            $phones = array_keys($this->groupPhoneMap($jid, $sessionId));
            sort($phones);
            $rows[] = [
                'group' => $group,
                'name' => strtolower(preg_replace('/\s+/', ' ', trim((string) (isset($group['name']) ? $group['name'] : '')))),
                'phones' => $phones,
                'fingerprint' => implode(',', $phones),
            ];
        }
        $kept = [];
        $seenCopy = [];
        foreach ($rows as $i => $row) {
            $drop = false;
            if ($row['name'] !== '' && $row['fingerprint'] !== '') {
                $copy = $row['name'].'|'.$row['fingerprint'];
                if (isset($seenCopy[$copy])) {
                    $drop = true;
                } else {
                    $seenCopy[$copy] = true;
                }
            }
            if (! $drop && $row['name'] !== '') {
                foreach ($rows as $j => $other) {
                    if ($i === $j || $other['name'] !== $row['name']) {
                        continue;
                    }
                    $subset = $row['phones'] && $other['phones'] && count($other['phones']) > count($row['phones']) && ! array_diff($row['phones'], $other['phones']);
                    $placeholder = $this->placeholderGroupName($row['name']) && count($other['phones']) > count($row['phones']);
                    $sameSizeLater = $this->placeholderGroupName($row['name']) && count($other['phones']) === count($row['phones']) && $j < $i;
                    if ($subset || $placeholder || $sameSizeLater) {
                        $drop = true;
                        break;
                    }
                }
            }
            if (! $drop) {
                $kept[] = $row['group'];
            }
        }

        return $kept;
    }

    protected function placeholderGroupName($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return true;
        }

        return preg_replace('/[\s\.\,\;\:\-\_\*\#\/\\\\]+/', '', $name) === '';
    }

    public function campayName($phone, $sessionId = null)
    {
        $digits = CameroonPhone::digits($phone);
        $row = $this->row($phone, $sessionId);
        $campay = $row ? $this->usable($row->campay_name, $digits) : '';
        if ($campay === '') {
            $campay = $this->cachedCampayName($digits);
        }

        return $campay;
    }

    public function saveMany(array $names, $sessionId = null)
    {
        $saved = 0;
        foreach ($names as $phone => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $current = $this->displayName($phone, $sessionId);
            if ($current !== '' && strcasecmp($current, $name) === 0) {
                continue;
            }
            try {
                $this->saveManual($phone, $name, $sessionId);
                $saved++;
            } catch (\InvalidArgumentException $e) {
            }
        }

        return $saved;
    }

    public function removeMany(array $phones, $sessionId = null, $groupJid = '')
    {
        $removed = 0;
        $groupJid = trim((string) $groupJid);
        list($tenant, $session) = $this->scope($sessionId);
        foreach ($phones as $phone) {
            $digits = CameroonPhone::digits($phone);
            if ($digits === '') {
                continue;
            }
            $row = $this->touch($digits, $sessionId);
            if (Schema::hasColumn('account_contact_names', 'removed')) {
                $row->removed = 1;
                $row->save();
            }
            $removed++;
        }
        if ($groupJid !== '' && $phones && (int) $session === 0) {
            try {
                app(\App\Services\WhatsApp\GroupContactExportService::class)->deleteMembers($groupJid, $phones);
            } catch (\Throwable $e) {
            }
        }

        return $removed;
    }

    public function resolveGroup($groupJid, $sessionId = null)
    {
        $groupJid = trim((string) $groupJid);
        if (substr($groupJid, -5) !== '@g.us') {
            throw new \InvalidArgumentException('Choose a WhatsApp group.');
        }
        $members = $this->groupMembers($groupJid, $sessionId);
        $holder = app(\App\Services\MobileMoneyHolderService::class);
        $cached = 0;
        $resolved = 0;
        $fresh = 0;
        foreach ($members as $member) {
            $phone = CameroonPhone::digits(isset($member['phone']) ? $member['phone'] : '');
            if ($phone === '') {
                continue;
            }
            $existing = $this->cachedCampayName($phone);
            if ($existing !== '') {
                $this->rememberCampay($phone, $existing, $sessionId);
                $cached++;
                continue;
            }
            if ($fresh >= 40) {
                continue;
            }
            $hit = $holder->lookup($phone, false, true);
            $fresh++;
            $name = is_array($hit) && ! empty($hit['name']) ? trim((string) $hit['name']) : '';
            if ($name === '' || (isset($hit['source']) && $hit['source'] === 'local')) {
                continue;
            }
            $this->rememberCampay($phone, $name, $sessionId);
            $resolved++;
        }

        return [
            'members' => count($members),
            'cached' => $cached,
            'resolved' => $resolved,
            'lookups' => $fresh,
        ];
    }

    public function rememberCampay($phone, $name, $sessionId = null)
    {
        $digits = CameroonPhone::digits($phone);
        $name = trim((string) $name);
        if ($digits === '' || $name === '' || ! Schema::hasTable('account_contact_names')) {
            return;
        }
        $row = $this->touch($digits, $sessionId);
        $row->campay_name = substr($name, 0, 191);
        $row->save();
    }

    public function rememberSynced($phone, $saved, $wa, $sessionId = null, $source = '')
    {
        $digits = CameroonPhone::digits($phone);
        if ($digits === '' || ! Schema::hasTable('account_contact_names')) {
            return;
        }
        $row = $this->touch($digits, $sessionId);
        if ($this->usable($saved, $digits) !== '') {
            $row->saved_name = substr(trim((string) $saved), 0, 191);
        }
        if ($this->usable($wa, $digits) !== '') {
            $row->wa_name = substr(trim((string) $wa), 0, 191);
        }
        $campay = $this->cachedCampayName($digits);
        if ($campay !== '') {
            $row->campay_name = substr($campay, 0, 191);
        }
        if ($source !== '') {
            $row->source = substr($source, 0, 40);
        }
        $row->save();
    }

    public function lockedName($phone, $sessionId = null)
    {
        $row = $this->row($phone, $sessionId);
        if (! $row || empty($row->name_locked)) {
            return '';
        }

        return $this->usable($row->manual_name, CameroonPhone::digits($phone));
    }

    protected function collect($sessionId = null, $groupJid = '')
    {
        list($tenant, $session) = $this->scope($sessionId);
        $groupJid = trim((string) $groupJid);
        $groupPhones = $groupJid !== '' ? $this->groupPhoneMap($groupJid, $sessionId) : null;
        $byPhone = [];
        $add = function ($phone, $saved, $wa, $source) use (&$byPhone, $session) {
            $digits = CameroonPhone::digits($phone);
            if ($digits === '' || strlen($digits) < 8) {
                return;
            }
            if (! isset($byPhone[$digits])) {
                $byPhone[$digits] = [
                    'phone' => $digits,
                    'saved_name' => '',
                    'wa_name' => '',
                    'campay_name' => '',
                    'manual_name' => '',
                    'locked' => false,
                    'excluded' => false,
                    'removed' => false,
                    'source' => $source,
                    'name' => '',
                ];
            }
            if ($this->usable($saved, $digits) !== '' && $byPhone[$digits]['saved_name'] === '') {
                $byPhone[$digits]['saved_name'] = trim((string) $saved);
            }
            if ($this->usable($wa, $digits) !== '' && $byPhone[$digits]['wa_name'] === '') {
                $byPhone[$digits]['wa_name'] = trim((string) $wa);
            }
            if ($source !== '' && $byPhone[$digits]['source'] === '') {
                $byPhone[$digits]['source'] = $source;
            }
        };

        if (Schema::hasTable('whatsapp_contacts')) {
            $query = DB::table('whatsapp_contacts');
            if ($tenant && Schema::hasColumn('whatsapp_contacts', 'cloud_tenant_id')) {
                $query->where('cloud_tenant_id', $tenant);
            }
            foreach ($query->orderBy('id')->limit(12000)->get() as $contact) {
                $add($contact->normalized_phone, '', $contact->wa_name, 'WhatsApp');
            }
        }
        if ($session && Schema::hasTable('mai_peers')) {
            foreach (DB::table('mai_peers')->where('mai_session_id', $session)->limit(12000)->get() as $peer) {
                $add($peer->phone_digits, $peer->saved_name, $peer->profile_name, 'WhatsApp');
            }
        }
        if ($session === 0 && Schema::hasTable('whatsapp_group_participants')) {
            $phoneCol = Schema::hasColumn('whatsapp_group_participants', 'phone') ? 'phone' : (Schema::hasColumn('whatsapp_group_participants', 'phone_digits') ? 'phone_digits' : '');
            if ($phoneCol !== '') {
                foreach (DB::table('whatsapp_group_participants')->limit(12000)->get() as $member) {
                    $saved = isset($member->saved_name) ? $member->saved_name : '';
                    $wa = isset($member->display_name) ? $member->display_name : (isset($member->wa_name) ? $member->wa_name : '');
                    $add($member->{$phoneCol}, $saved, $wa, 'Group');
                }
            }
        }
        if (Schema::hasTable('whatsapp_conversations') && Schema::hasTable('whatsapp_contacts')) {
            $query = DB::table('whatsapp_conversations')
                ->join('whatsapp_contacts', 'whatsapp_contacts.id', '=', 'whatsapp_conversations.contact_id');
            if ($tenant && Schema::hasColumn('whatsapp_contacts', 'cloud_tenant_id')) {
                $query->where('whatsapp_contacts.cloud_tenant_id', $tenant);
            }
            if ($session && Schema::hasColumn('whatsapp_conversations', 'mai_session_id')) {
                $query->where('whatsapp_conversations.mai_session_id', $session);
            } elseif ($session) {
                $query->whereRaw('1 = 0');
            }
            foreach ($query->limit(8000)->get(['whatsapp_contacts.normalized_phone', 'whatsapp_contacts.wa_name']) as $row) {
                $add($row->normalized_phone, '', $row->wa_name, 'Conversation');
            }
        }
        foreach ($this->campayHits() as $phone => $name) {
            $digits = CameroonPhone::digits($phone);
            if (isset($byPhone[$digits])) {
                $byPhone[$digits]['campay_name'] = $name;
            }
        }
        if (is_array($groupPhones)) {
            foreach ($groupPhones as $digits => $member) {
                $add($digits, isset($member['saved']) ? $member['saved'] : '', isset($member['wa']) ? $member['wa'] : '', 'Group');
            }
        }
        if (Schema::hasTable('account_contact_names')) {
            foreach (DB::table('account_contact_names')->where('cloud_tenant_id', $tenant)->where('mai_session_id', $session)->get() as $row) {
                $digits = CameroonPhone::digits($row->phone);
                $add($digits, $row->saved_name, $row->wa_name, $row->source ?: 'Saved');
                if (! isset($byPhone[$digits])) {
                    continue;
                }
                if ($this->usable($row->campay_name, $digits) !== '') {
                    $byPhone[$digits]['campay_name'] = $row->campay_name;
                }
                $byPhone[$digits]['manual_name'] = (string) $row->manual_name;
                $byPhone[$digits]['locked'] = ! empty($row->name_locked);
                $byPhone[$digits]['excluded'] = ! empty($row->excluded);
                $byPhone[$digits]['removed'] = ! empty($row->removed);
            }
        }
        foreach ($byPhone as $digits => $row) {
            if (! empty($row['removed'])) {
                unset($byPhone[$digits]);
                continue;
            }
            if (is_array($groupPhones) && ! isset($groupPhones[$digits])) {
                unset($byPhone[$digits]);
                continue;
            }
            if ($row['campay_name'] === '') {
                $row['campay_name'] = $this->cachedCampayName($digits);
            }
            $row['name'] = $this->pickName($row, $digits);
            $byPhone[$digits] = $row;
        }

        return array_values($byPhone);
    }

    protected function groupMembers($groupJid, $sessionId = null)
    {
        list($tenant, $session) = $this->scope($sessionId);
        if ($session) {
            $row = \App\Mai\MaiSession::find($session);
            $phone = $row ? ($row->phone_number ?: $row->expected_phone) : '';
            if ($phone === '') {
                return [];
            }

            return app(\App\Services\Cloud\MaiWhatsAppEngine::class)->groupPeople($phone, $groupJid);
        }
        $groups = app(\App\Services\WhatsApp\GroupContactExportService::class);
        $members = $groups->notifiableMembers($groupJid);
        if ($members) {
            return $members;
        }
        $rows = $groups->rowsForGroup($groupJid);
        if (is_array($rows) && isset($rows['rows']) && is_array($rows['rows'])) {
            return $rows['rows'];
        }

        return is_array($rows) ? $rows : [];
    }

    protected function groupPhoneMap($groupJid, $sessionId = null)
    {
        $map = [];
        foreach ($this->groupMembers($groupJid, $sessionId) as $member) {
            if (! is_array($member)) {
                continue;
            }
            $digits = CameroonPhone::digits(isset($member['phone']) ? $member['phone'] : '');
            if ($digits === '') {
                continue;
            }
            $saved = isset($member['saved_name']) ? $member['saved_name'] : '';
            $wa = isset($member['name']) ? $member['name'] : (isset($member['wa_name']) ? $member['wa_name'] : '');
            $map[$digits] = ['saved' => $saved, 'wa' => $wa];
        }

        return $map;
    }

    protected function pickName(array $row, $digits)
    {
        if (! empty($row['locked']) && $this->usable($row['manual_name'], $digits) !== '') {
            return trim((string) $row['manual_name']);
        }
        foreach (['campay_name', 'saved_name', 'wa_name'] as $key) {
            $name = $this->usable(isset($row[$key]) ? $row[$key] : '', $digits);
            if ($name !== '') {
                return $name;
            }
        }

        return '+'.$digits;
    }

    protected function hasPersonName(array $row)
    {
        $digits = isset($row['phone']) ? $row['phone'] : '';
        $name = isset($row['name']) ? trim((string) $row['name']) : '';

        return $this->usable($name, $digits) !== '';
    }

    protected function row($phone, $sessionId = null)
    {
        if (! Schema::hasTable('account_contact_names')) {
            return null;
        }
        $digits = CameroonPhone::digits($phone);
        if ($digits === '') {
            return null;
        }
        list($tenant, $session) = $this->scope($sessionId);
        $phones = $this->phoneForms($phone, $digits);
        $exact = DB::table('account_contact_names')
            ->where('cloud_tenant_id', $tenant)
            ->where('mai_session_id', $session)
            ->whereIn('phone', $phones)
            ->orderByDesc('name_locked')
            ->orderByDesc('id')
            ->first();
        if ($exact) {
            return $exact;
        }
        if ($tenant) {
            $legacy = DB::table('account_contact_names')
                ->where('cloud_tenant_id', 0)
                ->where('mai_session_id', $session)
                ->whereIn('phone', $phones)
                ->orderByDesc('name_locked')
                ->orderByDesc('id')
                ->first();
            if ($legacy) {
                return $legacy;
            }

            return null;
        }
        $matches = DB::table('account_contact_names')
            ->where('mai_session_id', $session)
            ->whereIn('phone', $phones)
            ->orderByDesc('name_locked')
            ->orderByDesc('id')
            ->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }
        $locked = $matches->filter(function ($row) {
            return ! empty($row->name_locked);
        })->values();
        if ($locked->count() === 1) {
            return $locked->first();
        }

        return null;
    }

    protected function touch($digits, $sessionId = null)
    {
        list($tenant, $session) = $this->scope($sessionId);
        $row = $this->row($digits, $sessionId);
        if ($row) {
            return \App\AccountContactName::find($row->id);
        }
        $model = new \App\AccountContactName();
        $model->cloud_tenant_id = $tenant;
        $model->mai_session_id = $session;
        $model->phone = $digits;
        $model->save();

        return $model;
    }

    protected function applyLockedName($digits, $name, $sessionId = null)
    {
        list($tenant, $session) = $this->scope($sessionId);
        $now = date('Y-m-d H:i:s');
        $contactIds = [];
        if (Schema::hasTable('whatsapp_contacts')) {
            $tail = substr($digits, -8);
            $query = DB::table('whatsapp_contacts');
            if ($tail !== '') {
                $query->where('normalized_phone', 'like', '%'.$tail);
            }
            if ($tenant && Schema::hasColumn('whatsapp_contacts', 'cloud_tenant_id')) {
                $query->where(function ($inner) use ($tenant) {
                    $inner->where('cloud_tenant_id', $tenant)->orWhereNull('cloud_tenant_id')->orWhere('cloud_tenant_id', 0);
                });
            }
            foreach ($query->get(['id', 'normalized_phone']) as $contact) {
                if (CameroonPhone::digits($contact->normalized_phone) !== $digits) {
                    continue;
                }
                $contactIds[] = (int) $contact->id;
            }
            if ($contactIds) {
                DB::table('whatsapp_contacts')->whereIn('id', $contactIds)->update([
                    'wa_name' => $name,
                    'updated_at' => $now,
                ]);
            }
        }
        if ($session && Schema::hasTable('mai_peers')) {
            $forms = $this->phoneForms($digits, $digits);
            DB::table('mai_peers')
                ->where('mai_session_id', $session)
                ->where(function ($inner) use ($forms, $digits) {
                    $inner->whereIn('phone_digits', $forms)
                        ->orWhere('remote_jid', $digits.'@s.whatsapp.net');
                })
                ->update(['saved_name' => $name, 'updated_at' => $now]);
        }
        if ($contactIds && Schema::hasTable('whatsapp_conversations')) {
            $conversations = DB::table('whatsapp_conversations')->whereIn('contact_id', $contactIds);
            if (Schema::hasColumn('whatsapp_conversations', 'mai_session_id')) {
                if ($session) {
                    $conversations->where('mai_session_id', $session);
                } else {
                    $conversations->whereNull('mai_session_id');
                }
            }
            $update = ['updated_at' => $now];
            if (Schema::hasColumn('whatsapp_conversations', 'peer_label')) {
                $update['peer_label'] = substr($name, 0, 191);
            }
            $conversations->update($update);
        }
    }

    protected function phoneForms($phone, $digits = '')
    {
        $digits = $digits !== '' ? $digits : CameroonPhone::digits($phone);
        $raw = preg_replace('/\D+/', '', (string) $phone);
        $forms = [$digits, $raw, CameroonPhone::local($digits)];
        if ($digits !== '') {
            $forms[] = '+'.$digits;
        }
        $out = [];
        foreach ($forms as $form) {
            $form = trim((string) $form);
            if ($form !== '') {
                $out[$form] = $form;
            }
        }

        return array_values($out);
    }

    protected function cachedCampayName($digits)
    {
        $hits = $this->campayHits();
        $digits = CameroonPhone::digits($digits);
        if (isset($hits[$digits])) {
            return $hits[$digits];
        }
        $local = CameroonPhone::local($digits);
        if (isset($hits['237'.$local])) {
            return $hits['237'.$local];
        }
        if (isset($hits[$local])) {
            return $hits[$local];
        }

        return '';
    }

    protected function campayHits()
    {
        static $hits = null;
        if (is_array($hits)) {
            return $hits;
        }
        $hits = [];
        $path = storage_path('app/campay-holder-cache.json');
        if (! is_file($path)) {
            return $hits;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || empty($decoded['hits']) || ! is_array($decoded['hits'])) {
            return $hits;
        }
        foreach ($decoded['hits'] as $phone => $row) {
            $name = is_array($row) && ! empty($row['name']) ? trim((string) $row['name']) : '';
            if ($name === '') {
                continue;
            }
            $hits[CameroonPhone::digits($phone)] = $name;
            $hits[preg_replace('/\D+/', '', (string) $phone)] = $name;
        }

        return $hits;
    }

    protected function phoneSavedName($digits, $sessionId = null)
    {
        list($tenant, $session) = $this->scope($sessionId);
        if ($session && Schema::hasTable('mai_peers')) {
            $peer = DB::table('mai_peers')->where('mai_session_id', $session)->where('phone_digits', $digits)->first();
            if ($peer) {
                return $this->usable($peer->saved_name, $digits);
            }
        }
        try {
            $saved = app(\App\Services\WhatsApp\GroupContactExportService::class)->savedDisplayName($digits);
            if ($saved !== '') {
                return $saved;
            }
        } catch (\Throwable $e) {
        }

        return '';
    }

    protected function whatsappName($digits)
    {
        if (! Schema::hasTable('whatsapp_contacts')) {
            return '';
        }
        $row = DB::table('whatsapp_contacts')->where('normalized_phone', $digits)->first();

        return $row ? $this->usable($row->wa_name, $digits) : '';
    }

    protected function usable($name, $phone)
    {
        return AnnouncementPersonalization::usableName($name, $phone);
    }
}
