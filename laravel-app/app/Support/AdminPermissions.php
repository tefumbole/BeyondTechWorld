<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPermissions
{
    /**
     * Owners keep every menu. Every account receives the role stored on it.
     */
    public static function sync($force = false)
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $names = RolePermissionMenu::names();
        $now = date('Y-m-d H:i:s');
        $existing = array_flip(DB::table('permissions')->where('guard_name', 'web')->pluck('name')->all());
        foreach ($names as $name) {
            if (isset($existing[$name])) {
                continue;
            }
            DB::table('permissions')->insert([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table('permissions')->pluck('id')->all();
        $cacheKey = 'beyond-admin-permissions:v1:'.count($permissionIds);
        if (! $force) {
            try {
                if (Cache::get($cacheKey) === 1) {
                    return;
                }
            } catch (\Throwable $e) {
            }
        }

        $roleIds = DB::table('roles')->whereIn('id', [1, 2])->pluck('id');
        foreach ($roleIds as $roleId) {
            $have = array_flip(DB::table('role_has_permissions')->where('role_id', $roleId)->pluck('permission_id')->all());
            $rows = [];
            foreach ($permissionIds as $permissionId) {
                if (isset($have[$permissionId])) {
                    continue;
                }
                $rows[] = [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ];
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('role_has_permissions')->insert($chunk);
            }
            $role = \Spatie\Permission\Models\Role::find($roleId);
            if ($role) {
                RolePermissionMenu::linkUsers($role);
            }
        }

        self::linkEveryUser();

        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }

        try {
            Cache::forever($cacheKey, 1);
        } catch (\Throwable $e) {
        }
    }

    /**
     * The role on the user account is the role whose ticks apply to that person.
     */
    public static function linkEveryUser()
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('model_has_roles')) {
            return;
        }
        $users = DB::table('users')->whereNotNull('role_id')->get(['id', 'role_id']);
        foreach ($users as $user) {
            $linked = DB::table('model_has_roles')
                ->where('role_id', $user->role_id)
                ->where('model_id', $user->id)
                ->where('model_type', \App\User::class)
                ->exists();
            if ($linked) {
                continue;
            }
            DB::table('model_has_roles')->insert([
                'role_id' => $user->role_id,
                'model_type' => \App\User::class,
                'model_id' => $user->id,
            ]);
        }
    }
}
