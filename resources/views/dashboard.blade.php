@extends('layouts.app')
@section('title', __('Dashboard'))
@section('actions')
  @can('pos')<a class="btn btn-primary" href="{{ route('pos.index') }}"><i class="fa fa-shopping-cart"></i> {{ __('Open POS') }}</a>@endcan
  @can('production')<a class="btn btn-outline-primary" href="{{ route('batches.create') }}"><i class="fa fa-plus"></i> {{ __('Record production') }}</a>@endcan
@endsection
@section('content')
@php
  $m = fn ($v) => $tenant->money($v);
  $canProfit = auth()->user()->can('reports');
  $delta = function ($pct, $label) {
      if ($pct === null) return '<span class="db-delta flat">'.e(__('No data for :period', ['period' => $label])).'</span>';
      $up = $pct >= 0;
      return '<span class="db-delta '.($up ? 'up' : 'down').'"><i class="fa fa-arrow-'.($up ? 'up' : 'down').'"></i> '.number_format(abs($pct), 0).'%</span> <span class="db-vs">'.e(__('vs :period', ['period' => $label])).'</span>';
  };
  $payTotal = max(1, $payments->sum('amount'));
  $topMax = max(1, (float) $topProducts->max('total'));
  $stationMax = max(1, (float) $stations->max('total'));
@endphp
<style>
  .db-tile { border: 0; border-radius: 14px; box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 6px 18px rgba(16,24,40,.05); height: calc(100% - 24px); }
  .db-tile .card-body { padding: 20px 22px; display: flex; gap: 14px; align-items: flex-start; min-width: 0; }
  .db-tile .card-body > div:last-child { min-width: 0; }
  .db-ico { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; background: var(--brand-light); color: var(--brand); }
  .db-ico.blue { background: #e7f0f8; color: #2f7ab0; }
  .db-ico.green { background: #e6f4ec; color: #1e8a4c; }
  .db-ico.red { background: #fdecec; color: #c0392b; }
  .db-lbl { font-size: 13px; color: #6b7280; margin-bottom: 4px; }
  .db-val { font-size: clamp(18px, 1.45vw, 24px); white-space: nowrap; font-weight: 700; color: #1f2430; line-height: 1.15; letter-spacing: -.3px; font-variant-numeric: tabular-nums; }
  .db-sub { font-size: 12.5px; color: #6b7280; margin-top: 6px; }
  .db-delta { display: inline-flex; align-items: center; gap: 3px; font-weight: 600; font-size: 12px; padding: 1px 7px; border-radius: 20px; }
  .db-delta.up { background: #e6f4ec; color: #1e7a45; }
  .db-delta.down { background: #fdecec; color: #b42318; }
  .db-delta.flat { background: #f2f4f7; color: #6b7280; font-weight: 500; }
  .db-delta i { font-size: 10px; }
  .db-vs { color: #9aa1ad; }
  .db-card { border: 0; border-radius: 14px; box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 6px 18px rgba(16,24,40,.05); }
  .db-card .card-header { background: transparent; border: 0; padding: 20px 22px 4px; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
  .db-card .card-header h5 { margin: 0; font-size: 16px; font-weight: 700; }
  .db-card .card-header .db-hint { font-size: 12.5px; color: #6b7280; margin-top: 3px; }
  .db-card .card-body { padding: 12px 22px 20px; }
  .db-seg { display: inline-flex; background: #f2f4f7; border-radius: 9px; padding: 3px; }
  .db-seg button { border: 0; background: transparent; font-size: 12.5px; font-weight: 600; color: #6b7280; padding: 4px 11px; border-radius: 7px; }
  .db-seg button.on { background: #fff; color: #1f2430; box-shadow: 0 1px 2px rgba(16,24,40,.12); }
  .db-legend { display: flex; gap: 16px; font-size: 12.5px; color: #4b5563; margin: 4px 0 6px; }
  .db-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
  .db-chart { position: relative; }
  .db-chart svg { display: block; width: 100%; height: 280px; overflow: visible; }
  .db-chart .grid line { stroke: #eef0f3; }
  .db-chart .axis text { fill: #9aa1ad; font-size: 11px; }
  .db-chart .hit { fill: transparent; cursor: pointer; }
  .db-chart .hit:hover, .db-chart .hit.on { fill: rgba(16,24,40,.04); }
  .db-tip { position: absolute; pointer-events: none; background: #1f2430; color: #fff; border-radius: 9px; padding: 9px 11px; font-size: 12px; min-width: 190px; white-space: nowrap; box-shadow: 0 8px 20px rgba(0,0,0,.18); opacity: 0; transition: opacity .1s; z-index: 5; }
  .db-tip.show { opacity: 1; }
  .db-tip b { display: block; font-size: 12.5px; margin-bottom: 5px; }
  .db-tip div { display: flex; justify-content: space-between; gap: 14px; }
  .db-tip i { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 6px; }
  .db-tip .tot { border-top: 1px solid rgba(255,255,255,.2); margin-top: 5px; padding-top: 5px; font-weight: 700; }
  .db-total { font-size: 26px; font-weight: 700; letter-spacing: -.3px; font-variant-numeric: tabular-nums; }
  .db-bars .row-b { margin-bottom: 13px; }
  .db-bars .row-b:last-child { margin-bottom: 0; }
  .db-bars .top { display: flex; justify-content: space-between; gap: 10px; font-size: 13px; margin-bottom: 5px; }
  .db-bars .top span:first-child { color: #1f2430; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .db-bars .top span:last-child { color: #4b5563; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .db-bars .track { height: 8px; background: #f2f4f7; border-radius: 6px; overflow: hidden; }
  .db-bars .fill { height: 100%; border-radius: 6px; background: var(--brand); min-width: 4px; }
  .db-bars .fill.blue { background: #2f7ab0; }
  .db-bars small { color: #9aa1ad; font-weight: 400; }
  .db-empty { color: #9aa1ad; font-size: 13px; text-align: center; padding: 26px 0; }
  .db-list { list-style: none; margin: 0; padding: 0; }
  .db-list li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f2f4f7; font-size: 13.5px; }
  .db-list li:last-child { border-bottom: 0; }
  .db-list a { color: inherit; }
  .db-pill { font-size: 11.5px; font-weight: 600; padding: 2px 8px; border-radius: 20px; white-space: nowrap; }
  .db-pill.warn { background: #fff4e0; color: #9a5b00; }
  .db-pill.bad { background: #fdecec; color: #b42318; }
  .db-ok { display: flex; align-items: center; gap: 10px; color: #1e7a45; font-size: 13.5px; padding: 6px 0; }
  .db-mini { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
  .db-mini div { background: #f8f9fb; border-radius: 10px; padding: 10px 12px; }
  .db-mini small { display: block; color: #6b7280; font-size: 11.5px; }
  .db-mini b { font-size: 15px; font-variant-numeric: tabular-nums; }
  @media (max-width: 575px) {
    .db-tile .card-body { padding: 16px; flex-direction: column; gap: 10px; }
    .db-ico { width: 36px; height: 36px; flex-basis: 36px; font-size: 15px; border-radius: 10px; }
    .db-val { font-size: 16px; }
    .db-chart svg { height: 230px; }
    .db-mini { grid-template-columns: 1fr 1fr 1fr; }
  }
</style>

{{-- KPI tiles --}}
<div class="row">
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico"><i class="fa fa-shopping-cart"></i></div>
    <div><div class="db-lbl">{{ __("Today's POS sales") }}</div><div class="db-val">{{ $m($todaySales) }}</div>
      <div class="db-sub">{!! $delta($salesDelta, __('yesterday')) !!}</div></div>
  </div></div></div>
  @if($canProfit)
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico blue"><i class="fa fa-line-chart"></i></div>
    <div><div class="db-lbl">{{ __('Revenue, last 30 days') }}</div><div class="db-val">{{ $m($revenue30) }}</div>
      <div class="db-sub">{!! $delta($revenueDelta, __('previous 30 days')) !!}</div></div>
  </div></div></div>
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico green"><i class="fa fa-money"></i></div>
    <div><div class="db-lbl">{{ __('Gross profit, last 30 days') }}</div><div class="db-val">{{ $m($profit30) }}</div>
      <div class="db-sub">@if($margin30 !== null){{ __(':pct% margin', ['pct' => number_format($margin30, 0)]) }}@else{{ __('No sales yet') }}@endif</div>
      @if($expenses30 > 0)<div class="db-sub mt-1"><a href="{{ route('reports.index', ['tab' => 'pnl', 'from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}">{{ __('Net after expenses: :amount', ['amount' => $m($profit30 - $expenses30)]) }}</a></div>@endif</div>
  </div></div></div>
  @else
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico blue"><i class="fa fa-file-text-o"></i></div>
    <div><div class="db-lbl">{{ __('Invoiced today') }}</div><div class="db-val">{{ $m($todayInvoiced) }}</div></div>
  </div></div></div>
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico green"><i class="fa fa-cubes"></i></div>
    <div><div class="db-lbl">{{ __('Produced today') }}</div><div class="db-val">{{ number_format($todayProduced) }}</div><div class="db-sub">{{ __('pieces') }}</div></div>
  </div></div></div>
  @endif
  <div class="col-6 col-xl-3"><div class="card db-tile"><div class="card-body">
    <div class="db-ico red"><i class="fa fa-clock-o"></i></div>
    <div><div class="db-lbl">{{ __('Unpaid invoices') }}</div><div class="db-val">{{ $m($outstanding) }}</div>
      <div class="db-sub">@if($overdueCount)<span class="db-delta down">{{ trans_choice(':count overdue|:count overdue', $overdueCount) }}</span>@else<span class="db-delta flat">{{ __('None overdue') }}</span>@endif</div></div>
  </div></div></div>
</div>

<div class="row">
  {{-- Revenue chart --}}
  <div class="col-xl-8">
    <div class="card db-card">
      <div class="card-header">
        <div><h5>{{ __('Daily revenue') }}</h5><div class="db-hint">{{ __('POS sales and credit invoices per day') }}</div></div>
        <div class="db-seg" id="db-range">
          <button type="button" data-days="7">{{ __('7 days') }}</button>
          <button type="button" data-days="14">{{ __('14 days') }}</button>
          <button type="button" data-days="30" class="on">{{ __('30 days') }}</button>
        </div>
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
          <div><div class="db-total" id="db-range-total">&nbsp;</div><div class="db-hint text-muted small" id="db-range-label"></div></div>
          <div class="db-legend"><span><i style="background:var(--brand)"></i>{{ __('POS sales') }}</span><span><i style="background:#2f7ab0"></i>{{ __('Invoices') }}</span></div>
        </div>
        <div class="db-chart" id="db-chart"><svg role="img" aria-label="{{ __('Daily revenue') }}"></svg><div class="db-tip" id="db-tip"></div></div>
      </div>
    </div>
  </div>

  {{-- Top products --}}
  <div class="col-xl-4">
    <div class="card db-card" style="height:calc(100% - 30px)">
      <div class="card-header"><div><h5>{{ __('Top products') }}</h5><div class="db-hint">{{ __('By revenue, last 30 days') }}</div></div></div>
      <div class="card-body db-bars">
        @forelse($topProducts as $p)
          <div class="row-b" title="{{ $p->name }}: {{ $m($p->total) }}">
            <div class="top"><span>{{ $p->name }} <small>· {{ number_format($p->qty) }} {{ __('pcs') }}</small></span><span>{{ $m($p->total) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ $p->total / $topMax * 100 }}%"></div></div>
          </div>
        @empty
          <div class="db-empty">{{ __('No sales in the last 30 days.') }}</div>
        @endforelse
      </div>
    </div>
  </div>
</div>

<div class="row">
  {{-- Payment methods --}}
  <div class="col-md-6 col-xl-4">
    <div class="card db-card" style="height:calc(100% - 30px)">
      <div class="card-header"><div><h5>{{ __('How customers pay') }}</h5><div class="db-hint">{{ __('POS payments, last 30 days') }}</div></div></div>
      <div class="card-body db-bars">
        @forelse($payments as $p)
          <div class="row-b" title="{{ $p['label'] }}: {{ $m($p['amount']) }}">
            <div class="top"><span>{{ $p['label'] }}</span><span>{{ number_format($p['amount'] / $payTotal * 100, 0) }}% <small>· {{ $m($p['amount']) }}</small></span></div>
            <div class="track"><div class="fill blue" style="width:{{ $p['amount'] / $payTotal * 100 }}%"></div></div>
          </div>
        @empty
          <div class="db-empty">{{ __('No payments in the last 30 days.') }}</div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- Sales stations --}}
  <div class="col-md-6 col-xl-4">
    <div class="card db-card" style="height:calc(100% - 30px)">
      <div class="card-header"><div><h5>{{ __('Sales by station') }}</h5><div class="db-hint">{{ __('Revenue, last 30 days') }}</div></div></div>
      <div class="card-body db-bars">
        @forelse($stations as $s)
          <div class="row-b" title="{{ $s['name'] }}: {{ $m($s['total']) }}">
            <div class="top"><span>{{ $s['name'] }}</span><span>{{ $m($s['total']) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ $s['total'] / $stationMax * 100 }}%"></div></div>
          </div>
        @empty
          <div class="db-empty">{{ __('No sales stations yet.') }}</div>
        @endforelse
        <div class="db-mini mt-4">
          <div><small>{{ __('Sales today') }}</small><b>{{ number_format($todayCount) }}</b></div>
          <div><small>{{ __('Invoiced today') }}</small><b>{{ $m($todayInvoiced) }}</b></div>
          <div><small>{{ __('Produced today') }}</small><b>{{ number_format($todayProduced) }}</b></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Needs attention --}}
  <div class="col-xl-4">
    <div class="card db-card" style="height:calc(100% - 30px)">
      <div class="card-header"><div><h5>{{ __('Needs attention') }}</h5><div class="db-hint">{{ __('Deliveries and stock') }}</div></div></div>
      <div class="card-body">
        @if($pendingDispatches->isEmpty() && $lowMaterials->isEmpty())
          <div class="db-ok"><i class="fa fa-check-circle fa-lg"></i> {{ __('All clear. Nothing waiting.') }}</div>
        @endif
        <ul class="db-list">
          @foreach($pendingDispatches as $d)
            <li><a href="{{ route('dispatches.show', $d) }}"><b>{{ $d->reference }}</b> &rarr; {{ $d->station->name }}</a><span class="db-pill warn">{{ __('To receive') }}</span></li>
          @endforeach
          @foreach($lowMaterials->take(6) as $mat)
            <li><span>{{ $mat->name }}</span><span class="db-pill bad">{{ rtrim(rtrim(number_format($mat->stock_qty, 2), '0'), '.') }} {{ $mat->base_unit }} {{ __('left') }}</span></li>
          @endforeach
        </ul>
        @if($lowMaterials->count() > 6)<a class="small" href="{{ route('materials.index') }}">{{ __('See all :count low materials', ['count' => $lowMaterials->count()]) }} &rarr;</a>@endif
        <hr class="my-3">
        <div class="small text-muted">
          {{ __('Status') }}: <b class="text-capitalize text-dark">{{ __($tenant->status) }}</b>@if($tenant->plan) · {{ __('Plan') }}: <b class="text-dark">{{ $tenant->plan->name }}</b>@endif
          @if($tenant->status === 'trial' && $tenant->trial_ends_at)<br>{{ __('Trial ends on :date', ['date' => $tenant->trial_ends_at->format('d M Y')]) }}@endif
          <br><a href="{{ route('website.show', $tenant) }}" target="_blank"><i class="fa fa-globe"></i> {{ __('View your website') }}</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const days = @json($days);
  const cur = @json($tenant->currency);
  const T = { pos: @json(__('POS sales')), inv: @json(__('Invoices')), total: @json(__('Total')), last: @json(__('Last :n days')) };
  const locale = document.documentElement.lang === 'sw' ? 'sw-TZ' : 'en-GB';
  const brand = getComputedStyle(document.documentElement).getPropertyValue('--brand').trim() || '#b5651d';
  const blue = '#2f7ab0';
  const fmt = v => cur + ' ' + Math.round(v).toLocaleString('en-US');
  const short = v => v >= 1e6 ? (v / 1e6).toFixed(v >= 1e7 ? 0 : 1).replace('.0', '') + 'M' : v >= 1e3 ? (v / 1e3).toFixed(v >= 1e4 ? 0 : 1).replace('.0', '') + 'k' : String(Math.round(v));
  const dayLbl = (d, o) => new Date(d + 'T00:00:00').toLocaleDateString(locale, o);
  const wrap = document.getElementById('db-chart'), svg = wrap.querySelector('svg'), tip = document.getElementById('db-tip');
  const NS = 'http://www.w3.org/2000/svg';
  const el = (n, a, p) => { const e = document.createElementNS(NS, n); for (const k in a) e.setAttribute(k, a[k]); (p || svg).appendChild(e); return e; };
  let span = 30;

  // Round a max up to a tidy axis top (1, 2, 2.5, 5 x 10^n) so ticks read cleanly.
  function niceMax(v) {
    if (v <= 0) return 1000;
    const p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p;
  }

  function draw() {
    const data = days.slice(-span);
    const W = wrap.clientWidth, H = svg.clientHeight, L = 44, R = 8, Tp = 10, B = 26;
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    svg.innerHTML = '';
    const max = niceMax(Math.max(...data.map(d => d.pos + d.invoice)));
    const y = v => Tp + (H - Tp - B) * (1 - v / max);
    const grid = el('g', { class: 'grid' }), axis = el('g', { class: 'axis' });
    for (let i = 0; i <= 4; i++) {
      const v = max / 4 * i;
      el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v) }, grid);
      el('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' }, axis).textContent = short(v);
    }
    const slot = (W - L - R) / data.length, bw = Math.max(4, Math.min(28, slot * 0.62)), r = Math.min(4, bw / 2);
    const every = span <= 7 ? 1 : span <= 14 ? 2 : 5;
    data.forEach((d, i) => {
      const cx = L + slot * (i + 0.5), x = cx - bw / 2;
      const hit = el('rect', { class: 'hit', x: L + slot * i, y: Tp, width: slot, height: H - Tp - B, rx: 6 });
      // Bottom segment (POS) then top segment (invoices), 2px surface gap between; only the top end is rounded.
      const yPos = y(d.pos), yTot = y(d.pos + d.invoice), base = y(0);
      const seg = (y0, y1, c, roundTop) => {
        const h = y1 - y0; if (h <= 0.5) return;
        const rr = roundTop ? Math.min(r, h) : 0;
        el('path', { d: `M${x},${y1}V${y0 + rr}Q${x},${y0} ${x + rr},${y0}H${x + bw - rr}Q${x + bw},${y0} ${x + bw},${y0 + rr}V${y1}Z`, fill: c, 'pointer-events': 'none' });
      };
      const hasInv = d.invoice > 0;
      seg(yPos, base, brand, !hasInv);
      if (hasInv) seg(yTot, yPos - (d.pos > 0 ? 2 : 0), blue, true);
      if (i % every === (data.length - 1) % every) {
        el('text', { x: cx, y: H - 8, 'text-anchor': 'middle' }, axis).textContent = dayLbl(d.date, span <= 7 ? { weekday: 'short' } : { day: 'numeric', month: 'short' });
      }
      const show = () => {
        svg.querySelectorAll('.hit.on').forEach(h => h.classList.remove('on')); hit.classList.add('on');
        tip.innerHTML = `<b>${dayLbl(d.date, { weekday: 'long', day: 'numeric', month: 'short' })}</b>`
          + `<div><span><i style="background:${brand}"></i>${T.pos}</span><span>${fmt(d.pos)}</span></div>`
          + `<div><span><i style="background:${blue}"></i>${T.inv}</span><span>${fmt(d.invoice)}</span></div>`
          + `<div class="tot"><span>${T.total}</span><span>${fmt(d.pos + d.invoice)}</span></div>`;
        tip.classList.add('show');
        const tw = tip.offsetWidth, left = Math.min(Math.max(cx - tw / 2, 0), W - tw);
        tip.style.left = left + 'px'; tip.style.top = Math.max(0, yTot - tip.offsetHeight - 10) + 'px';
      };
      hit.addEventListener('mouseenter', show);
      hit.addEventListener('click', show);
    });
    svg.onmouseleave = () => { tip.classList.remove('show'); svg.querySelectorAll('.hit.on').forEach(h => h.classList.remove('on')); };
    const total = data.reduce((s, d) => s + d.pos + d.invoice, 0);
    document.getElementById('db-range-total').textContent = fmt(total);
    document.getElementById('db-range-label').textContent = T.last.replace(':n', span);
  }

  document.querySelectorAll('#db-range button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#db-range button').forEach(x => x.classList.toggle('on', x === b));
    span = +b.dataset.days; draw();
  }));
  let t; window.addEventListener('resize', () => { clearTimeout(t); t = setTimeout(draw, 120); });
  draw();
})();
</script>
@endsection
