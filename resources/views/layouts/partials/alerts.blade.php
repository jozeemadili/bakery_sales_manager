@if(session('success'))
  <div class="alert alert-success dark alert-dismissible fade show" role="alert">{{ session('success') }}<button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button></div>
@endif
@if(session('error'))
  <div class="alert alert-danger dark alert-dismissible fade show" role="alert">{{ session('error') }}<button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button></div>
@endif
@if($errors->any())
  <div class="alert alert-danger dark" role="alert">
    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif
