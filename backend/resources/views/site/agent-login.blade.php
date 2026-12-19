@extends('site.layout')

@section('title', 'Agent login | Trilink Holdings')
@section('description', 'Log in to the Trilink agent area.')
@section('page', 'agent-login')
@section('cta', 'off')
@section('main_class', 'auth-main')
@section('robots', 'noindex')

@section('content')
  <div class="auth-wrap">
    <div class="auth-side">
      <img src="/assets/logo.png" alt="Trilink Holdings" class="auth-logo">
      <h2>Trilink Agents</h2>
      <ul class="tick-list light">
        <li>Your own agent ID and dashboard</li>
        <li>Post ads for your customers</li>
        <li>See your ads and commission every month</li>
        <li>Separate from your personal Trilink account</li>
      </ul>
    </div>

    <div class="auth-card">
      <h1 class="agent-auth-title">Agent login</h1>
      @if (session('ok'))<p class="auth-note">{{ session('ok') }}</p>@endif
      <form method="post" action="{{ route('agent.login.store') }}" class="agent-form">
        @csrf
        <label class="f-block"><span class="f-label">Agent ID</span>
          <input class="input" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" maxlength="20" placeholder="e.g. TLA001" style="text-transform:uppercase"></label>
        <label class="f-block"><span class="f-label">Password</span>
          <input class="input" type="password" name="password" required autocomplete="current-password"></label>
        @error('login')<p class="f-msg">{{ $message }}</p>@enderror
        <label class="check"><input type="checkbox" name="remember" value="1" checked><span>Keep me logged in</span></label>
        <button class="btn btn-gold btn-block">Log in</button>
      </form>
      <p class="muted small agent-auth-foot">Your agent ID is in the email we sent when you were approved.</p>
      <p class="muted small agent-auth-foot">Not an agent yet? <a class="link" href="{{ route('agent.register') }}">Apply to become a Trilink agent</a></p>
      <p class="muted small agent-auth-foot">Forgot your password? Call or WhatsApp Trilink and we will set a new one for you.</p>
      <p class="muted small agent-auth-foot">Posting your own ad? Use the <a class="link" href="/login">normal login</a>.</p>
    </div>
  </div>
@endsection
