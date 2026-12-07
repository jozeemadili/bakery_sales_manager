@extends('layouts.app')
@section('title', __('Stock at :station', ['station' => $station->name]))
@section('content')
<form method="post" action="{{ route('stations.prices', $station) }}" class="card">
  @csrf @method('PUT')
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('In stock') }}</th><th class="num">{{ __('Cost per piece') }}</th><th class="num">{{ __('Default price') }}</th><th>{{ __('Station price') }}</th></tr></thead>
      <tbody>
        @forelse($stocks as $s)
          <tr>
            <td>{{ $s->product->name }}</td>
            <td class="num"><b>{{ qty($s->qty) }}</b></td>
            <td class="num">{{ money($s->unit_cost) }}</td>
            <td class="num">{{ money($s->product->default_price) }}</td>
            <td style="max-width:160px">@can('set_price')<input class="form-control form-control-sm" type="number" min="0" step="any" name="prices[{{ $s->id }}]" value="{{ $s->price }}" placeholder="{{ __('Default') }}">@else{{ money($s->sellingPrice()) }}@endcan</td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted p-4">{{ __('No stock at this station yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @can('set_price')<div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save prices') }}</button></div>@endcan
</form>
@endsection
