@extends('site.layout')

@section('title', 'Become a Trilink agent | Trilink Holdings')
@section('description', 'Apply to become a Trilink Holdings agent: collect property and vehicle ads from customers and earn commission.')
@section('page', 'agent-register')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Become an agent</span></nav>
    <h1>Become a Trilink agent</h1>
    <p>Fill in this form to apply. We use these details to contact you and to pay your salary and commission.</p>
  </div>
</section>

<section class="section">
  <div class="container agent-narrow">
    @if ($errors->any())<p class="f-msg agent-errors">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('agent.register.store') }}" class="agent-form card-form">
      @csrf
      <h2 class="agent-h2">Your details</h2>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Full name (as on NIC)</span><input class="input" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name"></label>
        <label class="f-block"><span class="f-label">NIC number</span><input class="input" name="nic" value="{{ old('nic') }}" required maxlength="12" placeholder="901234567V or 199012345678" style="text-transform:uppercase"></label>
      </div>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" value="{{ old('phone') }}" required inputmode="tel" placeholder="07X XXX XXXX" autocomplete="tel"></label>
        <label class="f-block"><span class="f-label">Date of birth</span><input class="input" name="dob" type="date" value="{{ old('dob') }}"></label>
      </div>
      <label class="f-block"><span class="f-label">Address</span><input class="input" name="address" value="{{ old('address') }}" required maxlength="250" autocomplete="street-address"></label>
      <label class="f-block"><span class="f-label">District you work in</span>
        <select class="input" name="district"><option value="">Select</option>@foreach ($districts as $d)<option @selected(old('district') === $d)>{{ $d }}</option>@endforeach</select></label>

      <h2 class="agent-h2">Bank details <span class="muted small">(for salary payments)</span></h2>
      <p class="muted small">You can also add these later, but we need them before you can post ads as an agent.</p>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Bank</span><input class="input" name="bank_name" value="{{ old('bank_name') }}" maxlength="80" placeholder="e.g. Commercial Bank"></label>
        <label class="f-block"><span class="f-label">Branch</span><input class="input" name="bank_branch" value="{{ old('bank_branch') }}" maxlength="80"></label>
      </div>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Account holder name</span><input class="input" name="account_name" value="{{ old('account_name') }}" maxlength="80"></label>
        <label class="f-block"><span class="f-label">Account number</span><input class="input" name="account_number" value="{{ old('account_number') }}" maxlength="30" inputmode="numeric"></label>
      </div>

      <h2 class="agent-h2">Login</h2>
      <p class="muted small">After approval you log in with your agent ID (we email it to you) or this email, and this password.</p>
      <label class="f-block"><span class="f-label">Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" required maxlength="120" autocomplete="email"></label>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Password</span><input class="input" type="password" name="password" required minlength="8" autocomplete="new-password"><small class="hint">At least 8 characters, with letters and numbers.</small></label>
        <label class="f-block"><span class="f-label">Confirm password</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password"></label>
      </div>
      <label class="check"><input type="checkbox" name="agree" value="1" required @checked(old('agree'))><span>My details are correct, and I agree to the <a href="/legal#terms" target="_blank" class="link">terms of use</a>.</span></label>
      <button class="btn btn-gold">Send application</button>
      <p class="muted small">Already applied? <a class="link" href="{{ route('agent.login') }}">Agent login</a></p>
    </form>
  </div>
</section>
@endsection
