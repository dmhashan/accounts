<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    <title>{{ $appLabel }} - {{ app('tenant')->name }}</title>
    @php
        $__faviconUrl = app('tenant')->logo_path
            ? app(\App\Services\MediaStorageService::class)->url(app('tenant')->logo_path)
            : asset('images/product-icon.svg');
        $__tenantThemeConfig = app(\App\Services\TenantConfigurationService::class)->all(app('tenant')->id);
    @endphp
    <link rel="icon" href="{{ $__faviconUrl }}">
    <script>
        (function () {
            var tenantDomain = @json(app('tenant')->domain);
            var tenantTheme = @json($__tenantThemeConfig['general.color_theme'] ?? 'crimson');
            var tenantMode = @json($__tenantThemeConfig['general.color_mode'] ?? 'system');
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            var savedTheme = localStorage.getItem('theme:' + tenantDomain);
            var effectiveMode = savedTheme || tenantMode;
            var shouldUseDark = effectiveMode === 'dark' || (effectiveMode === 'system' && prefersDark);

            document.documentElement.dataset.theme = tenantTheme;
            document.documentElement.dataset.roleApp = @json($app);
            document.documentElement.dataset.v2 = '1';
            document.documentElement.classList.toggle('dark', shouldUseDark);
        })();
    </script>
    @vite(['resources/css/management.css', 'resources/js/v2/common/v2.css', 'resources/js/v2/' . $app . '/main.js'])
</head>
<body class="font-sans antialiased bg-background-light dark:bg-background-dark">
    @php
        $user = auth()->user();
        $context = [
            ...app(\App\Services\AppContextService::class)->build($user, app('tenant')),
            'currentApp' => $app,
            'v2' => true,
            'legacyUrls' => [
                'dashboard' => '/dashboard',
                'logout' => route('logout'),
            ],
        ];
    @endphp

    <div id="v2-app-root" data-context='@json($context)'></div>
</body>
</html>
