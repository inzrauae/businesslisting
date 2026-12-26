@extends('site.layout')

@section('title', 'Agent dashboard | Trilink Holdings')
@section('description', 'Trilink agent dashboard: ads you brought in and your commission.')
@section('page', 'agent')
@section('cta', 'off')
@section('robots', 'noindex')

@php
  use App\Http\Controllers\AgentController;
  $counted = fn ($l) => $l->first_published_at && $l->first_published_at->between($month, $month->endOfMonth());
@endphp

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Agent dashboard</span></nav>
    <h1>Agent dashboard</h1>
    <p>{{ $agent->name }} · Agent ID <b class="agent-id">{{ $agent->code }}</b></p>
    <div class="agent-hero-actions">
      <a class="btn btn-outline-light btn-sm" href="{{ route('agent.profile') }}">My details</a>
      <form method="post" action="{{ route('agent.logout') }}">@csrf<button class="btn btn-outline-light btn-sm">Log out</button></form>
    </div>
  </div>
</section>

<section class="section">
  <div class="container agent-page">
    @if (session('ok'))<p class="agent-note">{{ session('ok') }}</p>@endif
    @if ($agent->needsPayDetails())
      <div class="agent-warn"><div><b>Please add your NIC and bank details</b><p class="small">Upload photos of your NIC (front and back) and add your bank details with a photo of your passbook's front page. We need them to pay your salary and commission. You can post ads for customers after adding them.</p></div>
        <a class="btn btn-gold" href="{{ route('agent.profile') }}">Add my details</a></div>
    @endif
    <div class="agent-link-card">
      <div>
        <b>Your agent link</b>
        <p class="muted small">Send this link to customers. Ads they post from it are counted under your ID <b>{{ $agent->code }}</b>. They can also type your ID in the "Agent ID" box on Post Ad.</p>
        <div class="agent-link-row">
          <input class="input" id="agentLink" value="{{ $link }}" readonly>
          <button type="button" class="btn btn-dark" id="copyLink">Copy</button>
          <a class="btn btn-outline" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode("Post your property or vehicle ad on Trilink Holdings: {$link}") }}">WhatsApp</a>
        </div>
        <p class="muted small" style="margin-top:10px">For brokers: this link opens the broker packages with your ID filled in. You earn a commission for each broker package sold.</p>
        <div class="agent-link-row">
          <input class="input" id="packageLink" value="{{ $packageLink }}" readonly>
          <button type="button" class="btn btn-dark" data-copy="packageLink">Copy</button>
          <a class="btn btn-outline" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode("Trilink Holdings broker packages, many ads with no payment per ad: {$packageLink}") }}">WhatsApp</a>
        </div>
      </div>
      <a href="{{ route('agent.post-ad') }}" class="btn btn-gold">+ Post an ad for a customer</a>
    </div>

    <form class="agent-month" method="get">
      <label><span class="muted small">Month</span>
        <select class="input" name="month" onchange="this.form.submit()">
          @foreach ($months as $m)<option value="{{ $m->format('Y-m') }}" @selected($m->format('Y-m') === $month->format('Y-m'))>{{ $m->format('F Y') }}</option>@endforeach
        </select>
      </label>
      <noscript><button class="btn btn-dark">Show</button></noscript>
    </form>

    <div class="agent-stats">
      <div><span>Ads published</span><b>{{ $stats['ads'] }}</b><small>{{ $stats['self'] }} posted by you · {{ $stats['customer'] }} by customers</small></div>
      <div><span>Broker packages sold</span><b>{{ $stats['packages'] }}</b><small>Rs. {{ number_format($stats['package_rs']) }} commission</small></div>
      <div><span>Waiting for approval</span><b>{{ $stats['pending'] }}</b><small>counted once approved</small></div>
      <div class="gold"><span>Commission</span><b>Rs. {{ number_format($stats['commission']) }}</b><small>{{ $month->format('F Y') }}</small></div>
      <div><span>All time</span><b>{{ $allTime }}</b><small>ads published</small></div>
    </div>

    <div class="agent-table-wrap">
      <table class="agent-table">
        <thead><tr><th>Package</th><th>Ads published</th><th>Commission per ad (now)</th><th>Commission</th></tr></thead>
        <tbody>
          @foreach ($plans as $p)
            @php $n = $stats['plans'][$p->id] ?? 0; @endphp
            <tr><td>{{ $p->name }}</td><td>{{ $n }}</td><td>{{ $p->agent_commission ? 'Rs. ' . number_format($p->agent_commission) : '—' }}</td><td>Rs. {{ number_format($stats['rs'][$p->id] ?? 0) }}</td></tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr><td>Broker packages sold</td><td>{{ $stats['packages'] }}</td><td>per package</td><td>Rs. {{ number_format($stats['package_rs']) }}</td></tr>
          <tr><td>Total</td><td>{{ $stats['ads'] }} ads · {{ $stats['packages'] }} packages</td><td></td><td>Rs. {{ number_format($stats['commission']) }}</td></tr>
        </tfoot>
      </table>
    </div>
    <p class="muted small">An ad is counted in the month it is first approved and goes live, with the package and commission it had then. Ads waiting for approval or rejected are not counted. Renewals are not counted again.
      A broker package is counted in the month its payment is confirmed, with the commission set for that package; ads posted from a broker package earn no per-ad commission.</p>

    <h2 class="agent-h2">Broker packages sold with your agent ID <span class="muted small">({{ $month->format('F Y') }} · {{ $stats['packages'] }})</span></h2>
    @if ($brokerPackages->isEmpty())
      <p class="muted">No broker package sold with your ID this month. Share your broker package link.</p>
    @else
      <div class="agent-table-wrap">
        <table class="agent-table">
          <thead><tr><th>Order</th><th>Broker</th><th>Package</th><th>Status</th><th>Paid</th><th>Commission</th></tr></thead>
          <tbody>
          @foreach ($brokerPackages as $bs)
            <tr>
              <td>{{ $bs->ref() }}</td>
              <td>{{ $bs->user?->name }}<br><span class="muted small">{{ $bs->user?->phone }}</span></td>
              <td>{{ $bs->name }}<br><span class="muted small">{{ $bs->ads_limit }} ads · Rs. {{ number_format($bs->price) }}</span></td>
              <td>{{ $bs->paid_at ? 'Paid' : 'Waiting for payment' }}</td>
              <td>{{ $bs->paid_at?->format('d M Y') ?? '—' }}</td>
              <td>{{ $bs->paid_at ? 'Rs. ' . number_format((int) $bs->agent_commission) : 'when paid' }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif

    @foreach ([['Ads you posted as an agent', $mine, 'You have not posted any ads for customers this month.'],
               ['Ads customers posted with your agent ID', $customers, 'No customer has used your agent ID this month yet. Share your agent link.']] as [$heading, $list, $none])
      <h2 class="agent-h2">{{ $heading }} <span class="muted small">({{ $month->format('F Y') }} · {{ $list->count() }})</span></h2>
      @if ($list->isEmpty())
        <p class="muted">{{ $none }}</p>
      @else
        <div class="agent-table-wrap">
          <table class="agent-table">
            <thead><tr><th>Ad</th><th>Customer</th><th>Package</th><th>Status</th><th>Published</th><th>Counted</th>@if ($list === $mine)<th></th>@endif</tr></thead>
            <tbody>
            @foreach ($list as $l)
              <tr>
                <td>@if ($l->isLive() && ! $l->trashed())<a class="link" href="{{ route('ad', $l->ref) }}" target="_blank">{{ $l->ref }}</a>@else{{ $l->ref }}@endif<br><span class="muted small">{{ \Illuminate\Support\Str::limit($l->title, 45) }}</span></td>
                <td>{{ $l->contact_name }}<br><span class="muted small">{{ $l->contact_phone }}</span></td>
                <td>{{ $l->plan?->name }}</td>
                <td>{{ AgentController::statusLabel($l) }}</td>
                <td>{{ $l->first_published_at?->format('d M Y') ?? '—' }}</td>
                <td>{{ $counted($l) ? '✔' : '—' }}</td>
                @if ($list === $mine)
                  <td class="agent-ad-actions">
                    @if (! $l->trashed() && in_array($l->status, \App\Http\Controllers\Api\AccountController::EDITABLE, true))
                      <a class="btn btn-sm btn-dark" href="{{ route('agent.ads.edit', $l->ref) }}">Edit</a>
                    @endif
                    @php $bigger = $upgradePlans->filter(fn ($p) => $p->price > ($l->plan?->price ?? 0)); $upWaiting = $l->payments->isNotEmpty(); @endphp
                    @if (! $l->trashed() && $l->status === 'active' && $l->isLive() && $bigger->isNotEmpty() && ! $upWaiting)
                      <form method="post" action="{{ route('agent.ads.upgrade', $l->ref) }}" class="agent-upgrade">@csrf
                        <select class="input" name="plan" aria-label="Upgrade {{ $l->ref }} to">
                          @foreach ($bigger as $p)<option value="{{ $p->key }}">{{ $p->name }} (+Rs. {{ number_format($p->price - $l->plan->price) }})</option>@endforeach
                        </select>
                        <button class="btn btn-sm btn-gold">Upgrade</button>
                      </form>
                    @elseif ($upWaiting)
                      <span class="muted small">Upgrade waiting for payment</span>
                    @endif
                  </td>
                @endif
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    @endforeach
  </div>
</section>
@endsection

@push('scripts')
<script>
  const flash = sessionStorage.getItem('trilink_flash'); // after saving an edited ad
  if (flash) { sessionStorage.removeItem('trilink_flash'); setTimeout(() => toast(flash), 400); }
  document.querySelectorAll('#copyLink, [data-copy]').forEach(b => b.addEventListener('click', async () => {
    const box = document.getElementById(b.dataset.copy || 'agentLink');
    try { await navigator.clipboard.writeText(box.value); } catch { box.select(); document.execCommand('copy'); }
    toast('Link copied');
  }));
</script>
@endpush
