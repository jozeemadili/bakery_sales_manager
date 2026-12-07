@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="row">
  <div class="col-sm-6 col-xl-3">
    <div class="card"><div class="card-body">
      <h6 class="text-muted">Hali ya akaunti</h6>
      <h4 class="mb-0 text-capitalize">{{ $tenant->status }}</h4>
      @if($tenant->status === 'trial' && $tenant->trial_ends_at)<small class="text-muted">Trial inaisha {{ $tenant->trial_ends_at->format('d M Y') }}</small>@endif
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3"><div class="card"><div class="card-body"><h6 class="text-muted">Watumiaji</h6><h4 class="mb-0">{{ $tenant->users_count }}</h4></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card"><div class="card-body"><h6 class="text-muted">Picha za website</h6><h4 class="mb-0">{{ $tenant->images_count }}</h4></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card"><div class="card-body"><h6 class="text-muted">Website yako</h6>
    <a href="{{ route('website.show', $tenant) }}" target="_blank" class="text-break">{{ route('website.show', $tenant) }}</a></div></div></div>
</div>
@if(auth()->user()->canManageSettings())
<div class="card">
  <div class="card-header"><h5>Anza hapa</h5></div>
  <div class="card-body">
    <ol class="mb-0">
      <li><a href="{{ route('settings.branding.edit') }}">Weka logo, rangi na mawasiliano</a></li>
      <li><a href="{{ route('settings.website.index') }}">Pakia picha za website (hero, bidhaa, gallery)</a></li>
      <li>Production, Dispatch, POS na Invoices zinakuja kwenye awamu zinazofuata.</li>
    </ol>
  </div>
</div>
@endif
@endsection
