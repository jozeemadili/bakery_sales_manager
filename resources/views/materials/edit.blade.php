@extends('layouts.app')
@section('title', __('Edit :name', ['name' => $material->name]))
@section('content')
<form method="post" action="{{ route('materials.update', $material) }}" class="card" style="max-width:720px">
  @csrf @method('PUT')
  <div class="card-body">
    <div class="mb-2"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ $material->name }}" required></div>
    <div class="row g-2 mb-2">
      <div class="col-6"><label class="form-label">{{ __('Base unit') }}</label><select class="form-select" name="base_unit">@foreach(\App\Models\Material::BASE_UNITS as $k => $l)<option value="{{ $k }}" @selected($material->base_unit === $k)>{{ __($l) }}</option>@endforeach</select></div>
      <div class="col-6"><label class="form-label">{{ __('Reorder level') }}</label><input class="form-control" type="number" step="any" min="0" name="reorder_level" value="{{ $material->reorder_level }}"></div>
    </div>
    @include('materials._units', ['key' => 'edit', 'units' => $material->units->map(fn ($u) => ['name' => $u->name, 'factor' => $u->factor])->all()])
    <label class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($material->is_active)> {{ __('Active') }}</label>
  </div>
  <div class="card-footer text-end"><a class="btn btn-light" href="{{ route('materials.index') }}">{{ __('Cancel') }}</a> <button class="btn btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
