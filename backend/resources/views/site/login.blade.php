@extends('site.layout')

@section('title', 'Log in or Register | Trilink Holdings')
@section('description', 'Log in to Trilink Holdings with a one-time code. No password needed.')
@section('page', 'login')
@section('cta', 'off')
@section('main_class', 'auth-main')
@section('robots', 'noindex')

@section('content')
  <div class="auth-wrap">
    <div class="auth-side">
      <img src="/assets/logo.png" alt="Trilink Holdings" class="auth-logo">
      <h2>Your Link to Better Deals</h2>
      <ul class="tick-list light">
        <li>Post and manage your ads</li>
        <li>See every buyer inquiry in one place</li>
        <li>Interactive property &amp; vehicle map</li>
        <li>Your saved ads on any device</li>
      </ul>
    </div>

    <div class="auth-card">
      <div class="seg" id="authTabs">
        <button class="active" data-mode="login">Log in</button>
        <button data-mode="register">Register</button>
      </div>

      <p class="auth-note" id="postNote" hidden>Please log in or create a free account to post your ad. It only takes a minute, and you can manage your ads any time.</p>

      <!-- step 1: phone -->
      <form id="phoneForm" class="auth-step" novalidate>
        <h1 id="authTitle">Welcome back</h1>
        <p class="muted" id="authSub">Log in with your {{ \App\Services\Notifier::channel() === 'mail' ? 'email address' : 'mobile number' }}. We'll send you a one-time code.</p>
        <label class="f-block" id="nameField" hidden><span class="f-label">Your name</span><input class="input" name="name" autocomplete="name"></label>
        @if (\App\Services\Notifier::channel() === 'mail')
          <label class="f-block"><span class="f-label">Email address</span>
            <input class="input" name="email" type="email" required inputmode="email" autocomplete="email" placeholder="you@example.com"></label>
        @else
          <label class="f-block"><span class="f-label">Mobile number</span>
            <div class="phone-input"><span>+94</span><input class="input" name="phone" type="tel" required pattern="0?7[0-9]{8}" inputmode="tel" autocomplete="tel" placeholder="077 123 4567"></div>
          </label>
        @endif
        <button class="btn btn-gold btn-block" type="submit">Send code</button>
        <p class="fine center">By continuing you agree to our <a href="/legal#terms" class="link">Terms</a> and <a href="/legal#privacy" class="link">Privacy Policy</a>.</p>
      </form>

      <!-- step 2: code -->
      <form id="codeForm" class="auth-step" hidden novalidate>
        <button type="button" class="back-link" id="changeNumber">← Change number</button>
        <h1>Enter the code</h1>
        <p class="muted">We sent a 6-digit code to <b id="sentTo"></b>.</p>
        <p class="fine" id="codeHint"></p>
        <div class="otp" id="otp">
          <input inputmode="numeric" maxlength="1" aria-label="Digit 1"><input inputmode="numeric" maxlength="1" aria-label="Digit 2"><input inputmode="numeric" maxlength="1" aria-label="Digit 3">
          <input inputmode="numeric" maxlength="1" aria-label="Digit 4"><input inputmode="numeric" maxlength="1" aria-label="Digit 5"><input inputmode="numeric" maxlength="1" aria-label="Digit 6">
        </div>
        <button class="btn btn-gold btn-block" type="submit">Verify &amp; continue</button>
        <p class="fine center">Didn't get it? <button type="button" class="link" id="resend" disabled>Resend in <span id="timer">30</span>s</button></p>
      </form>

      <div class="auth-help">
        <span>Trouble logging in?</span>
        <a href="/contact" class="link">Contact support</a>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/login.js') }}?v={{ filemtime(public_path('js/pages/login.js')) }}"></script>
@endpush
