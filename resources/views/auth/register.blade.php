@extends('layouts.auth')
@section('title', 'Sajili Bakery')
@section('content')
<form class="theme-form login-form" method="post" action="{{ route('register') }}">
  @csrf
  <h4>Sajili bakery yako</h4>
  <h6>Siku 14 za majaribio bure</h6>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <div class="form-group"><label>Jina la bakery</label><input class="form-control" name="bakery_name" value="{{ old('bakery_name') }}" required placeholder="Mfano: Mama Neema Bakery"></div>
  <div class="form-group"><label>Jina lako</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
  <div class="form-group"><label>Simu</label><input class="form-control" name="phone" value="{{ old('phone') }}" required placeholder="07XXXXXXXX"></div>
  <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required></div>
  <div class="form-group"><label>Password</label><input class="form-control" type="password" name="password" required minlength="8"></div>
  <div class="form-group"><label>Rudia password</label><input class="form-control" type="password" name="password_confirmation" required></div>
  <div class="form-group"><button class="btn btn-primary w-100" type="submit">Sajili</button></div>
  <p class="mb-0">Una akaunti tayari? <a class="ms-2" href="{{ route('login') }}">Ingia</a></p>
</form>
@endsection
