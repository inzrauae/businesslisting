<div class="row3">
  <label class="f"><span>Name</span><input class="input" name="name" value="{{ $p->name ?? '' }}" placeholder="Broker 30" required></label>
  <label class="f"><span>Number of ads</span><input class="input" type="number" min="1" name="ads_limit" value="{{ $p->ads_limit ?? 30 }}" required></label>
  <label class="f"><span>Price (Rs.)</span><input class="input" type="number" min="0" name="price" value="{{ $p->price ?? 5000 }}" required></label>
</div>
<div class="row3">
  <label class="f"><span>Period (months)</span><input class="input" type="number" min="1" max="24" name="months" value="{{ $p->months ?? 1 }}" required></label>
  <label class="f"><span>Each ad gets</span><select class="input" name="plan_id">@foreach ($plans as $pl)<option value="{{ $pl->id }}" @selected(($p->plan_id ?? null) === $pl->id)>{{ $pl->name }} ({{ $pl->durationLabel() }}, {{ $pl->photo_limit }} photos)</option>@endforeach</select></label>
  <label class="f"><span>Order on page</span><input class="input" type="number" min="0" name="sort" value="{{ $p->sort ?? 0 }}"></label>
</div>
<label class="f"><span>Agent commission per package sold (Rs.)</span><input class="input" type="number" min="0" name="agent_commission" value="{{ $p->agent_commission ?? 0 }}" style="max-width:200px"><small class="muted">Paid once to the agent whose ID the broker typed, when the payment is recorded. Ads from the package earn no per-ad commission.</small></label>
<label class="f"><span>Short description (optional)</span><input class="input" name="description" value="{{ $p->description ?? '' }}" maxlength="300" placeholder="For brokers and dealers with many listings."></label>
