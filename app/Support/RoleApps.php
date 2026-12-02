<?php

namespace App\Support;

use App\Models\User;

/**
 * The role apps that sit beside the current app (/#/). Each one is its own SPA
 * at its own path, opened only by roles that have its permission.
 */
class RoleApps
{
    public const APPS = [
        'staff' => [
            'label' => 'Staff',
            'description' => 'Members, payments, expenses, sales and stock',
            'permission' => 'app.staff',
            'path' => '/staff',
        ],
        'admin' => [
            'label' => 'Admin',
            'description' => 'Employees, payroll, money, reports and settings',
            'permission' => 'app.admin',
            'path' => '/admin',
        ],
        'coach' => [
            'label' => 'Coach',
            'description' => 'Member progress, workouts and meal plans',
            'permission' => 'app.coach',
            'path' => '/coach',
        ],
    ];

    public static function exists(string $app): bool
    {
        return array_key_exists($app, self::APPS);
    }

    public static function canOpen(?User $user, string $app): bool
    {
        if (!$user || !self::exists($app)) {
            return false;
        }

        return $user->hasPermission(self::APPS[$app]['permission']);
    }

    /**
     * Apps this user can open, for the app switcher. The current app (/#/) is
     * listed last as "Classic" so people can always get back to it.
     *
     * @return array<int, array{key: string, label: string, description: string, url: string}>
     */
    public static function forUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $apps = [];

        foreach (self::APPS as $key => $app) {
            if (self::canOpen($user, $key)) {
                $apps[] = [
                    'key' => $key,
                    'label' => $app['label'],
                    'description' => $app['description'],
                    'url' => $app['path'],
                ];
            }
        }

        $apps[] = [
            'key' => 'classic',
            'label' => 'Classic',
            'description' => 'The full app you use today',
            'url' => '/#/dashboard',
        ];

        return $apps;
    }
}
