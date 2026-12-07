@extends('layouts.app')
@section('title', __('Receive materials'))
@section('content')
@if($materials->isEmpty())
  <div class="alert alert-warning">{{ __('Add materials first.') }} <a href="{{ route('materials.index') }}">{{ __('Materials') }}</a></div>
@endif
<form method="post" action="{{ route('receipts.store') }}" class="card">
  @csrf
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-6 col-md-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
      <div class="col-6 col-md-3"><label class="form-label">{{ __('Supplier') }}</label><select class="form-select" name="supplier_id"><option value="">—</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label">{{ __('Delivery note / invoice no.') }}</label><input class="form-control" name="supplier_ref" value="{{ old('supplier_ref') }}"></div>
      <div class="col-md-3"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
    </div>
    <div class="table-responsive">
      <table class="table rows-table" id="receipt-rows">
        <thead><tr><th>{{ __('Material') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Price per unit') }}</th><th class="num">{{ __('Base quantity') }}</th><th class="num">{{ __('Line total') }}</th><th></th></tr></thead>
        <tbody></tbody>
        <template>
          <tr>
            <td><select class="form-select form-select-sm mat" name="items[__i__][material_id]" required><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></td>
            <td><select class="form-select form-select-sm unit" name="items[__i__][unit]" required></select></td>
            <td><input class="form-control form-control-sm q" type="number" step="any" min="0" name="items[__i__][qty]" required></td>
            <td><input class="form-control form-control-sm p" type="number" step="any" min="0" name="items[__i__][unit_price]" required></td>
            <td class="num base">—</td><td class="num line">—</td>
            <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
          </tr>
        </template>
        <tfoot><tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="num" id="receipt-total">0</th><th></th></tr></tfoot>
      </table>
    </div>
    <button type="button" class="btn btn-light" data-add-row="#receipt-rows">+ {{ __('Add line') }}</button>
  </div>
  <div class="card-footer text-end"><button class="btn btn-primary btn-lg">{{ __('Save receipt') }}</button></div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var materials = @json($materials->mapWithKeys(fn ($m) => [$m->id => ['base' => $m->base_unit, 'units' => $m->unitOptions()]]));
  var table = document.getElementById('receipt-rows'), fmt = new Intl.NumberFormat();
  function recalc() {
    var total = 0;
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      var m = materials[tr.querySelector('.mat').value], unit = tr.querySelector('.unit');
      if (m && unit.dataset.for !== tr.querySelector('.mat').value) {
        unit.innerHTML = m.units.slice().reverse().map(function (u) { return '<option value="' + u.name + '" data-f="' + u.factor + '">' + u.name + (u.factor != 1 ? ' (' + u.factor + ' ' + m.base + ')' : '') + '</option>'; }).join('');
        unit.dataset.for = tr.querySelector('.mat').value;
      }
      var f = parseFloat((unit.selectedOptions[0] || {}).dataset ? unit.selectedOptions[0].dataset.f : 1) || 1;
      var q = parseFloat(tr.querySelector('.q').value) || 0, p = parseFloat(tr.querySelector('.p').value) || 0;
      tr.querySelector('.base').textContent = m ? fmt.format(q * f) + ' ' + m.base : '—';
      tr.querySelector('.line').textContent = fmt.format(q * p);
      total += q * p;
    });
    document.getElementById('receipt-total').textContent = fmt.format(total);
  }
  table.addEventListener('input', recalc); table.addEventListener('change', recalc); table.addEventListener('rows:changed', recalc);
  document.querySelector('[data-add-row="#receipt-rows"]').click();
})();
</script>
@endpush
