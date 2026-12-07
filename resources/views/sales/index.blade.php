@extends('layouts.app')
@section('title', __('Sales history'))
@section('actions')<form class="d-inline-flex gap-2" method="get"><input class="form-control" type="date" name="date" value="{{ request('date') }}"><button class="btn btn-outline-primary">{{ __('Filter') }}</button></form>@endsection
@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Time') }}</th><th>{{ __('Station') }}</th><th>{{ __('Seller') }}</th><th>{{ __('Payment') }}</th><th class="num">{{ __('Discount') }}</th><th class="num">{{ __('Total') }}</th></tr></thead>
      <tbody>
        @forelse($sales as $s)
          <tr><td><a href="{{ route('sales.show', $s) }}" target="_blank"><b>{{ $s->reference }}</b></a></td><td>{{ $s->created_at->format('d M H:i') }}</td><td>{{ $s->station->name }}</td><td>{{ $s->user?->name }}</td>
            <td class="small">{{ $s->payments->map(fn ($p) => __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method))->unique()->join(', ') }}</td>
            <td class="num">{{ money($s->line_discount + $s->order_discount) }}</td><td class="num"><b>{{ money($s->total) }}</b></td></tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted p-4">{{ __('No sales yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $sales->links() }}</div>
</div>
@endsection
