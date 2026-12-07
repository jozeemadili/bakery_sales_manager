@extends('layouts.app')
@section('title', $customer->name)
@section('actions')
  @can('invoices')<a class="btn btn-primary" href="{{ route('invoices.create', ['customer_id' => $customer->id]) }}"><i class="fa fa-plus"></i> {{ __('New invoice') }}</a>@endcan
  <button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print statement') }}</button>
@endsection
@section('content')
<div class="row">
  <div class="col-xl-8">
    <div class="card">
      <div class="card-header"><h5>{{ __('Statement') }}</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Details') }}</th><th class="num">{{ __('Debit') }}</th><th class="num">{{ __('Credit') }}</th><th class="num">{{ __('Balance') }}</th></tr></thead>
          <tbody>
            @php
              $entries = collect();
              foreach ($invoices as $inv) {
                  $entries->push(['date' => $inv->date, 'sort' => $inv->date->timestamp.'a'.$inv->id, 'text' => __('Invoice').' '.$inv->reference, 'url' => route('invoices.show', $inv), 'debit' => $inv->total, 'credit' => 0]);
                  foreach ($inv->payments as $p) {
                      $entries->push(['date' => $p->date, 'sort' => $p->date->timestamp.'b'.$p->id, 'text' => __('Payment').' ('.__(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method).') '.$inv->reference, 'url' => null, 'debit' => 0, 'credit' => $p->amount]);
                  }
              }
              $bal = 0;
            @endphp
            @forelse($entries->sortBy('sort') as $e)
              @php($bal += $e['debit'] - $e['credit'])
              <tr><td>{{ $e['date']->format('d M Y') }}</td><td>@if($e['url'])<a href="{{ $e['url'] }}">{{ $e['text'] }}</a>@else{{ $e['text'] }}@endif</td><td class="num">{{ $e['debit'] ? money($e['debit']) : '' }}</td><td class="num">{{ $e['credit'] ? money($e['credit']) : '' }}</td><td class="num">{{ money($bal) }}</td></tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted p-4">{{ __('No invoices yet.') }}</td></tr>
            @endforelse
          </tbody>
          <tfoot><tr><th colspan="4" class="text-end">{{ __('Balance due') }}</th><th class="num">{{ money($bal) }}</th></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-4 no-print">
    <form method="post" action="{{ route('customers.update', $customer) }}" class="card">
      @csrf @method('PUT')
      <div class="card-header"><h5>{{ __('Details') }}</h5></div>
      <div class="card-body">@include('customers._fields', ['c' => $customer])</div>
      <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save') }}</button></div>
    </form>
  </div>
</div>
@endsection
