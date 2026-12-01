@extends('site.layout')

@section('title', 'Browse by District — All 25 Districts | Trilink Holdings')
@section('description', 'Find properties and vehicles for sale in all 25 districts of Sri Lanka.')
@section('page', 'districts')

@section('content')
<section class="page-hero">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Districts</span></nav>
    <h1>Browse by District</h1>
    <p>Pick a province, then a district, to see properties and vehicles for sale near you.</p>
  </div>
</section>

<section class="ssr-only" aria-label="Districts">
  <h2>Ads by district</h2>
  @foreach ($districtLinks->groupBy('province') as $province => $list)
  <p><b>{{ $province }} Province:</b>
    @foreach ($list as $d)<a href="{{ url('/ads?district=' . urlencode($d['name'])) }}">{{ $d['name'] }}</a> ({{ $d['n'] }} ads)@if (! $loop->last) · @endif @endforeach</p>
  @endforeach
</section>

<section class="section alt" id="districts">
  <div class="container">
    <div class="province-bar" id="provinceBar"></div>
    <div class="district-grid collapsed" id="districtGrid"></div>
    <button class="btn btn-outline more-districts" id="moreDistricts">Show all 25 districts</button>

    <div class="district-panel" id="districtPanel">
      <div class="dp-head">
        <div>
          <span class="pill pill-gold" id="dpProvince">Western Province</span>
          <h3 id="dpName">Colombo District</h3>
          <p id="dpDesc">Properties and vehicles listed in Colombo</p>
        </div>
        <div class="dp-actions">
          <a href="#" class="btn btn-outline-light btn-sm" id="dpProp">Properties in Colombo</a>
          <a href="#" class="btn btn-gold btn-sm" id="dpVeh">Vehicles in Colombo</a>
        </div>
      </div>
      <div class="dp-body">
        <p class="dp-label">Popular towns</p>
        <div class="town-grid" id="townGrid"></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow" id="dAdsEyebrow">In this district</p><h2 id="dAdsTitle">Latest ads in Colombo</h2></div>
      <a href="/ads" class="link" id="dAdsMore">See all →</a>
    </div>
    <div class="listing-grid carousel no-reveal" id="districtAds"></div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/districts.js') }}?v={{ filemtime(public_path('js/pages/districts.js')) }}"></script>
@endpush
