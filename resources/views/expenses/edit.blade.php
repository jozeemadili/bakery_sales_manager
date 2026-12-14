@extends('layouts.app')
@section('title', __('Edit expense'))
@section('actions')<a class="btn btn-light" href="{{ route('expenses.index') }}"><i class="fa fa-arrow-left"></i> {{ __('Back') }}</a>@endsection
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-7 col-xl-6">
    <form method="post" action="{{ route('expenses.update', $expense) }}" class="card fm-card">
      @csrf @method('PUT')
      <div class="card-header"><h5><span class="fm-step"><i class="fa fa-pencil" style="font-size:11px"></i></span>{{ __('Edit expense') }}</h5>
        <span class="sub">{{ __('Recorded by :name on :date', ['name' => $expense->user?->name ?? '—', 'date' => $expense->created_at->format('d M Y H:i')]) }}</span></div>
      <div class="card-body">
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif
        @include('expenses._fields', ['e' => $expense])
      </div>
      <div class="card-footer d-flex justify-content-end gap-2"><a class="btn btn-light" href="{{ route('expenses.index') }}">{{ __('Cancel') }}</a><button class="btn btn-primary">{{ __('Save') }}</button></div>
    </form>
  </div>
</div>
@endsection
