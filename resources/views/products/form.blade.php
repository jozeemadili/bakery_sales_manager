@extends('layouts.app')
@section('title', $product->exists ? __('Edit :name', ['name' => $product->name]) : __('Add product'))
@section('content')
<form method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="card" style="max-width:820px">
  @csrf @if($product->exists) @method('PUT') @endif
  <div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ old('name', $product->name) }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('Category') }}</label><select class="form-select" name="category_id"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><label class="form-label">{{ __('Unit') }}</label><input class="form-control" name="unit" value="{{ old('unit', $product->unit) }}" required></div>
    <div class="col-6 col-md-3"><label class="form-label">{{ __('Selling price') }}</label><input class="form-control" type="number" min="0" step="any" name="default_price" value="{{ old('default_price', $product->default_price) }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('Photo') }}</label>
      <div class="d-flex gap-2 align-items-center">@if($product->imageUrl())<img src="{{ $product->imageUrl() }}" alt="" style="width:52px;height:52px;object-fit:cover;border-radius:8px">@endif<input class="form-control" type="file" name="image" accept="image/*"></div></div>
    <div class="col-12"><label class="form-label">{{ __('Description (shown on the website)') }}</label><textarea class="form-control" name="description" rows="2">{{ old('description', $product->description) }}</textarea></div>
    <div class="col-12 d-flex gap-4">
      <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> {{ __('Active') }}</label>
      <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="show_on_website" value="1" @checked(old('show_on_website', $product->show_on_website))> {{ __('Show on website') }}</label>
    </div>
  </div>
  <div class="card-footer text-end"><a class="btn btn-light" href="{{ route('products.index') }}">{{ __('Cancel') }}</a> <button class="btn btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
