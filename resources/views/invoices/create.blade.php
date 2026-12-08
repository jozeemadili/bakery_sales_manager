@extends('layouts.app')
@section('title', __('New invoice'))
@section('actions')<a class="btn btn-light" href="{{ route('invoices.index') }}">{{ __('Invoices') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('invoices.store') }}">
  @csrf
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Customer and dates') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id" id="station" required>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Customer') }}</label><select class="form-select" name="customer_id" id="customer" required data-quick-add="customer"><option value="">{{ __('Choose customer') }}</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', request('customer_id')) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Due date') }}</label><input class="form-control" type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}"></div>
          </div>
        </div>
      </div>
      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">2</span>{{ __('Products') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#inv-rows">+ {{ __('Add product') }}</button>
        </div>
        <div class="card-body">
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="inv-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Product') }}</th><th class="num">{{ __('Available') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Price') }}</th><th>{{ __('Discount') }}</th><th class="num">{{ __('Amount') }}</th><th></th></tr></thead>
              <tbody></tbody>
              <template><tr>
                <td class="idx"></td>
                <td class="col-main"><select class="form-select prod" name="items[__i__][product_id]" required></select></td>
                <td class="num muted-cell avail" data-label="{{ __('Available') }}">—</td>
                <td class="col-num" data-label="{{ __('Quantity') }}"><input class="form-control q" type="number" step="any" min="0" name="items[__i__][qty]" placeholder="0" required></td>
                <td class="col-num" data-label="{{ __('Price') }}"><input class="form-control p" type="number" step="any" min="0" name="items[__i__][price]" @readonly(! $canPrice)></td>
                <td class="col-num" data-label="{{ __('Discount') }}"><input class="form-control d" type="number" step="any" min="0" name="items[__i__][discount]" value="0"></td>
                <td class="num strong-cell amt" data-label="{{ __('Amount') }}">0</td>
                <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
              </tr></template>
            </table>
          </div>
          <div class="mt-3"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
        </div>
      </div>
    </div>
    <div class="col-xl-3">
      <div class="card fm-card fm-summary">
        <div class="card-header"><h5><span class="fm-step">3</span>{{ __('Summary') }}</h5></div>
        <div class="card-body">
          <dl>
            <dt>{{ __('Customer') }}</dt><dd id="sum-customer">—</dd>
            <dt>{{ __('Subtotal') }}</dt><dd id="sum-sub">0</dd>
          </dl>
          <div class="mb-3"><label class="form-label small text-muted">{{ __('Discount on total') }}</label><input class="form-control" type="number" step="any" min="0" name="discount" id="odisc" value="0"></div>
          <div class="text-muted small">{{ __('Total') }}</div>
          <div class="total mb-3" id="inv-total">0</div>
          <div class="row g-2 mb-3">
            <div class="col-6 col-xl-12"><label class="form-label small text-muted">{{ __('Paid now (optional)') }}</label><input class="form-control" type="number" min="0" step="any" name="payment_amount" value="0"></div>
            <div class="col-6 col-xl-12"><label class="form-label small text-muted">{{ __('Method') }}</label><select class="form-select" name="payment_method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
          </div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Create invoice') }}</button>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var stocks = @json($stocks), table = document.getElementById('inv-rows'), station = document.getElementById('station'), customer = document.getElementById('customer');
  var currency = @json(auth()->user()->tenant->currency ?? 'TSh'), fmt = new Intl.NumberFormat();
  function options() { return '<option value="">' + @json(__('Choose product')) + '</option>' + (stocks[station.value] || []).map(function (p) { return '<option value="' + p.id + '" data-price="' + p.price + '" data-stock="' + p.stock + '">' + p.name + '</option>'; }).join(''); }
  function recalc(e) {
    var sub = 0;
    table.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      var sel = tr.querySelector('.prod');
      if (!sel.options.length) sel.innerHTML = options();
      if (e && e.target === sel) { var o = sel.selectedOptions[0]; tr.querySelector('.p').value = o.dataset.price || ''; tr.querySelector('.avail').textContent = o.dataset.stock || '—'; }
      var a = (parseFloat(tr.querySelector('.q').value) || 0) * (parseFloat(tr.querySelector('.p').value) || 0) - (parseFloat(tr.querySelector('.d').value) || 0);
      tr.querySelector('.amt').textContent = fmt.format(a); sub += a;
    });
    var total = Math.max(0, sub - (parseFloat(document.getElementById('odisc').value) || 0));
    document.getElementById('sum-sub').textContent = fmt.format(sub);
    document.getElementById('inv-total').textContent = currency + ' ' + fmt.format(total);
    document.getElementById('sum-customer').textContent = customer.value ? customer.selectedOptions[0].text : '—';
  }
  table.addEventListener('input', recalc); table.addEventListener('change', recalc); table.addEventListener('rows:changed', recalc);
  document.getElementById('odisc').addEventListener('input', recalc); customer.addEventListener('change', recalc);
  station.addEventListener('change', function () { table.querySelector('tbody').innerHTML = ''; document.querySelector('[data-add-row="#inv-rows"]').click(); });
  document.querySelector('[data-add-row="#inv-rows"]').click();
})();
</script>
@endpush
