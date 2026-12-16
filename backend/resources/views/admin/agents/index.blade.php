@extends('admin.layout')
@section('title', 'Agents')

@section('content')
<form class="toolbar" method="get">
  <select class="input" name="month" onchange="this.form.submit()">
    @foreach ($months as $m)<option value="{{ $m->format('Y-m') }}" @selected($m->format('Y-m') === $month->format('Y-m'))>{{ $m->format('F Y') }}</option>@endforeach
  </select>
  <noscript><button class="btn btn-dark">Show</button></noscript>
  <a class="btn btn-out" href="{{ route('admin.agents.export', ['month' => $month->format('Y-m')]) }}">Download CSV ({{ $month->format('M Y') }})</a>
</form>

<div class="grid g4" style="margin-bottom:16px">
  <div class="stat hl"><span>Agent ads published</span><b>{{ $totals['ads'] }}</b><small>{{ $month->format('F Y') }}</small></div>
  <div class="stat"><span>Commission to pay</span><b>Rs. {{ number_format($totals['commission']) }}</b><small>{{ $month->format('F Y') }}</small></div>
  <div class="stat"><span>Waiting for approval</span><b>{{ $totals['pending'] }}</b><small>agent ads (counted once approved)</small></div>
  <div class="stat"><span>Agents</span><b>{{ $agents->where('agent_active', true)->count() }}</b><small>active · {{ $agents->where('agent_active', false)->count() }} stopped</small></div>
</div>

<div class="table-wrap" style="margin-bottom:20px">
  <table>
    <thead><tr><th>Agent</th>@foreach ($plans as $p)<th>{{ $p->name }}</th>@endforeach<th>Total ads</th><th>Commission</th><th>Waiting</th><th></th></tr></thead>
    <tbody>
    @forelse ($agents as $a)
      @php $s = $stats[$a->id] ?? \App\Support\AgentStats::empty(); @endphp
      <tr @unless ($a->agent_active) style="opacity:.6" @endunless>
        <td><b>{{ $a->agent_code }}</b> · {{ $a->name }}@unless ($a->agent_active) <span class="b b-blocked">Stopped</span>@endunless
          <br><span class="muted small">{{ $a->email }}@if ($a->phone) · {{ $a->phone }}@endif</span></td>
        @foreach ($plans as $p)<td>{{ $s['plans'][$p->id] ?? 0 }}</td>@endforeach
        <td><b>{{ $s['ads'] }}</b></td>
        <td class="nowrap"><b>Rs. {{ number_format($s['commission']) }}</b></td>
        <td>{{ $s['pending'] }}</td>
        <td class="actions">
          <a class="btn btn-sm btn-out" href="{{ route('admin.listings.index', ['status' => 'all', 'agent' => $a->agent_code]) }}">Ads</a>
          <details class="agent-edit"><summary class="btn btn-sm btn-out">Edit</summary>
            <form method="post" action="{{ route('admin.agents.update', $a) }}">@csrf @method('put')
              <label class="f"><span>Name</span><input class="input" name="name" value="{{ $a->name }}" required></label>
              <label class="f"><span>Mobile</span><input class="input" name="phone" value="{{ $a->phone }}" placeholder="07X XXX XXXX"></label>
              <button class="btn btn-sm btn-dark">Save</button>
            </form>
          </details>
          <form method="post" action="{{ route('admin.agents.update', $a) }}" @if ($a->agent_active) data-confirm="Stop agent {{ $a->agent_code }}? They can no longer use the agent dashboard and new ads can't use this ID. Their past ads stay counted." @endif>@csrf @method('put')
            <input type="hidden" name="agent_active" value="{{ $a->agent_active ? 0 : 1 }}">
            <button class="btn btn-sm {{ $a->agent_active ? 'btn-danger' : 'btn-ok' }}">{{ $a->agent_active ? 'Stop' : 'Activate' }}</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="{{ $plans->count() + 5 }}" class="empty">No agents yet. Add your first agent below.</td></tr>
    @endforelse
    </tbody>
    @if ($agents->isNotEmpty())
    <tfoot><tr><td><b>Total</b></td>
      @foreach ($plans as $p)<td><b>{{ collect($stats)->sum(fn ($s) => $s['plans'][$p->id] ?? 0) }}</b></td>@endforeach
      <td><b>{{ $totals['ads'] }}</b></td><td class="nowrap"><b>Rs. {{ number_format($totals['commission']) }}</b></td><td>{{ $totals['pending'] }}</td><td></td></tr></tfoot>
    @endif
  </table>
</div>

<div class="grid g2">
  <form class="card" method="post" action="{{ route('admin.agents.store') }}">
    @csrf
    <h2>Add an agent</h2>
    <p class="muted small" style="margin-bottom:12px">The agent gets the next agent ID (AG001, AG002…) and an email. They log in on the website with this email (we email them a login code) and see their own agent dashboard.</p>
    <label class="f"><span>Name</span><input class="input" name="name" value="{{ old('name') }}" required></label>
    <label class="f"><span>Email (used to log in)</span><input class="input" type="email" name="email" value="{{ old('email') }}" required></label>
    <label class="f"><span>Mobile (optional)</span><input class="input" name="phone" value="{{ old('phone') }}" placeholder="07X XXX XXXX"></label>
    <button class="btn btn-dark">Add agent</button>
  </form>

  <form class="card" method="post" action="{{ route('admin.agents.commission') }}">
    @csrf @method('put')
    <h2>Commission per ad</h2>
    <p class="muted small" style="margin-bottom:12px">Rs. paid to the agent for each ad that is approved and goes live, by package. A new rate applies to ads approved from now on; ads already counted keep their rate.</p>
    <div class="row3" style="grid-template-columns:1fr 1fr">
      @foreach ($plans as $p)
        <label class="f"><span>{{ $p->name }} (Rs.)</span><input class="input" type="number" min="0" name="commission[{{ $p->id }}]" value="{{ $p->agent_commission }}"></label>
      @endforeach
    </div>
    <button class="btn btn-dark">Save commission</button>
  </form>
</div>
<p class="muted small" style="margin-top:14px">How ads are counted: an ad is counted for an agent in the month it is first approved and goes live, with the package and commission it had then. Ads waiting for approval and rejected ads are not counted. Renewals and later upgrades are not counted again.</p>
@endsection
