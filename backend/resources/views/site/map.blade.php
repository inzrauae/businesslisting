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
        <svg viewBox="0 0 300 420" class="sl-map" preserveAspectRatio="none"><path d="M83.0 18.0C88.0 17.5 96.0 15.5 101.0 17.0C106.0 18.5 109.7 22.8 113.0 27.0C116.3 31.2 116.8 37.0 121.0 42.0C125.2 47.0 131.5 51.8 138.0 57.0C144.5 62.2 154.2 65.3 160.0 73.0C165.8 80.7 168.3 94.3 173.0 103.0C177.7 111.7 183.3 118.3 188.0 125.0C192.7 131.7 197.2 137.5 201.0 143.0C204.8 148.5 207.8 151.5 211.0 158.0C214.2 164.5 216.3 174.2 220.0 182.0C223.7 189.8 228.3 197.3 233.0 205.0C237.7 212.7 243.5 219.2 248.0 228.0C252.5 236.8 257.3 247.7 260.0 258.0C262.7 268.3 263.7 280.5 264.0 290.0C264.3 299.5 264.3 305.8 262.0 315.0C259.7 324.2 255.3 337.0 250.0 345.0C244.7 353.0 236.5 357.3 230.0 363.0C223.5 368.7 217.7 374.8 211.0 379.0C204.3 383.2 198.8 384.8 190.0 388.0C181.2 391.2 166.8 394.7 158.0 398.0C149.2 401.3 143.3 407.2 137.0 408.0C130.7 408.8 126.2 404.8 120.0 403.0C113.8 401.2 105.3 399.8 100.0 397.0C94.7 394.2 91.7 392.2 88.0 386.0C84.3 379.8 80.3 367.3 78.0 360.0C75.7 352.7 76.3 350.3 74.0 342.0C71.7 333.7 66.2 320.5 64.0 310.0C61.8 299.5 62.0 290.3 61.0 279.0C60.0 267.7 58.8 254.3 58.0 242.0C57.2 229.7 57.3 215.7 56.0 205.0C54.7 194.3 49.0 187.2 50.0 178.0C51.0 168.8 59.0 158.8 62.0 150.0C65.0 141.2 67.3 133.0 68.0 125.0C68.7 117.0 64.0 109.5 66.0 102.0C68.0 94.5 76.3 87.3 80.0 80.0C83.7 72.7 87.7 64.7 88.0 58.0C88.3 51.3 85.7 45.0 82.0 40.0C78.3 35.0 67.8 31.3 66.0 28.0C64.2 24.7 68.2 21.7 71.0 20.0C73.8 18.3 78.0 18.5 83.0 18.0Z"/></svg>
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
