@extends('site.layout')

@section('title', 'About Us | Trilink Holdings')
@section('description', 'Trilink Holdings is an online classified marketplace for properties and vehicles in Sri Lanka. Your Link to Better Deals.')
@section('page', 'about')

@section('content')
<section class="page-hero">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>About Us</span></nav>
    <h1>Your Link to Better Deals</h1>
    <p>Trilink Holdings is an online classified marketplace for properties and vehicles in Sri Lanka.</p>
  </div>
</section>

<section class="section">
  <div class="container about-wrap">
    <div class="about-copy">
      <p class="eyebrow">Who we are</p>
      <h2>Making buying and selling easier</h2>
      <p>Trilink Holdings connects buyers and sellers through a convenient, affordable and easy-to-use digital marketplace. Property owners, vehicle owners, dealers and businesses can advertise online, and buyers can discover, compare and contact sellers directly.</p>
      <p>We offer free and paid advertising packages, so every seller can choose the level of exposure, promotion and communication tools that suits their budget.</p>
      <div class="about-stats">
        <div><b data-count>25</b><span>Districts</span></div>
        <div><b data-count>13</b><span>Categories</span></div>
        <div><b data-count>4</b><span>Packages</span></div>
      </div>
    </div>
    <div class="about-media">
      <img src="/assets/cover.png" alt="Trilink Holdings — properties and vehicles">
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="vm-grid">
      <div class="vm-card">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/></svg></span>
        <p class="eyebrow">Our vision</p>
        <h3>To become one of Sri Lanka's leading and most trusted online classified marketplaces for properties and vehicles, connecting buyers and sellers through innovative digital solutions.</h3>
      </div>
      <div class="vm-card dark">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg></span>
        <p class="eyebrow gold">Our mission</p>
        <h3>To provide an affordable, accessible and effective advertising platform that helps sellers promote their properties and vehicles, and helps buyers find the right opportunity.</h3>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Why Trilink Holdings</p><h2>What Makes Us Different</h2></div></div>
    <div class="why-grid">
      <div class="why"><i>💰</i><h4>Affordable packages</h4><p>Start free. Paid plans run from Rs. 1,000 for a 30-day listing.</p></div>
      <div class="why"><i>🏘</i><h4>Property &amp; vehicles</h4><p>Separate categories for properties and vehicles, so buyers find what they want quickly.</p></div>
      <div class="why"><i>📣</i><h4>More exposure</h4><p>Featured spots, social media sharing and posts on our Facebook page.</p></div>
      <div class="why"><i>🎨</i><h4>Professional ads</h4><p>On Premium, our team creates your advertisement for you.</p></div>
      <div class="why"><i>📍</i><h4>Interactive map</h4><p>Buyers can browse every ad on a map of Sri Lanka.</p></div>
      <div class="why"><i>🔔</i><h4>Smart alerts</h4><p>Price drop and new-ad alerts help buyers act fast.</p></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Who we serve</p><h2>Built for Sellers and Buyers</h2></div></div>
    <div class="vm-grid">
      <div class="d-card serve-card"><h3>Sellers</h3><ul class="tick-list">
        <li>Individual property owners &amp; landowners</li><li>Property developers &amp; real estate businesses</li>
        <li>Individual vehicle owners</li><li>Automobile dealers, importers &amp; sellers</li></ul>
        <a href="/post-ad" class="btn btn-gold">Post an ad</a></div>
      <div class="d-card serve-card"><h3>Buyers</h3><ul class="tick-list">
        <li>Home seekers &amp; property buyers</li><li>Land investors</li>
        <li>Vehicle buyers &amp; enthusiasts</li><li>Investors looking for opportunities</li></ul>
        <a href="/ads" class="btn btn-dark">Browse ads</a></div>
    </div>
  </div>
</section>

<!-- NOTE: sample reviews for layout only. Replace with real customer reviews before launch. -->
<section class="section reviews">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">Customer stories</p><h2>What Sellers &amp; Buyers Say</h2></div>
      <div class="rating-summary"><b>4.8</b><div><span class="stars">★★★★★</span><small>Average rating from our customers</small></div></div>
    </div>
    <div class="review-grid" id="reviewGrid"></div>
  </div>
</section>
@endsection

@push('scripts')
<script>$('#reviewGrid').innerHTML = REVIEWS.map(reviewHTML).join('');</script>
@endpush
