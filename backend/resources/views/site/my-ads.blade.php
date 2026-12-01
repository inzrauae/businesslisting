@extends('site.layout')

@section('title', 'My Ads | Trilink Holdings')
@section('description', 'Manage your ads and buyer messages on Trilink Holdings.')
@section('page', 'my-ads')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>My Ads</span></nav>
    <h1>My Ads</h1>
    <p>Hi {{ auth()->user()->name }} · {{ auth()->user()->email ?: \App\Support\Phone::display(auth()->user()->phone) }}</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="my-top">
      <div class="seg" id="myTabs">
        <button class="active" data-tab="ads">My ads</button>
        <button data-tab="msgs">Messages &amp; offers <b class="f-count" id="newMsgs" hidden></b></button>
      </div>
      <div class="my-actions">
        <a href="/post-ad" class="btn btn-gold">+ Post a new ad</a>
        <button type="button" class="btn btn-outline" data-logout>Log out</button>
      </div>
    </div>

    <div id="adsPane">
      <div class="my-stats" id="myStats"></div>
      <div class="my-list" id="myList"><div class="loading-row"><span></span><span></span><span></span></div></div>
    </div>
    <div id="msgsPane" hidden>
      <div class="msg-list" id="msgList"></div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/my-ads.js') }}?v={{ filemtime(public_path('js/pages/my-ads.js')) }}"></script>
@endpush
