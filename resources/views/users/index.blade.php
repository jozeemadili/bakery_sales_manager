@extends('layouts.app')
@section('title', __('Users'))
@section('actions')<a class="btn btn-primary" href="{{ route('users.create') }}"><i class="fa fa-plus"></i> {{ __('Add user') }}</a>@endsection
@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Stations') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
        @foreach($users as $u)
          <tr>
            <td><b>{{ $u->name }}</b><br><small class="text-muted">{{ $u->email }} {{ $u->phone ? '· '.$u->phone : '' }}</small></td>
            <td>{{ $u->roleLabel() }}</td>
            <td>{{ $u->stations->pluck('name')->join(', ') ?: '—' }}</td>
            <td>@if($u->is_active)<span class="badge bg-success">{{ __('Active') }}</span>@else<span class="badge bg-secondary">{{ __('Disabled') }}</span>@endif</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('users.edit', $u) }}">{{ __('Edit') }}</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
