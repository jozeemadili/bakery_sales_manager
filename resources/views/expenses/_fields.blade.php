{{-- Expense fields, shared by the add form and the edit page. $e is null when adding. --}}
<div class="row g-3">
  <div class="col-sm-6"><label class="form-label">{{ __('Date') }}</label>
    <input class="form-control" type="date" name="date" value="{{ old('date', $e?->date?->toDateString() ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
  <div class="col-sm-6"><label class="form-label">{{ __('Amount') }}</label>
    <input class="form-control" type="number" name="amount" step="any" min="0" value="{{ old('amount', $e ? (float) $e->amount : '') }}" placeholder="0" required></div>
  <div class="col-12"><label class="form-label">{{ __('Category') }}</label>
    <select class="form-select" name="category" required>
      @foreach(\App\Models\Expense::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $e?->category) === $k)>{{ __($l) }}</option>@endforeach
    </select></div>
  <div class="col-12"><label class="form-label">{{ __('Description') }} <small class="text-muted">({{ __('optional') }})</small></label>
    <input class="form-control" name="description" value="{{ old('description', $e?->description) }}" maxlength="190" placeholder="{{ __('e.g. LUKU for December') }}"></div>
  <div class="col-sm-6"><label class="form-label">{{ __('Paid with') }}</label>
    <select class="form-select" name="method">
      @foreach(\App\Models\SalePayment::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method', $e?->method ?? 'cash') === $k)>{{ __($l) }}</option>@endforeach
    </select></div>
  <div class="col-sm-6"><label class="form-label">{{ __('Receipt no.') }} <small class="text-muted">({{ __('optional') }})</small></label>
    <input class="form-control" name="reference" value="{{ old('reference', $e?->reference) }}" maxlength="60"></div>
  <div class="col-12"><label class="form-label">{{ __('Station') }}</label>
    <select class="form-select" name="station_id">
      <option value="">{{ __('Whole business') }}</option>
      @foreach($stations as $s)<option value="{{ $s->id }}" @selected((int) old('station_id', $e?->station_id) === $s->id)>{{ $s->name }}</option>@endforeach
    </select></div>
</div>
