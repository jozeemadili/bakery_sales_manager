@extends('layouts.app')
@section('title', __('Invoices'))
@section('actions')<a class="btn btn-primary" href="{{ route('invoices.create') }}"><i class="fa fa-plus"></i> {{ __('New invoice') }}</a>@endsection
@section('content')
<style>
  .st-chips { display: flex; gap: 8px; flex-wrap: wrap; }
  .st-chips a { border: 1.5px solid #e6edef; background: #fff; color: #495057; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; }
  .st-chips a.on { background: var(--brand); border-color: var(--brand); color: #fff; }
  .st-chips a span { opacity: .7; margin-left: 4px; }
</style>
<div class="row">
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Outstanding') }}</div><div class="total">{{ money($totals['outstanding']) }}</div></div></div></div>
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Overdue') }}</div><div class="total {{ $totals['overdue'] > 0 ? 'text-danger' : '' }}" style="{{ $totals['overdue'] > 0 ? '' : 'color:#6c757d' }}">{{ money($totals['overdue']) }}</div></div></div></div>
  <div class="col-4"><div class="card fm-card fm-stat"><div class="card-body fm-summary" style="position:static"><div class="text-muted small">{{ __('Open invoices') }}</div><div class="total">{{ number_format($totals['open']) }}</div>@if($totals['proforma'] > 0)<small class="text-muted">{{ __('+ proformas waiting :amount', ['amount' => money($totals['proforma'])]) }}</small>@endif</div></div></div>
</div>

<form method="get" class="card fm-card">
  <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Filter') }}</h5></div>
  <div class="card-body">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="row g-3 align-items-end">
      <div class="col-sm-6 col-lg-4"><label class="form-label">{{ __('Search') }}</label><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Invoice no. or customer') }}"></div>
      <div class="col-sm-6 col-lg-4"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id"><option value="">{{ __('All stations') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(request('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-lg-4 d-flex gap-2"><button class="btn btn-primary flex-fill">{{ __('Show') }}</button><a class="btn btn-light" href="{{ route('invoices.index') }}" title="{{ __('Clear') }}">&times;</a></div>
    </div>
  </div>
</form>

<div class="card fm-card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5><span class="fm-step">2</span>{{ __('Invoices') }}</h5>
    <div class="st-chips">
      @php($all = $totals['counts']->sum())
      @foreach(['' => ['All', $all - ($totals['counts']['cancelled'] ?? 0)], 'proforma' => ['Proforma', $totals['counts']['proforma'] ?? 0], 'unpaid' => ['Unpaid', $totals['counts']['unpaid'] ?? 0], 'partial' => ['Partial', $totals['counts']['partial'] ?? 0], 'paid' => ['Paid', $totals['counts']['paid'] ?? 0]] as $k => [$l, $n])
        <a href="{{ request()->fullUrlWithQuery(['status' => $k ?: null, 'page' => null]) }}" class="{{ request('status', '') === $k ? 'on' : '' }}">{{ __($l) }}<span>{{ $n }}</span></a>
      @endforeach
    </div>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table fm-table table-hover">
        <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Date') }}</th><th>{{ __('Due') }}</th><th>{{ __('Station') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Balance') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>
          @forelse($invoices as $i)
            @php($late = $i->daysOverdue())
            <tr>
              <td class="col-main"><a class="strong-cell" href="{{ route('invoices.show', $i) }}">{{ $i->reference }}</a></td>
              <td data-label="{{ __('Customer') }}"><a href="{{ route('customers.show', $i->customer) }}" class="text-dark">{{ $i->customer->name }}</a></td>
              <td class="muted-cell" data-label="{{ __('Date') }}">{{ $i->date->format('d M Y') }}</td>
              <td data-label="{{ __('Due') }}" class="{{ $late ? 'text-danger' : 'muted-cell' }}">{{ $i->due_date?->format('d M Y') ?? '—' }}@if($late)<br><small>{{ trans_choice(':count day late|:count days late', $late) }}</small>@endif</td>
              <td data-label="{{ __('Station') }}">{{ $i->station->name }}</td>
              <td class="num" data-label="{{ __('Total') }}">{{ money($i->total) }}</td>
              <td class="num strong-cell {{ $i->isDraft() ? 'muted-cell' : ($i->balance() > 0 ? '' : 'text-success') }}" data-label="{{ __('Balance') }}">{{ $i->isDraft() ? '—' : money($i->balance()) }}</td>
              <td data-label="{{ __('Status') }}">@include('invoices._status', ['status' => $i->status])</td>
            </tr>
          @empty
            <tr><td colspan="8" class="fm-empty">{{ __('No invoices yet.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $invoices->links() }}</div>
  </div>
</div>
@endsection
