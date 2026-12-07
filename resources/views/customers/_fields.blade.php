<div class="mb-2"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ $c?->name }}" required></div>
<div class="row g-2 mb-2">
  <div class="col-6"><label class="form-label">{{ __('Phone') }}</label><input class="form-control" name="phone" value="{{ $c?->phone }}"></div>
  <div class="col-6"><label class="form-label">TIN</label><input class="form-control" name="tin" value="{{ $c?->tin }}"></div>
</div>
<div class="mb-2"><label class="form-label">{{ __('Email') }}</label><input class="form-control" type="email" name="email" value="{{ $c?->email }}"></div>
<div class="mb-2"><label class="form-label">{{ __('Address') }}</label><input class="form-control" name="address" value="{{ $c?->address }}"></div>
<div><label class="form-label">{{ __('Credit limit (0 = no limit)') }}</label><input class="form-control" type="number" min="0" step="any" name="credit_limit" value="{{ $c?->credit_limit ?? 0 }}"></div>
