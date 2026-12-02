<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds access to the new role apps (/staff, /admin, /coach) and the coach
 * permissions. Each role that already does that kind of work gets the app, so
 * nobody has to be set up by hand on the first day. The current app (/#/) is
 * not affected by any of these.
 */
return new class extends Migration
{
    /**
     * New permission slug => [name, feature, description, slugs that grant it on existing roles].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: array<int, string>}>
     */
    private const PERMISSIONS = [
        'app.staff' => ['Staff App', 'Apps', 'Open the Staff app (/staff) for front desk work: members, payments, expenses, sales and stock.', [
            'members.view', 'members.create', 'payments.manage', 'expenses.manage', 'sales.create', 'sales.process', 'inventory.stock', 'inventory.display',
        ]],
        'app.admin' => ['Admin App', 'Apps', 'Open the Admin app (/admin) for employees, payroll, money, reports and settings.', [
            'employees.manage', 'employee_pay_sheets.manage', 'settings.manage', 'roles.view', 'users.view', 'accounts.manage',
            'reports.daily_summary', 'reports.real_profit', 'reports.statistics', 'reports.member_analysis',
        ]],
        'app.coach' => ['Coach App', 'Apps', 'Open the Coach app (/coach) for member progress, workout plans and meal plans.', [
            'workouts.manage', 'workouts.assignments',
        ]],
        'coach.members' => ['Coach Members', 'Coach', 'View members, their progress and workouts in the Coach app, record check-ins and take members on as a coach.', [
            'workouts.manage', 'workouts.assignments',
        ]],
        'meal_plans.manage' => ['Meal Plans', 'Coach', 'Create and update member meal plans.', [
            'workouts.manage', 'workouts.assignments',
        ]],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $timestamp = now();
        $hasPivot = Schema::hasTable('role_permission');
        $memberRoleIds = Schema::hasTable('roles')
            ? DB::table('roles')->where('slug', 'member')->pluck('id')->all()
            : [];

        foreach (self::PERMISSIONS as $slug => [$name, $feature, $description, $grantedBy]) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'feature' => $feature,
                    'description' => $description,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ],
            );

            if (!$hasPivot) {
                continue;
            }

            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
            $sourceIds = DB::table('permissions')->whereIn('slug', $grantedBy)->pluck('id');

            if (!$permissionId || $sourceIds->isEmpty()) {
                continue;
            }

            $rows = DB::table('role_permission')
                ->whereIn('permission_id', $sourceIds)
                ->whereNotIn('role_id', $memberRoleIds)
                ->distinct()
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
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('slug', array_keys(self::PERMISSIONS))->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
