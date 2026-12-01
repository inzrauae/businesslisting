@foreach ($faqs as $i => [$q, $a])
<details class="faq"@if ($i === 0) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
@endforeach
