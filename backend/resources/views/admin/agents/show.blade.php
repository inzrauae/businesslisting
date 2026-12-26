@extends('admin.layout')
@section('title', $a->code ? "Agent {$a->code}" : 'Agent application')

@section('content')
<p style="margin-bottom:14px"><a class="link" href="{{ route('admin.agents.index') }}">← All agents</a></p>
<div class="grid g-main">
  <div class="card">
    <h2>{{ $a->name }} <span class="b b-{{ $a->status === 'active' ? 'active' : ($a->status === 'pending' ? 'pending' : 'rejected') }}" style="margin-left:auto">{{ $a->statusLabel() }}</span></h2>
    <dl class="kv">
      <dt>Agent ID</dt><dd>{{ $a->code ?: 'Given when approved' }}</dd>
      <dt>NIC</dt><dd>{{ $a->nic ?: '—' }}</dd>
      <dt>Date of birth</dt><dd>{{ $a->dob?->format('d M Y') ?: '—' }}</dd>
      <dt>Mobile</dt><dd><a href="tel:{{ $a->phone }}">{{ $a->phone }}</a></dd>
      <dt>Email</dt><dd><a href="mailto:{{ $a->email }}">{{ $a->email }}</a></dd>
      <dt>Address</dt><dd>{{ $a->address ?: '—' }}</dd>
      <dt>District</dt><dd>{{ $a->district ?: '—' }}</dd>
      <dt>Bank</dt><dd>@if ($a->needsPayDetails())<span class="b b-pending">NIC photos or bank details not complete</span><br>@endif{{ $a->bank_name ?: '—' }}{{ $a->bank_branch ? ', ' . $a->bank_branch : '' }}</dd>
      <dt>Account</dt><dd>{{ $a->account_name ?: '—' }} · {{ $a->account_number ?: '—' }}</dd>
      <dt>Photos</dt><dd>@foreach (\App\Models\Agent::DOCUMENTS as $doc => $docLabel)@if ($a->{$doc})<a class="link" href="{{ route('admin.agents.document', [$a, $doc]) }}" target="_blank" rel="noopener">{{ $docLabel }}</a>@else<span class="muted">{{ $docLabel }}: not added</span>@endif{{ $loop->last ? '' : ' · ' }}@endforeach</dd>
      <dt>Applied</dt><dd>{{ $a->created_at->format('d M Y') }}@if ($a->approved_at) · approved {{ $a->approved_at->format('d M Y') }}@endif</dd>
      <dt>Last login</dt><dd>{{ $a->last_login_at ? $a->last_login_at->diffForHumans() : 'Never' }}</dd>
      @if ($a->code)<dt>This month</dt><dd>{{ $stats['ads'] }} ads published ({{ $stats['self'] }} by the agent, {{ $stats['customer'] }} by customers) · {{ $stats['packages'] }} broker packages sold · Rs. {{ number_format($stats['commission']) }} · {{ $stats['pending'] }} waiting</dd>@endif
    </dl>
    <div class="actions" style="margin-top:14px">
      @if (in_array($a->status, ['pending', 'rejected']))
        <form method="post" action="{{ route('admin.agents.approve', $a) }}">@csrf<button class="btn btn-ok">Approve and give agent ID</button></form>
      @endif
      @if ($a->status === 'pending')
        <form method="post" action="{{ route('admin.agents.reject', $a) }}" data-confirm="Reject this application?">@csrf<button class="btn btn-danger">Reject</button></form>
      @endif
      @if ($a->code)
        <a class="btn btn-out" href="{{ route('admin.listings.index', ['status' => 'all', 'agent' => $a->code]) }}">See this agent's ads</a>
        @if (in_array($a->status, ['active', 'stopped']))
          <form method="post" action="{{ route('admin.agents.update', $a) }}">@csrf @method('put')<input type="hidden" name="status" value="{{ $a->status === 'active' ? 'stopped' : 'active' }}"><button class="btn {{ $a->status === 'active' ? 'btn-danger' : 'btn-ok' }}">{{ $a->status === 'active' ? 'Stop agent' : 'Activate agent' }}</button></form>
        @endif
      @endif
      <form method="post" action="{{ route('admin.agents.destroy', $a) }}" data-confirm="Delete {{ $a->code ? 'agent ' . $a->code : 'this application' }} ({{ $a->name }}) for good? The login, details and NIC / passbook photos are removed. Their ads stay on the website but are no longer counted for any agent. To keep the history, use Stop instead.">@csrf @method('delete')<button class="btn btn-danger">Delete agent</button></form>
    </div>
  </div>

  <form class="card" method="post" action="{{ route('admin.agents.update', $a) }}">
    @csrf @method('put')
    <h2>Edit details</h2>
    <label class="f"><span>Full name</span><input class="input" name="name" value="{{ old('name', $a->name) }}" required></label>
    <label class="f"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email', $a->email) }}" required></label>
    <div class="row3" style="grid-template-columns:1fr 1fr">
      <label class="f"><span>Mobile</span><input class="input" name="phone" value="{{ old('phone', $a->phone) }}" required></label>
      <label class="f"><span>NIC</span><input class="input" name="nic" value="{{ old('nic', $a->nic) }}"></label>
      <label class="f"><span>Date of birth</span><input class="input" type="date" name="dob" value="{{ old('dob', $a->dob?->toDateString()) }}"></label>
      <label class="f"><span>District</span><select class="input" name="district"><option value="">—</option>@foreach ($districts as $d)<option @selected(old('district', $a->district) === $d)>{{ $d }}</option>@endforeach</select></label>
    </div>
    <label class="f"><span>Address</span><input class="input" name="address" value="{{ old('address', $a->address) }}"></label>
    <div class="row3" style="grid-template-columns:1fr 1fr">
      <label class="f"><span>Bank</span><input class="input" name="bank_name" value="{{ old('bank_name', $a->bank_name) }}"></label>
      <label class="f"><span>Branch</span><input class="input" name="bank_branch" value="{{ old('bank_branch', $a->bank_branch) }}"></label>
      <label class="f"><span>Account name</span><input class="input" name="account_name" value="{{ old('account_name', $a->account_name) }}"></label>
      <label class="f"><span>Account number</span><input class="input" name="account_number" value="{{ old('account_number', $a->account_number) }}"></label>
    </div>
    <label class="f"><span>Set a new password (if the agent forgot it)</span><input class="input" type="text" name="password" autocomplete="off" placeholder="Leave empty to keep the current password"></label>
    <button class="btn btn-dark">Save details</button>
  </form>
</div>
@endsection
