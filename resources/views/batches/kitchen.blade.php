@extends('layouts.app')
@section('title', __('Kitchen store'))
@section('actions')@can('dispatch')<a class="btn btn-primary" href="{{ route('dispatches.create') }}"><i class="fa fa-send"></i> {{ __('Dispatch to a station') }}</a>@endcan @endsection
@section('content')
<div class="row">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header"><h5>{{ __('Ready products in the kitchen') }}</h5></div>
      <table class="table mb-0">
        <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('In stock') }}</th><th class="num">{{ __('Cost per piece') }}</th></tr></thead>
        <tbody>@foreach($products as $p)<tr class="{{ $p->kitchen_stock > 0 ? '' : 'text-muted' }}"><td>{{ $p->name }}</td><td class="num"><b>{{ qty($p->kitchen_stock) }}</b></td><td class="num">{{ money($p->avg_cost) }}</td></tr>@endforeach</tbody>
      </table>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header"><h5>{{ __('Latest movements') }}</h5></div>
      <table class="table mb-0">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Product') }}</th><th>{{ __('Type') }}</th><th class="num">{{ __('Quantity') }}</th></tr></thead>
        <tbody>@foreach($movements as $mv)<tr><td>{{ $mv->date->format('d M') }}</td><td>{{ $names[$mv->item_id] ?? '' }}</td><td>{{ __(ucfirst($mv->type)) }}</td><td class="num {{ $mv->qty < 0 ? 'text-danger' : 'text-success' }}">{{ $mv->qty > 0 ? '+' : '' }}{{ qty($mv->qty) }}</td></tr>@endforeach</tbody>
      </table>
    </div>
  </div>
</div>
@endsection
