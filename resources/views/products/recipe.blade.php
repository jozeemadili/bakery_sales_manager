@extends('layouts.app')
@section('title', __('Recipe: :name', ['name' => $product->name]))
@section('actions')<a class="btn btn-light" href="{{ route('products.index') }}">{{ __('Products & recipes') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('recipes.update', $product) }}">
  @csrf @method('PUT')
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('One batch') }}</h5><span class="sub">{{ __('What one batch needs and how many pieces it gives. Used to suggest materials and to check waste.') }}</span></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-4"><label class="form-label">{{ __('One batch gives (pieces)') }}</label><input class="form-control" type="number" step="any" min="0" name="yield_qty" id="yield" value="{{ old('yield_qty', $recipe->yield_qty) }}" required></div>
            <div class="col-sm-8"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes', $recipe->notes) }}"></div>
          </div>
        </div>
      </div>
      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">2</span>{{ __('Materials for one batch') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#recipe-rows">+ {{ __('Add material') }}</button>
        </div>
        <div class="card-body">
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="recipe-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Material') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Unit') }}</th><th class="num">{{ __('Cost') }}</th><th></th></tr></thead>
              <tbody>
                @foreach(($recipe->exists ? $recipe->items : collect([null])) as $i => $item)
                  @php([$showQty, $showUnit] = $item?->material ? $item->material->friendly((float) $item->qty) : ['', ''])
                  <tr>
                    <td class="idx"></td>
                    <td class="col-main"><select class="form-select mat" name="items[{{ $i }}][material_id]" data-quick-add="material"><option value="">{{ __('Choose material') }}</option>@foreach($materials as $m)<option value="{{ $m->id }}" @selected($item?->material_id === $m->id)>{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
                    <td class="col-num" data-label="{{ __('Quantity') }}"><input class="form-control q" type="number" step="any" min="0" name="items[{{ $i }}][qty]" value="{{ $showQty }}"></td>
                    <td class="col-unit" data-label="{{ __('Unit') }}"><select class="form-select unit" name="items[{{ $i }}][unit]" data-want="{{ $showUnit }}"><option value="">—</option></select></td>
                    <td class="num strong-cell cost" data-label="{{ __('Cost') }}">0</td>
                    <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
                  </tr>
                @endforeach
              </tbody>
              <template><tr>
                <td class="idx"></td>
                <td class="col-main"><select class="form-select mat" name="items[__i__][material_id]" data-quick-add="material"><option value="">{{ __('Choose material') }}</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
                <td class="col-num" data-label="{{ __('Quantity') }}"><input class="form-control q" type="number" step="any" min="0" name="items[__i__][qty]"></td>
                <td class="col-unit" data-label="{{ __('Unit') }}"><select class="form-select unit" name="items[__i__][unit]"><option value="">—</option></select></td>
                <td class="num strong-cell cost" data-label="{{ __('Cost') }}">0</td>
                <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
              </tr></template>
            </table>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3">
      <div class="card fm-card fm-summary">
        <div class="card-header"><h5><span class="fm-step">3</span>{{ __('Summary') }}</h5></div>
        <div class="card-body">
          <dl>
            <dt>{{ __('Batch cost') }}</dt><dd id="sum-batch">0</dd>
            <dt>{{ __('Selling price') }}</dt><dd>{{ money($product->default_price) }}</dd>
          </dl>
          <div class="text-muted small">{{ __('Material cost per piece at today\'s prices') }}</div>
          <div class="total mb-3" id="sum-unit">—</div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Save recipe') }}</button>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
@php($matJs = $materials->mapWithKeys(fn ($m) => [$m->id => ['base' => $m->base_unit, 'cost' => (float) $m->avg_cost, 'units' => $m->unitOptions()]]))
  var mats = @json($matJs);
  var U = window.MatUnits;
  var currency = @json(auth()->user()->tenant->currency ?? 'TSh'), fmt = new Intl.NumberFormat();
  var t = document.getElementById('recipe-rows'), y = document.getElementById('yield');
  function recalc() {
    var total = 0;
    t.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      var id = tr.querySelector('.mat').value, m = mats[id], sel = tr.querySelector('.unit');
      U.fill(sel, m, id, sel.dataset.want); delete sel.dataset.want;
      var c = (m ? m.cost : 0) * (parseFloat(tr.querySelector('.q').value) || 0) * U.factor(sel);
      tr.querySelector('.cost').textContent = fmt.format(Math.round(c)); total += c;
    });
    var yieldQty = parseFloat(y.value) || 0;
    document.getElementById('sum-batch').textContent = currency + ' ' + fmt.format(Math.round(total));
    document.getElementById('sum-unit').textContent = yieldQty > 0 && total > 0 ? currency + ' ' + fmt.format(Math.round(total / yieldQty)) : '—';
  }
  document.addEventListener('quickadd:created', function (e) { if (e.detail.type === 'material') { mats[e.detail.item.id] = { base: e.detail.item.base, cost: 0, units: U.metric(e.detail.item.base) }; recalc(); } });
  t.addEventListener('input', recalc); t.addEventListener('change', recalc); t.addEventListener('rows:changed', recalc); y.addEventListener('input', recalc);
  recalc();
})();
</script>
@endpush
