@extends('layouts.app')
@section('title', __('Materials'))
@section('actions')<a class="btn btn-primary" href="{{ route('receipts.create') }}"><i class="fa fa-download"></i> {{ __('Receive materials') }}</a>@endsection
@section('content')
<div class="row">
  <div class="col-xl-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>{{ __('Material') }}</th><th class="num">{{ __('In stock') }}</th><th class="num">{{ __('Average cost') }}</th><th class="num">{{ __('Value') }}</th><th>{{ __('Purchase units') }}</th><th></th></tr></thead>
          <tbody>
            @forelse($materials as $m)
              <tr class="{{ $m->is_active ? '' : 'text-muted' }}">
                <td><a href="{{ route('materials.show', $m) }}"><b>{{ $m->name }}</b></a> @if($m->isLow())<span class="badge bg-danger">{{ __('Low') }}</span>@endif</td>
                <td class="num">{{ qty($m->stock_qty) }} {{ $m->base_unit }}</td>
                <td class="num">{{ money($m->avg_cost) }}/{{ $m->base_unit }}</td>
                <td class="num">{{ money($m->stock_qty * $m->avg_cost) }}</td>
                <td class="small">{{ $m->units->map(fn ($u) => $u->name.' = '.qty($u->factor).' '.$m->base_unit)->join(', ') ?: '—' }}</td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('materials.edit', $m) }}">{{ __('Edit') }}</a></td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted p-4">{{ __('No materials yet. Add flour, sugar, oil...') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <form method="post" action="{{ route('materials.store') }}" class="card">
      @csrf
      <div class="card-header"><h5>{{ __('New material') }}</h5></div>
      <div class="card-body">
        <div class="mb-2"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" required placeholder="{{ __('Wheat flour') }}"></div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label">{{ __('Base unit') }}</label><select class="form-select" name="base_unit">@foreach(\App\Models\Material::BASE_UNITS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
          <div class="col-6"><label class="form-label">{{ __('Reorder level') }}</label><input class="form-control" type="number" step="any" min="0" name="reorder_level" value="0"></div>
        </div>
        @include('materials._units', ['key' => 'new', 'units' => [['name' => '', 'factor' => '']]])
      </div>
      <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save') }}</button></div>
    </form>
  </div>
</div>
@endsection
