{{-- Plain-HTML menu for crawlers and AI assistants that do not run JavaScript.
     Hidden as soon as JavaScript runs (core.js draws the real header). --}}
<nav class="ssr-only" aria-label="Site">
  <a href="{{ url('/') }}"><b>Trilink Holdings</b></a> — {{ \App\Support\Seo::TAGLINE }} ·
  <a href="{{ url('/ads') }}">All ads</a> ·
  <a href="{{ url('/ads?type=property') }}">Property for sale</a> ·
  <a href="{{ url('/ads?type=vehicle') }}">Vehicles for sale</a> ·
  <a href="{{ url('/ads?type=rent') }}">Rentals</a> ·
  <a href="{{ url('/districts') }}">Districts</a> ·
  <a href="{{ url('/packages') }}">Packages &amp; prices</a> ·
  <a href="{{ url('/post-ad') }}">Post an ad free</a> ·
  <a href="{{ url('/contact') }}">Contact</a>
</nav>
