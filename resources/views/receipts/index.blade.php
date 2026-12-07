@extends('layouts.app')
@section('title', __('Received materials'))
@section('actions')<a class="btn btn-primary" href="{{ route('receipts.create') }}"><i class="fa fa-plus"></i> {{ __('Receive materials') }}</a>@endsection
@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Items') }}</th><th class="num">{{ __('Total') }}</th><th>{{ __('Received by') }}</th></tr></thead>
      <tbody>
        @forelse($receipts as $r)
          <tr><td><a href="{{ route('receipts.show', $r) }}"><b>{{ $r->reference }}</b></a></td><td>{{ $r->date->format('d M Y') }}</td><td>{{ $r->supplier?->name ?? '—' }}</td><td>{{ $r->items_count }}</td><td class="num">{{ money($r->total) }}</td><td>{{ $r->user?->name }}</td></tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted p-4">{{ __('Nothing received yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $receipts->links() }}</div>
</div>
@endsection
