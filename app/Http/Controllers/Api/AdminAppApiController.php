<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminOverviewService;
use App\Services\AuditService;
use App\Support\RoleApps;
use App\Support\SidebarPermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin app home figures, and which roles can open which app (Settings → App access). */
class AdminAppApiController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly AdminOverviewService $overview,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        return response()->json($this->overview->build($request->user()));
    }

    public function appAccess(Request $request): JsonResponse
    {
        $appSlugs = array_column(RoleApps::APPS, 'permission');
        $locked = SidebarPermissionCatalog::adminRoleSlugs();

        $roles = Role::query()
            ->withCount('users')
            ->with(['permissions' => fn ($q) => $q->whereIn('slug', $appSlugs)])
            ->orderBy('name')
            ->get()
            ->map(function (Role $role) use ($locked) {
                $granted = $role->permissions->pluck('slug')->all();
                $isLocked = in_array($role->slug, $locked, true);

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'description' => $role->description,
                    'users_count' => $role->users_count,
                    'locked' => $isLocked,
                    'is_member_role' => $role->slug === 'member',
                    'apps' => collect(RoleApps::APPS)->mapWithKeys(fn (array $app, string $key) => [
                        $key => $isLocked || in_array($app['permission'], $granted, true),
                    ])->all(),
                ];
            })
            ->values();

        $coaches = User::query()
            ->with('role')
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $user->role && $user->hasPermission('app.coach'))
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role?->name,
                'members_count' => Member::query()->where('coach_user_id', $user->id)->count(),
            ])
            ->values();

        return response()->json([
            'apps' => collect(RoleApps::APPS)->map(fn (array $app, string $key) => [
                'key' => $key,
                'label' => $app['label'],
                'description' => $app['description'],
                'path' => $app['path'],
                'people' => $roles->filter(fn (array $role) => $role['apps'][$key] && !$role['is_member_role'])->sum('users_count'),
            ])->values(),
            'roles' => $roles,
            'coaches' => $coaches,
            'can_edit' => $request->user()->hasPermission('roles.permissions'),
        ]);
    }

    public function updateAppAccess(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'app' => ['required', Rule::in(array_keys(RoleApps::APPS))],
            'enabled' => ['required', 'boolean'],
        ]);

        if (in_array($role->slug, SidebarPermissionCatalog::adminRoleSlugs(), true) || $role->slug === 'member') {
            return response()->json(['message' => 'This role\'s app access cannot be changed.'], 422);
        }

        $slug = RoleApps::APPS[$validated['app']]['permission'];
        $permission = Permission::query()->where('slug', $slug)->firstOrFail();
        $before = $role->permissions()->where('slug', $slug)->exists();

        if ($validated['enabled']) {
            $role->givePermissionTo($permission);
        } else {
            $role->removePermissionFrom($permission);
        }

        $this->audit->log(app('tenant')->id, 'role.app_access_updated', $role, [$slug => $before], [$slug => (bool) $validated['enabled']]);

        return response()->json([
            'message' => $validated['enabled'] ? 'App turned on for this role.' : 'App turned off for this role.',
            'role_id' => $role->id,
            'app' => $validated['app'],
            'enabled' => (bool) $validated['enabled'],
        ]);
    }
}
