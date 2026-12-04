@extends('site.layout')

@section('title', 'Buy, Sell & Rent Properties and Vehicles in Sri Lanka | Trilink Holdings')
@section('description', 'Buy, sell and rent properties and vehicles across Sri Lanka. Free and affordable classified advertising packages. Your Link to Better Deals.')
@section('page', 'home')

@section('before')
<div class="preloader" id="preloader" role="status" aria-label="Loading Trilink Holdings">
  <div class="preloader-content">
    <div class="preloader-logo"><img src="/assets/logo.png" alt="Trilink Holdings" fetchpriority="high"></div>
    <p class="preloader-tagline">Your link to better deals</p>
    <div class="preloader-track" aria-hidden="true"><span></span></div>
    <p class="preloader-caption">PROPERTY &nbsp; / &nbsp; VEHICLES &nbsp; / &nbsp; POSSIBILITIES</p>
  </div>
</div>
<script src="{{ asset('js/preloader.js') }}"></script>
@endsection

@section('content')
<!-- ============ HERO ============ -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="container hero-inner">
    <p class="eyebrow gold hero-eyebrow"><span class="hide-mobile">Sri Lanka's property &amp; vehicle marketplace · All 25 districts</span><span class="show-mobile-inline">Sri Lanka · All 25 Districts</span></p>
    <h1>Buy, Sell &amp; Rent <span>Properties</span> and <span>Vehicles</span> Across Sri Lanka</h1>
    <p class="hero-sub"><span class="hide-mobile">Lands, houses, apartments, cars, SUVs, bikes and more, all on one platform. Contact sellers directly, compare deals, and post your ad for free.</span><span class="show-mobile-inline">Lands, houses, cars, bikes &amp; more. Contact sellers directly. Post your ad free.</span></p>
    <ul class="hero-checks">
      <li>Free to post</li><li>No hidden fees</li><li>Verified sellers</li><li>Local support</li>
    </ul>

    <div class="search-card" id="hero-search">
      <div class="search-tabs" role="tablist">
        <button type="button" class="active" data-mode="property">Property</button>
        <button type="button" data-mode="vehicle">Vehicles</button>
        <button type="button" data-mode="rent">Rentals</button>
        <a href="/post-ad" class="search-post">Post a free ad →</a>
      </div>

      <form class="search-grid" action="/ads" method="get">
        <input type="hidden" name="type" id="typeInput" value="property">
        <label class="kw-field">
          <span>Keyword</span>
          <input type="text" name="q" id="kw" placeholder="e.g. Land in Kandy, Toyota Aqua" autocomplete="off">
        </label>
        <label>
          <span>District</span>
          <select name="district" id="districtSelect"><option value="">All 25 Districts</option></select>
        </label>
        <label>
          <span>Category</span>
          <select name="cat" id="catSelect"></select>
        </label>
        <div class="price-field" role="group" aria-labelledby="priceLbl">
          <span id="priceLbl">Price (LKR)</span>
          <div class="price-pair">
            <input type="text" name="min" inputmode="numeric" autocomplete="off" placeholder="Min" aria-label="Minimum price in rupees" data-money>
            <i aria-hidden="true">–</i>
            <input type="text" name="max" inputmode="numeric" autocomplete="off" placeholder="Max" aria-label="Maximum price in rupees" data-money>
          </div>
        </div>
        <button class="btn btn-gold btn-search" type="submit"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg> Search</button>
      </form>

      <div class="popular">
        <span>Popular:</span>
        <a href="/ads?district=Colombo">Colombo</a><a href="/ads?district=Gampaha">Gampaha</a><a href="/ads?district=Kandy">Kandy</a><a href="/ads?district=Galle">Galle</a><a href="/ads?district=Kurunegala">Kurunegala</a>
        <a href="/ads?q=Toyota">Toyota</a><a href="/ads?q=Honda">Honda</a><a href="/ads?q=Suzuki">Suzuki</a>
      </div>
    </div>

    <div class="hero-stats">
      <div><b data-count>25</b><span>Districts covered</span></div>
      <div><b>Free</b><span>Ads to get started</span></div>
      <div><b data-count>4</b><span>Simple ad packages</span></div>
      <div><b>Direct</b><span>Seller contact</span></div>
    </div>
  </div>
</section>

<!-- ============ TRUST BAR ============ -->
<section class="trust-bar">
  <div class="container trust-grid">
    <div class="trust-item"><span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><div><b>Verified sellers</b><span>Accounts confirmed by our team</span></div></div>
    <div class="trust-item"><span class="trust-ico"><svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><div><b>Every ad reviewed</b><span>Checked before it goes live</span></div></div>
    <div class="trust-item"><span class="trust-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 .9-3 2.2 0 3 6 1.6 6 4.6 0 1.3-1.3 2.2-3 2.2-1.4 0-2.6-.6-3-1.6M12 6.5V8M12 16v1.5"/></svg></span><div><b>No commission</b><span>Pay only for your ad package</span></div></div>
    <div class="trust-item"><span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></span><div><b>Real local support</b><span>Call / WhatsApp <span class="nowrap">0777 922 772</span></span></div></div>
  </div>
</section>

<!-- ============ CATEGORIES ============ -->
<section class="section categories">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">What are you looking for?</p><h2>Browse by Category</h2></div></div>
    <div class="cat-panels">
      <div class="cat-panel">
        <a href="/ads?type=property" class="cat-hero prop">
          <div class="cat-hero-txt"><span class="pill pill-gold">Property</span><h3>Properties</h3><p><b id="propTotal" data-count>0</b> live ads · Lands, homes &amp; more</p></div>
          <span class="cat-hero-btn">Explore →</span>
        </a>
        <div class="cat-list" id="propCats"></div>
      </div>
      <div class="cat-panel">
        <a href="/ads?type=vehicle" class="cat-hero veh">
          <div class="cat-hero-txt"><span class="pill pill-gold">Vehicles</span><h3>Vehicles</h3><p><b id="vehTotal" data-count>0</b> live ads · Cars, bikes &amp; more</p></div>
          <span class="cat-hero-btn">Explore →</span>
        </a>
        <div class="cat-list" id="vehCats"></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ FEATURED ============ -->
<section class="section" id="featured">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">Featured listings</p><h2>Featured Properties &amp; Vehicles</h2></div>
      <div class="filter-chips" data-target="featuredGrid">
        <button class="active" data-f="all">All</button>
        <button data-f="land">Land</button><button data-f="house">House</button><button data-f="apartment">Apartment</button>
        <button data-f="commercial">Commercial</button><button data-f="car">Cars</button><button data-f="suv">SUV</button><button data-f="bike">Bikes</button>
      </div>
    </div>
    <div class="listing-grid carousel" id="featuredGrid"></div>
    <div class="section-foot">
      <span class="muted">Featured ads from Basic, Standard &amp; Premium sellers · Prices in LKR</span>
      <a href="/ads" class="btn btn-dark">View all listings</a>
    </div>
  </div>
</section>

<!-- ============ HOW IT WORKS (short) ============ -->
<section class="section how alt">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Simple &amp; transparent</p><h2>How Trilink Works</h2></div></div>
    <div class="seg" role="tablist" id="howSeg">
      <button class="active" data-how="sell">I want to sell</button>
      <button data-how="buy">I want to buy</button>
    </div>
    <div class="steps" data-how="sell">
      <div class="step"><span class="step-n">1</span><h4>Create your account</h4><p>Register free with your email. We confirm it with a one-time code.</p></div>
      <div class="step"><span class="step-n">2</span><h4>Choose a package</h4><p>Start free, or pick Basic, Standard or Premium for more days, photos and reach.</p></div>
      <div class="step"><span class="step-n">3</span><h4>We review &amp; publish</h4><p>Our team checks your ad and puts it live. Premium ads are designed for you.</p></div>
      <div class="step"><span class="step-n">4</span><h4>Talk to buyers</h4><p>Buyers call or WhatsApp you directly. You keep 100% of the sale price.</p></div>
    </div>
    <div class="steps" data-how="buy" hidden>
      <div class="step"><span class="step-n">1</span><h4>Search or use the map</h4><p>Filter by district, category and price, or browse ads on the map.</p></div>
      <div class="step"><span class="step-n">2</span><h4>Save &amp; get alerts</h4><p>Add ads to your saved list and get notified when a price drops.</p></div>
      <div class="step"><span class="step-n">3</span><h4>Contact the seller</h4><p>Call or WhatsApp the seller directly. No middleman, no extra fees.</p></div>
      <div class="step"><span class="step-n">4</span><h4>Inspect, then pay</h4><p>Always view the property or vehicle and check documents before paying.</p></div>
    </div>
    <div class="section-foot"><a href="/how-it-works" class="btn btn-outline">Learn more &amp; safety tips</a></div>
  </div>
</section>

<!-- ============ POPULAR DISTRICTS ============ -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">All 25 districts</p><h2>Popular Districts</h2></div>
      <a href="/districts" class="link">Browse all districts →</a>
    </div>
    <div class="district-grid" id="popularDistricts"></div>
  </div>
</section>

<!-- ============ LATEST ============ -->
<section class="section alt">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">Recent activity</p><h2>Latest Ads</h2></div>
      <div class="filter-chips" data-target="latestGrid">
        <button class="active" data-f="all">All</button><button data-f="property">Property</button><button data-f="vehicle">Vehicles</button><button data-f="rent">Rentals</button>
      </div>
    </div>
    <div class="listing-grid list-m" id="latestGrid"></div>
    <div class="section-foot"><a href="/ads?sort=new" class="btn btn-dark">See all new ads</a></div>
  </div>
</section>

<!-- ============ MAP TEASER ============ -->
<section class="section dark-band">
  <div class="container map-wrap">
    <div class="map-copy">
      <p class="eyebrow gold">Buyer tools</p>
      <h2>Find Deals on the Interactive Map</h2>
      <p>See every property and vehicle ad on a map of Sri Lanka. Save ads to your list, and get an alert when a price drops.</p>
      <ul class="tool-list">
        <li><i>📍</i><div><b>Interactive property &amp; vehicle map</b><span>Available on every package, including Free</span></div></li>
        <li><i>❤</i><div><b>Buyer wishlist</b><span>Save ads and come back to them later</span></div></li>
        <li><i>📉</i><div><b>Price drop alerts</b><span>Get notified when a saved ad gets cheaper</span></div></li>
        <li><i>🤝</i><div><b>Offers &amp; negotiation</b><span>Send an offer straight to Premium sellers</span></div></li>
      </ul>
      <a href="/map" class="btn btn-gold">Open map search</a>
    </div>
    <a href="/map" class="map-visual teaser" aria-label="Open map search">
      <svg viewBox="0 0 300 420" class="sl-map"><path d="M128 18c14-6 30 2 38 16 10 18 22 30 34 52 14 26 34 52 46 86 12 34 20 66 14 100-6 34-24 62-50 82-24 18-54 30-84 28-26-2-46-18-58-40-14-24-22-52-30-80-8-30-10-62-6-94 4-28 12-56 26-82 14-26 34-54 70-68z" /></svg>
      <div class="pin p1"><span>Rs. 18.5M</span></div>
      <div class="pin p2 car"><span>Rs. 7.9M</span></div>
      <div class="pin p3"><span>Rs. 45M</span></div>
      <div class="pin p4 car"><span>Rs. 3.2M</span></div>
      <div class="pin p5"><span>Rs. 12M</span></div>
      <div class="pin p6"><span>Rs. 95K/mo</span></div>
      <div class="map-legend"><span><i class="dot prop"></i>Property</span><span><i class="dot veh"></i>Vehicle</span></div>
    </a>
  </div>
</section>

<!-- ============ PACKAGES ============ -->
<section class="section" id="packages">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow">For sellers, owners &amp; dealers</p>
        <h2>Advertising Packages</h2>
        <p class="muted">Start with a free ad, or pick a paid package to stay up longer, add more photos and reach more buyers.</p>
      </div>
      <div class="head-btns">
        <a href="/packages#compare" class="btn btn-outline btn-sm">Compare all plans</a>
        <a href="/post-ad" class="btn btn-dark btn-sm">Post free ad</a>
      </div>
    </div>
    <p class="swipe-hint">Swipe to see all packages →</p>
    <div class="pricing-grid" id="pricingGrid"></div>
  </div>
</section>

<!-- ============ REVIEWS ============ -->
<!-- NOTE: sample reviews for layout only. Replace with real customer reviews before launch. -->
<section class="section reviews alt">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">Customer stories</p><h2>What Sellers &amp; Buyers Say</h2></div>
      <div class="rating-summary"><b>4.8</b><div><span class="stars">★★★★★</span><small>Average rating from our customers</small></div></div>
    </div>
    <div class="review-grid" id="reviewGrid"></div>
  </div>
</section>

<section class="ssr-only" aria-label="Featured and latest ads">
  <h2>Featured and latest property and vehicle ads</h2>
  @include('site.partials.ad-links', ['ads' => $ssrAds])
  <p><a href="{{ url('/ads') }}">See all ads</a></p>
</section>

<!-- ============ FAQ ============ -->
<section class="section" id="faq">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">Buyer &amp; seller guide</p><h2>Frequently Asked Questions</h2></div>
      <a href="/contact#help" class="link">More help →</a>
    </div>
    <div class="faq-grid" id="faqGrid">
      @include('site.partials.faq')
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/home.js') }}?v={{ filemtime(public_path('js/pages/home.js')) }}"></script>
@endpush
