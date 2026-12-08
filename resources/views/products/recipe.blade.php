@extends('layouts.app')
@section('title', __('Recipe: :name', ['name' => $product->name]))
@section('content')
<form method="post" action="{{ route('recipes.update', $product) }}" class="card" style="max-width:820px">
  @csrf @method('PUT')
  <div class="card-body">
    <p class="text-muted">{{ __('What one batch needs and how many pieces it gives. Used to suggest materials and to check waste.') }}</p>
    <div class="row g-3 mb-3">
      <div class="col-md-4"><label class="form-label">{{ __('One batch gives (pieces)') }}</label><input class="form-control" type="number" step="any" min="0" name="yield_qty" value="{{ old('yield_qty', $recipe->yield_qty) }}" required></div>
      <div class="col-md-8"><label class="form-label">{{ __('Notes') }}</label><input class="form-control" name="notes" value="{{ old('notes', $recipe->notes) }}"></div>
    </div>
    <table class="table rows-table" id="recipe-rows">
      <thead><tr><th>{{ __('Material') }}</th><th>{{ __('Quantity (base unit)') }}</th><th></th></tr></thead>
      <tbody>
        @foreach(($recipe->exists ? $recipe->items : collect([null])) as $i => $item)
          <tr>
            <td><select class="form-select form-select-sm" name="items[{{ $i }}][material_id]" data-quick-add="material"><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}" @selected($item?->material_id === $m->id)>{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td>
            <td><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[{{ $i }}][qty]" value="{{ $item?->qty }}"></td>
            <td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td>
          </tr>
        @endforeach
      </tbody>
      <template><tr><td><select class="form-select form-select-sm" name="items[__i__][material_id]" data-quick-add="material"><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->base_unit }})</option>@endforeach</select></td><td><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[__i__][qty]"></td><td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td></tr></template>
    </table>
    <button type="button" class="btn btn-light" data-add-row="#recipe-rows">+ {{ __('Add material') }}</button>
    @if($recipe->exists)<p class="mt-3 mb-0">{{ __('Material cost per piece at today\'s prices') }}: <b>{{ money($recipe->unitCost()) }}</b></p>@endif
  </div>
  <div class="card-footer text-end"><a class="btn btn-light" href="{{ route('products.index') }}">{{ __('Cancel') }}</a> <button class="btn btn-primary">{{ __('Save recipe') }}</button></div>
</form>
@endsection
