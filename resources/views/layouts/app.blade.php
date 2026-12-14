<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
  <head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ auth()->user()->tenant?->logoUrl() ?? asset('assets/images/logo/bakery-default.svg') }}">
    <title>@yield('title') | {{ auth()->user()->tenant->name ?? config('app.name') }}</title>
    @include('layouts.partials.css')
  </head>
  <body>
    <div class="loader-wrapper"><div class="theme-loader"></div></div>
    <div class="page-wrapper compact-sidebar" id="pageWrapper">
      @include('layouts.partials.header')
      <div class="page-body-wrapper sidebar-icon">
        @include('layouts.partials.sidebar')
        <div class="page-body">
          <div class="container-fluid">
            <div class="page-header">
              <div class="row">
                <div class="col-sm-6"><h3>@yield('title')</h3></div>
                <div class="col-sm-6 text-sm-end">@yield('actions')</div>
              </div>
            </div>
          </div>
          <div class="container-fluid">
            @include('layouts.partials.alerts')
            @yield('content')
          </div>
        </div>
        <footer class="footer">
          <div class="container-fluid">
            <div class="row"><div class="col-md-12 footer-copyright text-center"><p class="mb-0">&copy; {{ date('Y') }} {{ config('app.name') }}</p></div></div>
          </div>
        </footer>
      </div>
    </div>
    @include('layouts.partials.js')
    @include('layouts.partials.select2')
    <script>
      // Repeatable rows: <table data-rows> with a <template> row; buttons [data-add-row] / [data-remove-row].
      document.addEventListener('click', function (e) {
        var add = e.target.closest('[data-add-row]');
        if (add) {
          var table = document.querySelector(add.getAttribute('data-add-row')), tpl = table.querySelector('template');
          var i = Date.now(), html = tpl.innerHTML.replace(/__i__/g, i);
          table.querySelector('tbody').insertAdjacentHTML('beforeend', html);
          table.dispatchEvent(new Event('rows:changed'));
          if (window.initSelects) initSelects(table.querySelector('tbody').lastElementChild);
          if (window.feather) feather.replace();
        }
        var rm = e.target.closest('[data-remove-row]');
        if (rm) { var t = rm.closest('table'); rm.closest('tr').remove(); t.dispatchEvent(new Event('rows:changed')); }
      });
    </script>
    <script>
      // Unit pickers for material lines: base unit, its metric sibling (kg/g, L/ml) and purchase units.
      window.MatUnits = {
        METRIC: @json(\App\Models\Material::METRIC),
        metric: function (base) {
          var out = [{ name: base, factor: 1 }], m = this.METRIC[base] || {};
          Object.keys(m).forEach(function (k) { out.push({ name: k, factor: m[k] }); });
          return out;
        },
        // Rebuild the select when the material changes; keep or pick `want`.
        fill: function (sel, mat, matId, want) {
          if (!sel || (sel.dataset.for === String(matId) && !want)) return;
          var keep = want || (sel.dataset.for === String(matId) ? sel.value : '');
          sel.dataset.for = matId;
          sel.innerHTML = '';
          (mat ? mat.units : [{ name: '', factor: 1 }]).forEach(function (u) {
            var o = document.createElement('option');
            o.value = u.name; o.textContent = u.name ? (u.factor === 1 ? u.name : u.name + (u.factor < 1 ? '' : ' (' + u.factor + ' ' + mat.base + ')')) : '—';
            o.dataset.factor = u.factor; sel.appendChild(o);
          });
          if (keep && [].some.call(sel.options, function (o) { return o.value === keep; })) sel.value = keep;
        },
        factor: function (sel) { var o = sel && sel.selectedOptions[0]; return o ? parseFloat(o.dataset.factor) || 1 : 1; },
        // 0.25 kg -> [250, 'g'] so small amounts read naturally.
        friendly: function (mat, q) {
          var m = mat ? (this.METRIC[mat.base] || {}) : {};
          for (var k in m) { if (m[k] < 1 && q > 0 && q < 1) return [Math.round(q / m[k] * 1000) / 1000, k]; }
          return [Math.round(q * 1000) / 1000, mat ? mat.base : ''];
        }
      };
    </script>
    @stack('page-scripts')
  </body>
</html>
