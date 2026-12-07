@extends('layouts.app')
@section('title', __('Products & recipes'))
@section('actions')<a class="btn btn-primary" href="{{ route('products.create') }}"><i class="fa fa-plus"></i> {{ __('Add product') }}</a>@endsection
@section('content')
<div class="row">
  <div class="col-xl-9">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th></th><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Cost per piece') }}</th><th class="num">{{ __('Kitchen stock') }}</th><th>{{ __('Recipe') }}</th><th></th></tr></thead>
          <tbody>
            @forelse($products as $p)
              <tr class="{{ $p->is_active ? '' : 'text-muted' }}">
                <td style="width:56px">@if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px">@endif</td>
                <td><b>{{ $p->name }}</b> @unless($p->show_on_website)<span class="badge bg-light text-dark">{{ __('hidden on website') }}</span>@endunless</td>
                <td>{{ $p->category?->name ?? '—' }}</td>
                <td class="num">{{ money($p->default_price) }}</td>
                <td class="num">{{ $p->avg_cost > 0 ? money($p->avg_cost) : '—' }}</td>
                <td class="num">{{ qty($p->kitchen_stock) }}</td>
                <td><a href="{{ route('recipes.edit', $p) }}" class="btn btn-sm {{ $p->recipe ? 'btn-light' : 'btn-outline-primary' }}">{{ $p->recipe ? __('Edit recipe') : __('Add recipe') }}</a></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('products.edit', $p) }}">{{ __('Edit') }}</a></td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted p-4">{{ __('No products yet. Add maandazi, kababu, kachori...') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-3">
    <form method="post" action="{{ route('categories.store') }}" class="card">
      @csrf
      <div class="card-header"><h5>{{ __('Categories') }}</h5></div>
      <div class="card-body">
        <ul class="ps-3">@foreach($categories as $c)<li>{{ $c->name }}</li>@endforeach</ul>
        <div class="input-group"><input class="form-control" name="name" placeholder="{{ __('New category') }}" required><button class="btn btn-primary">{{ __('Add') }}</button></div>
      </div>
    </form>
  </div>
</div>
@endsection
