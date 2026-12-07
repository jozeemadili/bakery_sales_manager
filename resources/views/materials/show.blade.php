@extends('layouts.app')
@section('title', $material->name)
@section('content')
<div class="row">
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('In stock') }}</h6><h4>{{ qty($material->stock_qty) }} {{ $material->base_unit }}</h4></div></div></div>
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Average cost') }}</h6><h4>{{ money($material->avg_cost) }}</h4></div></div></div>
</div>
<div class="card">
  <div class="card-header"><h5>{{ __('Stock movements') }}</h5></div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Unit cost') }}</th></tr></thead>
      <tbody>
        @foreach($movements as $mv)
          <tr><td>{{ $mv->date->format('d M Y') }}</td><td>{{ __(ucfirst($mv->type)) }}</td><td class="num {{ $mv->qty < 0 ? 'text-danger' : 'text-success' }}">{{ $mv->qty > 0 ? '+' : '' }}{{ qty($mv->qty) }} {{ $material->base_unit }}</td><td class="num">{{ money($mv->unit_cost) }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $movements->links() }}</div>
</div>
@endsection
