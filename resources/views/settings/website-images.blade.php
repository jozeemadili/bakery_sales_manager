@extends('layouts.app')
@section('title', 'Website Images')
@section('actions')<a class="btn btn-outline-primary" href="{{ route('website.show', $tenant) }}" target="_blank"><i class="fa fa-globe"></i> Ona website</a>@endsection
@section('content')
<div class="card">
  <div class="card-header"><h5>Pakia picha</h5><span>Picha za <b>Products</b> zinaweza kuwa na jina na bei (mfano "Maandazi" — "TSh 200").</span></div>
  <div class="card-body">
    <form method="post" action="{{ route('settings.website.store') }}" enctype="multipart/form-data" class="row g-3">
      @csrf
      <div class="col-md-3"><label class="form-label">Sehemu</label>
        <select class="form-select" name="section">@foreach($sections as $key => $label)<option value="{{ $key }}" @selected(old('section') === $key)>{{ $label }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label">Picha (hadi 10, 4MB kila moja)</label><input class="form-control" type="file" name="images[]" accept="image/*" multiple required></div>
      <div class="col-md-2"><label class="form-label">Jina</label><input class="form-control" name="title" value="{{ old('title') }}"></div>
      <div class="col-md-2"><label class="form-label">Bei (hiari)</label><input class="form-control" name="price" value="{{ old('price') }}" placeholder="TSh 500"></div>
      <div class="col-md-2"><label class="form-label">Maelezo</label><input class="form-control" name="caption" value="{{ old('caption') }}"></div>
      <div class="col-12"><button class="btn btn-primary" type="submit"><i class="fa fa-upload"></i> Pakia</button></div>
    </form>
  </div>
</div>

@foreach($sections as $key => $label)
  @php($items = $tenant->imagesFor($key))
  <div class="card">
    <div class="card-header"><h5>{{ $label }} <span class="badge badge-light-primary">{{ $items->count() }}</span></h5></div>
    <div class="card-body">
      @if($items->isEmpty())
        <p class="text-muted mb-0">Hakuna picha bado. Website itaonyesha picha za mfano.</p>
      @else
        <div class="row g-3">
          @foreach($items as $img)
            <div class="col-sm-6 col-lg-4 col-xxl-3">
              <div class="border rounded p-2 h-100">
                <img src="{{ $img->url() }}" alt="" class="w-100 rounded mb-2" style="aspect-ratio:4/3;object-fit:cover">
                <form method="post" action="{{ route('settings.website.update', $img) }}" class="row g-2">
                  @csrf @method('PUT')
                  <div class="col-12"><select class="form-select form-select-sm" name="section">@foreach($sections as $k => $l)<option value="{{ $k }}" @selected($img->section === $k)>{{ $l }}</option>@endforeach</select></div>
                  <div class="col-8"><input class="form-control form-control-sm" name="title" value="{{ $img->title }}" placeholder="Jina"></div>
                  <div class="col-4"><input class="form-control form-control-sm" type="number" name="sort" value="{{ $img->sort }}" min="0" title="Mpangilio"></div>
                  <div class="col-6"><input class="form-control form-control-sm" name="price" value="{{ $img->price }}" placeholder="Bei"></div>
                  <div class="col-6"><input class="form-control form-control-sm" name="caption" value="{{ $img->caption }}" placeholder="Maelezo"></div>
                  <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary btn-sm flex-fill" type="submit">Hifadhi</button>
                    <button class="btn btn-outline-danger btn-sm" type="submit" form="del-{{ $img->id }}" onclick="return confirm('Futa picha hii?')"><i class="fa fa-trash"></i></button>
                  </div>
                </form>
                <form id="del-{{ $img->id }}" method="post" action="{{ route('settings.website.destroy', $img) }}">@csrf @method('DELETE')</form>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>
@endforeach
@endsection
