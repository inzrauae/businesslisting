@extends('site.layout')

@section('title', 'Ad Details | Trilink Holdings')
@section('description', 'View ad details, photos and contact the seller directly on Trilink Holdings.')
@section('page', 'listing')
@section('cta', 'off')
@section('body_class', 'has-actionbar')

@section('content')
  <div class="container detail-wrap" id="detail">
    @isset($ad) @include('site.partials.ad-ssr') @endisset
  </div>

  <section class="section alt" id="similarSection" hidden>
    <div class="container">
      <div class="section-head">
        <div><p class="eyebrow">You may also like</p><h2>Similar Ads</h2></div>
        <a href="/ads" class="link" id="similarMore">See more →</a>
      </div>
      <div class="listing-grid carousel" id="similar"></div>
    </div>
  </section>
@endsection

@section('after')
<!-- make an offer (bidding: amounts only, no messages) -->
<dialog class="modal" id="offerModal" aria-labelledby="offerTitle">
  <form method="dialog" class="modal-card" id="offerForm">
    <button type="submit" value="cancel" class="icon-close modal-x" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <h3 id="offerTitle">Make an offer</h3>
    <p class="muted" id="offerFor"></p>
    <div id="offerState"></div>
    <div id="offerFields">
      <label class="f-block"><span class="f-label" id="offerLabel">Your offer (LKR)</span><input class="input" type="number" name="amount" min="1" inputmode="numeric" placeholder="e.g. 6500000"></label>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" autocomplete="name" value="{{ auth('web')->user()?->name }}"></label>
        <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="{{ auth('web')->user()?->phone }}"></label>
      </div>
      <button type="submit" value="send" class="btn btn-gold btn-block" id="offerSend">Send offer to seller</button>
    </div>
    <p class="fine">The seller can accept, reject or send a counteroffer. We email you each time, and you can follow it in <a class="link" href="/my-ads#offers">My Ads &gt; Offers</a>. Never pay before you have inspected the item.</p>
  </form>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/listing.js') }}?v={{ filemtime(public_path('js/pages/listing.js')) }}"></script>
@endpush
