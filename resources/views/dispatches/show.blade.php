@extends('layouts.app')
@section('title', __('Dispatch :ref', ['ref' => $dispatch->reference]))
@section('actions')<button class="btn btn-outline-primary" onclick="window.print()"><i class="fa fa-print"></i> {{ __('Print') }}</button>@endsection
@section('content')
<p>{{ __('Station') }}: <b>{{ $dispatch->station->name }}</b> · {{ __('Date') }}: <b>{{ $dispatch->date->format('d M Y') }}</b> · {{ __('Sent by') }}: <b>{{ $dispatch->sender?->name }}</b> · @include('dispatches._status', ['status' => $dispatch->status])
  @if($dispatch->received_at) · {{ __('Received by :name at :time', ['name' => $dispatch->receiver?->name, 'time' => $dispatch->received_at->format('d M H:i')]) }}@endif</p>
@php($canReceive = $dispatch->status === 'pending' && auth()->user()->can('receive_dispatch') && auth()->user()->canUseStation($dispatch->station_id))
<form method="post" action="{{ route('dispatches.receive', $dispatch) }}" class="card fm-card">
  @csrf @method('PUT')
  @if($canReceive)<div class="card-header"><h5><span class="fm-step">1</span>{{ __('Confirm what you received') }}</h5><span class="sub">{{ __('Count the products. If some are missing, enter the number you actually got.') }}</span></div>@endif
  <div class="card-body">
  <div class="table-responsive">
    <table class="table fm-table mb-0">
      <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Sent') }}</th><th>{{ __('Received') }}</th>@can('set_price')<th>{{ __('Selling price at station') }}</th>@endcan</tr></thead>
      <tbody>
        @foreach($dispatch->items as $item)
          <tr>
            <td class="col-main strong-cell">{{ $item->product->name }}</td>
            <td class="num" data-label="{{ __('Sent') }}">{{ qty($item->qty_sent) }}</td>
            <td class="col-num" data-label="{{ __('Received') }}" style="max-width:160px">
              @if($canReceive)<input class="form-control form-control-sm" type="number" step="any" min="0" max="{{ $item->qty_sent }}" name="items[{{ $item->id }}][qty_received]" value="{{ qty($item->qty_sent) }}" required>
              @else<b class="{{ $item->qty_received !== null && $item->qty_received < $item->qty_sent ? 'text-danger' : '' }}">{{ $item->qty_received !== null ? qty($item->qty_received) : '—' }}</b>@endif
            </td>
            @can('set_price')<td class="col-num" data-label="{{ __('Selling price at station') }}" style="max-width:180px">
              @if($canReceive)<input class="form-control form-control-sm" type="number" step="any" min="0" name="items[{{ $item->id }}][price]" value="{{ $prices[$item->product_id] ?? '' }}" placeholder="{{ money($item->product->default_price) }}">
              @else{{ $item->price !== null ? money($item->price) : '—' }}@endif
            </td>@endcan
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  </div>
  @if($canReceive)<div class="card-footer text-end"><button class="btn btn-primary btn-lg">{{ __('Confirm received') }}</button></div>@endif
</form>
@endsection
