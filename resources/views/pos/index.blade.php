@extends('layouts.app')
@section('title', __('POS'))
@section('content')
<div class="row">
  @forelse($stations as $s)
    <div class="col-sm-6 col-xl-4"><a href="{{ route('pos.show', $s) }}" class="card text-center p-4 d-block"><i class="fa fa-shopping-cart fa-2x mb-2 text-primary"></i><h5 class="mb-0">{{ $s->name }}</h5><small class="text-muted">{{ $s->location }}</small></a></div>
  @empty
    <div class="col-12"><div class="alert alert-warning">{{ __('You are not assigned to any station. Ask the owner or manager.') }}</div></div>
  @endforelse
</div>
@endsection
