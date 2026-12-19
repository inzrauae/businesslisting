@extends('site.layout')

@section('title', 'My details | Trilink agent')
@section('description', 'Your Trilink agent details.')
@section('page', 'agent-profile')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="{{ route('agent.dashboard') }}">Agent dashboard</a><span>/</span><span>My details</span></nav>
    <h1>My details</h1>
    <p>{{ $agent->name }} · Agent ID <b class="agent-id">{{ $agent->code }}</b></p>
  </div>
</section>

<section class="section">
  <div class="container agent-narrow">
    @if (session('ok'))<p class="agent-note">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p class="f-msg agent-errors">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('agent.profile.update') }}" class="agent-form card-form" enctype="multipart/form-data">
      @csrf @method('put')
      <h2 class="agent-h2">Personal details</h2>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Full name</span><input class="input" value="{{ $agent->name }}" disabled><small class="hint">To change your name or email, contact Trilink.</small></label>
        <label class="f-block"><span class="f-label">Email</span><input class="input" value="{{ $agent->email }}" disabled></label>
      </div>
      <div class="f-row">
        <label class="f-block"><span class="f-label">NIC number</span><input class="input" name="nic" value="{{ old('nic', $agent->nic) }}" required maxlength="12" style="text-transform:uppercase"></label>
        <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" value="{{ old('phone', $agent->phone) }}" required inputmode="tel"></label>
      </div>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Date of birth</span><input class="input" name="dob" type="date" value="{{ old('dob', $agent->dob?->toDateString()) }}"></label>
        <label class="f-block"><span class="f-label">District you work in</span>
          <select class="input" name="district"><option value="">Select</option>@foreach ($districts as $d)<option @selected(old('district', $agent->district) === $d)>{{ $d }}</option>@endforeach</select></label>
      </div>
      <label class="f-block"><span class="f-label">Address</span><input class="input" name="address" value="{{ old('address', $agent->address) }}" required maxlength="250"></label>

      <h2 class="agent-h2">NIC photos</h2>
      <p class="muted small">Clear photos of both sides of your NIC (JPG, PNG or PDF, up to 8 MB). Only Trilink staff can see them.</p>
      <div class="f-row">
        @foreach (['nic_front' => 'NIC front', 'nic_back' => 'NIC back'] as $doc => $docLabel)
          @include('site.partials.agent-doc', ['doc' => $doc, 'label' => $docLabel])
        @endforeach
      </div>

      <h2 class="agent-h2">Bank details <span class="muted small">(for salary payments)</span></h2>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Bank</span><input class="input" name="bank_name" value="{{ old('bank_name', $agent->bank_name) }}" required maxlength="80"></label>
        <label class="f-block"><span class="f-label">Branch</span><input class="input" name="bank_branch" value="{{ old('bank_branch', $agent->bank_branch) }}" required maxlength="80"></label>
      </div>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Account holder name</span><input class="input" name="account_name" value="{{ old('account_name', $agent->account_name) }}" required maxlength="80"></label>
        <label class="f-block"><span class="f-label">Account number</span><input class="input" name="account_number" value="{{ old('account_number', $agent->account_number) }}" required maxlength="30" inputmode="numeric"></label>
      </div>
      <div class="f-row">
        @include('site.partials.agent-doc', ['doc' => 'passbook', 'label' => 'Bank passbook front page photo'])
      </div>

      <h2 class="agent-h2">Change password <span class="muted small">(optional)</span></h2>
      <div class="f-row three">
        <label class="f-block"><span class="f-label">Current password</span><input class="input" type="password" name="current_password" autocomplete="current-password"></label>
        <label class="f-block"><span class="f-label">New password</span><input class="input" type="password" name="password" minlength="8" autocomplete="new-password"></label>
        <label class="f-block"><span class="f-label">Confirm new password</span><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></label>
      </div>
      <div class="agent-form-actions">
        <button class="btn btn-gold">Save my details</button>
        <a class="btn btn-outline" href="{{ route('agent.dashboard') }}">Back to dashboard</a>
      </div>
    </form>
  </div>
</section>
@endsection
