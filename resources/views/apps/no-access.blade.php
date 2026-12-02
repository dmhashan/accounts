<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>No access - {{ $tenant->name }}</title>
    <link rel="icon" href="{{ asset('images/product-icon.svg') }}">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: #f4f6fb; color: #1e293b; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .card { width: 100%; max-width: 420px; background: #fff; border-radius: 16px; padding: 28px 24px; box-shadow: 0 1px 2px rgba(15,23,42,.06), 0 12px 28px -18px rgba(15,23,42,.3); }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { margin: 0 0 20px; color: #64748b; font-size: 15px; line-height: 1.5; }
        a.app { display: flex; flex-direction: column; gap: 2px; padding: 14px 16px; border: 1px solid #e5e9f2; border-radius: 12px; margin-top: 10px; color: inherit; text-decoration: none; }
        a.app strong { font-size: 15px; }
        a.app span { font-size: 13px; color: #64748b; }
        form { margin-top: 20px; text-align: center; }
        button { border: none; background: none; color: #64748b; font: inherit; font-size: 14px; text-decoration: underline; cursor: pointer; min-height: 44px; }
    </style>
</head>
<body>
    <main class="card">
        <h1>You can't open the {{ $appLabel }} app</h1>
        <p>Your role doesn't include it. Ask the owner to turn it on for your role, or open one of your apps below.</p>
        @foreach ($apps as $app)
            <a class="app" href="{{ $app['url'] }}"><strong>{{ $app['label'] }}</strong><span>{{ $app['description'] }}</span></a>
        @endforeach
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit">Sign in as someone else</button>
        </form>
    </main>
</body>
</html>
