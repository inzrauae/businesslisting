@extends('admin.layout')
@section('title', 'Email & SMS log')

@section('content')
<p class="muted" style="margin-bottom:12px">Every email and SMS the site sends. Login codes are hidden.
  Sending by <b>{{ \App\Services\Notifier::channel() === 'mail' ? 'email' : 'SMS' }}</b>, from <b>{{ config('mail.from.address') }}</b>.
  @if (\App\Services\Notifier::channel() === 'mail' && config('mail.default') === 'log') Mail is set to <b>log</b>: emails are <b>not</b> really sent. Set MAIL_MAILER=smtp in .env to go live.@endif</p>
<div class="table-wrap">
  <table>
    <thead><tr><th>Type</th><th>To</th><th>Subject / message</th><th>Status</th><th>When</th></tr></thead>
    <tbody>
    @forelse ($logs as $s)
      <tr>
        <td><span class="b">{{ $s->channel === 'mail' ? 'Email' : 'SMS' }}</span></td>
        <td class="nowrap">{{ $s->channel === 'sms' ? '+' . $s->to : $s->to }}</td>
        <td style="max-width:520px">@if ($s->subject)<b>{{ $s->subject }}</b><br>@endif<span class="muted small">{{ \Illuminate\Support\Str::limit($s->message, 160) }}</span>
          @if ($s->status === 'failed' && $s->response)<br><span class="small" style="color:var(--err)">{{ \Illuminate\Support\Str::limit($s->response, 160) }}</span>@endif</td>
        <td><span class="b {{ $s->status === 'sent' ? 'b-paid' : ($s->status === 'failed' ? 'b-rejected' : '') }}">{{ $s->status }}</span></td>
        <td class="small nowrap">{{ $s->created_at->diffForHumans() }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Nothing sent yet.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $logs->links() }}
@endsection
