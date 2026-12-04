@extends('site.layout')

@section('title', 'Contact & Help | Trilink Holdings')
@section('description', 'Call or WhatsApp Trilink Holdings on 0777 922 772. Help with posting ads, packages, payments and reports.')
@section('page', 'contact')
@section('cta', 'off')

@section('content')
<section class="page-hero">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Contact</span></nav>
    <h1>We're Here to Help</h1>
    <p>Questions about posting, packages or a deal? Talk to a real person at Trilink.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="contact-cards">
      <a class="info-card link-card" href="tel:0777922772">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></span>
        <h4>Call us</h4><p>0777 922 772</p>
      </a>
      <a class="info-card link-card" id="waCard" target="_blank" rel="noopener">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M4 20l1.3-4A8 8 0 1 1 8 19z"/></svg></span>
        <h4>WhatsApp</h4><p>Chat with our team</p>
      </a>
      <a class="info-card link-card" href="#">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8z"/></svg></span>
        <h4>Facebook</h4><p>Trilink Holdings page</p>
      </a>
      <div class="info-card">
        <span class="trust-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <h4>Support hours</h4><p>Mon – Sat, 8.30 am – 6.00 pm</p>
      </div>
    </div>

    <div class="contact-layout">
      <form class="d-card contact-form" id="contactForm" novalidate>
        <h2>Send us a message</h2>
        <p class="muted">Tell us what you need and our team will get back to you.</p>
        <div class="f-row">
          <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" required autocomplete="name"></label>
          <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" required pattern="0?7[0-9]{8}" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX"></label>
        </div>
        <label class="f-block"><span class="f-label">What is it about?</span>
          <select class="input" name="topic" id="topic">
            <option value="general">General question</option>
            <option value="post">Help posting an ad</option>
            <option value="package">Packages &amp; payment</option>
            <option value="request">Find a property or vehicle for me (to buy or rent)</option>
            <option value="report">Report an ad or a scam</option>
          </select>
        </label>
        <label class="f-block" id="adIdField" hidden><span class="f-label">Ad ID (if you have it)</span><input class="input" name="adId" placeholder="e.g. TL100245"></label>
        <label class="f-block"><span class="f-label">Message</span><textarea class="input" name="msg" rows="5" required minlength="10" placeholder="How can we help?"></textarea></label>
        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
        <button class="btn btn-gold btn-block" type="submit">Send message</button>
        <p class="fine">We usually reply by phone or WhatsApp within a few hours during support hours.</p>
      </form>

      <div class="contact-side">
        <div class="d-card">
          <h3>Quick answers</h3>
          <ul class="quick-links">
            <li><a href="/packages">Which package should I choose? →</a></li>
            <li><a href="/how-it-works#sell">How do I post an ad? →</a></li>
            <li><a href="/how-it-works#safety">How do I avoid scams? →</a></li>
            <li><a href="/legal#rules">What can't I post? →</a></li>
          </ul>
        </div>
        <div class="d-card dark-card">
          <h3>Selling? We can post it for you</h3>
          <p>Send the details and photos on WhatsApp. On Premium, our team designs your ad and shares it on Facebook.</p>
          <a class="btn btn-gold btn-block" href="/post-ad">Post an ad</a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section alt" id="help">
  <div class="container">
    <div class="section-head"><div><p class="eyebrow">Help centre</p><h2>Frequently Asked Questions</h2></div></div>
    <div class="faq-grid" id="faqGrid">
      @include('site.partials.faq')
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/contact.js') }}?v={{ filemtime(public_path('js/pages/contact.js')) }}"></script>
@endpush
