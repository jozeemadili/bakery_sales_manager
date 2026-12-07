@extends('layouts.app')
@section('title', __('Bakeries'))
@section('content')
<div class="card">
  <div class="card-header">
    <form class="d-flex gap-2" method="get"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Search bakery...') }}"><button class="btn btn-primary">{{ __('Search') }}</button></form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Bakery') }}</th><th>{{ __('Contacts') }}</th><th>{{ __('Users') }}</th><th>{{ __('Status, plan, trial end, own domain') }}</th></tr></thead>
      <tbody>
      @forelse($tenants as $t)
        <tr>
          <td><div class="d-flex align-items-center gap-2">
            <img src="{{ $t->logoUrl() }}" alt="" style="height:36px;width:36px;object-fit:contain;border-radius:6px;background:#f6f6f6">
            <div><b>{{ $t->name }}</b><br><a href="{{ route('website.show', $t) }}" target="_blank" class="small">/b/{{ $t->slug }}</a></div>
          </div></td>
          <td class="small">{{ $t->phone }}<br>{{ $t->email }}</td>
          <td>{{ $t->users_count }}</td>
          <td>
            <form method="post" action="{{ route('admin.tenants.update', $t) }}" class="d-flex flex-wrap gap-2 align-items-center">
              @csrf @method('PUT')
              <select class="form-select form-select-sm" name="status" style="max-width:120px">@foreach(['trial', 'active', 'suspended'] as $s)<option value="{{ $s }}" @selected($t->status === $s)>{{ __(ucfirst($s)) }}</option>@endforeach</select>
              <select class="form-select form-select-sm" name="plan_id" style="max-width:140px"><option value="">{{ __('No plan') }}</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected($t->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
              <input class="form-control form-control-sm" type="date" name="trial_ends_at" value="{{ $t->trial_ends_at?->format('Y-m-d') }}" style="max-width:150px">
              <input class="form-control form-control-sm" name="domain" value="{{ $t->domain }}" placeholder="bakery.co.tz" style="max-width:170px">
              <button class="btn btn-primary btn-sm" type="submit">{{ __('Save') }}</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-center text-muted p-4">{{ __('No bakeries yet.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $tenants->links() }}</div>
</div>
@endsection
