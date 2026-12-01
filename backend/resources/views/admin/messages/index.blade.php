@extends('admin.layout')
@section('title', 'Messages')

@section('content')
<div class="tabs">
  <a href="{{ route('admin.messages.index', ['tab' => 'contact']) }}" class="{{ $tab === 'contact' ? 'on' : '' }}">Contact form @if ($newCount)<b>{{ $newCount }} new</b>@endif</a>
  <a href="{{ route('admin.messages.index', ['tab' => 'inquiries']) }}" class="{{ $tab !== 'contact' ? 'on' : '' }}">Buyer messages &amp; offers</a>
</div>

<div class="table-wrap">
  <table>
    @if ($tab === 'contact')
      <thead><tr><th>From</th><th>Topic</th><th>Message</th><th>Received</th><th></th></tr></thead>
      <tbody>
      @forelse ($messages as $m)
        <tr style="{{ $m->status === 'new' ? 'background:#fffbf2' : '' }}">
          <td class="nowrap"><b>{{ $m->name }}</b><br><a class="muted small" href="tel:{{ $m->phone }}">{{ $m->phone }}</a> · <a class="muted small" href="https://wa.me/{{ \App\Support\Phone::international($m->phone) }}" target="_blank">WhatsApp</a></td>
          <td><span class="b {{ $m->topic === 'report' ? 'b-rejected' : '' }}">{{ $m->topicLabel() }}</span>
            @if ($m->listing_ref)<br><a class="small" href="{{ route('admin.listings.index', ['status' => 'all', 'q' => $m->listing_ref]) }}">Ad {{ $m->listing_ref }}</a>@endif</td>
          <td style="max-width:420px;white-space:pre-line">{{ $m->message }}</td>
          <td class="small nowrap">{{ $m->created_at->format('d M, g:i a') }}<br><span class="muted">{{ $m->created_at->diffForHumans() }}</span></td>
          <td><form method="post" action="{{ route('admin.messages.handled', $m) }}">@csrf<button class="btn btn-sm {{ $m->status === 'new' ? 'btn-ok' : 'btn-out' }}">{{ $m->status === 'new' ? 'Mark handled' : 'Reopen' }}</button></form></td>
        </tr>
      @empty
        <tr><td colspan="5" class="empty">No messages.</td></tr>
      @endforelse
      </tbody>
    @else
      <thead><tr><th>Buyer</th><th>Type</th><th>Ad</th><th>Message</th><th>Received</th></tr></thead>
      <tbody>
      @forelse ($messages as $i)
        <tr>
          <td class="nowrap"><b>{{ $i->name }}</b><br><a class="muted small" href="tel:{{ $i->phone }}">{{ $i->phone }}</a></td>
          <td><span class="b {{ $i->type === 'offer' ? 'b-offer' : '' }}">{{ $i->type }}</span>@if ($i->offer_amount)<br><b>Rs. {{ number_format($i->offer_amount) }}</b>@endif</td>
          <td>@if ($i->listing)<a href="{{ route('admin.listings.show', $i->listing) }}">{{ $i->listing->ref }}</a><br><span class="muted small">{{ \Illuminate\Support\Str::limit($i->listing->title, 35) }}</span>@endif</td>
          <td style="max-width:380px">{{ $i->message }}</td>
          <td class="small nowrap">{{ $i->created_at->diffForHumans() }}<br><span class="b b-{{ $i->status }}">{{ $i->status }}</span></td>
        </tr>
      @empty
        <tr><td colspan="5" class="empty">No buyer messages yet.</td></tr>
      @endforelse
      </tbody>
    @endif
  </table>
</div>
{{ $messages->links() }}
@endsection
