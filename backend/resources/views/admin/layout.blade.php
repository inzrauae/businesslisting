<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Admin') · Trilink Admin</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/icon-64.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
@php
  $nav = [
    ['admin.dashboard', 'Dashboard', 'M3 11l9-7 9 7M5 10v10h14V10', null],
    ['admin.listings.index', 'Ads', 'M4 4h16v16H4zM4 9h16M9 9v11', \App\Models\Listing::where('status', 'pending')->count()],
    ['admin.payments.index', 'Payments', 'M3 6h18v12H3zM3 10h18M7 15h3', \App\Models\Payment::where('status', 'pending')->count()],
    ['admin.messages.index', 'Messages', 'M4 5h16v11H8l-4 4z', \App\Models\ContactMessage::where('status', 'new')->count()],
    ['admin.brokers.index', 'Brokers', 'M3 7h18v13H3zM8 7V4h8v3M3 12h18', \App\Models\BrokerSubscription::where('status', 'pending')->count()],
    ['admin.agents.index', 'Agents', 'M16 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 20c.8-3 3-5 6-5s5.2 2 6 5M14 15.2c.6-.1 1.3-.2 2-.2 3 0 5.2 2 6 5', \App\Models\Agent::where('status', 'pending')->count()],
    ['admin.users.index', 'Users', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1.5-4 4.5-6 8-6s6.5 2 8 6', null],
    ['admin.settings', 'Settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12l2-1-1-3-2 .5-1.5-1.5.5-2-3-1-1 2h-2l-1-2-3 1 .5 2L6 8.5 4 8l-1 3 2 1v0l-2 1 1 3 2-.5 1.5 1.5-.5 2 3 1 1-2h2l1 2 3-1-.5-2 1.5-1.5 2 .5 1-3z', null],
  ];
@endphp
<div class="shell">
  <aside class="side" id="side">
    <a href="{{ route('admin.dashboard') }}" class="brand">
      <img src="{{ asset('assets/logo.png') }}" alt="">
      <span><b>TRILINK</b><small>ADMIN</small></span>
    </a>
    <nav>
      @foreach ($nav as [$route, $label, $path, $count])
        <a href="{{ route($route) }}" class="{{ request()->routeIs(str_replace('.index', '', $route) . '*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24"><path d="{{ $path }}"/></svg>{{ $label }}
          @if ($count)<em>{{ $count }}</em>@endif
        </a>
      @endforeach
    </nav>
    <div class="side-foot">
      <a href="{{ route('admin.account') }}">My account &amp; password</a>
      <a href="{{ route('home') }}" target="_blank">View website ↗</a>
      <form method="post" action="{{ route('admin.logout') }}">@csrf<button>Log out</button></form>
    </div>
  </aside>
  <div class="side-bg" id="sideBg"></div>

  <div class="main">
    <header class="top">
      <button class="burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
      <h1>@yield('title')</h1>
      <a class="who" href="{{ route('admin.account') }}" title="My account &amp; password">{{ auth()->user()->name }}</a>
    </header>

    <div class="content">
      @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
      @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
      @yield('content')
    </div>
  </div>
</div>
<script>
  const side = document.getElementById('side'), bg = document.getElementById('sideBg');
  document.getElementById('burger').onclick = () => { side.classList.add('open'); bg.classList.add('open'); };
  bg.onclick = () => { side.classList.remove('open'); bg.classList.remove('open'); };
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
</script>
@stack('scripts')
</body>
</html>
