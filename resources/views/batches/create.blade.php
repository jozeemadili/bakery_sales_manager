@extends('layouts.app')
@section('title', __('Record production'))
@section('actions')<a class="btn btn-light" href="{{ route('batches.index') }}">{{ __('Production batches') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('batches.store') }}" id="batch-form">
  @csrf
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Batch details') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-4 col-lg-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="col-sm-8 col-lg-9"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}" placeholder="{{ __('e.g. Morning shift') }}"></div>
          </div>
        </div>
      </div>

      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">2</span>{{ __('Products made') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#out-rows">+ {{ __('Add product') }}</button>
        </div>
        <div class="card-body">
          @if($products->isEmpty())<p class="fm-hint">{{ __('No products yet. Add maandazi, kababu, kachori...') }} <a href="{{ route('products.create') }}">{{ __('Add product') }}</a></p>@endif
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="out-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Product') }}</th><th>{{ __('Good pieces') }}</th><th>{{ __('Spoiled') }}</th><th class="num">{{ __('Recipe') }}</th><th></th></tr></thead>
              <tbody></tbody>
              <template><tr>
                <td class="idx"></td>
                <td class="col-main"><select class="form-select prod" name="outputs[__i__][product_id]" required><option value="">{{ __('Choose product') }}</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></td>
                <td class="col-num" data-label="{{ __('Good pieces') }}"><input class="form-control oq" type="number" step="any" min="0" name="outputs[__i__][qty]" placeholder="0" required></td>
                <td class="col-num" data-label="{{ __('Spoiled') }}"><input class="form-control ow" type="number" step="any" min="0" name="outputs[__i__][waste_qty]" value="0"></td>
                <td class="num muted-cell rcp" data-label="{{ __('Recipe') }}">—</td>
                <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
              </tr></template>
            </table>
          </div>
        </div>
      </div>

      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">3</span>{{ __('Materials used') }}</h5>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" id="suggest">{{ __('Fill from recipes') }}</button>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#in-rows">+ {{ __('Add material') }}</button>
          </div>
        </div>
        <div class="card-body">
          <p class="fm-hint mb-3">{{ __('Enter the products first, then press "Fill from recipes" to get the materials. Change the quantities to what was really used.') }}</p>
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="in-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Material') }}</th><th>{{ __('Quantity used') }}</th><th>{{ __('Unit') }}</th><th class="num">{{ __('In stock') }}</th><th class="num">{{ __('Cost') }}</th><th></th></tr></thead>
              <tbody></tbody>
              <template><tr>
                <td class="idx"></td>
                <td class="col-main"><select class="form-select mat" name="inputs[__i__][material_id]" required data-quick-add="material"><option value="">{{ __('Choose material') }}</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
                <td class="col-num" data-label="{{ __('Quantity used') }}"><input class="form-control iq" type="number" step="any" min="0" name="inputs[__i__][qty]" placeholder="0" required></td>
                <td class="col-unit" data-label="{{ __('Unit') }}"><select class="form-select unit" name="inputs[__i__][unit]"><option value="">—</option></select></td>
                <td class="num muted-cell stock" data-label="{{ __('In stock') }}">—</td>
                <td class="num strong-cell cost" data-label="{{ __('Cost') }}">0</td>
                <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
              </tr></template>
              <tfoot><tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="num" id="mat-total">0</th><th></th></tr></tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="card fm-card fm-summary">
        <div class="card-header"><h5><span class="fm-step">4</span>{{ __('Summary') }}</h5></div>
        <div class="card-body">
          <dl>
            <dt>{{ __('Good pieces') }}</dt><dd id="sum-good">0</dd>
            <dt>{{ __('Spoiled') }}</dt><dd id="sum-waste">0</dd>
            <dt>{{ __('Materials') }}</dt><dd id="sum-mats">0</dd>
            <dt>{{ __('Cost per piece') }}</dt><dd id="sum-unit">—</dd>
          </dl>
          <div class="text-muted small">{{ __('Material cost') }}</div>
          <div class="total mb-3" id="sum-total">{{ auth()->user()->tenant->currency ?? 'TSh' }} 0</div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Save production') }}</button>
          <p class="text-muted small mt-3 mb-0">{{ __('Materials leave the store and the products go to the kitchen store when you save.') }}</p>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var recipes = @json($recipes);
@php($matJs = $materials->mapWithKeys(fn ($m) => [$m->id => ['stock' => (float) $m->stock_qty, 'base' => $m->base_unit, 'cost' => (float) $m->avg_cost, 'units' => $m->unitOptions()]]))
  var mats = @json($matJs);
  var U = window.MatUnits;
  var currency = @json(auth()->user()->tenant->currency ?? 'TSh'), fmt = new Intl.NumberFormat();
  var outRows = document.getElementById('out-rows'), inRows = document.getElementById('in-rows');

  function recalc() {
    var good = 0, waste = 0, cost = 0, lines = 0;
    outRows.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      var r = recipes[tr.querySelector('.prod').value];
      tr.querySelector('.rcp').textContent = r ? '✓ ' + fmt.format(r.yield) + ' / ' + @json(__('batch')) : '—';
      good += parseFloat(tr.querySelector('.oq').value) || 0; waste += parseFloat(tr.querySelector('.ow').value) || 0;
    });
    inRows.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      var m = mats[tr.querySelector('.mat').value];
      U.fill(tr.querySelector('.unit'), m, tr.querySelector('.mat').value);
      var q = (parseFloat(tr.querySelector('.iq').value) || 0) * U.factor(tr.querySelector('.unit'));
      var st = tr.querySelector('.stock');
      st.textContent = m ? fmt.format(m.stock) + ' ' + m.base : '—';
      st.classList.toggle('text-danger', !!m && q > m.stock + 0.0005);
      var c = m ? q * m.cost : 0;
      tr.querySelector('.cost').textContent = fmt.format(Math.round(c));
      cost += c; if (m) lines++;
    });
    document.getElementById('mat-total').textContent = fmt.format(Math.round(cost));
    document.getElementById('sum-total').textContent = currency + ' ' + fmt.format(Math.round(cost));
    document.getElementById('sum-good').textContent = fmt.format(good);
    document.getElementById('sum-waste').textContent = fmt.format(waste);
    document.getElementById('sum-mats').textContent = lines;
    document.getElementById('sum-unit').textContent = good > 0 && cost > 0 ? currency + ' ' + fmt.format(Math.round(cost / good)) : '—';
  }
  [outRows, inRows].forEach(function (t) { t.addEventListener('input', recalc); t.addEventListener('change', recalc); t.addEventListener('rows:changed', recalc); });
  document.addEventListener('quickadd:created', function (e) { if (e.detail.type === 'material') { mats[e.detail.item.id] = { stock: 0, base: e.detail.item.base, cost: 0, units: U.metric(e.detail.item.base) }; recalc(); } });

  document.getElementById('suggest').addEventListener('click', function () {
    var need = {};
    outRows.querySelectorAll('tbody tr').forEach(function (tr) {
      var r = recipes[tr.querySelector('.prod').value]; if (!r) return;
      var made = (parseFloat(tr.querySelector('.oq').value) || 0) + (parseFloat(tr.querySelector('.ow').value) || 0);
      r.items.forEach(function (i) { need[i.material_id] = (need[i.material_id] || 0) + i.qty * made / r.yield; });
    });
    if (!Object.keys(need).length) { alert(@json(__('Add products that have a recipe first.'))); return; }
    inRows.querySelector('tbody').innerHTML = '';
    Object.keys(need).forEach(function (id) {
      document.querySelector('#in-rows').closest('.card').querySelector('[data-add-row="#in-rows"]').click();
      var tr = inRows.querySelector('tbody tr:last-child');
      tr.querySelector('.mat').value = id; window.s2refresh && s2refresh(tr.querySelector('.mat'));
      var f = U.friendly(mats[id], need[id]);
      U.fill(tr.querySelector('.unit'), mats[id], id, f[1]);
      tr.querySelector('.iq').value = f[0];
    });
    recalc();
  });
  document.querySelector('[data-add-row="#out-rows"]').click();
  document.querySelector('[data-add-row="#in-rows"]').click();
})();
</script>
@endpush
