@extends('admin.layout')
@section('title', 'Ads')

@section('content')
@php $tabs = ['pending' => 'Waiting for review', 'live' => 'Live', 'rejected' => 'Rejected', 'expired' => 'Expired', 'sold' => 'Sold', 'all' => 'All']; @endphp
<div class="tabs">
  @foreach ($tabs as $key => $label)
    <a href="{{ route('admin.listings.index', ['status' => $key] + request()->only('q', 'plan', 'deal', 'group', 'agent')) }}" class="{{ $status === $key ? 'on' : '' }}">{{ $label }}@if (isset($counts[$key === 'live' ? 'active' : $key]))<b>{{ $counts[$key === 'live' ? 'active' : $key] }}</b>@endif</a>
  @endforeach
</div>
<form class="toolbar" method="get">
  <input type="hidden" name="status" value="{{ $status }}">
  <input class="input" name="q" value="{{ request('q') }}" placeholder="Search ad ID, title, phone or name">
  <select class="input" name="group" style="min-width:130px">
    <option value="">Property &amp; vehicles</option>
    <option value="property" @selected(request('group') === 'property')>Property</option>
    <option value="vehicle" @selected(request('group') === 'vehicle')>Vehicles</option>
  </select>
  <select class="input" name="deal" style="min-width:130px">
    <option value="">Sale &amp; rent</option>
    <option value="sale" @selected(request('deal') === 'sale')>For sale</option>
    <option value="rent" @selected(request('deal') === 'rent')>For rent</option>
  </select>
  <select class="input" name="plan" style="min-width:150px">
    <option value="">All packages</option>
    @foreach ($plans as $p)<option value="{{ $p->key }}" @selected(request('plan') === $p->key)>{{ $p->name }}</option>@endforeach
  </select>
  <input class="input" name="agent" value="{{ request('agent') }}" placeholder="Agent ID" style="min-width:110px;width:110px;text-transform:uppercase">
  <button class="btn btn-dark">Search</button>
  @if (request('q') || request('plan') || request('deal') || request('group') || request('agent'))<a class="btn btn-out" href="{{ route('admin.listings.index', ['status' => $status]) }}">Clear</a>@endif
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Ad</th><th>Price</th><th>Package</th><th>Seller</th><th>Status</th><th>Views</th><th></th></tr></thead>
    <tbody>
    @forelse ($listings as $l)
      @php $paid = $l->plan->isFree() || $l->broker_subscription_id || $l->payments->firstWhere('status', 'paid'); @endphp
      <tr>
        <td><a class="ad-cell" href="{{ route('admin.listings.show', $l) }}">
          @if ($l->photos->first())<img src="{{ $l->photos->first()->thumbUrl() }}" alt="">@else<span class="ph"></span>@endif
          <span><b>{{ \Illuminate\Support\Str::limit($l->title, 55) }}</b><small>{{ $l->ref }} · {{ $l->category->name }}@if ($l->deal === 'rent') <span class="b b-rent">For rent</span>@endif · {{ $l->district->name }}</small></span>
        </a></td>
        <td class="nowrap">Rs. {{ number_format($l->price) }}@if ($l->deal === 'rent')<br><span class="muted small">per {{ $l->rent_period ?: 'month' }}</span>@endif</td>
        <td><span class="b b-{{ $l->plan->key }}">{{ $l->plan->name }}</span>@if ($l->isVerifiedAd()) <span class="b b-active" title="Verified ad">✔ Verified</span>@endif @if ($l->broker_subscription_id)<br><span class="b b-offer" style="margin-top:4px">Broker package</span>@endif @unless ($paid)<br><span class="b b-pending" style="margin-top:4px">Unpaid</span>@endunless</td>
        <td class="small">{{ $l->contact_name }}<br><span class="muted">{{ $l->contact_phone }}</span>@if ($l->user?->is_verified) ✔@endif @if ($l->agent)<br><span class="b b-offer" title="{{ $l->agent->name }} · {{ $l->agent_posted ? 'posted by the agent' : 'customer typed the agent ID' }}">Agent {{ $l->agent->code }}{{ $l->agent_posted ? '' : ' (ID)' }}</span>@endif</td>
        <td><span class="b b-{{ $l->status }}">{{ $l->isLive() ? 'live' : $l->status }}</span>
          @if ($l->expires_at && $l->status === 'active')<br><span class="muted small">until {{ $l->expires_at->format('d M') }}</span>@endif</td>
        <td>{{ number_format($l->views) }}<br><span class="muted small">{{ $l->inquiries_count }} msg</span></td>
        <td class="actions">
          @if ($l->status === 'pending')
            <form method="post" action="{{ route('admin.listings.approve', $l) }}">@csrf<button class="btn btn-sm btn-ok" @unless ($paid) title="Payment not recorded yet" @endunless>Approve</button></form>
          @endif
          <a class="btn btn-sm btn-out" href="{{ route('admin.listings.show', $l) }}">Open</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">No ads here.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $listings->links() }}
@endsection
