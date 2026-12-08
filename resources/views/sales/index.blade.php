@extends('layouts.app')
@section('title', __('Sales history'))
@section('actions')@can('pos')<a class="btn btn-primary" href="{{ route('pos.index') }}"><i class="fa fa-plus"></i> {{ __('New sale') }}</a>@endcan @endsection
@section('content')
<form method="get" class="card fm-card">
  <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Filter') }}</h5></div>
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-6 col-lg-2"><label class="form-label">{{ __('From') }}</label><input class="form-control" type="date" name="from" value="{{ $from }}"></div>
      <div class="col-6 col-lg-2"><label class="form-label">{{ __('To') }}</label><input class="form-control" type="date" name="to" value="{{ $to }}"></div>
      <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id"><option value="">{{ __('All stations') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(request('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Search') }}</label><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Receipt no. or customer') }}"></div>
      <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-fill">{{ __('Show') }}</button><a class="btn btn-light" href="{{ route('sales.index') }}" title="{{ __('Clear') }}">&times;</a></div>
    </div>
  </div>
</form>

<div class="row">
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Sales') }}</div><div class="total">{{ number_format($totals['count']) }}</div></div></div></div>
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Total') }}</div><div class="total">{{ money($totals['total']) }}</div></div></div></div>
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Discounts') }}</div><div class="total" style="color:#6c757d">{{ money($totals['discount']) }}</div></div></div></div>
</div>

<div class="card fm-card">
  <div class="card-header"><h5><span class="fm-step">2</span>{{ __('Sales') }}</h5></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table fm-table table-hover">
        <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Time') }}</th><th>{{ __('Station') }}</th><th>{{ __('Seller') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Payment') }}</th><th class="num">{{ __('Discount') }}</th><th class="num">{{ __('Total') }}</th><th></th></tr></thead>
        <tbody>
          @forelse($sales as $s)
            <tr>
              <td class="col-main"><a class="strong-cell" href="{{ route('sales.show', $s) }}" target="_blank">{{ $s->reference }}</a></td>
              <td class="muted-cell" data-label="{{ __('Time') }}">{{ $s->created_at->format('d M H:i') }}</td>
              <td data-label="{{ __('Station') }}">{{ $s->station->name }}</td>
              <td data-label="{{ __('Seller') }}">{{ $s->user?->name ?? '—' }}</td>
              <td data-label="{{ __('Customer') }}">{{ $s->customer?->name ?? __('Walk-in customer') }}</td>
              <td data-label="{{ __('Payment') }}">@foreach($s->payments->pluck('method')->unique() as $m)<span class="badge bg-light text-dark me-1">{{ __(\App\Models\SalePayment::METHODS[$m] ?? $m) }}</span>@endforeach</td>
              <td class="num muted-cell" data-label="{{ __('Discount') }}">{{ ($s->line_discount + $s->order_discount) > 0 ? money($s->line_discount + $s->order_discount) : '—' }}</td>
              <td class="num strong-cell" data-label="{{ __('Total') }}">{{ money($s->total) }}</td>
              <td class="act text-end"><a class="btn btn-sm btn-light" href="{{ route('sales.show', $s) }}" target="_blank" title="{{ __('Print receipt') }}"><i class="fa fa-print"></i></a></td>
            </tr>
          @empty
            <tr><td colspan="9" class="fm-empty">{{ __('No sales for this period.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $sales->links() }}</div>
  </div>
</div>
@endsection
