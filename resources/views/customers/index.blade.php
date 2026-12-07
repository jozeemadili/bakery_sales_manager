@extends('layouts.app')
@section('title', __('Customers'))
@section('actions')<form class="d-inline-flex gap-2" method="get"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name or phone') }}"><button class="btn btn-outline-primary">{{ __('Search') }}</button></form>@endsection
@section('content')
<div class="row">
  <div class="col-xl-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>{{ __('Customer') }}</th><th class="num">{{ __('Invoiced') }}</th><th class="num">{{ __('Paid') }}</th><th class="num">{{ __('Balance') }}</th><th class="num">{{ __('Credit limit') }}</th></tr></thead>
          <tbody>
            @forelse($customers as $c)
              @php($bal = (float) $c->invoiced - (float) $c->paid)
              <tr><td><a href="{{ route('customers.show', $c) }}"><b>{{ $c->name }}</b></a><br><small class="text-muted">{{ $c->phone }}</small></td>
                <td class="num">{{ money($c->invoiced) }}</td><td class="num">{{ money($c->paid) }}</td><td class="num {{ $bal > 0 ? 'text-danger fw-bold' : '' }}">{{ money($bal) }}</td><td class="num">{{ $c->credit_limit > 0 ? money($c->credit_limit) : '—' }}</td></tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted p-4">{{ __('No customers yet.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="card-footer">{{ $customers->links() }}</div>
    </div>
  </div>
  <div class="col-xl-4">
    <form method="post" action="{{ route('customers.store') }}" class="card">
      @csrf
      <div class="card-header"><h5>{{ __('New customer') }}</h5></div>
      <div class="card-body">
        @include('customers._fields', ['c' => null])
      </div>
      <div class="card-footer text-end"><button class="btn btn-primary">{{ __('Save') }}</button></div>
    </form>
  </div>
</div>
@endsection
