@extends('layouts.app')
@section('title', __('Production batches'))
@section('actions')<a class="btn btn-primary" href="{{ route('batches.create') }}"><i class="fa fa-plus"></i> {{ __('Record production') }}</a>@endsection
@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Produced') }}</th><th class="num">{{ __('Material cost') }}</th><th>{{ __('Chef') }}</th></tr></thead>
      <tbody>
        @forelse($batches as $b)
          <tr><td><a href="{{ route('batches.show', $b) }}"><b>{{ $b->reference }}</b></a></td><td>{{ $b->date->format('d M Y') }}</td>
            <td class="small">{{ $b->outputs->map(fn ($o) => $o->product->name.' '.qty($o->qty))->join(', ') }}</td>
            <td class="num">{{ money($b->total_cost) }}</td><td>{{ $b->user?->name }}</td></tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted p-4">{{ __('No production recorded yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $batches->links() }}</div>
</div>
@endsection
