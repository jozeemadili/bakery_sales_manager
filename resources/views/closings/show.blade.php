@extends('layouts.app')
@section('title', __('Day closing: :station, :date', ['station' => $closing->station->name, 'date' => $closing->date->format('d M Y')]))
@section('actions')<button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print') }}</button>@endsection
@section('content')
@php($d = $closing->counted_cash - $closing->expected_cash)
<div class="row">
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Expected cash') }}</h6><h4>{{ money($closing->expected_cash) }}</h4></div></div></div>
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Counted cash') }}</h6><h4>{{ money($closing->counted_cash) }}</h4></div></div></div>
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Difference') }}</h6><h4 class="{{ abs($d) >= 1 ? ($d < 0 ? 'text-danger' : 'text-success') : '' }}">{{ money($d) }}</h4></div></div></div>
  <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Closed by') }}</h6><h4 class="fs-6">{{ $closing->user?->name }}</h4></div></div></div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Expected') }}</th><th class="num">{{ __('Counted') }}</th><th class="num">{{ __('Difference') }}</th><th class="num">{{ __('Returned to kitchen') }}</th><th class="num">{{ __('Spoiled') }}</th><th class="num">{{ __('Left for tomorrow') }}</th></tr></thead>
      <tbody>@foreach($closing->items as $i)<tr><td>{{ $i->product->name }}</td><td class="num">{{ qty($i->expected) }}</td><td class="num">{{ qty($i->counted) }}</td><td class="num {{ $i->variance < 0 ? 'text-danger' : '' }}">{{ qty($i->variance) }}</td><td class="num">{{ qty($i->returned) }}</td><td class="num">{{ qty($i->wasted) }}</td><td class="num">{{ qty($i->counted - $i->returned - $i->wasted) }}</td></tr>@endforeach</tbody>
    </table>
  </div>
</div>
@if($closing->payments_summary)
<div class="card" style="max-width:520px"><div class="card-header"><h5>{{ __('Payments') }}</h5></div>
  <table class="table mb-0">@foreach($closing->payments_summary as $m => $a)<tr><td>{{ __(\App\Models\SalePayment::METHODS[$m] ?? $m) }}</td><td class="num">{{ money($a) }}</td></tr>@endforeach</table></div>
@endif
@if($closing->invoice_summary)
<div class="card fm-card"><div class="card-header"><h5>{{ __('Invoices and money outside') }}</h5></div><div class="card-body">@include('closings._invoices', ['inv' => $closing->invoice_summary])</div></div>
@endif
@if($closing->notes)<p class="text-muted">{{ $closing->notes }}</p>@endif
@endsection
