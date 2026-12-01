@extends('admin.layout')
@section('title', 'My account')

@section('content')
<form class="card" method="post" action="{{ route('admin.account.update') }}" style="max-width:560px" autocomplete="off">
  @csrf @method('put')
  <h2>Login details</h2>
  <label class="f"><span>Your name</span><input class="input" name="name" value="{{ old('name', $user->name) }}" required maxlength="80"></label>
  <label class="f"><span>Login email</span><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="120"></label>

  <h2 style="margin-top:22px">Change password</h2>
  <p class="muted small">Leave these empty to keep your current password. At least 10 characters, with letters and numbers.</p>
  <div class="row">
    <label class="f"><span>New password</span><input class="input" type="password" name="password" autocomplete="new-password" minlength="10"></label>
    <label class="f"><span>New password again</span><input class="input" type="password" name="password_confirmation" autocomplete="new-password" minlength="10"></label>
  </div>

  <label class="f" style="margin-top:14px"><span>Current password (needed to save any change)</span><input class="input" type="password" name="current_password" required autocomplete="current-password"></label>
  <button class="btn btn-dark" style="margin-top:10px">Save</button>
</form>
@endsection
