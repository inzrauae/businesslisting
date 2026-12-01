@php
    // Error pages must work even when the database is down, so every lookup is guarded.
    try {
        $phone = \App\Models\Setting::get('site_phone');
    } catch (\Throwable $e) {
        $phone = \App\Models\Setting::DEFAULTS['site_phone'];
    }
    $phoneShow = preg_replace('/^(\d{4})(\d{3})(\d{3})$/', '$1 $2 $3', (string) $phone);
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#0B0B0C">
  <title>@yield('title') | Trilink Holdings</title>
  <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/icon-64.png') }}">
  <style>
    *{box-sizing:border-box;margin:0}
    body{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;align-items:center;justify-content:center;
      padding:32px 20px;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff;text-align:center;
      background:radial-gradient(900px 500px at 50% -10%,rgba(249,178,51,.18),transparent 60%),#0B0B0C}
    .logo{height:84px;width:auto;border-radius:14px;margin-bottom:28px}
    .code{font:800 clamp(84px,22vw,150px)/1 Outfit,Inter,system-ui,sans-serif;letter-spacing:-.04em;
      background:linear-gradient(180deg,#FFD27A,#F9B233 55%,#B87A10);-webkit-background-clip:text;background-clip:text;color:transparent}
    h1{font:700 clamp(22px,5vw,30px)/1.25 Outfit,Inter,system-ui,sans-serif;margin:14px 0 10px}
    p{color:#B9B9BE;font-size:16px;line-height:1.6;max-width:460px}
    .actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:30px}
    a.btn{display:inline-flex;align-items:center;gap:8px;padding:13px 22px;border-radius:12px;font-weight:600;font-size:15px;text-decoration:none;transition:transform .15s,background .15s}
    a.btn:hover{transform:translateY(-1px)}
    .gold{background:#F9B233;color:#0B0B0C}
    .gold:hover{background:#FFC24F}
    .ghost{border:1px solid rgba(255,255,255,.18);color:#fff}
    .ghost:hover{background:rgba(255,255,255,.06)}
    .help{margin-top:34px;font-size:14px;color:#86868C}
    .help a{color:#F9B233;text-decoration:none;font-weight:600}
    @media (max-width:480px){.actions{flex-direction:column;width:100%;max-width:320px}a.btn{justify-content:center}}
  </style>
</head>
<body>
  <a href="{{ url('/') }}"><img class="logo" src="{{ asset('assets/logo.png') }}" alt="Trilink Holdings"></a>
  <div class="code">@yield('code')</div>
  <h1>@yield('heading')</h1>
  <p>@yield('message')</p>
  <div class="actions">
    @section('actions')
      <a class="btn gold" href="{{ url('/') }}">Go to home page</a>
      <a class="btn ghost" href="{{ url('/ads') }}">Browse ads</a>
    @show
  </div>
  <div class="help">Need help? Call <a href="tel:{{ $phone }}">{{ $phoneShow }}</a></div>
</body>
</html>
