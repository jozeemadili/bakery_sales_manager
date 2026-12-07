@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
<ul class="nav nav-pills mb-3 flex-wrap gap-1 no-print">
  @foreach(\App\Http\Controllers\ReportController::TABS as $k => $l)
    <li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('reports.index', ['tab' => $k, 'from' => $from, 'to' => $to, 'station_id' => $stationId]) }}">{{ __($l) }}</a></li>
  @endforeach
</ul>
<form class="card no-print" method="get">
  <input type="hidden" name="tab" value="{{ $tab }}">
  <div class="card-body row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label">{{ __('From') }}</label><input class="form-control" type="date" name="from" value="{{ $from }}"></div>
    <div class="col-6 col-md-3"><label class="form-label">{{ __('To') }}</label><input class="form-control" type="date" name="to" value="{{ $to }}"></div>
    <div class="col-md-3"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id"><option value="">{{ __('All stations') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected($stationId === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-fill">{{ __('Show') }}</button>
      <a class="btn btn-outline-primary" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
      <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i></button></div>
  </div>
</form>

@if(! empty($data['totals']))
<div class="row">
  @foreach($data['totals'] as $label => $value)
    <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __($label) }}</h6><h4 class="mb-0">{{ money($value) }}</h4></div></div></div>
  @endforeach
</div>
@endif

@if($tab === 'invoices' && ! empty($data['aging']))
<div class="row">
  @foreach(['Current', '1-30 days', '31-60 days', '60+ days'] as $b)
    <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __($b) }}</h6><h4 class="mb-0 {{ $b === '60+ days' && ($data['aging'][$b] ?? 0) > 0 ? 'text-danger' : '' }}">{{ money($data['aging'][$b] ?? 0) }}</h4></div></div></div>
  @endforeach
</div>
@endif

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      @if($data['table'])
        <thead><tr>@foreach(array_keys($data['table'][0]) as $h)<th class="{{ $loop->first ? '' : 'num' }}">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach($data['table'] as $row)
            <tr>@foreach($row as $k => $v)<td class="{{ $loop->first ? '' : 'num' }}">{{ is_float($v) && ! str_contains($k, '%') && ! in_array($k, [__('Qty sold'), __('Produced'), __('Waste'), __('Kitchen'), __('Stations')]) ? money($v) : (is_float($v) ? qty($v) : $v) }}</td>@endforeach</tr>
          @endforeach
        </tbody>
      @else
        <tbody><tr><td class="text-center text-muted p-4">{{ __('No data for this period.') }}</td></tr></tbody>
      @endif
    </table>
  </div>
</div>

@if($tab === 'sales')
<div class="row">
  <div class="col-md-6"><div class="card"><div class="card-header"><h5>{{ __('POS payments by method') }}</h5></div>
    <table class="table mb-0">@forelse($data['methods'] as $m => $a)<tr><td>{{ __(\App\Models\SalePayment::METHODS[$m] ?? $m) }}</td><td class="num">{{ money($a) }}</td></tr>@empty<tr><td class="text-muted">—</td></tr>@endforelse</table></div></div>
  <div class="col-md-6"><div class="card"><div class="card-header"><h5>{{ __('POS sales by seller') }}</h5></div>
    <table class="table mb-0">@forelse($data['byUser'] as $r)<tr><td>{{ $r->user?->name ?? '—' }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ money($r->total) }}</td></tr>@empty<tr><td class="text-muted">—</td></tr>@endforelse</table></div></div>
</div>
@endif

@if($tab === 'production' && $data['materials']->isNotEmpty())
<div class="card"><div class="card-header"><h5>{{ __('Materials used vs recipes') }}</h5></div>
  <table class="table mb-0"><thead><tr><th>{{ __('Material') }}</th><th class="num">{{ __('Used') }}</th><th class="num">{{ __('Expected') }}</th><th class="num">{{ __('Difference') }}</th><th class="num">{{ __('Cost') }}</th></tr></thead>
  <tbody>@foreach($data['materials'] as $m)<tr><td>{{ $m['name'] }}</td><td class="num">{{ qty($m['qty']) }} {{ $m['unit'] }}</td><td class="num">{{ $m['expected'] !== null ? qty($m['expected']) : '—' }}</td><td class="num {{ $m['expected'] !== null && $m['qty'] > $m['expected'] + 0.001 ? 'text-danger' : '' }}">{{ $m['expected'] !== null ? qty($m['qty'] - $m['expected']) : '—' }}</td><td class="num">{{ money($m['cost']) }}</td></tr>@endforeach</tbody></table></div>
@endif

@if($tab === 'stock')
<div class="card"><div class="card-header"><h5>{{ __('Materials') }}</h5></div>
  <table class="table mb-0"><thead><tr><th>{{ __('Material') }}</th><th class="num">{{ __('In stock') }}</th><th class="num">{{ __('Value') }}</th></tr></thead>
  <tbody>@foreach($data['materials'] as $m)<tr><td>{{ $m->name }} @if($m->isLow())<span class="badge bg-danger">{{ __('Low') }}</span>@endif</td><td class="num">{{ qty($m->stock_qty) }} {{ $m->base_unit }}</td><td class="num">{{ money($m->stock_qty * $m->avg_cost) }}</td></tr>@endforeach</tbody></table></div>
@endif
@endsection
