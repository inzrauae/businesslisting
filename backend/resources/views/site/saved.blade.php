@extends('site.layout')

@section('title', 'Saved Ads | Trilink Holdings')
@section('description', 'Your saved property and vehicle ads on Trilink Holdings.')
@section('page', 'wishlist')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Saved Ads</span></nav>
    <h1>Saved Ads</h1>
    <p id="savedSub">Ads you save are kept on this device.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="alert-banner">
      <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg></span>
      <div><b>Get price drop alerts</b><span>Log in to get alerts when a saved ad gets cheaper, on any device.</span></div>
      <a href="/login" class="btn btn-dark btn-sm">Log in</a>
    </div>
    <div class="listing-grid results" id="savedGrid"></div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/saved.js') }}?v={{ filemtime(public_path('js/pages/saved.js')) }}"></script>
@endpush
