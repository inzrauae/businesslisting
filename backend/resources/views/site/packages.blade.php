@extends('site.layout')

@section('title', 'Advertising Packages & Prices | Trilink Holdings')
@section('description', 'Free, Basic (Rs. 1,000), Standard (Rs. 1,500) and Premium (Rs. 2,000) ad packages for properties and vehicles in Sri Lanka.')
@section('page', 'packages')

@section('content')
<section class="page-hero">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Packages</span></nav>
    <h1>Advertising Packages</h1>
    <p>Start free, or pick a paid package to stay up longer, add more photos and reach more buyers. No commission on your sale.</p>
  </div>
</section>

<section class="ssr-only" aria-label="Package prices">
  <h2>Package prices</h2>
  <ul>
    @foreach ($plans as $p)
    <li><b>{{ $p->name }}: {{ $p->isFree() ? 'free' : $p->priceLabel() . ' per ad' }}</b> – live for {{ $p->days }} days, up to {{ $p->photo_limit }} {{ \Illuminate\Support\Str::plural('photo', $p->photo_limit) }}.
      {{ $p->description }}
      @foreach (array_merge($p->features['seller'] ?? [], $p->features['buyer'] ?? [], $p->features['both'] ?? []) as $feat){{ is_array($feat) ? implode(' ', $feat) : $feat }}. @endforeach</li>
    @endforeach
  </ul>
</section>

<section class="section" id="plans">
  <div class="container">
    <p class="swipe-hint">Swipe to see all packages →</p>
    <div class="pricing-grid" id="pricingGrid"></div>
    <p class="fine center plans-note">Prices are per ad, in Sri Lankan Rupees. Your package starts when your ad goes live.</p>
  </div>
</section>

<section class="section alt" id="compare">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Side by side</p><h2>Compare Packages</h2></div></div>
    <div class="compare no-reveal">
      <div class="table-wrap"><table id="compareTable"></table></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head center"><div><p class="eyebrow">Paying for a package</p><h2>How Payment Works</h2></div></div>
    <div class="info-grid">
      <div class="info-card"><span class="info-n">1</span><h4>Post your ad</h4><p>Fill in your ad and choose a package on the <a href="/post-ad" class="link">Post Ad</a> page.</p></div>
      <div class="info-card"><span class="info-n">2</span><h4>We confirm by phone</h4><p>Our team calls or WhatsApps you to confirm the details and payment.</p></div>
      <div class="info-card"><span class="info-n">3</span><h4>Pay by bank transfer</h4><p>Pay the package fee by bank transfer or deposit. We send you a receipt.</p></div>
      <div class="info-card"><span class="info-n">4</span><h4>Your ad goes live</h4><p>We review and publish your ad. Premium ads are designed by our team first.</p></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="section-head"><div><p class="eyebrow">Questions</p><h2>Package FAQ</h2></div><a href="/contact" class="link">Ask us anything →</a></div>
    <div class="faq-grid" id="faqGrid">
      @include('site.partials.faq')
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  $('#pricingGrid').innerHTML = PLANS.map(p => planHTML(p)).join('');
  const cell = (v, i) => {
    const hl = i === 2 ? ' class="hl"' : '';
    if (v === 1) return `<td${hl}><span class="yes">✓</span></td>`;
    if (v === 0) return `<td${hl}><span class="no">—</span></td>`;
    return `<td${hl}><b>${v}</b></td>`;
  };
  $('#compareTable').innerHTML =
    `<thead><tr><th>Feature</th>${PLANS.map((p, i) => `<th${i === 2 ? ' class="hl"' : ''}>${p.name}<small>${p.price}</small></th>`).join('')}</tr></thead>
     <tbody>${COMPARE_ROWS.map(r => r.length === 1
      ? `<tr class="grp"><td colspan="5">${r[0]}</td></tr>`
      : `<tr><td>${r[0]}</td>${r.slice(1).map(cell).join('')}</tr>`).join('')}
     <tr class="cta-row"><td></td>${PLANS.map(p => `<td><a class="btn btn-sm ${p.btn[1]}" href="/post-ad?plan=${p.key}">Choose</a></td>`).join('')}</tr></tbody>`;
</script>
@endpush
