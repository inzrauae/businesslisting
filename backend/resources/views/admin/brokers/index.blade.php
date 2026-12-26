@extends('admin.layout')
@section('title', 'Brokers')

@section('content')
<div class="grid g4" style="margin-bottom:16px">
  <a class="stat hl" href="{{ route('admin.brokers.index', ['status' => 'pending']) }}"><span>Waiting for payment</span><b>{{ $counts['pending'] }}</b><small>broker orders</small></a>
  <a class="stat" href="{{ route('admin.brokers.index', ['status' => 'active']) }}"><span>Active broker packages</span><b>{{ $counts['active'] }}</b><small>running now</small></a>
  <div class="stat"><span>Broker revenue</span><b>Rs. {{ number_format($revenue) }}</b><small>paid this month</small></div>
  <div class="stat"><span>Packages on sale</span><b>{{ $packages->where('is_active', true)->count() }}</b><small>shown on the Packages page</small></div>
</div>

<h2 class="sec-title">Broker orders</h2>
<div class="tabs">
  @foreach (['pending' => 'Waiting for payment', 'active' => 'Active', 'ended' => 'Ended / cancelled', 'all' => 'All'] as $key => $label)
    <a href="{{ route('admin.brokers.index', ['status' => $key]) }}" class="{{ $status === $key ? 'on' : '' }}">{{ $label }}</a>
  @endforeach
</div>
<div class="table-wrap" style="margin-bottom:24px">
  <table>
    <thead><tr><th>Order</th><th>Broker</th><th>Package</th><th>Ads used</th><th>Period</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($subs as $s)
      <tr>
        <td><b>{{ $s->ref() }}</b><br><span class="muted small">{{ $s->created_at->format('d M Y') }}</span></td>
        <td>{{ $s->user?->name }}<br><span class="muted small">{{ $s->user?->email }}@if ($s->user?->phone) · {{ $s->user->phone }}@endif</span>
          @if ($s->agent)<br><span class="small">Agent <a class="link" href="{{ route('admin.agents.show', $s->agent) }}">{{ $s->agent->code }}</a>@if ($s->paid_at) · Rs. {{ number_format((int) $s->agent_commission) }}@endif</span>@endif</td>
        <td><b>{{ $s->name }}</b><br><span class="muted small">Rs. {{ number_format($s->price) }} · {{ $s->ads_limit }} ads · {{ $s->plan?->name }} ads</span></td>
        <td><b>{{ $s->used_count }}</b> / {{ $s->ads_limit }}@if ($s->used_count)<br><a class="muted small" href="{{ route('admin.listings.index', ['status' => 'all', 'q' => $s->user?->phone]) }}">see ads</a>@endif</td>
        <td class="small">@if ($s->starts_at){{ $s->starts_at->format('d M Y') }} → {{ $s->ends_at->format('d M Y') }}@if ($s->paid_at)<br><span class="muted">paid {{ $s->paid_at->format('d M') }} · {{ str_replace('_', ' ', $s->method) }}{{ $s->reference ? ' · ' . $s->reference : '' }}</span>@endif @else<span class="muted">starts when paid</span>@endif</td>
        <td><span class="b b-{{ $s->status === 'pending' ? 'pending' : ($s->isRunning() ? 'active' : 'rejected') }}">{{ $s->stateLabel() }}</span></td>
        <td class="actions">
          @if ($s->status === 'pending')
            <form method="post" action="{{ route('admin.brokers.activate', $s) }}" class="pay-form">@csrf
              <select class="input" name="method" style="height:34px;width:auto"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="online">Online</option></select>
              <input class="input" name="reference" placeholder="Slip / ref no." style="height:34px;width:120px">
              <button class="btn btn-sm btn-ok">Paid, start package</button>
            </form>
          @endif
          @if (in_array($s->status, ['pending', 'active']))
            <form method="post" action="{{ route('admin.brokers.cancel', $s) }}" data-confirm="Cancel broker order {{ $s->ref() }}? The broker can't post new ads from it.">@csrf<button class="btn btn-sm btn-danger">Cancel</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">No broker orders here.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $subs->links() }}

<h2 class="sec-title">Broker packages</h2>
<p class="muted small" style="margin-bottom:10px">What brokers can buy on the Packages page. "Each ad gets" decides each ad's listing time, photos and features. Changes apply to new orders; brokers who already bought a package keep what they paid for.</p>
<div class="grid g2" style="margin-bottom:16px">
  @foreach ($packages as $p)
    <form class="card" method="post" action="{{ route('admin.brokers.packages.update', $p) }}" @unless ($p->is_active) style="opacity:.65" @endunless>
      @csrf @method('put')
      <h2>{{ $p->name }} @unless ($p->is_active)<span class="b b-blocked">Hidden</span>@endunless <span class="muted small" style="margin-left:auto;font-family:Inter">{{ $p->subscriptions_count }} orders</span></h2>
      @include('admin.brokers.fields', ['p' => $p])
      <div class="actions" style="margin-top:6px">
        <button class="btn btn-dark btn-sm">Save</button>
        <button class="btn btn-out btn-sm" form="toggle-{{ $p->id }}">{{ $p->is_active ? 'Hide from website' : 'Show on website' }}</button>
        <button class="btn btn-danger btn-sm" form="delete-{{ $p->id }}">Delete</button>
      </div>
    </form>
    <form id="toggle-{{ $p->id }}" method="post" action="{{ route('admin.brokers.packages.update', $p) }}" hidden>@csrf @method('put')<input type="hidden" name="is_active" value="{{ $p->is_active ? 0 : 1 }}"></form>
    <form id="delete-{{ $p->id }}" method="post" action="{{ route('admin.brokers.packages.destroy', $p) }}" data-confirm="Delete broker package {{ $p->name }}? If it has orders it is hidden instead." hidden>@csrf @method('delete')</form>
  @endforeach

  <form class="card" method="post" action="{{ route('admin.brokers.packages.store') }}">
    @csrf
    <h2>Add a broker package</h2>
    @include('admin.brokers.fields', ['p' => null])
    <button class="btn btn-dark btn-sm" style="margin-top:6px">Add package</button>
  </form>
</div>
@endsection
