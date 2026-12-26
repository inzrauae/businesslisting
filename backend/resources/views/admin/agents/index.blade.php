@extends('admin.layout')
@section('title', 'Agents')

@section('content')
<form class="toolbar" method="get">
  <select class="input" name="month" onchange="this.form.submit()">
    @foreach ($months as $m)<option value="{{ $m->format('Y-m') }}" @selected($m->format('Y-m') === $month->format('Y-m'))>{{ $m->format('F Y') }}</option>@endforeach
  </select>
  <noscript><button class="btn btn-dark">Show</button></noscript>
  <a class="btn btn-out" href="{{ route('admin.agents.export', ['month' => $month->format('Y-m')]) }}">Download CSV with bank details ({{ $month->format('M Y') }})</a>
</form>

<div class="grid g4" style="margin-bottom:16px">
  <div class="stat hl"><span>Agent ads published</span><b>{{ $totals['ads'] }}</b><small>{{ $totals['self'] }} by agents · {{ $totals['customer'] }} by customers · {{ $month->format('M Y') }}</small></div>
  <div class="stat"><span>Commission to pay</span><b>Rs. {{ number_format($totals['commission']) }}</b><small>{{ $month->format('F Y') }} · incl. Rs. {{ number_format($totals['package_rs']) }} for {{ $totals['packages'] }} broker packages</small></div>
  <div class="stat"><span>New applications</span><b>{{ $applications->count() }}</b><small>waiting for approval</small></div>
  <div class="stat"><span>Agents</span><b>{{ $agents->where('status', 'active')->count() }}</b><small>active · {{ $agents->where('status', 'stopped')->count() }} stopped</small></div>
</div>

@if ($applications->isNotEmpty())
<h2 class="sec-title">New applications</h2>
<div class="table-wrap" style="margin-bottom:20px">
  <table>
    <thead><tr><th>Applicant</th><th>NIC</th><th>Area</th><th>Applied</th><th></th></tr></thead>
    <tbody>
    @foreach ($applications as $a)
      <tr>
        <td><b>{{ $a->name }}</b><br><span class="muted small">{{ $a->phone }} · {{ $a->email }}</span></td>
        <td>{{ $a->nic }}</td>
        <td class="small">{{ $a->district ?: '—' }}<br><span class="muted">{{ \Illuminate\Support\Str::limit($a->address, 40) }}</span></td>
        <td class="small">{{ $a->created_at->format('d M Y') }}</td>
        <td class="actions">
          <a class="btn btn-sm btn-out" href="{{ route('admin.agents.show', $a) }}">Details</a>
          <form method="post" action="{{ route('admin.agents.approve', $a) }}">@csrf<button class="btn btn-sm btn-ok">Approve</button></form>
          <form method="post" action="{{ route('admin.agents.reject', $a) }}" data-confirm="Reject {{ $a->name }}'s application? They will get an email.">@csrf<button class="btn btn-sm btn-danger">Reject</button></form>
          <form method="post" action="{{ route('admin.agents.destroy', $a) }}" data-confirm="Delete {{ $a->name }}'s application? It is removed for good and no email is sent.">@csrf @method('delete')<button class="btn btn-sm btn-out">Delete</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif

<h2 class="sec-title">Agents · {{ $month->format('F Y') }}</h2>
<div class="table-wrap" style="margin-bottom:20px">
  <table>
    <thead><tr><th>Agent</th>@foreach ($plans as $p)<th>{{ $p->name }}</th>@endforeach<th>By agent</th><th>By customers</th><th>Total ads</th><th>Broker packages</th><th>Commission</th><th>Waiting</th><th></th></tr></thead>
    <tbody>
    @forelse ($agents as $a)
      @php $s = $stats[$a->id] ?? \App\Support\AgentStats::empty(); @endphp
      <tr @if ($a->status !== 'active') style="opacity:.6" @endif>
        <td><b>{{ $a->code }}</b> · {{ $a->name }}@if ($a->status !== 'active') <span class="b b-blocked">Stopped</span>@endif @if ($a->needsPayDetails()) <span class="b b-pending" title="NIC photos or bank details missing">No bank details</span>@endif
          <br><span class="muted small">{{ $a->phone }} · {{ $a->email }}</span></td>
        @foreach ($plans as $p)<td>{{ $s['plans'][$p->id] ?? 0 }}</td>@endforeach
        <td>{{ $s['self'] }}</td>
        <td>{{ $s['customer'] }}</td>
        <td><b>{{ $s['ads'] }}</b></td>
        <td>{{ $s['packages'] }}@if ($s['package_rs'])<br><span class="muted small nowrap">Rs. {{ number_format($s['package_rs']) }}</span>@endif</td>
        <td class="nowrap"><b>Rs. {{ number_format($s['commission']) }}</b></td>
        <td>{{ $s['pending'] }}</td>
        <td class="actions">
          <a class="btn btn-sm btn-out" href="{{ route('admin.listings.index', ['status' => 'all', 'agent' => $a->code]) }}">Ads</a>
          <a class="btn btn-sm btn-out" href="{{ route('admin.agents.show', $a) }}">Details</a>
          <form method="post" action="{{ route('admin.agents.update', $a) }}" @if ($a->status === 'active') data-confirm="Stop agent {{ $a->code }}? They can't log in and new ads can't use this ID. Their past ads stay counted." @endif>@csrf @method('put')
            <input type="hidden" name="status" value="{{ $a->status === 'active' ? 'stopped' : 'active' }}">
            <button class="btn btn-sm {{ $a->status === 'active' ? 'btn-danger' : 'btn-ok' }}">{{ $a->status === 'active' ? 'Stop' : 'Activate' }}</button>
          </form>
          <form method="post" action="{{ route('admin.agents.destroy', $a) }}" data-confirm="Delete agent {{ $a->code }} ({{ $a->name }}) for good? Their login, details and NIC / passbook photos are removed. Their ads stay on the website but are no longer counted for any agent, so they leave the commission reports. To keep the history, use Stop instead.">@csrf @method('delete')<button class="btn btn-sm btn-danger">Delete</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="{{ $plans->count() + 8 }}" class="empty">No agents yet. Agents apply on the website at <a class="link" href="{{ route('agent.register') }}" target="_blank">{{ route('agent.register') }}</a>.</td></tr>
    @endforelse
    </tbody>
    @if ($agents->isNotEmpty())
    <tfoot><tr><td><b>Total</b></td>
      @foreach ($plans as $p)<td><b>{{ collect($stats)->sum(fn ($s) => $s['plans'][$p->id] ?? 0) }}</b></td>@endforeach
      <td><b>{{ $totals['self'] }}</b></td><td><b>{{ $totals['customer'] }}</b></td>
      <td><b>{{ $totals['ads'] }}</b></td><td><b>{{ $totals['packages'] }}</b></td><td class="nowrap"><b>Rs. {{ number_format($totals['commission']) }}</b></td><td>{{ $totals['pending'] }}</td><td></td></tr></tfoot>
    @endif
  </table>
</div>

<div class="grid g2">
  <div class="card">
    <h2>Agent registration</h2>
    <p class="muted small" style="margin-bottom:10px">Agents apply with the registration form on the website (name, NIC number, mobile, address, district and a password). You approve them here; they then get an agent ID (TLA001, TLA002…) by email and log in with it at the agent login, which is separate from the normal website login. After logging in they add photos of their NIC (front and back) and their bank details with a photo of the passbook's front page; they can't post ads until these are added.</p>
    <p class="small"><b>Registration form:</b> <a class="link" href="{{ route('agent.register') }}" target="_blank">{{ route('agent.register') }}</a><br>
      <b>Agent login:</b> <a class="link" href="{{ route('agent.login') }}" target="_blank">{{ route('agent.login') }}</a></p>
    @if ($rejected->isNotEmpty())
      <details style="margin-top:10px"><summary class="small">Not approved ({{ $rejected->count() }})</summary>
        <ul class="small" style="margin-top:6px">@foreach ($rejected as $r)<li><a class="link" href="{{ route('admin.agents.show', $r) }}">{{ $r->name }}</a> · {{ $r->phone }} · {{ $r->created_at->format('d M Y') }}
                  <form method="post" action="{{ route('admin.agents.destroy', $r) }}" style="display:inline" data-confirm="Delete {{ $r->name }}'s application for good?">@csrf @method('delete')<button class="link" style="background:none;border:0;color:#c62828;cursor:pointer">Delete</button></form></li>@endforeach</ul>
      </details>
    @endif
  </div>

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
<p class="muted small" style="margin-top:14px">How ads are counted: an ad is counted for an agent in the month it is first approved and goes live, with the package and commission it had then. "By agent" = posted from the agent's account; "By customers" = a customer posted it and typed the agent ID. Ads waiting for approval and rejected ads are not counted. "Broker packages" = broker packages bought with the agent's ID, counted in the month the payment is recorded, with the commission set on each package in Admin &gt; Brokers; ads from a broker package earn no per-ad commission.</p>
@endsection
