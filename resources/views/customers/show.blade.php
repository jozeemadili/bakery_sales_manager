@extends('layouts.app')
@section('title', $customer->name)
@section('actions')
  @can('pos')<a class="btn btn-primary" href="{{ route('pos.index') }}"><i class="fa fa-shopping-cart"></i> {{ __('Sell in POS') }}</a>@endcan
  <button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print statement') }}</button>
@endsection
@section('content')
<style>
  .cu-head { display: flex; gap: 16px; align-items: center; margin-bottom: 18px; }
  .cu-av { width: 54px; height: 54px; border-radius: 16px; background: var(--brand-light); color: var(--brand); display: grid; place-items: center; font-size: 22px; font-weight: 700; flex: none; }
  .cu-head small { color: #6c757d; }
  .cu-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 22px; }
  .cu-tile { background: #fff; border: 1px solid #eef1f2; border-radius: 16px; padding: 16px 18px; }
  .cu-tile .l { font-size: 12px; color: #6c757d; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
  .cu-tile .v { font-size: 22px; font-weight: 700; margin: 4px 0 2px; font-variant-numeric: tabular-nums; }
  .cu-tile .s { font-size: 12.5px; color: #6c757d; }
  .cu-tile.debt .v { color: #b42318; }
  .cu-tile.good .v { color: #1e7b4a; }
  .cu-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
  .cu-tabs a { border: 1.5px solid #e6edef; background: #fff; color: #495057; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; }
  .cu-tabs a.on { background: var(--brand); border-color: var(--brand); color: #fff; }
  .cu-tabs a span { opacity: .7; margin-left: 4px; }
  .paybar { height: 6px; border-radius: 99px; background: #f1f3f5; overflow: hidden; margin: 5px 0 2px; width: 110px; }
  .paybar i { display: block; height: 100%; background: #1e9e5a; }
  .pay-hist li { display: flex; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f0f2f3; font-size: 13.5px; }
  .pay-hist li:last-child { border-bottom: 0; }
</style>

<div class="cu-head">
  <div class="cu-av">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</div>
  <div><h4 class="mb-0">{{ $customer->name }}</h4><small>{{ collect([$customer->phone, $customer->email, $customer->tin ? 'TIN '.$customer->tin : null])->filter()->join(' · ') }}@if($summary['last']) · {{ __('Last bought :date', ['date' => \Illuminate\Support\Carbon::parse($summary['last'])->format('d M Y')]) }}@endif</small></div>
</div>

<div class="cu-tiles">
  <div class="cu-tile"><div class="l">{{ __('Total bought') }}</div><div class="v">{{ money($summary['bought']) }}</div><div class="s">{{ __('Cash :cash · Invoices :inv', ['cash' => money($summary['cash']), 'inv' => money($summary['invoiced'])]) }}</div></div>
  @if($showProfit)
  <div class="cu-tile good"><div class="l">{{ __('Profit made') }}</div><div class="v">{{ money($summary['profit']) }}</div><div class="s">{{ $summary['bought'] > 0 ? __(':pct% margin', ['pct' => round($summary['profit'] / $summary['bought'] * 100, 1)]) : '—' }}</div></div>
  @endif
  <div class="cu-tile {{ $summary['owes'] > 0.005 ? 'debt' : '' }}"><div class="l">{{ __('Owes') }}</div><div class="v">{{ money($summary['owes']) }}</div><div class="s">@if($summary['overdue'] > 0)<span class="text-danger">{{ __('Overdue :amount', ['amount' => money($summary['overdue'])]) }}</span>@else{{ __('Paid on invoices :amount', ['amount' => money($summary['paidOnInvoices'])]) }}@endif @if($customer->credit_limit > 0)· {{ __('limit :amount', ['amount' => money($customer->credit_limit)]) }}@endif</div></div>
  <div class="cu-tile"><div class="l">{{ __('Proformas waiting') }}</div><div class="v">{{ $summary['proformas']->count() }}</div><div class="s">{{ money($summary['proformas']->sum('total')) }} {{ __('not yet confirmed') }}</div></div>
</div>

<div class="row">
  <div class="col-xl-8">
    <div class="card fm-card">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0">{{ __('History') }}</h5>
        <div class="cu-tabs no-print">
          <a href="?tab=invoices" class="{{ $tab === 'invoices' ? 'on' : '' }}">{{ __('Invoices') }}<span>{{ $invoices->where('status', '!=', 'cancelled')->count() }}</span></a>
          <a href="?tab=sales" class="{{ $tab === 'sales' ? 'on' : '' }}">{{ __('Cash sales') }}<span>{{ $sales->count() }}</span></a>
          <a href="?tab=statement" class="{{ $tab === 'statement' ? 'on' : '' }}">{{ __('Statement') }}</a>
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
        @if($tab === 'invoices')
          <table class="table fm-table">
            <thead><tr><th>{{ __('Invoice') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Balance') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
              @forelse($invoices->where('status', '!=', 'cancelled') as $inv)
                @php $pct = $inv->total > 0 ? min(100, round($inv->paid / $inv->total * 100)) : 0; @endphp
                <tr>
                  <td class="col-main"><a class="strong-cell" href="{{ route('invoices.show', $inv) }}">{{ $inv->reference }}</a><br><small class="text-muted text-nowrap">{{ $inv->date->format('d M Y') }} · {{ $inv->station->name }}</small>@if($inv->daysOverdue())<br><small class="text-danger">{{ trans_choice(':count day late|:count days late', $inv->daysOverdue()) }}</small>@endif</td>
                  <td class="num" data-label="{{ __('Total') }}">{{ money($inv->total) }}</td>
                  <td class="num" data-label="{{ __('Balance') }}">@if($inv->isDraft())<span class="muted-cell">—</span>@else<b class="{{ $inv->balance() > 0 ? 'text-danger' : 'text-success' }}">{{ money($inv->balance()) }}</b><div class="paybar ms-auto"><i style="width:{{ $pct }}%"></i></div><small class="text-muted">{{ __('Paid') }} {{ money($inv->paid) }}</small>@endif</td>
                  <td data-label="{{ __('Status') }}">@include('invoices._status', ['status' => $inv->status])</td>
                  <td class="act text-end no-print text-nowrap">
                    @if($inv->isProforma())
                      <a class="btn btn-sm btn-outline-primary" href="{{ route('invoices.show', $inv) }}">{{ __('Review') }}</a>
                    @elseif($inv->balance() > 0.005)
                      <button type="button" class="btn btn-sm btn-primary" data-pay="{{ $inv->id }}">{{ __('Receive') }}</button>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="fm-empty">{{ __('No invoices yet.') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        @elseif($tab === 'sales')
          <table class="table fm-table">
            <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Station') }}</th><th>{{ __('Payment') }}</th><th class="num">{{ __('Total') }}</th>@if($showProfit)<th class="num">{{ __('Profit') }}</th>@endif</tr></thead>
            <tbody>
              @forelse($sales as $s)
                <tr>
                  <td class="col-main"><a class="strong-cell" href="{{ route('sales.show', $s) }}">{{ $s->reference }}</a></td>
                  <td class="muted-cell" data-label="{{ __('Date') }}">{{ $s->date->format('d M Y') }}</td>
                  <td data-label="{{ __('Station') }}">{{ $s->station->name }}</td>
                  <td class="muted-cell" data-label="{{ __('Payment') }}">{{ $s->payments->map(fn ($p) => __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method))->unique()->join(', ') }}</td>
                  <td class="num strong-cell" data-label="{{ __('Total') }}">{{ money($s->total) }}</td>
                  @if($showProfit)<td class="num" data-label="{{ __('Profit') }}">{{ money($s->total - $s->cost) }}</td>@endif
                </tr>
              @empty
                <tr><td colspan="6" class="fm-empty">{{ __('No cash sales for this customer yet. Choose them in the POS to see sales here.') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        @else
          <table class="table fm-table">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Details') }}</th><th class="num">{{ __('Debit') }}</th><th class="num">{{ __('Credit') }}</th><th class="num">{{ __('Balance') }}</th></tr></thead>
            <tbody>
              @php
                $entries = collect();
                foreach ($issued as $inv) {
                    $entries->push(['date' => $inv->date, 'sort' => $inv->date->timestamp.'a'.$inv->id, 'text' => __('Invoice').' '.$inv->reference, 'url' => route('invoices.show', $inv), 'debit' => $inv->total, 'credit' => 0]);
                    foreach ($inv->payments as $p) {
                        $entries->push(['date' => $p->date, 'sort' => $p->date->timestamp.'b'.$p->id, 'text' => __('Payment').' ('.__(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method).') '.$inv->reference.($p->reference ? ' · '.$p->reference : ''), 'url' => null, 'debit' => 0, 'credit' => $p->amount]);
                    }
                }
                $bal = 0;
              @endphp
              @forelse($entries->sortBy('sort') as $e)
                @php $bal += $e['debit'] - $e['credit']; @endphp
                <tr><td class="muted-cell">{{ $e['date']->format('d M Y') }}</td><td>@if($e['url'])<a href="{{ $e['url'] }}">{{ $e['text'] }}</a>@else{{ $e['text'] }}@endif</td><td class="num">{{ $e['debit'] ? money($e['debit']) : '' }}</td><td class="num text-success">{{ $e['credit'] ? money($e['credit']) : '' }}</td><td class="num strong-cell">{{ money($bal) }}</td></tr>
              @empty
                <tr><td colspan="5" class="fm-empty">{{ __('No invoices yet.') }}</td></tr>
              @endforelse
            </tbody>
            <tfoot><tr><th colspan="4" class="text-end">{{ __('Balance due') }}</th><th class="num">{{ money($bal) }}</th></tr></tfoot>
          </table>
        @endif
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4 no-print">
    @can('invoices')
    @if($open->isNotEmpty())
    <form method="post" action="{{ route('invoices.pay', $open->first()) }}" class="card fm-card" id="pay-form">
      @csrf
      <div class="card-header"><h5><span class="fm-step"><i class="fa fa-money"></i></span>{{ __('Receive payment') }}</h5></div>
      <div class="card-body">
        <label class="form-label">{{ __('Invoice') }}</label>
        <select class="form-select no-s2 mb-3" id="pay-inv">
          @foreach($open as $inv)<option value="{{ $inv->id }}" data-url="{{ route('invoices.pay', $inv) }}" data-bal="{{ $inv->balance() }}">{{ $inv->reference }} · {{ $inv->date->format('d M') }} · {{ __('balance') }} {{ money($inv->balance()) }}</option>@endforeach
        </select>
        <label class="form-label">{{ __('Amount') }}</label>
        <input class="form-control form-control-lg mb-3" type="number" step="any" min="0" name="amount" id="pay-amt" value="{{ $open->first()->balance() }}" required>
        <div class="row g-2 mb-3">
          <div class="col-6"><label class="form-label">{{ __('Method') }}</label><select class="form-select no-s2" name="method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
          <div class="col-6"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
        </div>
        <label class="form-label">{{ __('Reference') }}</label>
        <input class="form-control mb-3" name="reference" maxlength="60" placeholder="{{ __('e.g. M-Pesa code or bank slip') }}">
        <button class="btn btn-primary btn-lg w-100">{{ __('Save payment') }}</button>
        <p class="text-muted small mt-2 mb-0">{{ __('Total owed: :amount', ['amount' => money($summary['owes'])]) }}</p>
      </div>
    </form>
    @endif
    @endcan

    @php $payments = $issued->flatMap(fn ($i) => $i->payments->map(fn ($p) => [$p, $i]))->sortByDesc(fn ($x) => $x[0]->date->timestamp.'.'.$x[0]->id)->take(12); @endphp
    <div class="card fm-card">
      <div class="card-header"><h5>{{ __('Recent payments') }}</h5></div>
      <div class="card-body py-2">
        <ul class="list-unstyled pay-hist mb-0">
          @forelse($payments as [$p, $inv])
            <li><span><b>{{ money($p->amount) }}</b> · {{ __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method) }}@if($p->reference) <span class="text-muted">· {{ $p->reference }}</span>@endif<br><small class="text-muted">{{ $p->date->format('d M Y') }} · {{ $inv->reference }} · {{ __('received by :name', ['name' => $p->user?->name ?? '—']) }}</small></span></li>
          @empty
            <li class="fm-empty d-block">{{ __('No payments yet.') }}</li>
          @endforelse
        </ul>
      </div>
    </div>

    <details class="card fm-card">
      <summary class="card-header" style="cursor:pointer"><h5 class="d-inline">{{ __('Customer details') }}</h5></summary>
      <form method="post" action="{{ route('customers.update', $customer) }}">
        @csrf @method('PUT')
        <div class="card-body">@include('customers._fields', ['c' => $customer])</div>
        <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save') }}</button></div>
      </form>
    </details>
  </div>
</div>
@endsection
@push('page-scripts')
<script>
(function () {
  var f = document.getElementById('pay-form'); if (!f) return;
  var sel = document.getElementById('pay-inv'), amt = document.getElementById('pay-amt');
  function pick() { var o = sel.selectedOptions[0]; f.action = o.dataset.url; amt.value = o.dataset.bal; amt.max = o.dataset.bal; }
  sel.addEventListener('change', pick);
  document.querySelectorAll('[data-pay]').forEach(function (b) {
    b.addEventListener('click', function () { sel.value = b.dataset.pay; pick(); f.scrollIntoView({ behavior: 'smooth', block: 'center' }); amt.focus(); });
  });
  pick();
})();
</script>
@endpush
