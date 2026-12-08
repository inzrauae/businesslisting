<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin login · Trilink</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login">
  <form class="card" method="post" action="{{ route('admin.login') }}">
    @csrf
    <img src="{{ asset('assets/logo.png') }}" alt="Trilink Holdings">
    <h1>Admin login</h1>
    @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
    <label class="f"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
    <label class="f"><span>Password</span><input class="input" type="password" name="password" required autocomplete="current-password"></label>
    <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me logged in</label>
    <button class="btn btn-gold" style="width:100%;margin-top:10px;height:44px">Log in</button>
    <p class="small" style="text-align:center;margin-top:14px"><a href="{{ route('admin.password.request') }}">Forgot password?</a></p>
  </form>
</div>
</body>
</html>
