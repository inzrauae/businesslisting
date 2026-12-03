@extends('admin.layout')
@section('title', 'Payments')

@section('content')
<div class="grid g3" style="margin-bottom:16px">
  <div class="stat hl"><span>To collect</span><b>Rs. {{ number_format($totals['pending']) }}</b><small>unpaid packages</small></div>
  <div class="stat"><span>Paid this month</span><b>Rs. {{ number_format($totals['month']) }}</b></div>
  <div class="stat"><span>Paid all time</span><b>Rs. {{ number_format($totals['all']) }}</b></div>
</div>
<div class="tabs">
  @foreach (['pending' => 'Unpaid', 'paid' => 'Paid', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $label)
    <a href="{{ route('admin.payments.index', ['status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $label }}</a>
  @endforeach
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Ad</th><th>Package</th><th>Amount</th><th>Seller</th><th>Status</th><th>Record payment</th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
      <tr>
        <td>@if ($p->listing)<a href="{{ route('admin.listings.show', $p->listing) }}"><b>{{ $p->listing->ref }}</b><br><span class="muted small">{{ \Illuminate\Support\Str::limit($p->listing->title, 40) }}</span></a>@else — @endif</td>
        <td>@if ($p->isUpgrade())<span class="muted small">Upgrade {{ $p->fromPlan?->name }} →</span><br>@endif<span class="b b-{{ $p->plan->key }}">{{ $p->plan->name }}</span></td>
        <td class="nowrap"><b>Rs. {{ number_format($p->amount) }}</b><br><span class="muted small">{{ $p->created_at->format('d M Y') }}</span></td>
        <td class="small">{{ $p->listing?->contact_name ?? $p->user?->name }}<br><a class="muted" href="tel:{{ $p->listing?->contact_phone ?? $p->user?->phone }}">{{ $p->listing?->contact_phone ?? $p->user?->phone }}</a></td>
        <td><span class="b b-{{ $p->status }}">{{ $p->status }}</span>
          @if ($p->paid_at)<br><span class="muted small">{{ str_replace('_', ' ', $p->method) }} {{ $p->reference }}<br>{{ $p->paid_at->format('d M') }} · {{ $p->recorder?->name }}</span>@endif</td>
        <td>
          @if ($p->status === 'pending')
            <form method="post" action="{{ route('admin.payments.paid', $p) }}" class="actions" style="align-items:center">
              @csrf
              <select class="input" name="method" style="width:auto;height:34px"><option value="bank_transfer">Bank</option><option value="cash">Cash</option><option value="online">Online</option></select>
              <input class="input" name="reference" placeholder="Reference" style="width:120px;height:34px">
              @unless ($p->isUpgrade())<label class="check small"><input type="checkbox" name="publish" value="1" checked> publish</label>@endunless
              <button class="btn btn-sm btn-gold">Mark paid</button>
            </form>
            <form method="post" action="{{ route('admin.payments.cancel', $p) }}" data-confirm="Cancel this payment?" style="margin-top:4px">@csrf<button class="btn btn-sm btn-danger">Cancel</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">No payments here.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $payments->links() }}
@endsection
