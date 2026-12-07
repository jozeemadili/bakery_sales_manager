@extends('layouts.app')
@section('title', __('Receipt :ref', ['ref' => $receipt->reference]))
@section('actions')<button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print') }}</button>@endsection
@section('content')
<div class="card">
  <div class="card-body">
    <p class="mb-1">{{ __('Date') }}: <b>{{ $receipt->date->format('d M Y') }}</b> · {{ __('Supplier') }}: <b>{{ $receipt->supplier?->name ?? '—' }}</b> {{ $receipt->supplier_ref ? '('.$receipt->supplier_ref.')' : '' }} · {{ __('Received by') }}: <b>{{ $receipt->user?->name }}</b></p>
    @if($receipt->notes)<p class="text-muted">{{ $receipt->notes }}</p>@endif
  </div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>{{ __('Material') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price per unit') }}</th><th class="num">{{ __('Base quantity') }}</th><th class="num">{{ __('Cost per base unit') }}</th><th class="num">{{ __('Line total') }}</th></tr></thead>
      <tbody>
        @foreach($receipt->items as $i)
          <tr><td>{{ $i->material->name }}</td><td class="num">{{ qty($i->qty) }} {{ $i->unit_name }}</td><td class="num">{{ money($i->unit_price) }}</td><td class="num">{{ qty($i->base_qty) }} {{ $i->material->base_unit }}</td><td class="num">{{ money($i->base_qty > 0 ? $i->line_total / $i->base_qty : 0) }}</td><td class="num">{{ money($i->line_total) }}</td></tr>
        @endforeach
      </tbody>
      <tfoot><tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="num">{{ money($receipt->total) }}</th></tr></tfoot>
    </table>
  </div>
</div>
@endsection
