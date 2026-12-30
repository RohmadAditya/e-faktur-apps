<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="theme-color" content="#059669" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'Masuk') | e-faktur</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" />
</head>
<body>
  <main class="auth-shell">
    @yield('content')
    <p class="page-footer">e-faktur</p>
  </main>
</body>
</html>
