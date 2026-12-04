{{-- The ad as plain HTML for crawlers and AI assistants; listing.js replaces it with the full page. --}}
<article class="ssr-only">
  <nav aria-label="Breadcrumb"><a href="{{ url('/') }}">Home</a> / <a href="{{ $catUrl }}">{{ $ad->deal === 'rent' ? \App\Support\SiteData::rentalName($ad->category->group) : $ad->category->name }}</a> / {{ $ad->title }}</nav>
  <h1>{{ $ad->title }}</h1>
  <p><b>{{ \App\Support\Seo::price($ad) }}</b>@if ($ad->negotiable) (negotiable)@endif
    · {{ $ad->deal === 'rent' ? 'For rent' : 'For sale' }} · {{ $ad->category->name }}
    · {{ trim($ad->town . ', ' . $ad->district->name, ', ') }} District, Sri Lanka</p>
  @if ($ad->details)
  <dl>
    @foreach ($ad->details as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
  </dl>
  @endif
  <p>{!! nl2br(e($ad->description)) !!}</p>
  @foreach ($ad->photos->take(4) as $i => $ph)
    <img src="{{ $ph->thumbUrl() }}" alt="{{ $ad->title }} – photo {{ $i + 1 }}" loading="lazy" width="300">
  @endforeach
  <p>Seller: {{ $ad->contact_name ?: $ad->user?->name }} ({{ ucfirst($ad->user?->seller_type ?? 'owner') }}@if ($ad->user?->is_verified), verified seller @endif)
    · Phone: <a href="tel:{{ $ad->contact_phone }}">{{ $ad->contact_phone }}</a></p>
  <p>Ad ID {{ $ad->ref }} · Posted {{ ($ad->published_at ?? $ad->created_at)?->format('j F Y') }}</p>
  @if ($similarAds->isNotEmpty())
  <h2>Similar ads</h2>
  <ul>
    @foreach ($similarAds as $s)<li><a href="{{ route('ad', $s->ref) }}">{{ $s->title }}</a> – {{ \App\Support\Seo::price($s) }}, {{ $s->district->name }}</li>@endforeach
  </ul>
  @endif
</article>
