@extends('site.layout')

@section('title', 'My Ads | Trilink Holdings')
@section('description', 'Manage your ads and buyer messages on Trilink Holdings.')
@section('page', 'my-ads')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>My Ads</span></nav>
    <h1>My Ads</h1>
    <p>Hi {{ auth()->user()->name }} · {{ auth()->user()->email ?: \App\Support\Phone::display(auth()->user()->phone) }}</p>
  </div>
</section>

<section class="section">
  <div class="container">
    @php
      // the broker's packages that matter now: waiting for payment, or still running
      $brokerSubs = auth()->user()->brokerSubscriptions()->with('plan')
          ->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($a) => $a->where('status', 'active')->where('ends_at', '>', now())))
          ->latest()->get();
    @endphp
    @foreach ($brokerSubs as $bs)
      <div class="broker-box">
        <div>
          <b>Broker package: {{ $bs->name }}</b> <span class="muted small">({{ $bs->ref() }})</span>
          @if ($bs->status === 'pending')
            <p class="small">Waiting for payment: please pay <b>Rs. {{ number_format($bs->price) }}</b> using reference <b>{{ $bs->ref() }}</b>. It starts when we confirm the payment.</p>
          @else
            <p class="small"><b>{{ $bs->remaining() }} of {{ $bs->ads_limit }} ads left</b> · until {{ $bs->ends_at->format('j M Y') }} · each ad is a {{ $bs->plan?->name }} ad, no payment per ad.</p>
          @endif
        </div>
        @if ($bs->status === 'active' && $bs->remaining() > 0)<a href="/post-ad" class="btn btn-gold btn-sm">Post from my package</a>@endif
      </div>
    @endforeach
    <div class="my-top">
      <div class="seg" id="myTabs">
        <button class="active" data-tab="ads">My ads</button>
        <button data-tab="msgs">Messages <b class="f-count" id="newMsgs" hidden></b></button>
        <button data-tab="offers">Offers <b class="f-count" id="newOffers" hidden></b></button>
      </div>
      <div class="my-actions">
        @if (auth()->user()->isAgent())<a href="/agent" class="btn btn-dark">Agent dashboard</a>@endif
        <a href="/post-ad" class="btn btn-gold">+ Post a new ad</a>
        <button type="button" class="btn btn-outline" data-logout>Log out</button>
      </div>
    </div>

    <div id="adsPane">
      <div class="my-stats" id="myStats"></div>
      <div class="my-list" id="myList"><div class="loading-row"><span></span><span></span><span></span></div></div>
    </div>
    <div id="msgsPane" hidden>
      <div class="msg-list" id="msgList"></div>
    </div>
    <div id="offersPane" hidden>
      <h2 class="offers-h">Offers on my ads</h2>
      <div class="msg-list" id="offersIn"></div>
      <h2 class="offers-h">Offers I made</h2>
      <div class="msg-list" id="offersOut"></div>
    </div>
  </div>
</section>
@endsection

@section('after')
<dialog class="modal" id="upModal" aria-labelledby="upTitle">
  <form method="dialog" class="modal-card" id="upForm">
    <button type="submit" value="cancel" class="icon-close modal-x" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <h3 id="upTitle">Upgrade your ad</h3>
    <p class="muted" id="upFor"></p>
    <div id="upStep1">
      <div class="up-plans" id="upPlans"></div>
      <p class="fine">You pay only the difference. Your ad stays live and keeps its ID; the new package starts when we confirm your payment, and your end date is extended.</p>
      <button type="button" class="btn btn-gold btn-block" id="upSend">Request upgrade</button>
    </div>
    <div id="upStep2" hidden>
      <p><b>Upgrade requested.</b> Please pay <b id="upAmount"></b> and use <b id="upRef"></b> as the reference:</p>
      <pre class="bank-box" id="upBank"></pre>
      <p class="fine">We also emailed you these details. Your ad moves to the new package as soon as we confirm the payment.</p>
      <button type="submit" value="done" class="btn btn-dark btn-block">Done</button>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/my-ads.js') }}?v={{ filemtime(public_path('js/pages/my-ads.js')) }}"></script>
@endpush
