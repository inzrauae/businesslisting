@extends('site.layout')

@section('title', 'Edit your ad | Trilink Holdings')
@section('description', 'Edit your ad on Trilink Holdings.')
@section('page', 'edit-ad')
@section('cta', 'off')
@section('robots', 'noindex')

@section('content')
<section class="page-hero compact">
  <div class="container">
    @isset($agentMode)
      <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="{{ route('agent.dashboard') }}">Agent dashboard</a><span>/</span><span>Edit</span></nav>
      <h1>Edit customer's ad</h1>
    @else
      <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/my-ads">My Ads</a><span>/</span><span>Edit</span></nav>
      <h1>Edit your ad</h1>
    @endisset
    <p id="editFor"></p>
  </div>
</section>

<section class="section">
  <div class="container edit-wrap">
    <form id="editForm" class="wizard edit-form" novalidate>
      <p class="edit-note" id="editNote"></p>

      <h2 class="edit-h">Price</h2>
      <div class="f-row">
        <label class="f-block"><span class="f-label">Price (LKR)</span>
          <input class="input" name="price" type="number" min="1" required inputmode="numeric"></label>
        <label class="f-block" id="rentPeriod" hidden><span class="f-label">Rent is per</span>
          <select class="input" name="rent_period"><option value="month">Month</option><option value="week">Week</option><option value="day">Day</option></select></label>
        <label class="f-block" id="priceUnit" hidden><span class="f-label">Price is</span>
          <select class="input" name="price_unit"><option value="total">Total price</option><option value="perch">Per perch</option></select></label>
        <label class="f-block check-inline"><input type="checkbox" name="negotiable"><span>Price is negotiable</span></label>
      </div>

      <h2 class="edit-h">Ad details</h2>
      <label class="f-block"><span class="f-label">Ad title</span>
        <input class="input" name="title" required minlength="5" maxlength="80"></label>
      <div class="f-row">
        <label class="f-block"><span class="f-label">District</span>
          <select class="input" name="district" id="eDistrict" required></select></label>
        <label class="f-block"><span class="f-label">Town / area</span>
          <input class="input" name="town" required maxlength="60"></label>
      </div>
      <div class="f-row three" id="detailFields"></div>
      <fieldset class="feat-boxes" id="featureBoxes" hidden>
        <legend class="f-label">Facilities <small>(tick all that apply)</small></legend>
        <div class="feat-grid" id="featureGrid"></div>
      </fieldset>
      <label class="f-block"><span class="f-label">Description</span>
        <textarea class="input" name="desc" rows="6" required minlength="30" maxlength="1500"></textarea></label>

      <h2 class="edit-h">Photos</h2>
      <p class="muted small">Your <b id="ePlan"></b> package allows up to <b id="eLimit"></b> photos. The first photo is the cover.</p>
      <div class="previews" id="ePhotos"></div>
      <label class="dropzone" id="eDrop">
        <input type="file" id="ePhotoInput" accept="image/*" multiple hidden>
        <span class="dz-ico"><svg viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/></svg></span>
        <b>Add more photos</b>
        <span>JPG or PNG · marked with the Trilink logo</span>
      </label>
      <p class="f-error" data-for="photos"></p>

      <div class="edit-actions">
        <a href="{{ isset($agentMode) ? route('agent.dashboard') : '/my-ads' }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-gold" id="saveBtn">Save changes</button>
      </div>
    </form>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/edit-ad.js') }}?v={{ filemtime(public_path('js/pages/edit-ad.js')) }}"></script>
@endpush
