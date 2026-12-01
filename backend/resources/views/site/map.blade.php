@extends('site.layout')

@section('title', 'Map Search — Properties & Vehicles on the Map | Trilink Holdings')
@section('description', 'Browse property and vehicle ads on an interactive map of Sri Lanka.')
@section('page', 'map')
@section('cta', 'off')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Map Search</span></nav>
    <h1>Map Search</h1>
    <p>Tap a pin to see the ad. Gold pins are properties, white pins are vehicles.</p>
  </div>
</section>

<section class="section map-page">
  <div class="container">
    <div class="map-toolbar">
      <div class="filter-chips" id="mapChips">
        <button class="active" data-f="">All</button>
        <button data-f="property">Property</button>
        <button data-f="vehicle">Vehicles</button>
        <button data-f="rent">Rentals</button>
      </div>
      <label class="sort"><span>District</span>
        <select class="input" id="mapDistrict"><option value="">All districts</option></select>
      </label>
    </div>

    <div class="map-layout">
      <div class="map-stage" id="mapStage" aria-label="Map of Sri Lanka with ad locations">
        <svg viewBox="0 0 300 420" class="sl-map" preserveAspectRatio="none"><path d="M128 18c14-6 30 2 38 16 10 18 22 30 34 52 14 26 34 52 46 86 12 34 20 66 14 100-6 34-24 62-50 82-24 18-54 30-84 28-26-2-46-18-58-40-14-24-22-52-30-80-8-30-10-62-6-94 4-28 12-56 26-82 14-26 34-54 70-68z"/></svg>
        <div id="mapPins"></div>
        <div class="map-pop" id="mapPop" hidden></div>
        <div class="map-legend"><span><i class="dot prop"></i>Property</span><span><i class="dot veh"></i>Vehicle</span></div>
        <p class="map-note">Pins show the district only. The seller shares the exact location.</p>
      </div>
      <div class="map-list" id="mapList"></div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/map.js') }}?v={{ filemtime(public_path('js/pages/map.js')) }}"></script>
@endpush
