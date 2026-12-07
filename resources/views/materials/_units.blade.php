{{-- Purchase units: Bag = 50 kg, Jerrycan = 20 L --}}
<table class="table table-sm rows-table mb-1" id="units-{{ $key }}">
  <thead><tr><th>{{ __('Purchase unit') }}</th><th>{{ __('Contains (base units)') }}</th><th></th></tr></thead>
  <tbody>
    @foreach($units as $i => $u)
      <tr><td><input class="form-control form-control-sm" name="units[{{ $i }}][name]" value="{{ $u['name'] }}" placeholder="Bag"></td><td><input class="form-control form-control-sm" type="number" step="any" min="0" name="units[{{ $i }}][factor]" value="{{ $u['factor'] }}" placeholder="50"></td><td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td></tr>
    @endforeach
  </tbody>
  <template><tr><td><input class="form-control form-control-sm" name="units[__i__][name]" placeholder="Bag"></td><td><input class="form-control form-control-sm" type="number" step="any" min="0" name="units[__i__][factor]" placeholder="50"></td><td><button type="button" class="btn btn-sm btn-link text-danger" data-remove-row>&times;</button></td></tr></template>
</table>
<button type="button" class="btn btn-sm btn-light" data-add-row="#units-{{ $key }}">+ {{ __('Add unit') }}</button>
