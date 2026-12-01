{{ $heading }}

@if ($code)
Your one-time code is: {{ $code }}

@endif
@foreach ($lines as $line)
{{ $line }}

@endforeach
@if ($actionUrl)
{{ $actionText ?? 'Open' }}: {{ $actionUrl }}

@endif
--
Trilink Holdings · Your Link to Better Deals
{{ url('/') }}
This is an automatic email. Please do not reply to it.
