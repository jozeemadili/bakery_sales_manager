@extends('layouts.app')
@section('title', __('Close :station for :date', ['station' => $station->name, 'date' => \Illuminate\Support\Carbon::parse($date)->format('d M Y')]))
@section('actions')<a class="btn btn-light" href="{{ route('closings.index') }}">{{ __('Close the day') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('closings.store') }}" id="close-form">
  @csrf
  <input type="hidden" name="station_id" value="{{ $station->id }}">
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Count the products left') }}</h5><span class="sub">{{ __('Expected is what the system says should be left. Enter what you count. Leftovers can go back to the kitchen or be written off as spoiled.') }}</span></div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table fm-table" id="c-rows">
              <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Received today') }}</th><th class="num">{{ __('Sold') }}</th><th class="num">{{ __('Invoiced') }}</th><th class="num">{{ __('Expected') }}</th><th>{{ __('Counted') }}</th><th>{{ __('Return to kitchen') }}</th><th>{{ __('Spoiled') }}</th><th class="num">{{ __('Difference') }}</th></tr></thead>
              <tbody>
                @forelse($stocks as $s)
                  @php($t = $today[$s->product_id] ?? collect())
                  <tr data-expected="{{ (float) $s->qty }}">
                    <td class="col-main strong-cell">{{ $s->product->name }}</td>
                    <td class="num muted-cell" data-label="{{ __('Received today') }}">{{ qty($t['receive'] ?? 0) }}</td>
                    <td class="num muted-cell" data-label="{{ __('Sold') }}">{{ qty($t['sale'] ?? 0) }}</td>
                    <td class="num muted-cell" data-label="{{ __('Invoiced') }}">{{ qty($t['invoice'] ?? 0) }}</td>
                    <td class="num strong-cell" data-label="{{ __('Expected') }}">{{ qty($s->qty) }}</td>
                    <td class="col-num" data-label="{{ __('Counted') }}"><input class="form-control c" type="number" step="any" min="0" name="items[{{ $s->product_id }}][counted]" value="{{ qty($s->qty) }}" required></td>
                    <td class="col-num" data-label="{{ __('Return to kitchen') }}"><input class="form-control" type="number" step="any" min="0" name="items[{{ $s->product_id }}][returned]" value="0"></td>
                    <td class="col-num" data-label="{{ __('Spoiled') }}"><input class="form-control" type="number" step="any" min="0" name="items[{{ $s->product_id }}][wasted]" value="0"></td>
                    <td class="num strong-cell diff" data-label="{{ __('Difference') }}">0</td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="fm-empty">{{ __('No stock at this station today.') }}</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">2</span>{{ __('Payments today') }}</h5></div>
        <div class="card-body">
          <table class="table fm-table mb-0" style="max-width:520px">
            @forelse($payments['by_method'] as $method => $amount)
              <tr><td>{{ __(\App\Models\SalePayment::METHODS[$method] ?? $method) }}</td><td class="num strong-cell">{{ money($amount) }}</td></tr>
            @empty
              <tr><td class="fm-empty">{{ __('No payments today.') }}</td></tr>
            @endforelse
          </table>
          <h6 class="mt-4 mb-2">{{ __('Invoices and money outside') }} <a class="small fw-normal" href="{{ route('invoices.index', ['station_id' => $station->id]) }}" target="_blank">{{ __('See invoices') }} →</a></h6>
          @include('closings._invoices', ['inv' => $invoices])
          <div class="mt-3"><label class="form-label">{{ __('Notes') }}</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
        </div>
      </div>
    </div>
    <div class="col-xl-3">
      <div class="card fm-card fm-summary">
        <div class="card-header"><h5><span class="fm-step">3</span>{{ __('Count the money') }}</h5></div>
        <div class="card-body">
          <dl>
            <dt>{{ __('Cash expected in the drawer') }}</dt><dd>{{ money($payments['expected_cash']) }}</dd>
            <dt>{{ __('Missing pieces') }}</dt><dd id="sum-missing">0</dd>
            <dt>{{ __('Invoices made today') }}</dt><dd>{{ money($invoices['issued_total']) }}</dd>
            <dt>{{ __('Money outside') }}</dt><dd class="{{ $invoices['outstanding'] > 0 ? 'text-warning' : '' }}">{{ money($invoices['outstanding']) }}</dd>
          </dl>
          <label class="form-label small text-muted">{{ __('Cash counted') }}</label>
          <input class="form-control form-control-lg mb-2" type="number" min="0" step="any" name="counted_cash" id="cash" required>
          <div class="text-muted small">{{ __('Difference') }}</div>
          <div class="total mb-3" id="sum-diff">—</div>
          <button class="btn btn-primary btn-lg w-100" onclick="return confirm(@js(__('Close the day? This cannot be changed later.')))">{{ __('Close the day') }}</button>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var expectedCash = {{ (float) $payments['expected_cash'] }}, currency = @json(auth()->user()->tenant->currency ?? 'TSh'), fmt = new Intl.NumberFormat();
  function recalc() {
    var missing = 0;
    document.querySelectorAll('#c-rows tbody tr[data-expected]').forEach(function (tr) {
      var d = (parseFloat(tr.querySelector('.c').value) || 0) - parseFloat(tr.dataset.expected), cell = tr.querySelector('.diff');
      cell.textContent = fmt.format(d); cell.classList.toggle('text-danger', d < 0); cell.classList.toggle('text-success', d > 0);
      if (d < 0) missing -= d;
    });
    document.getElementById('sum-missing').textContent = fmt.format(missing);
    var c = document.getElementById('cash').value, el = document.getElementById('sum-diff');
    if (c === '') { el.textContent = '—'; el.className = 'total mb-3'; return; }
    var diff = parseFloat(c) - expectedCash;
    el.textContent = currency + ' ' + fmt.format(diff);
    el.className = 'total mb-3' + (diff < 0 ? ' text-danger' : '');
  }
  document.getElementById('close-form').addEventListener('input', recalc);
  recalc();
})();
</script>
@endpush
