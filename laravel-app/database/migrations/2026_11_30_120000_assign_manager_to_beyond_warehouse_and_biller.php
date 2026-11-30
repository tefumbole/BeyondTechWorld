<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AssignManagerToBeyondWarehouseAndBiller extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $role = DB::table('roles')->where('name', 'Manager')->where('guard_name', 'web')->first();
        if (! $role) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        DB::table('roles')->where('id', $role->id)->update([
            'description' => 'Dashboard, POS, sales, rentals, quotations, products, events, and people. Login requires a WhatsApp code.',
            'updated_at' => $now,
        ]);

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->where(function ($query) {
                $query->where('name', 'like', 'internship%')
                    ->orWhere('name', 'like', 'properties%')
                    ->orWhere('name', 'like', 'tenancies%')
                    ->orWhere('name', 'rent.view')
                    ->orWhere('name', 'rent.manage')
                    ->orWhere('name', 'like', 'maintenance%')
                    ->orWhere('name', 'like', 'billpayments%');
            })
            ->pluck('id');
        if (count($permissionIds)) {
            DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }

        $warehouseId = null;
        $billerId = null;
        if (Schema::hasTable('warehouses')) {
            $warehouse = DB::table('warehouses')->where('name', 'Beyond Enterprise')->orderBy('id')->first();
            if (! $warehouse) {
                $warehouse = DB::table('warehouses')->where('name', 'Beyond')->orderBy('id')->first();
            }
            $warehouseId = $warehouse ? (int) $warehouse->id : null;
        }
        if (Schema::hasTable('billers')) {
            $biller = DB::table('billers')->where('name', 'Beyond Enterprise')->orderBy('id')->first();
            if (! $biller) {
                $biller = DB::table('billers')->where('name', 'like', 'Beyond%')->orderBy('id')->first();
            }
            $billerId = $biller ? (int) $biller->id : null;
        }

        $this->ensureManager('Beyond Warehouse', 'beyond-warehouse', 'beyond-warehouse@beyondtechworld.com', '237600000101', $warehouseId, $billerId, (int) $role->id, $now);
        $this->ensureManager('Beyond Biller', 'beyond-biller', 'beyond-biller@beyondtechworld.com', '237600000102', $warehouseId, $billerId, (int) $role->id, $now);

        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Exception $e) {
        }
    }

    protected function ensureManager($name, $username, $email, $phone, $warehouseId, $billerId, $roleId, $now)
    {
        $existing = DB::table('users')
            ->where('name', $name)
            ->orWhere('username', $username)
            ->orWhere('email', $email)
            ->orderBy('id')
            ->first();
        $payload = [
            'name' => $name,
            'username' => $username,
            'role_id' => $roleId,
            'warehouse_id' => $warehouseId,
            'biller_id' => $billerId,
            'is_active' => 1,
            'is_deleted' => 0,
            'company_name' => 'Beyond Company Ltd',
            'updated_at' => $now,
        ];
        if ($existing) {
            if (! $existing->phone) {
                $payload['phone'] = $phone;
            }
            DB::table('users')->where('id', $existing->id)->update($payload);

            return;
        }

        $payload['email'] = $email;
        $payload['phone'] = $phone;
        $payload['password'] = Hash::make(bin2hex(random_bytes(24)));
        if (Schema::hasColumn('users', 'must_set_password')) {
            $payload['must_set_password'] = 1;
        }
        $payload['created_at'] = $now;
        DB::table('users')->insert($payload);
    }

    public function down()
    {
    }
}
