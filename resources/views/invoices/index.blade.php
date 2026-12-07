@extends('layouts.app')
@section('title', __('Invoices'))
@section('actions')<a class="btn btn-primary" href="{{ route('invoices.create') }}"><i class="fa fa-plus"></i> {{ __('New invoice') }}</a>@endsection
@section('content')
<div class="mb-3 d-flex gap-2 flex-wrap">
  @foreach(['' => 'All', 'unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $k => $l)
    <a href="{{ route('invoices.index', array_filter(['status' => $k])) }}" class="btn btn-sm {{ request('status', '') === $k ? 'btn-primary' : 'btn-light' }}">{{ __($l) }}</a>
  @endforeach
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Station') }}</th><th>{{ __('Due') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Balance') }}</th><th>{{ __('Status') }}</th></tr></thead>
      <tbody>
        @forelse($invoices as $i)
          <tr><td><a href="{{ route('invoices.show', $i) }}"><b>{{ $i->reference }}</b></a></td><td>{{ $i->date->format('d M Y') }}</td><td>{{ $i->customer->name }}</td><td>{{ $i->station->name }}</td>
            <td class="{{ $i->daysOverdue() ? 'text-danger' : '' }}">{{ $i->due_date?->format('d M Y') ?? '—' }}</td><td class="num">{{ money($i->total) }}</td><td class="num">{{ money($i->balance()) }}</td><td>@include('invoices._status', ['status' => $i->status])</td></tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted p-4">{{ __('No invoices yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $invoices->links() }}</div>
</div>
@endsection
