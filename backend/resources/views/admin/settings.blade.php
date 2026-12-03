@extends('admin.layout')
@section('title', 'Settings')

@section('content')
<div class="grid g2" style="align-items:start">
  <form class="card" method="post" action="{{ route('admin.settings.update') }}">
    @csrf @method('put')
    <h2>Website contact &amp; payment</h2>
    <div class="row">
      <label class="f"><span>Phone shown on the site</span><input class="input" name="site_phone" value="{{ old('site_phone', $settings['site_phone']) }}" placeholder="0777922772"></label>
      <label class="f"><span>WhatsApp number (94…)</span><input class="input" name="site_whatsapp" value="{{ old('site_whatsapp', $settings['site_whatsapp']) }}" placeholder="94777922772"></label>
    </div>
    <label class="f"><span>Support hours</span><input class="input" name="support_hours" value="{{ old('support_hours', $settings['support_hours']) }}"></label>
    <label class="f"><span>Facebook page link</span><input class="input" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url']) }}" placeholder="https://facebook.com/..."></label>
    <label class="f"><span>Bank details (shown to sellers after posting a paid ad)</span><textarea class="input" name="bank_details" rows="5">{{ old('bank_details', $settings['bank_details']) }}</textarea></label>
    <label class="check"><input type="checkbox" name="auto_approve_free" value="1" @checked($settings['auto_approve_free'] === '1')> Publish free ads straight away when the seller has logged in with a code (email confirmed)</label>
    <button class="btn btn-dark" style="margin-top:10px">Save settings</button>
    <p class="muted small" style="margin-top:12px"><a href="{{ route('admin.sms') }}">View email &amp; SMS log →</a></p>
  </form>

  <div class="card">
    <h2>Categories</h2>
    @foreach ($categories as $c)
      <form method="post" action="{{ route('admin.categories.update', $c) }}" class="actions" style="align-items:center;padding:6px 0;border-top:1px solid var(--line)">
        @csrf @method('put')
        <span class="b" style="width:72px;text-align:center">{{ $c->group }}</span>
        <input class="input" name="name" value="{{ $c->name }}" style="flex:1;min-width:120px;height:34px">
        <input class="input" name="description" value="{{ $c->description }}" style="flex:1.4;min-width:140px;height:34px">
        <label class="check small"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> on</label>
        <button class="btn btn-sm btn-out">Save</button>
      </form>
    @endforeach
  </div>
</div>

<h2 style="margin:24px 0 12px;font-size:19px">Packages</h2>
<div class="grid g4">
  @foreach ($plans as $p)
    <form class="card" method="post" action="{{ route('admin.plans.update', $p) }}">
      @csrf @method('put')
      <h2><span class="b b-{{ $p->key }}">{{ $p->key }}</span></h2>
      <label class="f"><span>Name</span><input class="input" name="name" value="{{ $p->name }}"></label>
      <div class="row">
        <label class="f"><span>Price (Rs.)</span><input class="input" type="number" name="price" value="{{ $p->price }}"></label>
        <label class="f"><span>Days</span><input class="input" type="number" name="days" value="{{ $p->days }}"></label>
      </div>
      <div class="row">
        <label class="f"><span>Photos</span><input class="input" type="number" name="photo_limit" value="{{ $p->photo_limit }}"></label>
        <label class="f"><span>Ribbon</span><input class="input" name="ribbon" value="{{ $p->ribbon }}"></label>
      </div>
      <label class="f"><span>Short description</span><input class="input" name="description" value="{{ $p->description }}"></label>
      <label class="check"><input type="checkbox" name="can_receive_messages" value="1" @checked($p->can_receive_messages)> Buyers can message through the site</label>
      <label class="check"><input type="checkbox" name="can_receive_offers" value="1" @checked($p->can_receive_offers)> Buyers can make offers</label>
      <label class="check"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Offered on the site</label>
      <button class="btn btn-dark" style="margin-top:8px;width:100%">Save {{ $p->name }}</button>
    </form>
  @endforeach
</div>
<p class="muted small" style="margin-top:10px">Changing a price or duration affects new ads only. Ads already live keep their end date.</p>
@endsection
