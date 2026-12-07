@extends('layouts.app')
@section('title', __('Dashboard'))
@section('actions')
  @can('pos')<a class="btn btn-primary" href="{{ route('pos.index') }}"><i class="fa fa-shopping-cart"></i> {{ __('Open POS') }}</a>@endcan
  @can('production')<a class="btn btn-outline-primary" href="{{ route('batches.create') }}"><i class="fa fa-plus"></i> {{ __('Record production') }}</a>@endcan
@endsection
@section('content')
@php($m = fn ($v) => $tenant->money($v))
<div class="row">
  <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __("Today's POS sales") }}</h6><h4 class="mb-0">{{ $m($todaySales) }}</h4><small class="text-muted">{{ trans_choice(':count sale|:count sales', $todayCount) }}</small></div></div></div>
  <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Invoiced today') }}</h6><h4 class="mb-0">{{ $m($todayInvoiced) }}</h4></div></div></div>
  <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Unpaid invoices') }}</h6><h4 class="mb-0">{{ $m($outstanding) }}</h4></div></div></div>
  <div class="col-6 col-xl-3"><div class="card stat-card"><div class="card-body"><h6 class="text-muted">{{ __('Produced today') }}</h6><h4 class="mb-0">{{ number_format($todayProduced) }}</h4><small class="text-muted">{{ __('pieces') }}</small></div></div></div>
</div>
<div class="row">
  <div class="col-xl-6">
    @if($pendingDispatches->isNotEmpty())
    <div class="card border-warning">
      <div class="card-header"><h5>{{ __('Deliveries waiting to be received') }}</h5></div>
      <div class="list-group list-group-flush">
        @foreach($pendingDispatches as $d)
          <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('dispatches.show', $d) }}"><span><b>{{ $d->reference }}</b> &rarr; {{ $d->station->name }}</span><span class="badge bg-warning text-dark">{{ __('Pending') }}</span></a>
        @endforeach
      </div>
    </div>
    @endif
    @if($lowMaterials->isNotEmpty())
    <div class="card border-danger">
      <div class="card-header"><h5>{{ __('Materials running low') }}</h5></div>
      <ul class="list-group list-group-flush">
        @foreach($lowMaterials as $mat)<li class="list-group-item d-flex justify-content-between"><span>{{ $mat->name }}</span><b>{{ rtrim(rtrim(number_format($mat->stock_qty, 2), '0'), '.') }} {{ $mat->base_unit }}</b></li>@endforeach
      </ul>
    </div>
    @endif
    <div class="card">
      <div class="card-header"><h5>{{ __('Account') }}</h5></div>
      <div class="card-body">
        <p class="mb-1">{{ __('Status') }}: <b class="text-capitalize">{{ __($tenant->status) }}</b> @if($tenant->plan) · {{ __('Plan') }}: <b>{{ $tenant->plan->name }}</b>@endif</p>
        @if($tenant->status === 'trial' && $tenant->trial_ends_at)<p class="mb-1 text-muted">{{ __('Trial ends on :date', ['date' => $tenant->trial_ends_at->format('d M Y')]) }}</p>@endif
        <p class="mb-0">{{ __('Website') }}: <a href="{{ route('website.show', $tenant) }}" target="_blank">{{ route('website.show', $tenant) }}</a></p>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header"><h5>{{ __('POS sales, last 7 days') }}</h5></div>
      <div class="card-body">
        @php($max = max(1, (float) $week->max()))
        @for($i = 6; $i >= 0; $i--)
          @php($d = now()->subDays($i)->toDateString())
          @php($v = (float) ($week[$d] ?? 0))
          <div class="d-flex align-items-center gap-2 mb-2">
            <span style="width:70px" class="small text-muted">{{ \Illuminate\Support\Carbon::parse($d)->translatedFormat('D d') }}</span>
            <div class="flex-fill bg-light rounded" style="height:14px"><div class="rounded" style="height:14px;width:{{ $v / $max * 100 }}%;background:var(--brand)"></div></div>
            <span class="small num" style="width:110px">{{ $m($v) }}</span>
          </div>
        @endfor
      </div>
    </div>
  </div>
</div>
@endsection
