@extends('layouts.app')
@section('title', __('Expenses'))
@section('actions')@can('reports')<a class="btn btn-outline-primary" href="{{ route('reports.index', ['tab' => 'pnl', 'from' => $from, 'to' => $to]) }}"><i class="fa fa-line-chart"></i> {{ __('Profit & loss') }}</a>@endcan @endsection
@section('content')
<style>
  .ex-stat .label { color: #6c757d; font-size: 13px; }
  .ex-stat .val { font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .ex-stat .val.brand { color: var(--brand); }
  .ex-cat { margin-bottom: 14px; }
  .ex-cat:last-child { margin-bottom: 0; }
  .ex-cat .top { display: flex; justify-content: space-between; gap: 10px; font-size: 14px; margin-bottom: 5px; }
  .ex-cat .top b { font-variant-numeric: tabular-nums; white-space: nowrap; }
  .ex-cat .bar { height: 8px; border-radius: 4px; background: var(--brand-light); overflow: hidden; }
  .ex-cat .bar span { display: block; height: 100%; border-radius: 4px; background: var(--brand); }
  .ex-cat .pct { color: #6c757d; font-size: 12px; margin-left: 6px; font-weight: 400; }
  .ex-chip { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--brand-light); color: var(--brand-dark); font-size: 12px; font-weight: 600; white-space: nowrap; }
</style>

<form method="get" class="card fm-card">
  <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Filter') }}</h5></div>
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-6 col-lg-2"><label class="form-label">{{ __('From') }}</label><input class="form-control" type="date" name="from" value="{{ $from }}"></div>
      <div class="col-6 col-lg-2"><label class="form-label">{{ __('To') }}</label><input class="form-control" type="date" name="to" value="{{ $to }}"></div>
      <div class="col-sm-6 col-lg-2"><label class="form-label">{{ __('Category') }}</label><select class="form-select" name="category"><option value="">{{ __('All categories') }}</option>@foreach(\App\Models\Expense::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ __($l) }}</option>@endforeach</select></div>
      <div class="col-sm-6 col-lg-2"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id"><option value="">{{ __('All') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(request('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-sm-6 col-lg-2"><label class="form-label">{{ __('Search') }}</label><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Description or receipt') }}"></div>
      <div class="col-sm-6 col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-fill">{{ __('Show') }}</button><a class="btn btn-light" href="{{ route('expenses.index') }}" title="{{ __('Clear') }}">&times;</a></div>
    </div>
  </div>
</form>

<div class="row">
  <div class="col-xl-8">
    <div class="row">
      <div class="col-sm-4"><div class="card fm-card ex-stat"><div class="card-body"><div class="label">{{ __('Total spent') }}</div><div class="val brand">{{ money($totals['total']) }}</div></div></div></div>
      <div class="col-6 col-sm-4"><div class="card fm-card ex-stat"><div class="card-body"><div class="label">{{ __('Average per day') }}</div><div class="val">{{ money($totals['perDay']) }}</div></div></div></div>
      <div class="col-6 col-sm-4"><div class="card fm-card ex-stat"><div class="card-body"><div class="label">{{ __('Entries') }}</div><div class="val">{{ number_format($totals['count']) }}</div></div></div></div>
    </div>

    <div class="card fm-card">
      <div class="card-header"><h5><span class="fm-step">2</span>{{ __('Expenses') }}</h5><span class="sub">{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</span></div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table fm-table table-hover">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Description') }}</th><th class="num">{{ __('Amount') }}</th><th></th></tr></thead>
            <tbody>
              @forelse($expenses as $x)
                <tr>
                  <td class="muted-cell" data-label="{{ __('Date') }}" style="white-space:nowrap">{{ $x->date->format('d M Y') }}</td>
                  <td data-label="{{ __('Category') }}"><span class="ex-chip">{{ $x->categoryLabel() }}</span></td>
                  <td data-label="{{ __('Description') }}">{{ $x->description ?: '—' }}
                    <div class="muted-cell">{{ $x->station?->name ?? __('Whole business') }} · {{ __(\App\Models\SalePayment::METHODS[$x->method] ?? $x->method) }}@if($x->reference) · #{{ $x->reference }}@endif</div></td>
                  <td class="num strong-cell" data-label="{{ __('Amount') }}" style="white-space:nowrap">{{ money($x->amount) }}</td>
                  <td class="act text-end" style="white-space:nowrap">
                    <a class="btn btn-sm btn-light" href="{{ route('expenses.edit', $x) }}" title="{{ __('Edit') }}"><i class="fa fa-pencil"></i></a>
                    <form class="d-inline" method="post" action="{{ route('expenses.destroy', $x) }}" onsubmit="return confirm(@js(__('Delete this expense?')))">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="{{ __('Delete') }}"><i class="fa fa-trash"></i></button></form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="fm-empty">{{ __('No expenses for this period.') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-3">{{ $expenses->links() }}</div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <form method="post" action="{{ route('expenses.store') }}" class="card fm-card">
      @csrf
      <div class="card-header"><h5><span class="fm-step">+</span>{{ __('Record an expense') }}</h5><span class="sub">{{ __('Electricity, rent, salaries, transport and other running costs.') }}</span></div>
      <div class="card-body">
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif
        @include('expenses._fields', ['e' => null])
        <p class="fm-hint mt-3 mb-0"><i class="fa fa-info-circle"></i> {{ __('Materials (flour, sugar, packaging) go under Receive materials, not here.') }}</p>
      </div>
      <div class="card-footer text-end"><button class="btn btn-primary"><i class="fa fa-check"></i> {{ __('Save expense') }}</button></div>
    </form>

    <div class="card fm-card">
      <div class="card-header"><h5><span class="fm-step"><i class="fa fa-pie-chart" style="font-size:11px"></i></span>{{ __('By category') }}</h5></div>
      <div class="card-body">
        @forelse($byCategory as $c)
          @php($pct = $totals['total'] > 0 ? $c->total / $totals['total'] * 100 : 0)
          <div class="ex-cat" title="{{ trans_choice(':count entry|:count entries', $c->n, ['count' => $c->n]) }}">
            <div class="top"><span>{{ __(\App\Models\Expense::CATEGORIES[$c->category] ?? $c->category) }}<span class="pct">{{ number_format($pct, 0) }}%</span></span><b>{{ money($c->total) }}</b></div>
            <div class="bar"><span style="width: {{ max(2, $pct) }}%"></span></div>
          </div>
        @empty
          <div class="fm-empty">{{ __('Nothing recorded yet.') }}</div>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endsection
