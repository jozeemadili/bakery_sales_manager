@extends('layouts.app')
@section('title', __('New dispatch'))
@section('actions')<a class="btn btn-light" href="{{ route('dispatches.index') }}">{{ __('Dispatch to stations') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('dispatches.store') }}">
  @csrf
  <div class="row">
    <div class="col-xl-9">
      <div class="card fm-card">
        <div class="card-header"><h5><span class="fm-step">1</span>{{ __('Where to') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6 col-lg-4"><label class="form-label">{{ __('To station') }}</label><select class="form-select" name="station_id" id="station" required><option value="">{{ __('Choose station') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('station_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></div>
            <div class="col-lg-5"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes') }}"></div>
          </div>
        </div>
      </div>
      <div class="card fm-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h5><span class="fm-step">2</span>{{ __('Products to send') }}</h5>
          <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="#d-rows">+ {{ __('Add product') }}</button>
        </div>
        <div class="card-body">
          @if($products->isEmpty())<p class="fm-hint">{{ __('The kitchen store is empty. Record production first.') }} <a href="{{ route('batches.create') }}">{{ __('Record production') }}</a></p>@endif
          <div class="table-responsive" style="overflow:visible">
            <table class="table fm-table" id="d-rows">
              <thead><tr><th class="idx">#</th><th>{{ __('Product') }}</th><th>{{ __('Quantity') }}</th><th class="num">{{ __('In kitchen') }}</th><th></th></tr></thead>
              <tbody></tbody>
              <template><tr>
                <td class="idx"></td>
                <td class="col-main"><select class="form-select prod" name="items[__i__][product_id]" required><option value="">{{ __('Choose product') }}</option>@foreach($products as $p)<option value="{{ $p->id }}" data-stock="{{ (float) $p->kitchen_stock }}">{{ $p->name }}</option>@endforeach</select></td>
                <td class="col-num" data-label="{{ __('Quantity') }}"><input class="form-control q" type="number" step="any" min="0" name="items[__i__][qty]" placeholder="0" required></td>
                <td class="num muted-cell stock" data-label="{{ __('In kitchen') }}">—</td>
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
            <dt>{{ __('Station') }}</dt><dd id="sum-station">—</dd>
            <dt>{{ __('Products') }}</dt><dd id="sum-lines">0</dd>
          </dl>
          <div class="text-muted small">{{ __('Pieces sent') }}</div>
          <div class="total mb-3" id="sum-pcs">0</div>
          <button class="btn btn-primary btn-lg w-100">{{ __('Send to station') }}</button>
          <p class="text-muted small mt-3 mb-0">{{ __('The station confirms what arrives before it can sell.') }}</p>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
@push('page-scripts')
<script>
(function () {
  var t = document.getElementById('d-rows'), st = document.getElementById('station'), fmt = new Intl.NumberFormat();
  function recalc() {
    var pcs = 0, lines = 0;
    t.querySelectorAll('tbody tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      var o = tr.querySelector('.prod').selectedOptions[0], s = o && o.dataset.stock !== undefined ? parseFloat(o.dataset.stock) : null;
      var q = parseFloat(tr.querySelector('.q').value) || 0, cell = tr.querySelector('.stock');
      cell.textContent = s === null ? '—' : fmt.format(s);
      cell.classList.toggle('text-danger', s !== null && q > s);
      pcs += q; if (s !== null) lines++;
    });
    document.getElementById('sum-pcs').textContent = fmt.format(pcs);
    document.getElementById('sum-lines').textContent = lines;
    document.getElementById('sum-station').textContent = st.value ? st.selectedOptions[0].text : '—';
  }
  t.addEventListener('input', recalc); t.addEventListener('change', recalc); t.addEventListener('rows:changed', recalc); st.addEventListener('change', recalc);
  document.querySelector('[data-add-row="#d-rows"]').click();
})();
</script>
@endpush
