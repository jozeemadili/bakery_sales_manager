@extends('layouts.app')
@section('title', __('Batch :ref', ['ref' => $batch->reference]))
@section('actions')
  @can('dispatch')<a class="btn btn-primary" href="{{ route('dispatches.create') }}"><i class="fa fa-send"></i> {{ __('Dispatch to a station') }}</a>@endcan
  <button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print') }}</button>
@endsection
@section('content')
<p>{{ __('Date') }}: <b>{{ $batch->date->format('d M Y') }}</b> · {{ __('Chef') }}: <b>{{ $batch->user?->name }}</b> · {{ __('Material cost') }}: <b>{{ money($batch->total_cost) }}</b></p>
<div class="row">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header"><h5>{{ __('Products made') }}</h5></div>
      <table class="table mb-0">
        <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Good pieces') }}</th><th class="num">{{ __('Spoiled') }}</th><th class="num">{{ __('Cost per piece') }}</th><th class="num">{{ __('Cost') }}</th></tr></thead>
        <tbody>@foreach($batch->outputs as $o)<tr><td>{{ $o->product->name }}</td><td class="num">{{ qty($o->qty) }}</td><td class="num">{{ qty($o->waste_qty) }}</td><td class="num">{{ money($o->unit_cost) }}</td><td class="num">{{ money($o->total_cost) }}</td></tr>@endforeach</tbody>
      </table>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header"><h5>{{ __('Materials used') }}</h5><span>{{ __('Expected comes from the recipes.') }}</span></div>
      <table class="table mb-0">
        <thead><tr><th>{{ __('Material') }}</th><th class="num">{{ __('Used') }}</th><th class="num">{{ __('Expected') }}</th><th class="num">{{ __('Difference') }}</th><th class="num">{{ __('Cost') }}</th></tr></thead>
        <tbody>
          @foreach($batch->inputs as $i)
            @php($diff = $i->expected_qty !== null ? $i->qty - $i->expected_qty : null)
            <tr><td>{{ $i->material->name }}</td><td class="num">{{ qty($i->qty) }} {{ $i->material->base_unit }}</td><td class="num">{{ $i->expected_qty !== null ? qty($i->expected_qty) : '—' }}</td>
              <td class="num {{ $diff > 0.001 ? 'text-danger' : '' }}">{{ $diff !== null ? ($diff > 0 ? '+' : '').qty($diff) : '—' }}</td><td class="num">{{ money($i->line_cost) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
