{{--
  Searchable dropdowns (Select2) for every <select class="form-select"> in the app.
  Opt out with class "no-s2". Add data-quick-add="supplier|material|customer" to let the user
  create the missing item in a popup without leaving the page.
--}}
<link rel="stylesheet" href="{{ asset('assets/css/select2.css') }}">
<style>
  .select2-container { width: 100% !important; }
  .select2-container .select2-selection--single { height: 38px; border: 1px solid #e6edef; border-radius: 6px; background: #fff; display: flex; align-items: center; }
  .select2-container .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 12px; padding-right: 30px; color: #2b2b2b; width: 100%; }
  .select2-container .select2-selection--single .select2-selection__arrow { height: 36px; right: 6px; }
  .select2-container .select2-selection--single .select2-selection__placeholder { color: #999; }
  .select2-container--open .select2-selection--single, .select2-container--focus .select2-selection--single { border-color: var(--brand); box-shadow: 0 0 0 .2rem color-mix(in srgb, var(--brand) 20%, transparent); }
  .form-select-sm + .select2-container .select2-selection--single { height: 34px; }
  .form-select-sm + .select2-container .select2-selection--single .select2-selection__rendered { line-height: 32px; font-size: 14px; }
  .form-select-sm + .select2-container .select2-selection--single .select2-selection__arrow { height: 32px; }
  .select2-dropdown { border-color: #e6edef; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,.12); overflow: hidden; z-index: 1060; }
  .select2-search--dropdown { padding: 8px; }
  .select2-search--dropdown .select2-search__field { border: 1px solid #e6edef; border-radius: 6px; padding: 7px 10px; outline: none; }
  .select2-search--dropdown .select2-search__field:focus { border-color: var(--brand); }
  .select2-results__option { padding: 8px 12px; font-size: 14px; }
  .select2-container--default .select2-results__option--highlighted[aria-selected], .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: var(--brand-light); color: var(--brand); }
  .select2-container--default .select2-results__option[aria-selected=true], .select2-container--default .select2-results__option--selected { background: var(--brand); color: #fff; }
  .s2-add { display: flex; align-items: center; gap: 8px; width: 100%; border: 0; background: var(--brand-light); color: var(--brand); font-weight: 600; padding: 10px 12px; text-align: left; cursor: pointer; }
  .s2-add:hover { background: var(--brand); color: #fff; }
  .s2-foot { border-top: 1px solid #eef1f2; }
  .s2-empty { padding: 8px 12px 10px; color: #888; font-size: 13px; }
  .is-invalid + .select2-container .select2-selection--single { border-color: #dc3545; }
</style>

@php($canQuick = ['supplier' => auth()->user()?->can('materials'), 'material' => auth()->user()?->can('materials'), 'customer' => auth()->user()?->can('customers')])
<div class="modal fade" id="quickAdd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="quickAddForm" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="quickAddTitle"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger py-2 d-none" id="quickAddErrors"></div>

        <div data-type="supplier" hidden>
          <div class="mb-3"><label class="form-label">{{ __('Name') }} *</label><input class="form-control" name="name" data-focus></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">{{ __('Phone') }}</label><input class="form-control" name="phone"></div>
          <div class="col-6"><label class="form-label">{{ __('Email') }}</label><input class="form-control" type="email" name="email"></div></div>
        </div>

        <div data-type="material" hidden>
          <div class="mb-3"><label class="form-label">{{ __('Name') }} *</label><input class="form-control" name="name" data-focus placeholder="{{ __('Wheat flour') }}"></div>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label">{{ __('Base unit') }} *</label><select class="form-select no-s2" name="base_unit" id="qaBase">@foreach(\App\Models\Material::BASE_UNITS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
            <div class="col-6"><label class="form-label">{{ __('Reorder level') }}</label><input class="form-control" type="number" min="0" step="any" name="reorder_level" value="0"></div>
          </div>
          <label class="form-label">{{ __('Purchase unit') }} <small class="text-muted">({{ __('optional') }})</small></label>
          <div class="input-group">
            <input class="form-control" name="units[0][name]" placeholder="{{ __('e.g. Bag 50 kg') }}">
            <span class="input-group-text">=</span>
            <input class="form-control" type="number" min="0" step="any" name="units[0][factor]" placeholder="50" style="max-width:110px">
            <span class="input-group-text" id="qaBaseLabel">kg</span>
          </div>
        </div>

        <div data-type="customer" hidden>
          <div class="mb-3"><label class="form-label">{{ __('Name') }} *</label><input class="form-control" name="name" data-focus></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">{{ __('Phone') }}</label><input class="form-control" name="phone"></div>
          <div class="col-6"><label class="form-label">{{ __('Credit limit') }}</label><input class="form-control" type="number" min="0" step="any" name="credit_limit" value="0"></div></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        <button class="btn btn-primary" id="quickAddSave">{{ __('Save') }}</button>
      </div>
    </form>
  </div>
</div>

<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
<script>
(function ($) {
  var Q = {
    supplier: { url: @json(route('suppliers.store')), title: @json(__('New supplier')), add: @json(__('Add supplier')), allowed: @json((bool) $canQuick['supplier']) },
    material: { url: @json(route('materials.store')), title: @json(__('New material')), add: @json(__('Add material')), allowed: @json((bool) $canQuick['material']) },
    customer: { url: @json(route('customers.store')), title: @json(__('New customer')), add: @json(__('Add customer')), allowed: @json((bool) $canQuick['customer']) }
  };
  var T = { search: @json(__('Type to search...')), none: @json(__('Nothing found.')), addNamed: @json(__('Add ":term"')) };
  var active = null; // the <select> the user was searching in

  function esc(s) { return $('<div>').text(s).html(); }
  function currentTerm() { return $('.select2-container--open .select2-search__field').val() || ''; }

  function init(root) {
    $(root || document).find('select.form-select').addBack('select.form-select').each(function () {
      var el = this, $el = $(el), type = el.dataset.quickAdd;
      if ($el.hasClass('no-s2') || $el.data('select2') || $el.closest('template').length) { return; }
      var quick = type && Q[type] && Q[type].allowed ? Q[type] : null;
      var $modal = $el.closest('.modal');
      $el.select2({
        width: '100%',
        dropdownParent: $modal.length ? $modal : $(document.body),
        placeholder: $el.find('option[value=""]').text() || T.search,
        allowClear: false,
        language: {
          noResults: function () {
            var t = currentTerm();
            return quick && t ? '<button type="button" class="s2-add" data-s2-add>+ ' + esc(T.addNamed.replace(':term', t)) + '</button>' : T.none;
          },
          searching: function () { return '…'; }
        },
        escapeMarkup: function (m) { return m; }
      });
      // Let plain JS listeners (addEventListener('change')) see Select2 choices.
      $el.on('select2:select select2:clear', function () { el.dispatchEvent(new Event('change', { bubbles: true })); });
      $el.on('select2:open', function () {
        active = el;
        var $dd = $('.select2-container--open .select2-dropdown');
        setTimeout(function () { var f = document.querySelector('.select2-container--open .select2-search__field'); if (f) { f.placeholder = T.search; f.focus(); } }, 0);
        if (quick && !$dd.find('.s2-foot').length) {
          $dd.append('<div class="s2-foot"><button type="button" class="s2-add" data-s2-add>+ ' + esc(quick.add) + '</button></div>');
        }
      });
    });
  }

  // Refresh the visible text after a script changed a select's options or value.
  window.s2refresh = function (el) { if (window.jQuery && $(el).data('select2')) { $(el).trigger('change.select2'); } };
  window.initSelects = init;

  // ---- Quick add popup ----
  var $modal = $('#quickAdd'), form = document.getElementById('quickAddForm'), type = null, bsModal = null;

  // Capture phase: Select2 stops these events inside its dropdown.
  function onAdd(e) {
    if (!e.target.closest || !e.target.closest('[data-s2-add]') || !active) { return; }
    e.preventDefault(); e.stopPropagation();
    var term = currentTerm();
    $(active).select2('close');
    open(active.dataset.quickAdd, term);
  }
  document.addEventListener('mousedown', onAdd, true);
  document.addEventListener('touchend', onAdd, true);

  function open(t, term) {
    type = t;
    form.reset();
    $('#quickAddErrors').addClass('d-none').empty();
    $('#quickAddTitle').text(Q[t].title);
    $(form).find('[data-type]').each(function () {
      var on = this.dataset.type === t;
      this.hidden = !on;
      $(this).find('input, select').prop('disabled', !on);
    });
    var $box = $(form).find('[data-type="' + t + '"]');
    $box.find('[data-focus]').val(term || '');
    $('#qaBaseLabel').text($('#qaBase').val());
    bsModal = bsModal || new bootstrap.Modal($modal[0]);
    bsModal.show();
    $modal.one('shown.bs.modal', function () { $box.find('[data-focus]').trigger('focus'); });
  }
  $('#qaBase').on('change', function () { $('#qaBaseLabel').text(this.value); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!type || !Q[type]) { return; }
    var btn = document.getElementById('quickAddSave'); btn.disabled = true;
    fetch(Q[type].url, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest' },
      body: new FormData(form)
    }).then(function (r) {
      return r.json().then(function (data) { return { ok: r.ok, data: data }; });
    }).then(function (res) {
      btn.disabled = false;
      if (!res.ok) {
        var msgs = res.data.errors ? Object.values(res.data.errors).flat() : [res.data.message || 'Error'];
        $('#quickAddErrors').removeClass('d-none').html(msgs.map(esc).join('<br>'));
        return;
      }
      created(type, res.data);
      bsModal.hide();
    }).catch(function () {
      btn.disabled = false;
      $('#quickAddErrors').removeClass('d-none').text(@json(__('Network error. Check the connection and try again.')));
    });
  });

  // Add the new item to every dropdown of that kind (row templates too) and pick it where the user was.
  function created(t, item) {
    var opt = function () { return new Option(item.label || item.name, item.id); };
    document.querySelectorAll('select[data-quick-add="' + t + '"]').forEach(function (s) {
      if (!s.querySelector('option[value="' + item.id + '"]')) { s.appendChild(opt()); }
    });
    document.querySelectorAll('template').forEach(function (tpl) {
      tpl.content.querySelectorAll('select[data-quick-add="' + t + '"]').forEach(function (s) { s.appendChild(opt()); });
    });
    document.dispatchEvent(new CustomEvent('quickadd:created', { detail: { type: t, item: item } }));
    if (active && active.dataset.quickAdd === t) {
      active.value = String(item.id);
      $(active).trigger('change.select2');
      active.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  $(function () { init(document); });
})(jQuery);
</script>
