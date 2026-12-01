<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "Membership Trend Widget" permission (dashboard chart of monthly joins
 * and membership payments) and grants it to every role that can see the dashboard.
 */
return new class extends Migration
{
    private const SLUG = 'dashboard.widget.membership_trend';

    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $timestamp = now();

        DB::table('permissions')->updateOrInsert(
            ['slug' => self::SLUG],
            [
                'name' => 'Membership Trend Widget',
                'feature' => 'Dashboard',
                'description' => 'View the dashboard chart of monthly new joins and membership payments.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        );

        if (!Schema::hasTable('role_permission')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('slug', self::SLUG)->value('id');
        $dashboardId = DB::table('permissions')->where('slug', 'dashboard.view')->value('id');

        if (!$permissionId || !$dashboardId) {
            return;
        }

        $rows = DB::table('role_permission')
            ->where('permission_id', $dashboardId)
            ->pluck('role_id')
            ->map(fn ($roleId) => [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])
            ->all();

        if ($rows !== []) {
            DB::table('role_permission')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', self::SLUG)->value('id');

        if ($permissionId) {
            DB::table('role_permission')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
