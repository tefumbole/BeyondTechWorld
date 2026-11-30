<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GrantManagerRentalsAndSales extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $role = DB::table('roles')->where('name', 'Manager')->where('guard_name', 'web')->first();
        if (! $role) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        DB::table('roles')->where('id', $role->id)->update([
            'description' => 'Dashboard, POS, sales, rentals, quotations, products, events, internship, supervisor, and people. Login requires a WhatsApp code.',
            'updated_at' => $now,
        ]);

        $grant = [
            'sales-index',
            'sales-add',
            'sales-edit',
            'sales-delete',
            'booking_module',
            'booking_index',
            'booking_create',
            'booking_edit',
            'booking_delete',
            'booking_return',
            'booking_report',
            'booking_awaiting_signature',
            'booking_pending_review',
            'booking_signed_contracts',
            'booking_goods_received',
            'booking_contract_approve',
        ];
        foreach ($grant as $name) {
            $this->grant($role->id, $name, $now);
        }

        $revoke = [
            'fixed_assets',
            'fixed_assets_report',
            'asset-index',
            'asset-add',
            'asset-edit',
            'asset-delete',
            'asset-type-index',
            'asset-type-add',
            'asset-type-edit',
            'asset-type-delete',
            'asset-expense-index',
            'asset-expense-add',
            'asset-expense-edit',
            'asset-expense-delete',
            'activity-index',
            'activity-add',
            'activity-edit',
            'activity-delete',
            'asset-sale',
            'asset-transfer',
            'asset-disppose',
            'donor-index',
            'donor-add',
            'donor-edit',
            'donor-delete',
            'region-index',
            'region-add',
            'region-edit',
            'region-delete',
            'station-index',
            'station-add',
            'station-edit',
            'station-delete',
        ];
        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', $revoke)
            ->pluck('id');
        if (count($permissionIds)) {
            DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }

        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Exception $e) {
        }
    }

    protected function grant($roleId, $name, $now)
    {
        $permission = DB::table('permissions')
            ->where('name', $name)
            ->where('guard_name', 'web')
            ->orderBy('id')
            ->first();
        if (! $permission) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $permissionId = (int) $permission->id;
        }

        $linked = DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId)
            ->exists();
        if (! $linked) {
            DB::table('role_has_permissions')->insert([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }
    }

    public function down()
    {
    }
}
