@extends('layouts.app')
@section('title', __('Plans'))
@section('content')
@php
  $row = fn ($p) => [
    'name' => $p->name ?? '', 'max_stations' => $p->max_stations ?? '', 'max_users' => $p->max_users ?? '',
    'monthly_price' => $p->monthly_price ?? 0, 'is_active' => $p ? $p->is_active : true,
  ];
@endphp
<div class="card">
  <div class="card-header"><h5>{{ __('Subscription plans') }}</h5><span>{{ __('Leave a limit empty for unlimited.') }}</span></div>
  <div class="card-body">
    <div class="row g-2 fw-bold small text-muted d-none d-md-flex mb-1">
      <div class="col-md-3">{{ __('Name') }}</div><div class="col-md-2">{{ __('Max stations') }}</div><div class="col-md-2">{{ __('Max users') }}</div><div class="col-md-2">{{ __('Monthly price') }}</div><div class="col-md-1">{{ __('Active') }}</div>
    </div>
    @foreach($plans->concat([null]) as $p)
      @php($v = $row($p))
      <form method="post" action="{{ $p ? route('admin.plans.update', $p) : route('admin.plans.store') }}" class="row g-2 align-items-center mb-2">
        @csrf @if($p) @method('PUT') @endif
        <div class="col-md-3"><input class="form-control form-control-sm" name="name" value="{{ $v['name'] }}" placeholder="{{ __('New plan') }}" required></div>
        <div class="col-6 col-md-2"><input class="form-control form-control-sm" type="number" min="1" name="max_stations" value="{{ $v['max_stations'] }}" placeholder="{{ __('Max stations') }}"></div>
        <div class="col-6 col-md-2"><input class="form-control form-control-sm" type="number" min="1" name="max_users" value="{{ $v['max_users'] }}" placeholder="{{ __('Max users') }}"></div>
        <div class="col-6 col-md-2"><input class="form-control form-control-sm" type="number" min="0" step="any" name="monthly_price" value="{{ $v['monthly_price'] }}" required></div>
        <div class="col-2 col-md-1"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($v['is_active'])></div>
        <div class="col-4 col-md-2"><button class="btn btn-sm {{ $p ? 'btn-primary' : 'btn-outline-primary' }} w-100">{{ $p ? __('Save') : __('Add') }}</button></div>
      </form>
    @endforeach
  </div>
</div>
@endsection
