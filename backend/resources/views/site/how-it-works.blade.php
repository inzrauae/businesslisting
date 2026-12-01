@extends('site.layout')

@section('title', 'How It Works & Safety Tips | Trilink Holdings')
@section('description', 'How to buy and sell properties and vehicles on Trilink Holdings, and how to stay safe.')
@section('page', 'how')

@section('content')
<section class="page-hero">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>How It Works</span></nav>
    <h1>How Trilink Works</h1>
    <p>Simple and transparent. Sellers pay only for their ad package, and buyers contact sellers directly.</p>
    <div class="hero-jump"><a href="#sell" class="btn btn-gold btn-sm">For sellers</a><a href="#buy" class="btn btn-outline-light btn-sm">For buyers</a><a href="#safety" class="btn btn-outline-light btn-sm">Safety tips</a></div>
  </div>
</section>

<section class="section how" id="sell">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">For sellers, owners &amp; dealers</p><h2>Selling in 4 Steps</h2></div></div>
    <div class="steps">
      <div class="step"><span class="step-n">1</span><h4>Create your account</h4><p>Register free with your email. We confirm it with a one-time code.</p></div>
      <div class="step"><span class="step-n">2</span><h4>Choose a package</h4><p>Start free, or pick Basic, Standard or Premium for more days, photos and reach.</p></div>
      <div class="step"><span class="step-n">3</span><h4>We review &amp; publish</h4><p>Our team checks your ad and puts it live. Premium ads are designed for you.</p></div>
      <div class="step"><span class="step-n">4</span><h4>Talk to buyers</h4><p>Buyers call or WhatsApp you directly. You keep 100% of the sale price.</p></div>
    </div>
    <div class="section-foot"><a href="/post-ad" class="btn btn-gold">Post your ad free</a><a href="/packages" class="btn btn-outline">See packages</a></div>
  </div>
</section>

<section class="section how alt" id="buy">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">For buyers</p><h2>Buying in 4 Steps</h2></div></div>
    <div class="steps">
      <div class="step"><span class="step-n">1</span><h4>Search or use the map</h4><p>Filter by district, category and price, or browse ads on the map.</p></div>
      <div class="step"><span class="step-n">2</span><h4>Save &amp; get alerts</h4><p>Add ads to your saved list and get notified when a price drops.</p></div>
      <div class="step"><span class="step-n">3</span><h4>Contact the seller</h4><p>Call or WhatsApp the seller directly. No middleman, no extra fees.</p></div>
      <div class="step"><span class="step-n">4</span><h4>Inspect, then pay</h4><p>Always view the property or vehicle and check documents before paying.</p></div>
    </div>
    <div class="section-foot"><a href="/ads" class="btn btn-dark">Start searching</a><a href="/map" class="btn btn-outline">Open map</a></div>
  </div>
</section>

<section class="section" id="safety">
  <div class="container safety-wrap">
    <div class="safety-copy">
      <p class="eyebrow">Buy &amp; sell safely</p>
      <h2>Your Safety Comes First</h2>
      <p class="muted">Most deals go smoothly. Follow these simple tips to protect your money every time.</p>
      <div class="support-card">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3z"/><path d="M12 8v5M12 16h.01"/></svg></span>
        <div><b>See something suspicious?</b><span>Report the ad or call our team. We act on every report.</span></div>
        <a href="/contact?topic=report" class="btn btn-dark btn-sm">Report</a>
      </div>
    </div>
    <ol class="tips" id="tipsList"></ol>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Know the warning signs</p><h2>Common Scams to Avoid</h2></div></div>
    <div class="info-grid">
      <div class="info-card warn"><h4>“Pay a deposit to hold it”</h4><p>A seller asks for an advance before you have seen the item. Never pay before inspection.</p></div>
      <div class="info-card warn"><h4>Price too good to be true</h4><p>A new car or prime land far below market price is a common bait. Compare with similar ads.</p></div>
      <div class="info-card warn"><h4>“I'm abroad, my agent will send it”</h4><p>The seller can't meet and wants payment by transfer. Walk away.</p></div>
      <div class="info-card warn"><h4>Fake payment slips</h4><p>As a seller, confirm money is in your account before handing over keys or documents.</p></div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>$('#tipsList').innerHTML = tipsHTML();</script>
@endpush
