@extends('layouts.app')
@section('title', __('Dispatch to stations'))
@section('actions')@can('dispatch')<a class="btn btn-primary" href="{{ route('dispatches.create') }}"><i class="fa fa-plus"></i> {{ __('New dispatch') }}</a>@endcan @endsection
@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Station') }}</th><th class="num">{{ __('Pieces sent') }}</th><th>{{ __('Status') }}</th><th>{{ __('Sent by') }}</th><th>{{ __('Received by') }}</th></tr></thead>
      <tbody>
        @forelse($dispatches as $d)
          <tr><td><a href="{{ route('dispatches.show', $d) }}"><b>{{ $d->reference }}</b></a></td><td>{{ $d->date->format('d M Y') }}</td><td>{{ $d->station->name }}</td><td class="num">{{ qty($d->qty_sent) }}</td>
            <td>@include('dispatches._status', ['status' => $d->status])</td><td>{{ $d->sender?->name }}</td><td>{{ $d->receiver?->name ?? '—' }}</td></tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted p-4">{{ __('No dispatches yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $dispatches->links() }}</div>
</div>
@endsection
