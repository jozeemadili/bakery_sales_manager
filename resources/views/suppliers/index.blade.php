@extends('layouts.app')
@section('title', __('Suppliers'))
@section('content')
<div class="card">
  <div class="card-body">
    @foreach($suppliers->concat([null]) as $s)
      <form method="post" action="{{ $s ? route('suppliers.update', $s) : route('suppliers.store') }}" class="row g-2 mb-2 align-items-center">
        @csrf @if($s) @method('PUT') @endif
        <div class="col-md-3"><input class="form-control" name="name" value="{{ $s?->name }}" placeholder="{{ __('New supplier name') }}" required></div>
        <div class="col-md-2"><input class="form-control" name="phone" value="{{ $s?->phone }}" placeholder="{{ __('Phone') }}"></div>
        <div class="col-md-3"><input class="form-control" type="email" name="email" value="{{ $s?->email }}" placeholder="{{ __('Email') }}"></div>
        <div class="col-md-3"><input class="form-control" name="address" value="{{ $s?->address }}" placeholder="{{ __('Address') }}"></div>
        <div class="col-md-1"><button class="btn {{ $s ? 'btn-primary' : 'btn-outline-primary' }} w-100">{{ $s ? __('Save') : __('Add') }}</button></div>
      </form>
    @endforeach
  </div>
</div>
@endsection
