@extends('site.layout')

@section('title', 'Post an Ad — Sell Your Property or Vehicle | Trilink Holdings')
@section('description', 'Post your property or vehicle ad on Trilink Holdings. Start free, or choose a package for more reach.')
@section('page', 'post')
@section('cta', 'off')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Post an Ad</span></nav>
    <h1>Post Your Ad</h1>
    <p>Takes about 3 minutes. Our team checks every ad before it goes live.</p>
  </div>
</section>

<section class="section post-section">
  <div class="container post-layout">
    <div class="wizard" id="wizard">
      <ol class="stepper" id="stepper">
        <li class="active"><span>1</span><b>Category</b></li>
        <li><span>2</span><b>Details</b></li>
        <li><span>3</span><b>Package</b></li>
        <li><span>4</span><b>Photos</b></li>
        <li><span>5</span><b>Contact</b></li>
      </ol>
      <p class="step-mobile" id="stepMobile">Step 1 of 5</p>

      <form id="postForm" novalidate>
        <!-- STEP 1 -->
        <fieldset class="wstep active" data-step="1">
          <legend>What are you posting?</legend>
          <div class="seg-radio big" id="groupRadios">
            <label><input type="radio" name="group" value="property" checked><span>Property</span></label>
            <label><input type="radio" name="group" value="vehicle"><span>Vehicle</span></label>
          </div>
          <div class="seg-radio" id="dealRadios">
            <label><input type="radio" name="deal" value="sale" checked><span>For sale</span></label>
            <label><input type="radio" name="deal" value="rent"><span>For rent</span></label>
          </div>
          <p class="f-label">Choose a category</p>
          <div class="tile-grid" id="catTiles"></div>
          <p class="f-error" data-for="cat">Please choose a category.</p>
        </fieldset>

        <!-- STEP 2 -->
        <fieldset class="wstep" data-step="2">
          <legend>Ad details</legend>
          <label class="f-block"><span class="f-label">Ad title</span>
            <input class="input" name="title" required maxlength="80" placeholder="e.g. 20 Perches Land Close to Kandy Town">
            <small class="hint">Keep it short and clear. <span id="titleCount">0</span>/80</small>
          </label>
          <div class="f-row">
            <label class="f-block"><span class="f-label">Price (LKR)</span>
              <input class="input" name="price" type="number" min="1" required inputmode="numeric" placeholder="e.g. 7500000"></label>
            <label class="f-block" id="rentPeriod" hidden><span class="f-label">Rent is per</span>
              <select class="input" name="rent_period"><option value="month">Month</option><option value="week">Week</option><option value="day">Day</option></select></label>
            <label class="f-block" id="priceUnit" hidden><span class="f-label">Price is</span>
              <select class="input" name="price_unit"><option value="total">Total price</option><option value="perch">Per perch</option></select></label>
            <label class="f-block check-inline"><input type="checkbox" name="negotiable"><span>Price is negotiable</span></label>
          </div>
          <div class="f-row">
            <label class="f-block"><span class="f-label">District</span>
              <select class="input" name="district" id="pDistrict" required><option value="">Select district</option></select></label>
            <label class="f-block"><span class="f-label">Town / area</span>
              <input class="input" name="town" required placeholder="e.g. Peradeniya"></label>
          </div>
          <div class="f-row three" id="extraFields"></div>
          <fieldset class="feat-boxes" id="featureBoxes" hidden>
            <legend class="f-label">Facilities <small>(tick all that apply)</small></legend>
            <div class="feat-grid" id="featureGrid"></div>
          </fieldset>
          <label class="f-block"><span class="f-label">Description</span>
            <textarea class="input" name="desc" rows="5" required minlength="30" maxlength="1500" placeholder="Describe condition, features, documents, nearby places…"></textarea>
            <small class="hint">At least 30 characters. Good descriptions get more calls.</small>
          </label>
        </fieldset>

        <!-- STEP 3 -->
        <fieldset class="wstep" data-step="3">
          <legend>Choose a package</legend>
          <div class="pkg-grid" id="pkgGrid"></div>
          <p class="fine">Paid packages are confirmed by phone before your ad goes live. <a href="/packages#compare" class="link" target="_blank">Compare packages</a></p>
        </fieldset>

        <!-- STEP 4 -->
        <fieldset class="wstep" data-step="4">
          <legend>Add photos</legend>
          <p class="muted"><b>At least 1 photo is required.</b> The <b>cover</b> photo is shown first on your ad; tap <b>Make cover</b> on any photo to change it. Your <b id="pkgName">Free</b> package allows up to <b id="photoLimit">3</b> photo<span id="photoPlural">s</span>. Clear, bright photos get more interest. Photos are marked with the Trilink logo.</p>
          <label class="dropzone" id="dropzone">
            <input type="file" id="photoInput" accept="image/*" multiple hidden>
            <span class="dz-ico"><svg viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/></svg></span>
            <b>Tap to add photos</b>
            <span>or drag and drop them here · JPG or PNG</span>
          </label>
          <div class="previews" id="previews"></div>
          <p class="f-error" data-for="photos">Please add at least 1 photo of your property or vehicle.</p>
        </fieldset>

        <!-- STEP 5 -->
        <fieldset class="wstep" data-step="5">
          @if (auth()->user()?->isAgent())
          <legend>Customer's contact details</legend>
          <p class="agent-note">You are posting as Trilink agent <b>{{ auth()->user()->agent_code }}</b>. Enter the <b>customer's</b> name, mobile number and email. The ad goes into the customer's account, the customer gets the emails, and the ad is counted under your agent ID.</p>
          @else
          <legend>Your contact details</legend>
          @auth<p class="muted small" id="accountNote">Filled in from your account. You can change the name and mobile number shown on this ad.</p>@endauth
          @endif
          <div class="f-row">
            <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" required autocomplete="name"></label>
            <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" required pattern="0?7[0-9]{8}" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX">
              <small class="hint">Shown on your ad so buyers can call you.</small></label>
          </div>
          <label class="f-block" id="emailField"><span class="f-label">Email address</span>
            <input class="input" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" @if (\App\Services\Notifier::channel() === 'mail') required @endif>
            <small class="hint">We email you when your ad is approved and when buyers send messages. You also log in with it.</small></label>
          <label class="check"><input type="checkbox" name="whatsapp" checked><span>Buyers can contact me on WhatsApp</span></label>
          @unless (auth()->user()?->isAgent())
          <label class="f-block agent-field"><span class="f-label">Agent ID <em class="muted">(optional)</em></span>
            <input class="input" name="agent" maxlength="12" autocomplete="off" placeholder="e.g. AG001" style="text-transform:uppercase">
            <small class="hint">If a Trilink agent helped you post this ad, enter their agent ID. Otherwise leave it empty.</small></label>
          @endunless
          <div class="review-box" id="reviewBox"></div>
          <label class="check"><input type="checkbox" name="agree" required><span>I agree to the <a href="/legal#rules" target="_blank" class="link">posting rules</a> and <a href="/legal#terms" target="_blank" class="link">terms of use</a>.</span></label>
          <p class="f-error" data-for="agree">Please accept the posting rules.</p>
        </fieldset>

        <div class="wizard-nav">
          <button type="button" class="btn btn-outline" id="backBtn" hidden>← Back</button>
          <button type="button" class="btn btn-gold" id="nextBtn">Continue →</button>
        </div>
      </form>

      <div class="success" id="success" hidden>
        <span class="success-ico"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
        <h2>Ad submitted for review</h2>
        <p>Your ad ID: <b id="refNo"></b></p>
        <p class="muted" id="successText"></p>
        <div class="bank-box" id="bankBox" hidden>
          <b>Payment details</b>
          <pre id="bankText"></pre>
        </div>
        <div class="success-actions">
          <a class="btn btn-gold" id="viewAd" hidden>View your ad</a>
          <a class="btn btn-wa" id="sendWa" target="_blank" rel="noopener">Message us on WhatsApp</a>
          <a class="btn btn-outline" href="/">Back to home</a>
        </div>
      </div>
    </div>

    <aside class="post-side">
      <div class="d-card tips-card">
        <h3>Tips for a great ad</h3>
        <ul class="tick-list">
          <li>Use a clear title with size, model or year</li>
          <li>Add bright photos taken in daylight</li>
          <li>Give a fair price, check similar ads first</li>
          <li>Mention documents (deed, CR book)</li>
          <li>Reply quickly to buyer calls</li>
        </ul>
      </div>
      <div class="d-card help-card">
        <b>Need help posting?</b>
        <p>Send us the details and photos, and we'll post the ad for you.</p>
        <a class="btn btn-wa btn-block" id="helpWa" target="_blank" rel="noopener">WhatsApp 0777 922 772</a>
      </div>
    </aside>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/post.js') }}?v={{ filemtime(public_path('js/pages/post.js')) }}"></script>
@endpush
