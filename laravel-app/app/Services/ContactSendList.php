<?php

namespace App\Services;

use App\Support\CameroonPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContactSendList
{
    const JID_SUFFIX = '@send.list';

    public function lists($sessionId = null)
    {
        if (! Schema::hasTable('account_send_lists')) {
            return [];
        }
        list($tenant, $session) = app(ContactNameBook::class)->scope($sessionId);
        $rows = [];
        foreach (DB::table('account_send_lists')->where('cloud_tenant_id', $tenant)->where('mai_session_id', $session)->orderBy('name')->get() as $row) {
            $rows[] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'jid' => $this->jid($row->id),
                'members' => $this->memberCount($row->id),
            ];
        }

        return $rows;
    }

    public function asGroups($sessionId = null)
    {
        $groups = [];
        foreach ($this->lists($sessionId) as $list) {
            $groups[] = [
                'jid' => $list['jid'],
                'name' => 'Send list: '.$list['name'],
                'members' => $list['members'],
                'known' => true,
                'send_list' => true,
            ];
        }

        return $groups;
    }

    public function create($name, $sessionId = null)
    {
        $name = trim((string) $name);
        if ($name === '') {
            throw new \InvalidArgumentException('Enter a name for this send list.');
        }
        if (! Schema::hasTable('account_send_lists')) {
            throw new \InvalidArgumentException('Send lists are not ready yet.');
        }
        list($tenant, $session) = app(ContactNameBook::class)->scope($sessionId);
        $id = DB::table('account_send_lists')->insertGetId([
            'cloud_tenant_id' => $tenant,
            'mai_session_id' => $session,
            'name' => substr($name, 0, 191),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $id;
    }

    public function addMembers($listId, array $phones, $sessionId = null)
    {
        $list = $this->owned($listId, $sessionId);
        if (! $list) {
            throw new \InvalidArgumentException('Choose a send list.');
        }
        $added = 0;
        foreach ($phones as $phone) {
            $digits = CameroonPhone::digits($phone);
            if ($digits === '') {
                continue;
            }
            $exists = DB::table('account_send_list_members')->where('send_list_id', $list->id)->where('phone', $digits)->exists();
            if ($exists) {
                continue;
            }
            DB::table('account_send_list_members')->insert([
                'send_list_id' => $list->id,
                'phone' => $digits,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $added++;
        }

        return $added;
    }

    public function removeMembers($listId, array $phones, $sessionId = null)
    {
        $list = $this->owned($listId, $sessionId);
        if (! $list) {
            return 0;
        }
        $digits = [];
        foreach ($phones as $phone) {
            $one = CameroonPhone::digits($phone);
            if ($one !== '') {
                $digits[] = $one;
            }
        }
        if (! $digits) {
            return 0;
        }

        return DB::table('account_send_list_members')->where('send_list_id', $list->id)->whereIn('phone', $digits)->delete();
    }

    public function delete($listId, $sessionId = null)
    {
        $list = $this->owned($listId, $sessionId);
        if (! $list) {
            return false;
        }
        DB::table('account_send_list_members')->where('send_list_id', $list->id)->delete();
        DB::table('account_send_lists')->where('id', $list->id)->delete();

        return true;
    }

    public function members($listId, $sessionId = null)
    {
        $list = $this->owned($listId, $sessionId);
        if (! $list || ! Schema::hasTable('account_send_list_members')) {
            return [];
        }
        $book = app(ContactNameBook::class);
        $rows = [];
        foreach (DB::table('account_send_list_members')->where('send_list_id', $list->id)->orderBy('id')->get() as $member) {
            $phone = CameroonPhone::digits($member->phone);
            if ($phone === '') {
                continue;
            }
            $name = $book->displayName($phone, $sessionId);
            $rows[] = [
                'phone' => $phone,
                'name' => $name !== '' ? $name : '+'.$phone,
            ];
        }

        return $rows;
    }

    public function findByJid($jid, $sessionId = null)
    {
        $id = $this->idFromJid($jid);
        if (! $id) {
            return null;
        }

        return $this->owned($id, $sessionId);
    }

    public function isSendListJid($jid)
    {
        return $this->idFromJid($jid) > 0;
    }

    public function jid($id)
    {
        return 'list:'.(int) $id.self::JID_SUFFIX;
    }

    protected function idFromJid($jid)
    {
        $jid = trim((string) $jid);
        if (! preg_match('/^list:(\d+)@send\.list$/', $jid, $match)) {
            return 0;
        }

        return (int) $match[1];
    }

    protected function owned($listId, $sessionId = null)
    {
        if (! Schema::hasTable('account_send_lists')) {
            return null;
        }
        list($tenant, $session) = app(ContactNameBook::class)->scope($sessionId);

        return DB::table('account_send_lists')
            ->where('id', (int) $listId)
            ->where('cloud_tenant_id', $tenant)
            ->where('mai_session_id', $session)
            ->first();
    }

    protected function memberCount($listId)
    {
        if (! Schema::hasTable('account_send_list_members')) {
            return 0;
        }

        return (int) DB::table('account_send_list_members')->where('send_list_id', $listId)->count();
    }
}
