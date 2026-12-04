<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Choose a new password · Trilink admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login">
  <form class="card" method="post" action="{{ route('admin.password.update') }}">
    @csrf
    <img src="{{ asset('assets/logo.png') }}" alt="Trilink Holdings">
    <h1>Choose a new password</h1>
    @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="f"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></label>
    <label class="f"><span>New password</span><input class="input" type="password" name="password" required minlength="10" autocomplete="new-password" autofocus></label>
    <label class="f"><span>Repeat new password</span><input class="input" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
    <p class="muted small" style="margin:0 0 8px">At least 10 characters, with letters and numbers.</p>
    <button class="btn btn-gold" style="width:100%;margin-top:6px;height:44px">Save new password</button>
    <p class="small" style="text-align:center;margin-top:14px"><a href="{{ route('admin.password.request') }}">Ask for a new link</a></p>
  </form>
</div>
</body>
</html>
