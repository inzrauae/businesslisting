{{-- Plain-HTML footer for crawlers and AI assistants that do not run JavaScript.
     Hidden as soon as JavaScript runs (core.js draws the real footer). --}}
@php($catsSeo = \App\Models\Category::where('is_active', true)->orderBy('sort')->get(['key', 'name', 'group']))
<footer class="ssr-only">
  <p>{{ \App\Support\Seo::SUMMARY }}</p>
  <p>Call or WhatsApp: <a href="tel:{{ \App\Support\Seo::phone() }}">{{ \App\Support\Seo::phoneDisplay() }}</a>
    · Support hours: {{ \App\Models\Setting::get('support_hours') }}</p>
  <p><b>Property:</b>
    @foreach ($catsSeo->where('group', 'property') as $c)<a href="{{ url('/ads?cat=' . $c->key) }}">{{ $c->name }}</a> · @endforeach
    <a href="{{ url('/ads?type=rent&group=property') }}">Property Rentals</a> · <a href="{{ url('/ads?type=rent&group=vehicle') }}">Vehicle Rentals</a></p>
  <p><b>Vehicles:</b>
    @foreach ($catsSeo->where('group', 'vehicle') as $c)<a href="{{ url('/ads?cat=' . $c->key) }}">{{ $c->name }}</a>@if (! $loop->last) · @endif @endforeach</p>
  <p><a href="{{ url('/about') }}">About us</a> · <a href="{{ url('/how-it-works') }}">How it works &amp; safety tips</a>
    · <a href="{{ url('/packages') }}">Advertising packages</a> · <a href="{{ url('/contact') }}">Contact &amp; help</a>
    · <a href="{{ url('/legal') }}">Terms, privacy &amp; posting rules</a></p>
  <p>© {{ date('Y') }} Trilink Holdings. All rights reserved.
    Website development by <a href="https://webdevelopment.lk/">Web development Sri Lanka</a></p>
</footer>
