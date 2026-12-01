@extends('site.layout')

@section('title', 'Terms, Privacy & Posting Rules | Trilink Holdings')
@section('description', 'Terms of use, privacy policy and posting rules for Trilink Holdings.')
@section('page', 'legal')
@section('cta', 'off')

@section('content')
<section class="page-hero compact">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Legal</span></nav>
    <h1>Terms, Privacy &amp; Posting Rules</h1>
    <p>Last updated: 1 December 2026</p>
  </div>
</section>

<!-- DRAFT: have these texts reviewed by a lawyer before launch. -->
<section class="section">
  <div class="container legal-layout">
    <nav class="legal-toc" aria-label="On this page">
      <a href="#rules">Posting rules</a>
      <a href="#terms">Terms of use</a>
      <a href="#privacy">Privacy policy</a>
    </nav>

    <div class="legal-text">
      <article id="rules">
        <h2>Posting Rules</h2>
        <p>Every ad is reviewed before it goes live. We may edit, reject or remove ads that break these rules.</p>
        <ul>
          <li>Only advertise property or vehicles you own, or are authorised to sell or rent.</li>
          <li>Use real photos of the item. Do not use photos copied from other ads or websites.</li>
          <li>Show the real price. Do not use fake or misleading prices to attract calls.</li>
          <li>Post each item once. Duplicate ads will be removed.</li>
          <li>Give accurate details: size, year, mileage, documents and condition.</li>
          <li>Do not post illegal items, land without a clear legal right to sell, or vehicles without valid registration documents.</li>
          <li>Do not include offensive language or another person's personal details.</li>
        </ul>
      </article>

      <article id="terms">
        <h2>Terms of Use</h2>
        <p>Trilink Holdings provides an online platform where sellers advertise properties and vehicles and buyers contact them. By using this website you agree to these terms.</p>
        <h3>Our role</h3>
        <p>We are an advertising platform. We are not a party to any sale, rental or payment between buyers and sellers, and we do not own the items advertised. Buyers should inspect items and check documents before paying.</p>
        <h3>Packages and payment</h3>
        <p>Paid packages (Basic, Standard and Premium) apply to one ad for the period shown. A package starts when the ad is published. Package fees are not refundable once the ad has gone live, unless we remove the ad by mistake.</p>
        <h3>Your account</h3>
        <p>You are responsible for the information in your ads and for keeping your email address and mobile number up to date. We may suspend accounts that break the posting rules or are reported for fraud.</p>
      </article>

      <article id="privacy">
        <h2>Privacy Policy</h2>
        <h3>What we collect</h3>
        <p>Your name, email address and mobile number when you register or post an ad, the ad details and photos you submit, and basic usage data that helps us run the website.</p>
        <h3>How we use it</h3>
        <p>To verify your number, publish and manage your ads, let buyers contact you, send alerts you ask for, and prevent fraud. We do not sell your personal information.</p>
        <h3>Saved ads on this device</h3>
        <p>Ads you save are stored in your browser on this device. Clearing your browser data removes them.</p>
        <h3>Contact</h3>
        <p>For any privacy question or to delete your data, call or WhatsApp <a href="tel:0777922772" class="link">0777 922 772</a>.</p>
      </article>
    </div>
  </div>
</section>
@endsection
