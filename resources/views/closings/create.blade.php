@extends('layouts.app')
@section('title', __('Close :station for :date', ['station' => $station->name, 'date' => \Illuminate\Support\Carbon::parse($date)->format('d M Y')]))
@section('content')
<form method="post" action="{{ route('closings.store') }}">
  @csrf
  <input type="hidden" name="station_id" value="{{ $station->id }}">
  <div class="card">
    <div class="card-header"><h5>{{ __('1. Count the products left') }}</h5><span>{{ __('Expected is what the system says should be left. Enter what you count. Leftovers can go back to the kitchen or be written off as spoiled.') }}</span></div>
    <div class="table-responsive">
      <table class="table mb-0">
        <thead><tr><th>{{ __('Product') }}</th><th class="num">{{ __('Received today') }}</th><th class="num">{{ __('Sold') }}</th><th class="num">{{ __('Invoiced') }}</th><th class="num">{{ __('Expected') }}</th><th>{{ __('Counted') }}</th><th>{{ __('Return to kitchen') }}</th><th>{{ __('Spoiled') }}</th></tr></thead>
        <tbody>
          @forelse($stocks as $s)
            @php($t = $today[$s->product_id] ?? collect())
            <tr>
              <td>{{ $s->product->name }}</td>
              <td class="num">{{ qty($t['receive'] ?? 0) }}</td><td class="num">{{ qty($t['sale'] ?? 0) }}</td><td class="num">{{ qty($t['invoice'] ?? 0) }}</td>
              <td class="num"><b>{{ qty($s->qty) }}</b></td>
              <td style="max-width:110px"><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[{{ $s->product_id }}][counted]" value="{{ qty($s->qty) }}" required></td>
              <td style="max-width:110px"><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[{{ $s->product_id }}][returned]" value="0"></td>
              <td style="max-width:110px"><input class="form-control form-control-sm" type="number" step="any" min="0" name="items[{{ $s->product_id }}][wasted]" value="0"></td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted p-4">{{ __('No stock at this station today.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="card" style="max-width:640px">
    <div class="card-header"><h5>{{ __('2. Count the money') }}</h5></div>
    <div class="card-body">
      <table class="table table-sm">
        @forelse($payments['by_method'] as $method => $amount)
          <tr><td>{{ __(\App\Models\SalePayment::METHODS[$method] ?? $method) }}</td><td class="num">{{ money($amount) }}</td></tr>
        @empty
          <tr><td class="text-muted">{{ __('No payments today.') }}</td></tr>
        @endforelse
        <tr><th>{{ __('Cash expected in the drawer') }}</th><th class="num">{{ money($payments['expected_cash']) }}</th></tr>
      </table>
      <div class="mb-2"><label class="form-label">{{ __('Cash counted') }}</label><input class="form-control form-control-lg" type="number" min="0" step="any" name="counted_cash" required></div>
      <div><label class="form-label">{{ __('Notes') }}</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary btn-lg" onclick="return confirm(@js(__('Close the day? This cannot be changed later.')))">{{ __('Close the day') }}</button></div>
  </div>
</form>
@endsection
