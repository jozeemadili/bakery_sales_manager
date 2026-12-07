@extends('layouts.app')
@section('title', __('Sales stations'))
@section('content')
<div class="row">
  @foreach($stations as $s)
    <div class="col-md-6 col-xl-4">
      <form method="post" action="{{ route('stations.update', $s) }}" class="card">
        @csrf @method('PUT')
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">{{ $s->name }}</h5>
          <a href="{{ route('stations.stock', $s) }}" class="btn btn-sm btn-outline-primary">{{ __('Stock & prices') }} ({{ qty($s->stock_qty) }})</a>
        </div>
        <div class="card-body">
          <div class="mb-2"><input class="form-control" name="name" value="{{ $s->name }}" required></div>
          <div class="mb-2"><input class="form-control" name="location" value="{{ $s->location }}" placeholder="{{ __('Location') }}"></div>
          <div class="mb-2"><input class="form-control" name="phone" value="{{ $s->phone }}" placeholder="{{ __('Phone') }}"></div>
          <label class="form-label small text-muted">{{ __('Assigned sellers') }}</label>
          <div class="d-flex flex-wrap gap-2 mb-2">
            @foreach($staff as $u)<label class="form-check"><input class="form-check-input" type="checkbox" name="users[]" value="{{ $u->id }}" @checked($s->users->contains($u))> {{ $u->name }}</label>@endforeach
          </div>
          <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($s->is_active)> {{ __('Active') }}</label>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary btn-sm">{{ __('Save') }}</button></div>
      </form>
    </div>
  @endforeach
  <div class="col-md-6 col-xl-4">
    <form method="post" action="{{ route('stations.store') }}" class="card border-primary">
      @csrf
      <div class="card-header"><h5 class="mb-0">{{ __('New station') }}</h5></div>
      <div class="card-body">
        @if(! $canAdd)<div class="alert alert-warning">{{ __('Your plan does not allow more stations. Please upgrade.') }}</div>@endif
        <div class="mb-2"><input class="form-control" name="name" placeholder="{{ __('Name, e.g. Kariakoo kiosk') }}" required></div>
        <div class="mb-2"><input class="form-control" name="location" placeholder="{{ __('Location') }}"></div>
        <div class="mb-2"><input class="form-control" name="phone" placeholder="{{ __('Phone') }}"></div>
        <div class="d-flex flex-wrap gap-2">@foreach($staff as $u)<label class="form-check"><input class="form-check-input" type="checkbox" name="users[]" value="{{ $u->id }}"> {{ $u->name }}</label>@endforeach</div>
      </div>
      <div class="card-footer text-end"><button class="btn btn-primary btn-sm" @disabled(! $canAdd)>{{ __('Add station') }}</button></div>
    </form>
  </div>
</div>
@endsection
