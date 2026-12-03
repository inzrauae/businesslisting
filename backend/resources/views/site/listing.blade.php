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
<!-- make an offer -->
<dialog class="modal" id="offerModal" aria-labelledby="offerTitle">
  <form method="dialog" class="modal-card" id="offerForm">
    <button type="submit" value="cancel" class="icon-close modal-x" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <h3 id="offerTitle">Make an offer</h3>
    <p class="muted" id="offerFor"></p>
    <label class="f-block"><span class="f-label">Your offer (LKR)</span><input class="input" type="number" name="amount" min="1" required inputmode="numeric" placeholder="e.g. 6,500,000"></label>
    <div class="f-row">
      <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" required autocomplete="name" value="{{ auth()->user()?->name }}"></label>
      <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="{{ auth()->user()?->phone }}"></label>
    </div>
    <label class="f-block"><span class="f-label">Message (optional)</span><textarea class="input" name="msg" rows="3" maxlength="4000" data-words="600" placeholder="When can I inspect it?"></textarea><small class="hint word-count"></small></label>
    <button type="submit" value="send" class="btn btn-gold btn-block">Send offer to seller</button>
    <p class="fine">Your offer is sent to the seller through Trilink. Never pay before you have inspected the item.</p>
  </form>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/listing.js') }}?v={{ filemtime(public_path('js/pages/listing.js')) }}"></script>
@endpush
