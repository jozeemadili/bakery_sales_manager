@extends('layouts.app')
@section('title', __('Close the day'))
@section('content')
<div class="card">
  <div class="card-body d-flex flex-wrap gap-2 align-items-center">
    <span>{{ __('Close today for') }}:</span>
    @foreach($stations as $s)<a class="btn btn-primary" href="{{ route('closings.create', ['station_id' => $s->id]) }}">{{ $s->name }}</a>@endforeach
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Station') }}</th><th>{{ __('Closed by') }}</th><th class="num">{{ __('Expected cash') }}</th><th class="num">{{ __('Counted cash') }}</th><th class="num">{{ __('Difference') }}</th><th class="num">{{ __('Invoiced') }}</th><th class="num">{{ __('Money outside') }}</th></tr></thead>
      <tbody>
        @forelse($closings as $c)
          @php($d = $c->counted_cash - $c->expected_cash)
          <tr><td><a href="{{ route('closings.show', $c) }}"><b>{{ $c->date->format('d M Y') }}</b></a></td><td>{{ $c->station->name }}</td><td>{{ $c->user?->name }}</td><td class="num">{{ money($c->expected_cash) }}</td><td class="num">{{ money($c->counted_cash) }}</td><td class="num {{ abs($d) >= 1 ? ($d < 0 ? 'text-danger' : 'text-success') : '' }}">{{ money($d) }}</td><td class="num">{{ $c->invoice_summary ? money($c->invoice_summary['issued_total']) : '—' }}</td><td class="num {{ ($c->invoice_summary['outstanding'] ?? 0) > 0 ? 'text-warning fw-bold' : '' }}">{{ $c->invoice_summary ? money($c->invoice_summary['outstanding']) : '—' }}</td></tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted p-4">{{ __('No closings yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $closings->links() }}</div>
</div>
@endsection
