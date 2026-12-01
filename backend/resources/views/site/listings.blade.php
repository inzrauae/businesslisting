@extends('site.layout')

@section('title', 'All Ads — Properties & Vehicles for Sale | Trilink Holdings')
@section('description', 'Search lands, houses, apartments, cars, SUVs, bikes and more across all 25 districts of Sri Lanka.')
@section('page', 'listings')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span id="crumbLast">{{ $heading }}</span></nav>
    <h1 id="resultsTitle">{{ $heading }}</h1>
    <p id="resultsSub">Properties and vehicles across all 25 districts of Sri Lanka.</p>
  </div>
</section>

<section class="ssr-only" aria-label="Ads">
  <p>{{ $ssrAds->total() }} ads found.</p>
  @include('site.partials.ad-links', ['ads' => $ssrAds])
  <p>@if ($ssrAds->previousPageUrl())<a href="{{ $ssrAds->previousPageUrl() }}" rel="prev">Previous page</a> @endif
     @if ($ssrAds->nextPageUrl())<a href="{{ $ssrAds->nextPageUrl() }}" rel="next">Next page</a>@endif</p>
</section>

<section class="section results-section">
  <div class="container results-layout">

    <aside class="filters" id="filters" aria-label="Filters">
      <div class="sheet-head">
        <b>Filters</b>
        <button type="button" class="icon-close" id="closeFilters" aria-label="Close filters"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </div>
      <form id="filterForm" class="filter-form">
        <div class="f-block">
          <span class="f-label">Looking for</span>
          <div class="seg-radio" id="typeRadios">
            <label><input type="radio" name="type" value="" checked><span>All</span></label>
            <label><input type="radio" name="type" value="property"><span>Property</span></label>
            <label><input type="radio" name="type" value="vehicle"><span>Vehicles</span></label>
            <label><input type="radio" name="type" value="rent"><span>Rentals</span></label>
          </div>
        </div>
        <label class="f-block">
          <span class="f-label">Keyword</span>
          <input class="input" type="search" name="q" placeholder="e.g. Toyota, Kandy, land">
        </label>
        <label class="f-block">
          <span class="f-label">Category</span>
          <select class="input" name="cat" id="fCat"></select>
        </label>
        <label class="f-block">
          <span class="f-label">District</span>
          <select class="input" name="district" id="fDistrict"><option value="">All 25 districts</option></select>
        </label>
        <div class="f-block">
          <span class="f-label">Price (LKR)</span>
          <div class="f-row">
            <input class="input" type="number" name="min" placeholder="Min" min="0" inputmode="numeric">
            <input class="input" type="number" name="max" placeholder="Max" min="0" inputmode="numeric">
          </div>
        </div>
        <div class="f-block">
          <label class="check"><input type="checkbox" name="verified" value="1"><span>Verified sellers only</span></label>
          <label class="check"><input type="checkbox" name="featured" value="1"><span>Featured &amp; Premium ads only</span></label>
        </div>
        <div class="f-actions">
          <button type="reset" class="btn btn-outline" id="resetFilters">Reset</button>
          <button type="button" class="btn btn-gold" id="applyFilters">Show results</button>
        </div>
      </form>
      <div class="filter-help">
        <b>Can't find it?</b>
        <p>Tell us what you need and we'll let you know when a matching ad is posted.</p>
        <a href="/contact?topic=request" class="link">Request a property or vehicle →</a>
      </div>
    </aside>
    <div class="sheet-backdrop" id="sheetBackdrop"></div>

    <div class="results-main">
      <div class="toolbar">
        <button type="button" class="btn btn-outline btn-sm filter-open" id="openFilters"><svg viewBox="0 0 24 24"><path d="M4 5h16M7 12h10M10 19h4"/></svg> Filters <b class="f-count" id="fCount" hidden></b></button>
        <p class="count" id="resultCount">0 ads</p>
        <div class="toolbar-right">
          <label class="sort"><span>Sort</span>
            <select id="sortSelect" class="input">
              <option value="rel">Featured first</option>
              <option value="new">Newest</option>
              <option value="low">Price: low to high</option>
              <option value="high">Price: high to low</option>
            </select>
          </label>
          <div class="view-toggle" role="group" aria-label="View">
            <button type="button" class="active" data-view="grid" aria-label="Grid view"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></button>
            <button type="button" data-view="list" aria-label="List view"><svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg></button>
          </div>
        </div>
      </div>
      <div class="active-chips" id="activeChips"></div>
      <div class="listing-grid results" id="results"></div>
      <nav class="pager" id="pager" aria-label="Pages"></nav>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/listings.js') }}?v={{ filemtime(public_path('js/pages/listings.js')) }}"></script>
@endpush
