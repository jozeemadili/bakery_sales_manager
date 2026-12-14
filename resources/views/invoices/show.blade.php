@extends('layouts.app')
@section('title', ($invoice->isProforma() ? __('Proforma :ref', ['ref' => $invoice->reference]) : __('Invoice :ref', ['ref' => $invoice->reference])))
@section('actions')<a class="btn btn-light" href="{{ route('invoices.index') }}">{{ __('Invoices') }}</a> <button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print / PDF') }}</button>@endsection
@section('content')
<style>
  .inv-doc .card-body { padding: 32px; }
  .inv-head { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; padding-bottom: 22px; border-bottom: 2px solid var(--brand); margin-bottom: 22px; }
  .inv-head img { height: 64px; }
  .inv-head h3 { color: var(--brand); letter-spacing: .08em; margin: 0 0 6px; }
  .inv-meta { display: grid; grid-template-columns: auto auto; gap: 2px 14px; font-size: 14px; justify-content: end; }
  .inv-meta dt { color: #6c757d; font-weight: 400; text-align: right; }
  .inv-meta dd { margin: 0; font-weight: 600; }
  .inv-to { background: #f8f9fa; border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; }
  .inv-to small { text-transform: uppercase; letter-spacing: .04em; color: #6c757d; font-weight: 600; font-size: 11px; }
  .inv-totals { margin-left: auto; max-width: 340px; }
  .inv-totals dl { display: grid; grid-template-columns: 1fr auto; gap: 6px 16px; margin: 0; font-size: 14px; }
  .inv-totals dt { color: #6c757d; font-weight: 400; }
  .inv-totals dd { margin: 0; text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
  .inv-totals .due { border-top: 1px solid #e6edef; padding-top: 10px; margin-top: 4px; font-size: 18px; color: var(--brand); font-weight: 700; }
  .pay-list li { display: flex; justify-content: space-between; gap: 10px; padding: 12px 0; border-bottom: 1px solid #f0f2f3; }
  .pay-list li:last-child { border-bottom: 0; }
  .pf-banner { border-radius: 14px; background: #eef4ff; border: 1px solid #d6e4ff; padding: 16px 18px; margin-bottom: 18px; }
  .pf-banner h6 { color: #1d4ed8; margin: 0 0 4px; font-weight: 700; }
  .pf-banner p { margin: 0 0 12px; font-size: 13.5px; color: #334155; }
  .pay-prog { height: 10px; border-radius: 99px; background: #f1f3f5; overflow: hidden; margin: 10px 0 6px; }
  .pay-prog i { display: block; height: 100%; background: #1e9e5a; }
  .pay-split { display: flex; justify-content: space-between; font-size: 13px; color: #6c757d; }
  .pay-split b { color: #2b2b2b; }
  .pay-list .who { font-size: 12px; color: #6c757d; }
  @media print { .inv-doc { box-shadow: none !important; border: 0 !important; } .inv-doc .card-body { padding: 0; } }
</style>
@php $balance = $invoice->balance(); @endphp
<div class="row">
  <div class="col-xl-8">
    <div class="card fm-card inv-doc">
      <div class="card-body">
        <div class="inv-head">
          <div><img src="{{ $tenant->logoUrl() }}" alt=""><h4 class="mt-2 mb-0">{{ $tenant->name }}</h4><small class="text-muted">{{ $tenant->address }}@if($tenant->address)<br>@endif{{ $tenant->phone }} {{ $tenant->email }}</small></div>
          <div class="text-end">
            <h3>{{ $invoice->isProforma() ? __('PROFORMA INVOICE') : __('INVOICE') }}</h3>
            <dl class="inv-meta">
              <dt>{{ $invoice->isProforma() ? __('Proforma') : __('Invoice') }}</dt><dd>{{ $invoice->reference }}</dd>
              <dt>{{ __('Date') }}</dt><dd>{{ $invoice->date->format('d M Y') }}</dd>
              @if($invoice->due_date)<dt>{{ __('Due') }}</dt><dd class="{{ $invoice->daysOverdue() ? 'text-danger' : '' }}">{{ $invoice->due_date->format('d M Y') }}</dd>@endif
              <dt>{{ __('Status') }}</dt><dd>@include('invoices._status', ['status' => $invoice->status])</dd>
            </dl>
          </div>
        </div>
        <div class="inv-to">
          <small>{{ __('Bill to') }}</small><br>
          <b>{{ $invoice->customer->name }}</b><br>
          <span class="text-muted">{{ $invoice->customer->phone }} {{ $invoice->customer->tin ? '· TIN '.$invoice->customer->tin : '' }}@if($invoice->customer->address)<br>{{ $invoice->customer->address }}@endif</span>
        </div>
        <div class="table-responsive">
          <table class="table fm-table">
            <thead><tr><th class="idx">#</th><th>{{ __('Product') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Discount') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
            <tbody>@foreach($invoice->items as $n => $i)<tr>
              <td class="idx">{{ $n + 1 }}</td>
              <td class="col-main strong-cell">{{ $i->product->name }}</td>
              <td class="num" data-label="{{ __('Quantity') }}">{{ qty($i->qty) }}</td>
              <td class="num" data-label="{{ __('Price') }}">{{ money($i->price) }}</td>
              <td class="num muted-cell" data-label="{{ __('Discount') }}">{{ $i->discount > 0 ? money($i->discount) : '—' }}</td>
              <td class="num strong-cell" data-label="{{ __('Amount') }}">{{ money($i->total) }}</td>
            </tr>@endforeach</tbody>
          </table>
        </div>
        <div class="inv-totals mt-3">
          <dl>
            <dt>{{ __('Subtotal') }}</dt><dd>{{ money($invoice->subtotal) }}</dd>
            @if($invoice->discount > 0)<dt>{{ __('Discount') }}</dt><dd>-{{ money($invoice->discount) }}</dd>@endif
            <dt>{{ __('Total') }}</dt><dd>{{ money($invoice->total) }}</dd>
            @unless($invoice->isDraft())
            <dt>{{ __('Paid') }}</dt><dd>{{ money($invoice->paid) }}</dd>
            <dt class="due">{{ __('Balance due') }}</dt><dd class="due">{{ money($balance) }}</dd>
            @else
            <dt class="due">{{ __('Amount') }}</dt><dd class="due">{{ money($invoice->total) }}</dd>
            @endunless
          </dl>
        </div>
        @if($invoice->notes)<p class="text-muted mt-4 mb-0">{{ $invoice->notes }}</p>@endif
        @if($tenant->receipt_footer)<p class="text-center text-muted small mt-4 mb-0">{{ $tenant->receipt_footer }}</p>@endif
      </div>
    </div>
  </div>
  <div class="col-xl-4 no-print">
    @if($invoice->isProforma())
      <div class="pf-banner">
        <h6><i class="fa fa-hourglass-half"></i> {{ __('Waiting for the customer') }}</h6>
        <p>{{ __('Print or send this proforma to :name. When they agree, confirm it: it becomes an invoice dated today, the goods leave :station and the amount is added to what they owe.', ['name' => $invoice->customer->name, 'station' => $invoice->station->name]) }}</p>
        <form method="post" action="{{ route('invoices.confirm', $invoice) }}" class="d-inline">@csrf<button class="btn btn-primary"><i class="fa fa-check"></i> {{ __('Customer agreed: confirm') }}</button></form>
        <form method="post" action="{{ route('invoices.cancel', $invoice) }}" class="d-inline" onsubmit="return confirm(@js(__('Cancel this proforma?')))">@csrf<button class="btn btn-light">{{ __('Cancel') }}</button></form>
        <p class="small text-muted mt-2 mb-0">{{ __('Made by :name on :date', ['name' => $invoice->user?->name ?? '—', 'date' => $invoice->created_at->format('d M Y H:i')]) }}</p>
      </div>
    @elseif($invoice->status === 'cancelled')
      <div class="alert alert-secondary">{{ __('This proforma was cancelled. Nothing was taken from stock.') }}</div>
    @else
      @php $pct = $invoice->total > 0 ? min(100, round($invoice->paid / $invoice->total * 100)) : 0; @endphp
      <div class="card fm-card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center"><span class="text-muted small">{{ __('Paid :pct%', ['pct' => $pct]) }}</span>@include('invoices._status', ['status' => $invoice->status])</div>
          <div class="pay-prog"><i style="width:{{ $pct }}%"></i></div>
          <div class="pay-split"><span>{{ __('Paid') }} <b>{{ money($invoice->paid) }}</b></span><span>{{ __('Remaining') }} <b class="{{ $balance > 0 ? 'text-danger' : '' }}">{{ money($balance) }}</b></span></div>
          @if($invoice->confirmed_at)<p class="small text-muted mt-2 mb-0">{{ __('Confirmed by :name on :date', ['name' => $invoice->confirmer?->name ?? '—', 'date' => $invoice->confirmed_at->format('d M Y H:i')]) }}</p>@endif
          <a class="small" href="{{ route('customers.show', $invoice->customer) }}">{{ __(':name owes :amount in total', ['name' => $invoice->customer->name, 'amount' => money($invoice->customer->balance())]) }} →</a>
        </div>
      </div>
      @if($invoice->status !== 'paid')
      <form method="post" action="{{ route('invoices.pay', $invoice) }}" class="card fm-card">
        @csrf
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Receive payment') }}</h5></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">{{ __('Amount') }}</label><input class="form-control form-control-lg" type="number" step="any" min="0" max="{{ $balance }}" name="amount" value="{{ $balance }}" required></div>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label">{{ __('Method') }}</label><select class="form-select" name="method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
            <div class="col-6"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
          </div>
          <div class="mb-3"><label class="form-label">{{ __('Reference') }}</label><input class="form-control" name="reference" maxlength="60" placeholder="{{ __('e.g. M-Pesa code or bank slip') }}"></div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Save payment') }}</button>
        </div>
      </form>
      @endif
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">{{ $invoice->status !== 'paid' ? 2 : 1 }}</span>{{ __('Payment history') }}</h5></div>
        <div class="card-body py-2">
          <ul class="list-unstyled pay-list mb-0">
            @php $running = $invoice->total; @endphp
            @forelse($invoice->payments->sortBy(fn ($p) => $p->date->timestamp.'.'.$p->id) as $p)
              @php $running -= $p->amount; @endphp
              <li><span><b>{{ __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method) }}</b> <span class="text-muted">{{ $p->reference }}</span><br><span class="who">{{ $p->date->format('d M Y') }} · {{ __('received by :name', ['name' => $p->user?->name ?? '—']) }} · {{ __('left :amount', ['amount' => money(max(0, $running))]) }}</span></span><b>{{ money($p->amount) }}</b></li>
            @empty
              <li class="fm-empty d-block">{{ __('No payments yet.') }}</li>
            @endforelse
          </ul>
        </div>
      </div>
    @endif
  </div>
</div>
@endsection
@section('content')
<style>
  .inv-doc .card-body { padding: 32px; }
  .inv-head { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; padding-bottom: 22px; border-bottom: 2px solid var(--brand); margin-bottom: 22px; }
  .inv-head img { height: 64px; }
  .inv-head h3 { color: var(--brand); letter-spacing: .08em; margin: 0 0 6px; }
  .inv-meta { display: grid; grid-template-columns: auto auto; gap: 2px 14px; font-size: 14px; justify-content: end; }
  .inv-meta dt { color: #6c757d; font-weight: 400; text-align: right; }
  .inv-meta dd { margin: 0; font-weight: 600; }
  .inv-to { background: #f8f9fa; border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; }
  .inv-to small { text-transform: uppercase; letter-spacing: .04em; color: #6c757d; font-weight: 600; font-size: 11px; }
  .inv-totals { margin-left: auto; max-width: 340px; }
  .inv-totals dl { display: grid; grid-template-columns: 1fr auto; gap: 6px 16px; margin: 0; font-size: 14px; }
  .inv-totals dt { color: #6c757d; font-weight: 400; }
  .inv-totals dd { margin: 0; text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
  .inv-totals .due { border-top: 1px solid #e6edef; padding-top: 10px; margin-top: 4px; font-size: 18px; color: var(--brand); font-weight: 700; }
  .pay-list li { display: flex; justify-content: space-between; gap: 10px; padding: 12px 0; border-bottom: 1px solid #f0f2f3; }
  .pay-list li:last-child { border-bottom: 0; }
  .pf-banner { border-radius: 14px; background: #eef4ff; border: 1px solid #d6e4ff; padding: 16px 18px; margin-bottom: 18px; }
  .pf-banner h6 { color: #1d4ed8; margin: 0 0 4px; font-weight: 700; }
  .pf-banner p { margin: 0 0 12px; font-size: 13.5px; color: #334155; }
  .pay-prog { height: 10px; border-radius: 99px; background: #f1f3f5; overflow: hidden; margin: 10px 0 6px; }
  .pay-prog i { display: block; height: 100%; background: #1e9e5a; }
  .pay-split { display: flex; justify-content: space-between; font-size: 13px; color: #6c757d; }
  .pay-split b { color: #2b2b2b; }
  .pay-list .who { font-size: 12px; color: #6c757d; }
  @media print { .inv-doc { box-shadow: none !important; border: 0 !important; } .inv-doc .card-body { padding: 0; } }
</style>
@php $balance = $invoice->balance(); @endphp
<div class="row">
  <div class="col-xl-8">
    <div class="card fm-card inv-doc">
      <div class="card-body">
        <div class="inv-head">
          <div><img src="{{ $tenant->logoUrl() }}" alt=""><h4 class="mt-2 mb-0">{{ $tenant->name }}</h4><small class="text-muted">{{ $tenant->address }}@if($tenant->address)<br>@endif{{ $tenant->phone }} {{ $tenant->email }}</small></div>
          <div class="text-end">
            <h3>{{ $invoice->isProforma() ? __('PROFORMA INVOICE') : __('INVOICE') }}</h3>
            <dl class="inv-meta">
              <dt>{{ $invoice->isProforma() ? __('Proforma') : __('Invoice') }}</dt><dd>{{ $invoice->reference }}</dd>
              <dt>{{ __('Date') }}</dt><dd>{{ $invoice->date->format('d M Y') }}</dd>
              @if($invoice->due_date)<dt>{{ __('Due') }}</dt><dd class="{{ $invoice->daysOverdue() ? 'text-danger' : '' }}">{{ $invoice->due_date->format('d M Y') }}</dd>@endif
              <dt>{{ __('Status') }}</dt><dd>@include('invoices._status', ['status' => $invoice->status])</dd>
            </dl>
          </div>
        </div>
        <div class="inv-to">
          <small>{{ __('Bill to') }}</small><br>
          <b>{{ $invoice->customer->name }}</b><br>
          <span class="text-muted">{{ $invoice->customer->phone }} {{ $invoice->customer->tin ? '· TIN '.$invoice->customer->tin : '' }}@if($invoice->customer->address)<br>{{ $invoice->customer->address }}@endif</span>
        </div>
        <div class="table-responsive">
          <table class="table fm-table">
            <thead><tr><th class="idx">#</th><th>{{ __('Product') }}</th><th class="num">{{ __('Quantity') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Discount') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
            <tbody>@foreach($invoice->items as $n => $i)<tr>
              <td class="idx">{{ $n + 1 }}</td>
              <td class="col-main strong-cell">{{ $i->product->name }}</td>
              <td class="num" data-label="{{ __('Quantity') }}">{{ qty($i->qty) }}</td>
              <td class="num" data-label="{{ __('Price') }}">{{ money($i->price) }}</td>
              <td class="num muted-cell" data-label="{{ __('Discount') }}">{{ $i->discount > 0 ? money($i->discount) : '—' }}</td>
              <td class="num strong-cell" data-label="{{ __('Amount') }}">{{ money($i->total) }}</td>
            </tr>@endforeach</tbody>
          </table>
        </div>
        <div class="inv-totals mt-3">
          <dl>
            <dt>{{ __('Subtotal') }}</dt><dd>{{ money($invoice->subtotal) }}</dd>
            @if($invoice->discount > 0)<dt>{{ __('Discount') }}</dt><dd>-{{ money($invoice->discount) }}</dd>@endif
            <dt>{{ __('Total') }}</dt><dd>{{ money($invoice->total) }}</dd>
            @unless($invoice->isDraft())
            <dt>{{ __('Paid') }}</dt><dd>{{ money($invoice->paid) }}</dd>
            <dt class="due">{{ __('Balance due') }}</dt><dd class="due">{{ money($balance) }}</dd>
            @else
            <dt class="due">{{ __('Amount') }}</dt><dd class="due">{{ money($invoice->total) }}</dd>
            @endunless
          </dl>
        </div>
        @if($invoice->notes)<p class="text-muted mt-4 mb-0">{{ $invoice->notes }}</p>@endif
        @if($tenant->receipt_footer)<p class="text-center text-muted small mt-4 mb-0">{{ $tenant->receipt_footer }}</p>@endif
      </div>
    </div>
  </div>
  <div class="col-xl-4 no-print">
    @if($invoice->status !== 'paid')
    <form method="post" action="{{ route('invoices.pay', $invoice) }}" class="card fm-card">
      @csrf
      <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Record payment') }}</h5></div>
      <div class="card-body">
        <div class="fm-summary mb-3" style="position:static"><div class="text-muted small">{{ __('Balance due') }}</div><div class="total">{{ money($balance) }}</div></div>
        <div class="mb-3"><label class="form-label">{{ __('Amount') }}</label><input class="form-control form-control-lg" type="number" step="any" min="0" max="{{ $balance }}" name="amount" value="{{ $balance }}" required></div>
        <div class="row g-2 mb-3">
          <div class="col-6"><label class="form-label">{{ __('Method') }}</label><select class="form-select" name="method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
          <div class="col-6"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ now()->toDateString() }}" required></div>
        </div>
        <div class="mb-3"><label class="form-label">{{ __('Reference') }}</label><input class="form-control" name="reference" placeholder="{{ __('e.g. M-Pesa code') }}"></div>
        <button class="btn btn-primary btn-lg w-100">{{ __('Save payment') }}</button>
      </div>
    </form>
    @endif
    <div class="card fm-card">
      <div class="card-header"><h5><span class="fm-step">{{ $invoice->status !== 'paid' ? 2 : 1 }}</span>{{ __('Payments') }}</h5></div>
      <div class="card-body py-2">
        <ul class="list-unstyled pay-list mb-0">
          @forelse($invoice->payments as $p)
            <li><span><b>{{ __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method) }}</b> <span class="text-muted">{{ $p->reference }}</span><br><small class="text-muted">{{ $p->date->format('d M Y') }}</small></span><b>{{ money($p->amount) }}</b></li>
          @empty
            <li class="fm-empty d-block">{{ __('No payments yet.') }}</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
