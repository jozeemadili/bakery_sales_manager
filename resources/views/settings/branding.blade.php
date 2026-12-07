@extends('layouts.app')
@section('title', 'Branding & Contacts')
@section('actions')<a class="btn btn-outline-primary" href="{{ route('website.show', $tenant) }}" target="_blank"><i class="fa fa-globe"></i> Ona website</a>@endsection
@section('content')
<form method="post" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data">
  @csrf @method('PUT')
  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header"><h5>Branding</h5></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">Jina la bakery</label><input class="form-control" name="name" value="{{ old('name', $tenant->name) }}" required></div>
          <div class="mb-3"><label class="form-label">Slogan / tagline</label><input class="form-control" name="tagline" value="{{ old('tagline', $tenant->tagline) }}"></div>
          <div class="mb-3">
            <label class="form-label">Logo (PNG/JPG/WEBP, hadi 2MB)</label>
            <div class="d-flex align-items-center gap-3">
              <img src="{{ $tenant->logoUrl() }}" alt="logo" style="height:64px;max-width:160px;object-fit:contain;background:#f6f6f6;border-radius:8px;padding:4px">
              <input class="form-control" type="file" name="logo" accept="image/*">
            </div>
          </div>
          <div class="row">
            <div class="col-6 mb-3"><label class="form-label">Rangi kuu (primary)</label>
              <input class="form-control form-control-color w-100" type="color" name="primary_color" value="{{ old('primary_color', $tenant->primary_color) }}"></div>
            <div class="col-6 mb-3"><label class="form-label">Rangi ya pili (dark)</label>
              <input class="form-control form-control-color w-100" type="color" name="secondary_color" value="{{ old('secondary_color', $tenant->secondary_color) }}"></div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="website_enabled" name="website_enabled" value="1" @checked(old('website_enabled', $tenant->website_enabled))>
            <label class="form-check-label" for="website_enabled">Website iwe hewani (public)</label>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h5>Maandishi ya website</h5></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">Kichwa cha hero</label><input class="form-control" name="hero_title" value="{{ old('hero_title', $tenant->hero_title) }}"></div>
          <div class="mb-3"><label class="form-label">Maelezo mafupi ya hero</label><textarea class="form-control" name="hero_subtitle" rows="2">{{ old('hero_subtitle', $tenant->hero_subtitle) }}</textarea></div>
          <div class="mb-0"><label class="form-label">Kuhusu sisi (About)</label><textarea class="form-control" name="about" rows="5">{{ old('about', $tenant->about) }}</textarea></div>
        </div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header"><h5>Mawasiliano</h5></div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Simu</label><input class="form-control" name="phone" value="{{ old('phone', $tenant->phone) }}" placeholder="07XXXXXXXX"></div>
            <div class="col-md-6 mb-3"><label class="form-label">WhatsApp</label><input class="form-control" name="whatsapp" value="{{ old('whatsapp', $tenant->whatsapp) }}" placeholder="07XXXXXXXX"></div>
          </div>
          <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email', $tenant->email) }}"></div>
          <div class="mb-3"><label class="form-label">Anwani / Location</label><input class="form-control" name="address" value="{{ old('address', $tenant->address) }}" placeholder="Mtaa, Wilaya, Mkoa"></div>
          <div class="mb-3"><label class="form-label">Ramani (Google Maps search au "lat,lng")</label><input class="form-control" name="map_query" value="{{ old('map_query', $tenant->map_query) }}" placeholder="Kariakoo, Dar es Salaam"></div>
          <div class="mb-3"><label class="form-label">Saa za kazi</label><input class="form-control" name="opening_hours" value="{{ old('opening_hours', $tenant->opening_hours) }}" placeholder="Jumatatu - Jumapili, 5:30 asubuhi - 3:00 usiku"></div>
          <div class="mb-3"><label class="form-label">Facebook (URL)</label><input class="form-control" name="facebook" value="{{ old('facebook', $tenant->facebook) }}"></div>
          <div class="mb-3"><label class="form-label">Instagram (URL)</label><input class="form-control" name="instagram" value="{{ old('instagram', $tenant->instagram) }}"></div>
          <div class="mb-0"><label class="form-label">TikTok (URL)</label><input class="form-control" name="tiktok" value="{{ old('tiktok', $tenant->tiktok) }}"></div>
        </div>
      </div>
      <button class="btn btn-primary btn-lg w-100 mb-4" type="submit"><i class="fa fa-save"></i> Hifadhi</button>
    </div>
  </div>
</form>
@endsection
