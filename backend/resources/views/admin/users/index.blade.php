@extends('admin.layout')
@section('title', 'Users')

@section('content')
<form class="toolbar" method="get">
  <input class="input" name="q" value="{{ request('q') }}" placeholder="Search name or phone">
  <select class="input" name="filter" style="min-width:160px">
    <option value="">Everyone</option>
    <option value="unverified" @selected(request('filter') === 'unverified')>Not verified</option>
    <option value="blocked" @selected(request('filter') === 'blocked')>Blocked</option>
  </select>
  <button class="btn btn-dark">Search</button>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>User</th><th>Type</th><th>Ads</th><th>Joined</th><th>Verified badge</th><th>Account</th></tr></thead>
    <tbody>
    @forelse ($users as $u)
      <tr>
        <td><b>{{ $u->name }}</b><br><a class="muted small" href="tel:{{ $u->phone }}">{{ $u->phone }}</a>
          <span class="muted small">{{ $u->phone_verified_at ? '· phone confirmed' : '· phone not confirmed' }}</span></td>
        <td>
          <form method="post" action="{{ route('admin.users.update', $u) }}">@csrf @method('put')
            <select class="input" name="seller_type" onchange="this.form.submit()" style="height:34px;width:auto">
              @foreach (['owner', 'dealer', 'agent'] as $t)<option value="{{ $t }}" @selected($u->seller_type === $t)>{{ ucfirst($t) }}</option>@endforeach
            </select>
          </form>
        </td>
        <td>{{ $u->live_count }} live<br><a class="muted small" href="{{ route('admin.listings.index', ['status' => 'all', 'q' => $u->phone]) }}">{{ $u->listings_count }} total</a></td>
        <td class="small">{{ $u->created_at->format('d M Y') }}<br><span class="muted">{{ $u->last_login_at ? 'last login ' . $u->last_login_at->diffForHumans() : 'never logged in' }}</span></td>
        <td>
          <form method="post" action="{{ route('admin.users.update', $u) }}">@csrf @method('put')
            <input type="hidden" name="is_verified" value="{{ $u->is_verified ? 0 : 1 }}">
            <button class="btn btn-sm {{ $u->is_verified ? 'btn-ok' : 'btn-out' }}">{{ $u->is_verified ? '✔ Verified' : 'Give badge' }}</button>
          </form>
        </td>
        <td>
          <form method="post" action="{{ route('admin.users.update', $u) }}" @if ($u->status === 'active') data-confirm="Block {{ $u->name }}? They will not be able to log in or post." @endif>@csrf @method('put')
            <input type="hidden" name="status" value="{{ $u->status === 'active' ? 'blocked' : 'active' }}">
            <button class="btn btn-sm {{ $u->status === 'active' ? 'btn-danger' : 'btn-out' }}">{{ $u->status === 'active' ? 'Block' : 'Unblock' }}</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">No users found.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
{{ $users->links() }}
@endsection
