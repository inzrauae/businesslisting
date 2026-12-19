@extends('admin.layout')
@section('title', "Ad {$l->ref}")

@section('content')
@php
  $pending = $l->payments->firstWhere('status', 'pending');
  $paid = $l->payments->firstWhere('status', 'paid');
@endphp
<p style="margin-bottom:14px"><a class="muted" href="{{ route('admin.listings.index') }}">← All ads</a>
  · <a class="muted" href="{{ route('ad', $l->ref) }}" target="_blank">Open on website ↗</a></p>

<div class="grid g-main">
  <div class="grid">
    <div class="card">
      <h2>{{ $l->title }} <span class="b b-{{ $l->status }}" style="margin-left:auto">{{ $l->isLive() ? 'live' : $l->status }}</span></h2>
      <dl class="kv">
        <dt>Price</dt><dd>{{ \App\Support\Seo::price($l) }}{{ $l->negotiable ? ' (negotiable)' : '' }}</dd>
        <dt>Category</dt><dd>{{ $l->category->name }} · {{ $l->deal === 'rent' ? 'For rent' : 'For sale' }}</dd>
        <dt>Location</dt><dd>{{ $l->town }}, {{ $l->district->name }}</dd>
        <dt>Package</dt><dd><span class="b b-{{ $l->plan->key }}">{{ $l->plan->name }}</span> @if ($l->brokerSubscription)<a class="link" href="{{ route('admin.brokers.index', ['status' => 'all']) }}">from broker package {{ $l->brokerSubscription->name }} ({{ $l->brokerSubscription->ref() }})</a> · @else{{ $l->plan->priceLabel() }} · @endif{{ $l->plan->durationLabel() }} · {{ $l->plan->photo_limit }} photos</dd>
        <dt>Agent</dt><dd>@if ($l->agent)<a class="link" href="{{ route('admin.agents.show', $l->agent) }}">{{ $l->agent->code }}</a> · {{ $l->agent->name }} · {{ $l->agent_posted ? 'posted by the agent' : 'customer typed the agent ID' }}@if ($l->first_published_at) <span class="muted small">(counted {{ $l->first_published_at->format('M Y') }}{{ $l->agent_commission !== null ? ', Rs. ' . number_format($l->agent_commission) : '' }})</span>@endif @else<span class="muted">None</span>@endif</dd>
        <dt>Submitted</dt><dd>{{ $l->created_at->format('d M Y, g:i a') }} ({{ $l->created_at->diffForHumans() }})</dd>
        @if ($l->published_at)<dt>Live</dt><dd>{{ $l->published_at->format('d M Y') }} → {{ $l->expires_at?->format('d M Y') }}</dd>@endif
        <dt>Views</dt><dd>{{ number_format($l->views) }}</dd>
        @if ($l->rejection_reason)<dt>Rejected</dt><dd>{{ $l->rejection_reason }}</dd>@endif
      </dl>
      <p style="margin-top:14px;white-space:pre-line">{{ $l->description }}</p>
      @if ($l->details)
        <dl class="kv" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line)">
          @foreach ($l->details as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
        </dl>
      @endif
      @if ($l->features)
        <p class="small" style="margin-top:10px"><b>Facilities:</b> {{ implode(' · ', $l->features) }}</p>
      @endif
    </div>

    <div class="card">
      <h2>Photos ({{ $l->photos->count() }})</h2>
      <div class="photos">
        @forelse ($l->photos as $photo)
          <figure>
            <a href="{{ $photo->url() }}" target="_blank"><img src="{{ $photo->thumbUrl() }}" alt=""></a>
            <form method="post" action="{{ route('admin.listings.photos.destroy', [$l, $photo]) }}" data-confirm="Remove this photo?">@csrf @method('delete')<button>Remove</button></form>
          </figure>
        @empty
          <p class="muted">No photos.</p>
        @endforelse
      </div>
    </div>

    <form class="card" method="post" action="{{ route('admin.listings.update', $l) }}">
      @csrf @method('put')
      <h2>Edit ad</h2>
      <label class="f"><span>Title</span><input class="input" name="title" value="{{ old('title', $l->title) }}" required></label>
      <div class="row3">
        <label class="f"><span>Price (Rs.)</span><input class="input" type="number" name="price" value="{{ old('price', $l->price) }}" required></label>
        <label class="f"><span>Deal</span><select class="input" name="deal"><option value="sale" @selected($l->deal === 'sale')>For sale</option><option value="rent" @selected($l->deal === 'rent')>For rent</option></select></label>
        <label class="f"><span>Rent per (rentals)</span><select class="input" name="rent_period">@foreach (['month' => 'Month', 'week' => 'Week', 'day' => 'Day'] as $k => $t)<option value="{{ $k }}" @selected(($l->rent_period ?: 'month') === $k)>{{ $t }}</option>@endforeach</select></label>
        <label class="f"><span>Price is (sales)</span><select class="input" name="price_unit"><option value="total" @selected($l->price_unit !== 'perch')>Total price</option><option value="perch" @selected($l->price_unit === 'perch')>Per perch</option></select></label>
        <label class="f"><span>Package</span><select class="input" name="plan_id">@foreach ($plans as $p)<option value="{{ $p->id }}" @selected($l->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select></label>
      </div>
      <div class="row3">
        <label class="f"><span>Category</span><select class="input" name="category_id">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($l->category_id === $c->id)>{{ ucfirst($c->group) }} · {{ $c->name }}</option>@endforeach</select></label>
        <label class="f"><span>District</span><select class="input" name="district_id">@foreach ($districts as $d)<option value="{{ $d->id }}" @selected($l->district_id === $d->id)>{{ $d->name }}</option>@endforeach</select></label>
        <label class="f"><span>Town</span><input class="input" name="town" value="{{ old('town', $l->town) }}" required></label>
      </div>
      <label class="f"><span>Description</span><textarea class="input" name="description" rows="5" required>{{ old('description', $l->description) }}</textarea></label>
      <label class="f"><span>Card chips (comma separated)</span><input class="input" name="specs" value="{{ old('specs', implode(', ', $l->specs ?? [])) }}" placeholder="4 Bed, 3 Bath, 12 Perches"></label>
      <label class="f"><span>Facilities (comma separated)</span><input class="input" name="features" value="{{ old('features', implode(', ', $l->features ?? [])) }}" placeholder="Garden, Parking Space, Water"></label>
      <label class="f"><span>Details (one per line, "Label: value")</span><textarea class="input" name="details" rows="5">{{ old('details', collect($l->details ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n")) }}</textarea></label>
      <div class="row3">
        <label class="f"><span>Contact name</span><input class="input" name="contact_name" value="{{ old('contact_name', $l->contact_name) }}" required></label>
        <label class="f"><span>Contact phone</span><input class="input" name="contact_phone" value="{{ old('contact_phone', $l->contact_phone) }}" required></label>
        <label class="f"><span>Ends on</span><input class="input" type="date" name="expires_at" value="{{ old('expires_at', $l->expires_at?->toDateString()) }}"></label>
      </div>
      <label class="f"><span>Agent ID (empty = no agent)</span><input class="input" name="agent_code" value="{{ old('agent_code', $l->agent?->code) }}" placeholder="e.g. TLA001" style="max-width:200px;text-transform:uppercase"></label>
      <label class="check"><input type="checkbox" name="negotiable" value="1" @checked($l->negotiable)> Price is negotiable</label>
      <button class="btn btn-dark" style="margin-top:8px">Save changes</button>
    </form>
  </div>

  <div class="grid">
    <div class="card decide">
      <h2>Decision</h2>
      @if ($l->status === 'pending')
        @if ($l->needsPayment())
          <p class="note">This {{ $l->plan->name }} ad needs <b>{{ $l->plan->priceLabel() }}</b>. Record the payment below first.</p>
        @endif
        <form method="post" action="{{ route('admin.listings.approve', $l) }}">
          @csrf
          @if ($l->needsPayment())<label class="check"><input type="checkbox" name="force" value="1"> Approve without payment</label>@endif
          @if ($l->canBeVerified())<label class="check"><input type="checkbox" name="verified" value="1" @checked($l->verified_at)> Mark as <b>Verified ad</b> (shows a Verified badge on the ad)</label>@endif
          <button class="btn btn-ok">Approve &amp; publish for {{ $l->plan->durationLabel() }}</button>
        </form>
        <form method="post" action="{{ route('admin.listings.reject', $l) }}">
          @csrf
          <select class="input" onchange="this.form.reason.value=this.value">
            <option value="">Reason for rejecting…</option>
            <option>Photos are not of the real item.</option>
            <option>Price or details look incorrect.</option>
            <option>Duplicate ad.</option>
            <option>We could not reach you on the phone number given.</option>
            <option>This item is not allowed on Trilink.</option>
          </select>
          <input class="input" name="reason" placeholder="Or type a reason (sent to the seller by SMS)" required>
          <button class="btn btn-danger">Reject</button>
        </form>
      @else
        <form method="post" action="{{ route('admin.listings.status', $l) }}" class="actions">
          @csrf
          @if ($l->status === 'active')
            <button class="btn btn-out" name="status" value="sold">Mark sold</button>
            <button class="btn btn-out" name="status" value="expired">End now</button>
          @endif
          <button class="btn btn-out" name="status" value="pending">Back to review</button>
        </form>
        @if (in_array($l->status, ['expired', 'rejected', 'sold']))
          <form method="post" action="{{ route('admin.listings.approve', $l) }}">@csrf<input type="hidden" name="force" value="1"><button class="btn btn-ok">Publish again for {{ $l->plan->durationLabel() }}</button></form>
        @endif
      @endif
      <div class="verify-box">
        <b>Verified ad</b>
        @if (! $l->canBeVerified())
          <p class="muted small">Only paid packages (Basic, Standard, Premium) can be marked as verified. This is a {{ $l->plan->name }} ad.</p>
        @elseif ($l->verified_at)
          <p class="small"><span class="b b-active">Verified</span> since {{ $l->verified_at->format('d M Y') }}. The ad shows a Verified badge.</p>
          <form method="post" action="{{ route('admin.listings.verify', $l) }}">@csrf<input type="hidden" name="verified" value="0"><button class="btn btn-sm btn-out">Remove Verified badge</button></form>
        @else
          <p class="muted small">Not verified. Mark it after you have checked the seller and the item.</p>
          <form method="post" action="{{ route('admin.listings.verify', $l) }}">@csrf<input type="hidden" name="verified" value="1"><button class="btn btn-sm btn-ok">Mark as Verified ad</button></form>
        @endif
      </div>
      <form method="post" action="{{ route('admin.listings.destroy', $l) }}" data-confirm="Delete ad {{ $l->ref }}?">@csrf @method('delete')<button class="btn btn-danger btn-sm">Delete ad</button></form>
    </div>

    <div class="card">
      <h2>Payment</h2>
      @if ($l->broker_subscription_id)
        <p class="muted">Posted from a paid broker package. No payment needed for this ad.</p>
      @elseif ($l->plan->isFree())
        <p class="muted">Free package. No payment needed.</p>
      @else
        @foreach ($l->payments as $p)
          <p style="margin-bottom:8px">Rs. {{ number_format($p->amount) }} · <span class="b b-{{ $p->status }}">{{ $p->status }}</span>
            @if ($p->paid_at)<br><span class="muted small">{{ str_replace('_', ' ', $p->method) }} {{ $p->reference }} · {{ $p->paid_at->format('d M Y') }} · by {{ $p->recorder?->name }}</span>@endif</p>
        @endforeach
        @if ($pending)
          <form method="post" action="{{ route('admin.payments.paid', $pending) }}" style="display:grid;gap:8px;margin-top:8px">
            @csrf
            <select class="input" name="method"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="online">Online</option></select>
            <input class="input" name="reference" placeholder="Slip / transaction reference">
            @if ($l->status === 'pending')<label class="check"><input type="checkbox" name="publish" value="1" checked> Also approve &amp; publish the ad</label>@endif
            <button class="btn btn-gold">Mark Rs. {{ number_format($pending->amount) }} as paid</button>
          </form>
        @elseif (! $paid)
          <p class="muted">No open payment.</p>
        @endif
      @endif
    </div>

    <div class="card">
      <h2>Seller</h2>
      <dl class="kv">
        <dt>Name</dt><dd>{{ $l->contact_name }}</dd>
        <dt>Phone</dt><dd><a href="tel:{{ $l->contact_phone }}">{{ $l->contact_phone }}</a> · <a href="https://wa.me/{{ \App\Support\Phone::international($l->contact_phone) }}" target="_blank">WhatsApp</a></dd>
        <dt>Account</dt><dd>{{ $l->user?->name }} · {{ ucfirst($l->user?->seller_type) }} · {{ $l->user?->phone_verified_at ? 'phone verified' : 'phone not verified' }}</dd>
        <dt>Badge</dt><dd>{{ $l->user?->is_verified ? 'Verified seller' : 'Not verified' }} · <a class="muted" href="{{ route('admin.users.index', ['q' => $l->user?->phone]) }}">manage</a></dd>
      </dl>
    </div>

    <div class="card">
      <h2>Buyer messages ({{ $l->inquiries->count() }})</h2>
      @forelse ($l->inquiries->sortByDesc('created_at') as $i)
        <p style="padding:8px 0;border-top:1px solid var(--line)"><span class="b {{ $i->type === 'offer' ? 'b-offer' : '' }}">{{ $i->type }}</span>
          @if ($i->offer_amount) <b>Rs. {{ number_format($i->offer_amount) }}</b>@endif
          <br>{{ $i->message }}<br><span class="muted small">{{ $i->name }} · {{ $i->phone }} · {{ $i->created_at->diffForHumans() }}</span></p>
      @empty
        <p class="muted">None yet.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
