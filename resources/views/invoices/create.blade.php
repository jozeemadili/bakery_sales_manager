@extends('layouts.app')
@section('title', __('New invoice'))
@section('content')
@if($customers->isEmpty())<div class="alert alert-warning">{{ __('Add the customer first.') }} <a href="{{ route('customers.index') }}">{{ __('Customers') }}</a></div>@endif
<form method="post" action="{{ route('invoices.store') }}" class="card">
  @csrf
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-3"><label class="form-label">{{ __('Station') }}</label><select class="form-select" name="station_id" id="station" required>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label">{{ __('Customer') }}</label><select class="form-select" name="customer_id" required><option value="">—</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', request('customer_id')) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
      <div class="col-6 col-md-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></div>
      <div class="col-6 col-md-3"><label class="form-label">{{ __('Due date') }}</label><input class="form-control" type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}"></div>
    </div>
    <div class="table-responsive">
      <table class="table rows-table" id="inv-rows">
        <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Available') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Price') }}</th><th>{{ __('Discount') }}</th><th class="num">{{ __('Amount') }}</th><th></th></tr></thead>
        <tbody></tbody>
        <template><tr>
          <td><select class="form-select form-select-sm prod" name="items[__i__][product_id]" required></select></td>
          <td class="num avail">—</td>
          <td><input class="form-control form-control-sm q" type="number" step="any" min="0" name="items[__i__][qty]" required></td>
          <td><input class="form-control form-control-sm p" type="number" step="any" min="0" name="items[__i__][price]" @readonly(! $canPrice)></td>
          <td><input class="form-control form-control-sm d" type="number" step="any" min="0" name="items[__i__][discount]" value="0"></td>
          <td class="num amt">0</td>
          <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
        </tr></template>
        <tfoot>
          <tr><th colspan="5" class="text-end">{{ __('Discount on total') }}</th><th><input class="form-control form-control-sm" type="number" step="any" min="0" name="discount" id="odisc" value="0"></th><th></th></tr>
          <tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="num" id="inv-total">0</th><th></th></tr>
        </tfoot>
      </table>
    </div>
    <button type="button" class="btn btn-light" data-add-row="#inv-rows">+ {{ __('Add product') }}</button>
    <div class="row g-3 mt-2">
      <div class="col-md-3"><label class="form-label">{{ __('Paid now (optional)') }}</label><input class="form-control" type="number" min="0" step="any" name="payment_amount" value="0"></div>
      <div class="col-md-3"><label class="form-label">{{ __('Method') }}</label><select class="form-select" name="payment_method">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
      <div class="col-md-6"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
    </div>
  </div>
  <div class="card-footer text-end"><button class="btn btn-primary btn-lg">{{ __('Create invoice') }}</button></div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var stocks = @json($stocks), table = document.getElementById('inv-rows'), station = document.getElementById('station'), fmt = new Intl.NumberFormat();
  function options() { return '<option value="">—</option>' + (stocks[station.value] || []).map(function (p) { return '<option value="' + p.id + '" data-price="' + p.price + '" data-stock="' + p.stock + '">' + p.name + '</option>'; }).join(''); }
  function recalc(e) {
    var total = 0;
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      var sel = tr.querySelector('.prod');
      if (!sel.options.length) sel.innerHTML = options();
      if (e && e.target === sel) { var o = sel.selectedOptions[0]; tr.querySelector('.p').value = o.dataset.price || ''; tr.querySelector('.avail').textContent = o.dataset.stock || '—'; }
      var a = (parseFloat(tr.querySelector('.q').value) || 0) * (parseFloat(tr.querySelector('.p').value) || 0) - (parseFloat(tr.querySelector('.d').value) || 0);
      tr.querySelector('.amt').textContent = fmt.format(a); total += a;
    });
    total -= parseFloat(document.getElementById('odisc').value) || 0;
    document.getElementById('inv-total').textContent = fmt.format(Math.max(0, total));
  }
  table.addEventListener('input', recalc); table.addEventListener('change', recalc); table.addEventListener('rows:changed', recalc);
  station.addEventListener('change', function () { table.querySelector('tbody').innerHTML = ''; document.querySelector('[data-add-row="#inv-rows"]').click(); });
  document.querySelector('[data-add-row="#inv-rows"]').click();
})();
</script>
@endpush
