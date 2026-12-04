@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
<div class="grid g4" style="margin-bottom:16px">
  <a class="stat hl" href="{{ route('admin.listings.index', ['status' => 'pending']) }}"><span>Waiting for review</span><b>{{ $stats['pending'] }}</b><small>ads to approve</small></a>
  <a class="stat" href="{{ route('admin.listings.index', ['status' => 'live']) }}"><span>Live ads</span><b>{{ number_format($stats['live']) }}</b><small>{{ $stats['live_rent'] }} for rent · {{ $stats['expiring'] }} ending in 3 days</small></a>
  <a class="stat" href="{{ route('admin.payments.index') }}"><span>Unpaid packages</span><b>{{ $stats['unpaid'] }}</b><small>Rs. {{ number_format($stats['unpaid_sum']) }} to collect</small></a>
  <a class="stat" href="{{ route('admin.payments.index', ['status' => 'paid']) }}"><span>Revenue this month</span><b>Rs. {{ number_format($stats['revenue_month']) }}</b><small>paid packages</small></a>
</div>
<div class="grid g4" style="margin-bottom:20px">
  <a class="stat" href="{{ route('admin.messages.index') }}"><span>New messages</span><b>{{ $stats['messages'] }}</b><small>from the contact form</small></a>
  <a class="stat" href="{{ route('admin.messages.index', ['tab' => 'inquiries']) }}"><span>Buyer inquiries</span><b>{{ $stats['inquiries_week'] }}</b><small>in the last 7 days</small></a>
  <a class="stat" href="{{ route('admin.users.index') }}"><span>Users</span><b>{{ number_format($stats['users']) }}</b><small>{{ $stats['new_users_week'] }} new this week</small></a>
  <div class="stat"><span>Live ads by package</span>
    <small style="display:block;margin-top:8px">@forelse ($byPlan as $name => $n){{ $name }}: <b style="display:inline;font-size:14px">{{ $n }}</b>@if (! $loop->last) · @endif @empty — @endforelse</small>
  </div>
</div>

<div class="grid g-main">
  <div class="card">
    <h2>Ads waiting for review <a href="{{ route('admin.listings.index', ['status' => 'pending']) }}">See all →</a></h2>
    @forelse ($pendingAds as $l)
      <div class="ad-cell" style="padding:10px 0;border-top:1px solid var(--line)">
        @if ($l->photos->first())<img src="{{ $l->photos->first()->thumbUrl() }}" alt="">@else<span class="ph"></span>@endif
        <div style="flex:1;min-width:0">
          <b>{{ $l->title }}</b>
          <small>{{ $l->ref }} · {{ $l->category->name }} · {{ $l->district->name }} · Rs. {{ number_format($l->price) }} · {{ $l->created_at->diffForHumans() }}</small>
        </div>
        <span class="b b-{{ $l->plan->key }}">{{ $l->plan->name }}</span>
        @if (! $l->plan->isFree())
          <span class="b {{ $l->payments->firstWhere('status', 'paid') ? 'b-paid' : 'b-pending' }}">{{ $l->payments->firstWhere('status', 'paid') ? 'Paid' : 'Unpaid' }}</span>
        @endif
        <a class="btn btn-sm btn-dark" href="{{ route('admin.listings.show', $l) }}">Review</a>
      </div>
    @empty
      <p class="empty">Nothing to review. 🎉</p>
    @endforelse
  </div>

  <div class="card">
    <h2>Recent payments <a href="{{ route('admin.payments.index', ['status' => 'all']) }}">All →</a></h2>
    @forelse ($recentPayments as $p)
      <div style="display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-top:1px solid var(--line)">
        <div><b>Rs. {{ number_format($p->amount) }}</b> <span class="muted small">{{ $p->plan->name }} · {{ $p->listing?->ref }}</span><br><span class="muted small">{{ $p->created_at->diffForHumans() }}</span></div>
        <span class="b b-{{ $p->status }}">{{ $p->status }}</span>
      </div>
    @empty
      <p class="empty">No payments yet.</p>
    @endforelse
  </div>
</div>
@endsection
