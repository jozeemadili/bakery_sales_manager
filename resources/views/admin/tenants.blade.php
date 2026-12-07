@extends('layouts.app')
@section('title', 'Bakeries (Tenants)')
@section('content')
<div class="card">
  <div class="card-header">
    <form class="d-flex gap-2" method="get"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Tafuta bakery..."><button class="btn btn-primary">Tafuta</button></form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Bakery</th><th>Mawasiliano</th><th>Users</th><th>Status</th><th>Trial inaisha</th><th></th></tr></thead>
      <tbody>
      @forelse($tenants as $t)
        <tr>
          <td><div class="d-flex align-items-center gap-2">
            <img src="{{ $t->logoUrl() }}" alt="" style="height:36px;width:36px;object-fit:contain;border-radius:6px;background:#f6f6f6">
            <div><b>{{ $t->name }}</b><br><a href="{{ route('website.show', $t) }}" target="_blank" class="small">/b/{{ $t->slug }}</a></div>
            <span class="ms-1" style="display:inline-block;width:14px;height:14px;border-radius:50%;background:{{ $t->primary_color }}"></span>
          </div></td>
          <td class="small">{{ $t->phone }}<br>{{ $t->email }}</td>
          <td>{{ $t->users_count }}</td>
          <td colspan="3">
            <form method="post" action="{{ route('admin.tenants.update', $t) }}" class="d-flex gap-2 align-items-center">
              @csrf @method('PUT')
              <select class="form-select form-select-sm" name="status" style="max-width:130px">
                @foreach(['trial', 'active', 'suspended'] as $s)<option value="{{ $s }}" @selected($t->status === $s)>{{ ucfirst($s) }}</option>@endforeach
              </select>
              <input class="form-control form-control-sm" type="date" name="trial_ends_at" value="{{ $t->trial_ends_at?->format('Y-m-d') }}" style="max-width:160px">
              <button class="btn btn-primary btn-sm" type="submit">Hifadhi</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted p-4">Hakuna bakery bado.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $tenants->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
