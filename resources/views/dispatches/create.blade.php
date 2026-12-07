@extends('layouts.app')
@section('title', __('New dispatch'))
@section('content')
@if($products->isEmpty())<div class="alert alert-warning">{{ __('The kitchen store is empty. Record production first.') }}</div>@endif
<form method="post" action="{{ route('dispatches.store') }}" class="card" style="max-width:860px">
  @csrf
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-5"><label class="form-label">{{ __('To station') }}</label><select class="form-select" name="station_id" required><option value="">—</option>@foreach($stations as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" value="{{ now()->toDateString() }}" required></div>
      <div class="col-md-4"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes"></div>
    </div>
    <table class="table rows-table" id="d-rows">
      <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Quantity') }}</th><th class="num">{{ __('In kitchen') }}</th><th></th></tr></thead>
      <tbody></tbody>
      <template><tr>
        <td><select class="form-select form-select-sm prod" name="items[__i__][product_id]" required><option value="">—</option>@foreach($products as $p)<option value="{{ $p->id }}" data-stock="{{ qty($p->kitchen_stock) }}">{{ $p->name }}</option>@endforeach</select></td>
        <td><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[__i__][qty]" required></td>
        <td class="num stock">—</td>
        <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
      </tr></template>
    </table>
    <button type="button" class="btn btn-light" data-add-row="#d-rows">+ {{ __('Add product') }}</button>
  </div>
  <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Send to station') }}</button></div>
</form>
@endsection
@push('page-scripts')
<script>
  var dRows = document.getElementById('d-rows');
  dRows.addEventListener('change', function (e) { if (e.target.classList.contains('prod')) { e.target.closest('tr').querySelector('.stock').textContent = (e.target.selectedOptions[0].dataset.stock || '—'); } });
  document.querySelector('[data-add-row="#d-rows"]').click();
</script>
@endpush
