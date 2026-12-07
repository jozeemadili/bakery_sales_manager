@extends('layouts.app')
@section('title', __('Branding & contacts'))
@section('actions')<a class="btn btn-outline-primary" href="{{ route('website.show', $tenant) }}" target="_blank"><i class="fa fa-globe"></i> {{ __('View website') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data">
  @csrf @method('PUT')
  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header"><h5>{{ __('Brand') }}</h5></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">{{ __('Bakery name') }}</label><input class="form-control" name="name" value="{{ old('name', $tenant->name) }}" required></div>
          <div class="mb-3"><label class="form-label">{{ __('Tagline') }}</label><input class="form-control" name="tagline" value="{{ old('tagline', $tenant->tagline) }}" placeholder="{{ __('Fresh from our oven, every day') }}"></div>
          <div class="mb-3">
            <label class="form-label">{{ __('Logo (PNG/JPG/WEBP, up to 2 MB)') }}</label>
            <div class="d-flex align-items-center gap-3">
              <img src="{{ $tenant->logoUrl() }}" alt="logo" style="height:64px;max-width:160px;object-fit:contain;background:#f6f6f6;border-radius:8px;padding:4px">
              <input class="form-control" type="file" name="logo" accept="image/*">
            </div>
          </div>
          <div class="row">
            <div class="col-6 mb-3"><label class="form-label">{{ __('Main colour') }}</label><input class="form-control form-control-color w-100" type="color" name="primary_color" value="{{ old('primary_color', $tenant->primary_color) }}"></div>
            <div class="col-6 mb-3"><label class="form-label">{{ __('Dark colour') }}</label><input class="form-control form-control-color w-100" type="color" name="secondary_color" value="{{ old('secondary_color', $tenant->secondary_color) }}"></div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="website_enabled" name="website_enabled" value="1" @checked(old('website_enabled', $tenant->website_enabled))>
            <label class="form-check-label" for="website_enabled">{{ __('Website is public') }}</label>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h5>{{ __('Website text') }}</h5><span>{{ __('Shown on your public website.') }}</span></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">{{ __('Headline') }}</label><input class="form-control" name="hero_title" value="{{ old('hero_title', $tenant->hero_title) }}"></div>
          <div class="mb-3"><label class="form-label">{{ __('Short introduction') }}</label><textarea class="form-control" name="hero_subtitle" rows="2">{{ old('hero_subtitle', $tenant->hero_subtitle) }}</textarea></div>
          <div class="mb-0"><label class="form-label">{{ __('About us') }}</label><textarea class="form-control" name="about" rows="5">{{ old('about', $tenant->about) }}</textarea></div>
        </div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header"><h5>{{ __('Contact details') }}</h5></div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Phone') }}</label><input class="form-control" name="phone" value="{{ old('phone', $tenant->phone) }}" placeholder="07XXXXXXXX"></div>
            <div class="col-md-6 mb-3"><label class="form-label">WhatsApp</label><input class="form-control" name="whatsapp" value="{{ old('whatsapp', $tenant->whatsapp) }}" placeholder="07XXXXXXXX"></div>
          </div>
          <div class="mb-3"><label class="form-label">{{ __('Email') }}</label><input class="form-control" type="email" name="email" value="{{ old('email', $tenant->email) }}"></div>
          <div class="mb-3"><label class="form-label">{{ __('Address') }}</label><input class="form-control" name="address" value="{{ old('address', $tenant->address) }}"></div>
          <div class="mb-3"><label class="form-label">{{ __('Map location (place name or "lat,lng")') }}</label><input class="form-control" name="map_query" value="{{ old('map_query', $tenant->map_query) }}"></div>
          <div class="mb-3"><label class="form-label">{{ __('Opening hours') }}</label><input class="form-control" name="opening_hours" value="{{ old('opening_hours', $tenant->opening_hours) }}" placeholder="Mon - Sun, 5:30 am - 9:00 pm"></div>
          <div class="mb-3"><label class="form-label">Facebook (URL)</label><input class="form-control" name="facebook" value="{{ old('facebook', $tenant->facebook) }}"></div>
          <div class="mb-3"><label class="form-label">Instagram (URL)</label><input class="form-control" name="instagram" value="{{ old('instagram', $tenant->instagram) }}"></div>
          <div class="mb-0"><label class="form-label">TikTok (URL)</label><input class="form-control" name="tiktok" value="{{ old('tiktok', $tenant->tiktok) }}"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h5>{{ __('Sales settings') }}</h5></div>
        <div class="card-body row">
          <div class="col-md-4 mb-3"><label class="form-label">{{ __('Currency') }}</label><input class="form-control" name="currency" value="{{ old('currency', $tenant->currency) }}" required></div>
          <div class="col-md-4 mb-3"><label class="form-label">{{ __('Attendant max discount (%)') }}</label><input class="form-control" type="number" min="0" max="100" name="attendant_max_discount" value="{{ old('attendant_max_discount', $tenant->attendant_max_discount) }}" required></div>
          <div class="col-md-4 mb-3"><label class="form-label">{{ __('Default language') }}</label>
            <select class="form-select" name="default_locale">@foreach(\App\Http\Middleware\SetLocale::LOCALES as $c => $l)<option value="{{ $c }}" @selected(old('default_locale', $tenant->default_locale) === $c)>{{ $l }}</option>@endforeach</select></div>
          <div class="col-12"><label class="form-label">{{ __('Receipt footer') }}</label><input class="form-control" name="receipt_footer" value="{{ old('receipt_footer', $tenant->receipt_footer) }}" placeholder="{{ __('Thank you for buying from us!') }}"></div>
        </div>
      </div>
      <button class="btn btn-primary btn-lg w-100 mb-4" type="submit"><i class="fa fa-save"></i> {{ __('Save') }}</button>
    </div>
  </div>
</form>
@endsection
