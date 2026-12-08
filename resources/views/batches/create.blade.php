@extends('layouts.app')
@section('title', __('Record production'))
@section('content')
<form method="post" action="{{ route('batches.store') }}">
  @csrf
  <div class="card">
    <div class="card-body row g-3">
      <div class="col-6 col-md-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
      <div class="col-md-9"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
    </div>
  </div>
  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header"><h5>{{ __('1. What came out (products)') }}</h5></div>
        <div class="card-body">
          <table class="table rows-table" id="out-rows">
            <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Good pieces') }}</th><th>{{ __('Spoiled') }}</th><th></th></tr></thead>
            <tbody></tbody>
            <template><tr>
              <td><select class="form-select form-select-sm prod" name="outputs[__i__][product_id]" required><option value="">—</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></td>
              <td><input class="form-control form-control-sm oq" type="number" step="any" min="0" name="outputs[__i__][qty]" required></td>
              <td><input class="form-control form-control-sm ow" type="number" step="any" min="0" name="outputs[__i__][waste_qty]" value="0"></td>
              <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
            </tr></template>
          </table>
          <button type="button" class="btn btn-light" data-add-row="#out-rows">+ {{ __('Add product') }}</button>
        </div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">{{ __('2. Materials used') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" id="suggest">{{ __('Fill from recipes') }}</button></div>
        <div class="card-body">
          <table class="table rows-table" id="in-rows">
            <thead><tr><th>{{ __('Material') }}</th><th>{{ __('Quantity used') }}</th><th class="num">{{ __('In stock') }}</th><th></th></tr></thead>
            <tbody></tbody>
            <template><tr>
              <td><select class="form-select form-select-sm mat" name="inputs[__i__][material_id]" required data-quick-add="material"><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
              <td><input class="form-control form-control-sm iq" type="number" step="any" min="0" name="inputs[__i__][qty]" required></td>
              <td class="num small stock">—</td>
              <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
            </tr></template>
          </table>
          <button type="button" class="btn btn-light" data-add-row="#in-rows">+ {{ __('Add material') }}</button>
        </div>
      </div>
    </div>
  </div>
  <div class="text-end mb-4"><button class="btn btn-primary btn-lg">{{ __('Save production') }}</button></div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var recipes = @json($recipes), stock = @json($materials->mapWithKeys(fn ($m) => [$m->id => qty($m->stock_qty).' '.$m->base_unit]));
  var inRows = document.getElementById('in-rows');
  function showStock() { inRows.querySelectorAll('tbody tr').forEach(function (tr) { tr.querySelector('.stock').textContent = stock[tr.querySelector('.mat').value] || '—'; }); }
  document.addEventListener('quickadd:created', function (e) { if (e.detail.type === 'material') { stock[e.detail.item.id] = '0 ' + e.detail.item.base; showStock(); } });
  inRows.addEventListener('change', showStock); inRows.addEventListener('rows:changed', showStock);
  document.getElementById('suggest').addEventListener('click', function () {
    var need = {};
    document.querySelectorAll('#out-rows tbody tr').forEach(function (tr) {
      var r = recipes[tr.querySelector('.prod').value]; if (!r) return;
      var made = (parseFloat(tr.querySelector('.oq').value) || 0) + (parseFloat(tr.querySelector('.ow').value) || 0);
      r.items.forEach(function (i) { need[i.material_id] = (need[i.material_id] || 0) + i.qty * made / r.yield; });
    });
    if (!Object.keys(need).length) { alert(@json(__('Add products that have a recipe first.'))); return; }
    inRows.querySelector('tbody').innerHTML = '';
    Object.keys(need).forEach(function (id) {
      document.querySelector('[data-add-row="#in-rows"]').click();
      var tr = inRows.querySelector('tbody tr:last-child');
      tr.querySelector('.mat').value = id; window.s2refresh && s2refresh(tr.querySelector('.mat')); tr.querySelector('.iq').value = Math.round(need[id] * 1000) / 1000;
    });
    showStock();
  });
  document.querySelector('[data-add-row="#out-rows"]').click();
  document.querySelector('[data-add-row="#in-rows"]').click();
})();
</script>
@endpush
