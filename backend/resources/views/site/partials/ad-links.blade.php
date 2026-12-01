{{-- A plain list of ad links for crawlers and AI assistants (hidden once JavaScript runs). --}}
<ul>
  @foreach ($ads as $a)
  <li><a href="{{ route('ad', $a->ref) }}">{{ $a->title }}</a> – {{ \App\Support\Seo::price($a) }} – {{ trim($a->town . ', ' . $a->district->name, ', ') }}</li>
  @endforeach
</ul>
