@extends('layouts.app')
@section('title', __('Invoice :ref', ['ref' => $invoice->reference]))
@section('actions')<button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print / PDF') }}</button>@endsection
@section('content')
<div class="row">
  <div class="col-xl-8">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
          <div><img src="{{ $tenant->logoUrl() }}" alt="" style="height:60px"><h4 class="mt-2 mb-0">{{ $tenant->name }}</h4><small class="text-muted">{{ $tenant->address }}<br>{{ $tenant->phone }} {{ $tenant->email }}</small></div>
          <div class="text-end"><h3 class="mb-1">{{ __('INVOICE') }}</h3><b>{{ $invoice->reference }}</b><br>{{ __('Date') }}: {{ $invoice->date->format('d M Y') }}<br>@if($invoice->due_date){{ __('Due') }}: {{ $invoice->due_date->format('d M Y') }}<br>@endif @include('invoices._status', ['status' => $invoice->status])</div>
        </div>
        <p class="mb-3"><small class="text-muted">{{ __('Bill to') }}</small><br><b>{{ $invoice->customer->name }}</b><br>{{ $invoice->customer->phone }} {{ $invoice->customer->tin ? '· TIN '.$invoice->customer->tin : '' }}<br>{{ $invoice->customer->address }}</p>
        <table class="table">
          <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Discount') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
          <tbody>@foreach($invoice->items as $i)<tr><td>{{ $i->product->name }}</td><td class="num">{{ qty($i->qty) }}</td><td class="num">{{ money($i->price) }}</td><td class="num">{{ $i->discount > 0 ? money($i->discount) : '' }}</td><td class="num">{{ money($i->total) }}</td></tr>@endforeach</tbody>
          <tfoot>
            <tr><td colspan="4" class="text-end">{{ __('Subtotal') }}</td><td class="num">{{ money($invoice->subtotal) }}</td></tr>
            @if($invoice->discount > 0)<tr><td colspan="4" class="text-end">{{ __('Discount') }}</td><td class="num">-{{ money($invoice->discount) }}</td></tr>@endif
            <tr><th colspan="4" class="text-end">{{ __('Total') }}</th><th class="num">{{ money($invoice->total) }}</th></tr>
            <tr><td colspan="4" class="text-end">{{ __('Paid') }}</td><td class="num">{{ money($invoice->paid) }}</td></tr>
            <tr><th colspan="4" class="text-end">{{ __('Balance due') }}</th><th class="num">{{ money($invoice->balance()) }}</th></tr>
          </tfoot>
        </table>
        @if($invoice->notes)<p class="text-muted">{{ $invoice->notes }}</p>@endif
      </div>
    </div>
  </div>
  <div class="col-xl-4 no-print">
    @if($invoice->status !== 'paid')
    <form method="post" action="{{ route('invoices.pay', $invoice) }}" class="card">
      @csrf
      <div class="card-header"><h5>{{ __('Record payment') }}</h5></div>
      <div class="card-body">
        <div class="mb-2"><label class="form-label">{{ __('Amount') }}</label><input class="form-control" type="number" step="any" min="0" max="{{ $invoice->balance() }}" name="amount" value="{{ $invoice->balance() }}" required></div>
        <div class="mb-2"><label class="form-label">{{ __('Method') }}</label><select class="form-select" name="method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
        <div class="mb-2"><label class="form-label">{{ __('Reference') }}</label><input class="form-control" name="reference"></div>
        <div><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ now()->toDateString() }}" required></div>
      </div>
      <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save payment') }}</button></div>
    </form>
    @endif
    <div class="card">
      <div class="card-header"><h5>{{ __('Payments') }}</h5></div>
      <ul class="list-group list-group-flush">
        @forelse($invoice->payments as $p)
          <li class="list-group-item d-flex justify-content-between"><span>{{ $p->date->format('d M Y') }} · {{ __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method) }} {{ $p->reference }}</span><b>{{ money($p->amount) }}</b></li>
        @empty
          <li class="list-group-item text-muted">{{ __('No payments yet.') }}</li>
        @endforelse
      </ul>
    </div>
  </div>
</div>
@endsection
