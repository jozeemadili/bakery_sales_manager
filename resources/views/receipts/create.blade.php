@extends('layouts.app')
@section('title', __('Receive materials'))
@section('actions')<a class="btn btn-light" href="{{ route('receipts.index') }}">{{ __('Received materials') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('receipts.store') }}" id="receipt-form">
  @csrf
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Delivery details') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Supplier') }}</label>
              <select class="form-select" name="supplier_id" data-quick-add="supplier"><option value="">{{ __('Choose supplier') }}</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Delivery note / invoice no.') }}</label><input class="form-control" name="supplier_ref" value="{{ old('supplier_ref') }}" placeholder="{{ __('e.g. DN-1024') }}"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
          </div>
        </div>
      </div>

      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">2</span>{{ __('Materials received') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#receipt-rows"><i data-feather="plus" style="width:14px;height:14px"></i> {{ __('Add line') }}</button>
        </div>
        <div class="card-body">
          <p class="fm-hint mb-3">
            @if($materials->isEmpty())
              {{ __('No materials yet. Open the Material box and choose "Add material" to create flour, sugar, oil and more right here.') }}
            @else
              {{ __('Search a material in the box. If it is not there, choose "Add material" and it is created without leaving this page.') }}
            @endif
          </p>
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="receipt-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Material') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Price per unit') }}</th><th class="num">{{ __('Base quantity') }}</th><th class="num">{{ __('Line total') }}</th><th></th></tr></thead>
              <tbody></tbody>
              <template>
                <tr>
                  <td class="idx"></td>
                  <td class="col-main"><select class="form-select mat" name="items[__i__][material_id]" required data-quick-add="material"><option value="">{{ __('Choose material') }}</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
                  <td class="col-unit" data-label="{{ __('Unit') }}"><select class="form-select unit" name="items[__i__][unit]" required><option value="">—</option></select></td>
                  <td class="col-num" data-label="{{ __('Quantity') }}"><input class="form-control q" type="number" step="any" min="0" name="items[__i__][qty]" placeholder="0" required></td>
                  <td class="col-num" data-label="{{ __('Price per unit') }}"><input class="form-control p" type="number" step="any" min="0" name="items[__i__][unit_price]" placeholder="0" required></td>
                  <td class="num base muted-cell" data-label="{{ __('Base quantity') }}">—</td>
                  <td class="num line strong-cell" data-label="{{ __('Line total') }}">0</td>
                  <td class="act text-end"><button type="button" class="fm-remove" data-remove-row aria-label="{{ __('Remove') }}">&times;</button></td>
                </tr>
              </template>
              <tfoot><tr><th colspan="6" class="text-end">{{ __('Total') }}</th><th class="num" id="receipt-total">0</th><th></th></tr></tfoot>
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
            <dt>{{ __('Lines') }}</dt><dd id="sum-lines">0</dd>
            <dt>{{ __('Supplier') }}</dt><dd id="sum-supplier">—</dd>
          </dl>
          <div class="text-muted small">{{ __('Total') }}</div>
          <div class="total mb-3" id="sum-total">{{ auth()->user()->tenant->currency ?? 'TSh' }} 0</div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Save receipt') }}</button>
          <p class="text-muted small mt-3 mb-0">{{ __('Stock and the average cost of each material are updated when you save.') }}</p>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var materials = @json($materials->mapWithKeys(fn ($m) => [$m->id => ['base' => $m->base_unit, 'units' => $m->unitOptions()]]));
  var currency = @json(auth()->user()->tenant->currency ?? 'TSh');
  var table = document.getElementById('receipt-rows'), fmt = new Intl.NumberFormat();
  var supplier = document.querySelector('[name="supplier_id"]');

  function fillUnits(tr) {
    var matId = tr.querySelector('.mat').value, m = materials[matId], unit = tr.querySelector('.unit');
    if (unit.dataset.for === matId) { return; }
    unit.innerHTML = m
      ? m.units.slice().reverse().map(function (u) { return '<option value="' + u.name + '" data-f="' + u.factor + '">' + u.name + (u.factor != 1 ? ' (' + fmt.format(u.factor) + ' ' + m.base + ')' : '') + '</option>'; }).join('')
      : '<option value="">—</option>';
    unit.dataset.for = matId;
    window.s2refresh && s2refresh(unit);
  }
  function recalc() {
    var total = 0, lines = 0;
    table.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      fillUnits(tr);
      var m = materials[tr.querySelector('.mat').value], unit = tr.querySelector('.unit');
      var o = unit.selectedOptions[0], f = o && o.dataset.f ? parseFloat(o.dataset.f) : 1;
      var q = parseFloat(tr.querySelector('.q').value) || 0, p = parseFloat(tr.querySelector('.p').value) || 0;
      tr.querySelector('.base').textContent = m && q ? fmt.format(q * f) + ' ' + m.base : '—';
      tr.querySelector('.line').textContent = fmt.format(q * p);
      total += q * p; if (m) lines++;
    });
    document.getElementById('receipt-total').textContent = fmt.format(total);
    document.getElementById('sum-total').textContent = currency + ' ' + fmt.format(total);
    document.getElementById('sum-lines').textContent = lines;
    document.getElementById('sum-supplier').textContent = supplier.value ? supplier.selectedOptions[0].text : '—';
  }
  document.addEventListener('quickadd:created', function (e) {
    if (e.detail.type === 'material') { materials[e.detail.item.id] = { base: e.detail.item.base, units: e.detail.item.units }; }
    recalc();
  });
  table.addEventListener('input', recalc); table.addEventListener('change', recalc); table.addEventListener('rows:changed', recalc);
  supplier.addEventListener('change', recalc);
  document.querySelector('[data-add-row="#receipt-rows"]').click();
})();
</script>
@endpush
