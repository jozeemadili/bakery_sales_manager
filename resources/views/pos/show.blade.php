@extends('layouts.app')
@section('title', __('POS').' · '.$station->name)
@section('actions')<a class="btn btn-light" href="{{ route('sales.index') }}">{{ __('Sales history') }}</a>@endsection
@section('content')
<style>
  .pos { display: grid; grid-template-columns: 1fr 400px; gap: 24px; align-items: start; }
  .pos-tools { display: flex; flex-direction: column; gap: 12px; margin-bottom: 18px; }
  .pos-search { position: relative; }
  .pos-search input { padding-left: 40px; height: 44px; border-radius: 10px; }
  .pos-search svg { position: absolute; left: 12px; top: 12px; width: 20px; height: 20px; stroke: #adb5bd; }
  .cats { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 2px; }
  .cats .chip { white-space: nowrap; border: 1.5px solid #e6edef; background: #fff; color: #495057; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; }
  .cats .chip.on { background: var(--brand); border-color: var(--brand); color: #fff; }
  .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
  .pos-item { border: 1px solid #eef1f2; border-radius: 14px; background: #fff; padding: 0; text-align: left; overflow: hidden; cursor: pointer; position: relative; transition: box-shadow .15s, border-color .15s, transform .1s; }
  .pos-item:hover { border-color: var(--brand); box-shadow: 0 8px 20px rgba(0,0,0,.08); }
  .pos-item:active { transform: scale(.97); }
  .pos-item.picked { border-color: var(--brand); box-shadow: 0 0 0 2px var(--brand-light); }
  .pos-item .pic { aspect-ratio: 4/3; background: var(--brand-light); display: grid; place-items: center; font-size: 30px; font-weight: 700; color: var(--brand); }
  .pos-item .pic img { width: 100%; height: 100%; object-fit: cover; }
  .pos-item .b { padding: 10px 12px 12px; }
  .pos-item .n { font-weight: 600; font-size: 14px; line-height: 1.25; color: #2b2b2b; }
  .pos-item .p { color: var(--brand); font-weight: 700; margin-top: 2px; }
  .pos-item .s { position: absolute; top: 8px; right: 8px; background: rgba(255,255,255,.92); color: #495057; border-radius: 999px; padding: 2px 9px; font-size: 11px; font-weight: 600; }
  .pos-item .in-cart { position: absolute; top: 8px; left: 8px; background: var(--brand); color: #fff; border-radius: 999px; min-width: 24px; height: 24px; display: grid; place-items: center; padding: 0 7px; font-size: 12px; font-weight: 700; }
  .cart { position: sticky; top: 90px; }
  .cart .card-body { padding-top: 8px; }
  .cart-line { display: grid; grid-template-columns: 22px 1fr auto 30px; gap: 4px 10px; align-items: center; border-bottom: 1px solid #f0f2f3; padding: 12px 0; }
  .cart-line .no { color: #adb5bd; font-weight: 600; font-size: 13px; }
  .cart-line .nm { font-weight: 600; }
  .cart-line .amt { font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
  .cart-line .ctrl { grid-column: 2 / 5; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
  .qty-box { display: inline-flex; align-items: center; border: 1px solid #e6edef; border-radius: 10px; overflow: hidden; }
  .qty-box .qty-btn { width: 34px; height: 34px; border: 0; background: #f8f9fa; font-size: 18px; line-height: 1; color: #495057; }
  .qty-box .qty-btn:hover { background: var(--brand-light); color: var(--brand); }
  .qty-box .lq { width: 56px; border: 0; text-align: center; height: 34px; font-weight: 600; }
  .cart-line .each { color: #6c757d; font-size: 12px; }
  .cart-line .ld { width: 96px; margin-left: auto; height: 34px; }
  @media (max-width: 400px) { .cart-line .each { display: none; } }
  .cart-line .fm-remove { width: 30px; height: 30px; font-size: 16px; }
  .cart-sec { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; font-weight: 600; margin: 18px 0 8px; }
  .pay-row .form-select, .pay-row .form-control { height: 38px; }
  .cart-toggle { display: none; }
  @media (max-width: 991px) {
    .pos { grid-template-columns: 1fr; }
    .cart { position: fixed; left: 0; right: 0; bottom: 0; top: auto; z-index: 1050; max-height: 88vh; overflow-y: auto; border-radius: 18px 18px 0 0; transform: translateY(110%); transition: transform .25s; margin: 0; }
    .cart.open { transform: none; box-shadow: 0 -10px 40px rgba(0,0,0,.25); }
    .cart-toggle { display: flex; position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 1040; justify-content: space-between; align-items: center; border-radius: 14px; padding: 14px 18px; font-size: 16px; box-shadow: 0 8px 24px rgba(0,0,0,.2); }
    .page-body { padding-bottom: 90px !important; }
    .pos-grid { grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
  }
</style>
<div class="pos">
  <div class="card fm-card mb-0">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <h5><span class="fm-step">1</span>{{ __('Choose products') }}</h5>
      <span class="text-muted small">{{ $station->name }}</span>
    </div>
    <div class="card-body">
      <div class="pos-tools">
        <div class="pos-search"><i data-feather="search"></i><input class="form-control" id="search" placeholder="{{ __('Search product...') }}" autocomplete="off"></div>
        <div class="cats" id="cats"></div>
      </div>
      <div class="pos-grid" id="grid"></div>
      <p class="fm-hint text-center mt-2 d-none" id="empty">{{ __('No stock at this station. Receive a dispatch from the kitchen first.') }}</p>
      <p class="fm-empty d-none" id="no-match">{{ __('Nothing found.') }}</p>
    </div>
  </div>

  <div class="card fm-card cart mb-0" id="cart">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5><span class="fm-step">2</span>{{ __('Cart') }}</h5>
      <div class="d-flex gap-2"><button class="btn btn-sm btn-light" id="clear">{{ __('Clear') }}</button> <button class="btn btn-sm btn-light d-lg-none" id="close-cart" aria-label="{{ __('Close') }}">&times;</button></div>
    </div>
    <div class="card-body">
      <div id="lines"></div>
      <p class="fm-empty my-3" id="cart-empty">{{ __('Tap a product to add it.') }}</p>

      <div id="checkout" class="d-none">
        <div class="fm-summary" style="position:static">
          <dl class="mt-3 mb-2">
            <dt>{{ __('Subtotal') }}</dt><dd id="subtotal"></dd>
          </dl>
          <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <span class="text-muted small">{{ __('Discount on total') }}</span>
            <div class="input-group input-group-sm" style="max-width:170px">
              <input class="form-control" type="number" min="0" step="any" id="odisc" value="0">
              <select class="form-select no-s2" id="odisc-type" style="max-width:66px"><option value="amt">{{ $station->tenant->currency ?? 'TSh' }}</option><option value="pct">%</option></select>
            </div>
          </div>
          <div class="text-muted small">{{ __('Total') }}</div>
          <div class="total" id="total"></div>
          <small class="text-muted">{{ __('Your discount limit: :max%', ['max' => $maxDiscount]) }}</small>
        </div>

        <div class="cart-sec">{{ __('Customer (optional)') }}</div>
        <select class="form-select" id="customer" data-quick-add="customer"><option value="">{{ __('Walk-in customer') }}</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>@endforeach</select>

        <div class="cart-sec d-flex justify-content-between align-items-center">{{ __('Payment') }} <button class="btn btn-sm btn-link p-0 text-capitalize" id="add-pay">+ {{ __('Split payment') }}</button></div>
        <div id="payments"></div>
        <div class="fm-summary" style="position:static"><dl class="mb-0"><dt>{{ __('Change') }}</dt><dd id="change">0</dd></dl></div>
        <div class="alert alert-danger mt-2 d-none" id="error"></div>
        <button class="btn btn-primary btn-lg w-100 mt-3" id="pay">{{ __('Complete sale') }}</button>
      </div>
    </div>
  </div>
</div>
<button class="btn btn-primary cart-toggle" id="open-cart"><span>{{ __('Cart') }} (<b id="count">0</b>)</span><b id="total-mini">0</b></button>

<div class="modal fade" id="done" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content text-center p-4">
  <i class="fa fa-check-circle fa-3x text-success mb-2"></i>
  <h4 id="done-title"></h4>
  <p class="fs-5 mb-1">{{ __('Change') }}: <b id="done-change"></b></p>
  <div class="d-flex gap-2 justify-content-center mt-3">
    <a class="btn btn-outline-primary" id="done-receipt" target="_blank">{{ __('Print receipt') }}</a>
    <button class="btn btn-primary" data-bs-dismiss="modal">{{ __('New sale') }}</button>
  </div>
</div></div></div>
@endsection
@push('page-scripts')
<script>
(function () {
  var items = @json($items), methods = @json(collect(\App\Models\SalePayment::METHODS)->map(fn ($l) => __($l))), maxDisc = {{ (float) $maxDiscount }};
  var cur = @json(auth()->user()->tenant->currency), fmt = new Intl.NumberFormat();
  var money = function (v) { return cur + ' ' + fmt.format(Math.round(v)); };
  var t = { all: @json(__('All')), left: @json(__('left')), disc: @json(__('Discount')), sold: @json(__('Sale :ref saved')), net: @json(__('Network error. Check the connection and try again.')), over: @json(__('Discount is above your limit.')), rm: @json(__('Remove')) };
  var cart = {}, cat = '', q = '';
  var $ = function (id) { return document.getElementById(id); };

  function cats() {
    var list = [''].concat(Array.from(new Set(items.map(function (i) { return i.category; }).filter(Boolean))));
    $('cats').innerHTML = list.length < 2 ? '' : list.map(function (c) { return '<button type="button" class="chip' + (c === cat ? ' on' : '') + '" data-cat="' + (c || '') + '">' + (c || t.all) + '</button>'; }).join('');
  }
  function grid() {
    var shown = items.filter(function (i) { return (!cat || i.category === cat) && (!q || i.name.toLowerCase().indexOf(q) >= 0); });
    $('empty').classList.toggle('d-none', items.length > 0);
    $('no-match').classList.toggle('d-none', !items.length || shown.length > 0);
    $('grid').innerHTML = shown.map(function (i) {
      var inCart = cart[i.id] ? '<span class="in-cart">' + cart[i.id].qty + '</span>' : '';
      var pic = i.image ? '<img src="' + i.image + '" alt="">' : i.name.charAt(0);
      return '<button type="button" class="pos-item' + (cart[i.id] ? ' picked' : '') + '" data-id="' + i.id + '"><div class="pic">' + pic + '</div>' + inCart + '<span class="s">' + fmt.format(i.stock) + '</span><div class="b"><div class="n">' + escapeHtml(i.name) + '</div><div class="p">' + money(i.price) + '</div></div></button>';
    }).join('');
  }
  function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function find(id) { return items.find(function (i) { return i.id == id; }); }
  function add(id, n) {
    var it = find(id), line = cart[id] || { qty: 0, disc: 0 };
    line.qty = Math.max(0, Math.min(it.stock, +(line.qty + n).toFixed(3)));
    if (line.qty <= 0) delete cart[id]; else cart[id] = line;
    render();
  }
  function totals() {
    var sub = 0, ld = 0;
    Object.keys(cart).forEach(function (id) { var g = find(id).price * cart[id].qty; sub += g; ld += Math.min(cart[id].disc || 0, g); });
    var ov = parseFloat($('odisc').value) || 0;
    var od = $('odisc-type').value === 'pct' ? (sub - ld) * ov / 100 : ov;
    od = Math.min(Math.max(od, 0), sub - ld);
    return { sub: sub, ld: ld, od: Math.round(od * 100) / 100, total: Math.round((sub - ld - od) * 100) / 100 };
  }
  function render() {
    var ids = Object.keys(cart);
    $('lines').innerHTML = ids.map(function (id, n) {
      var it = find(id), l = cart[id];
      return '<div class="cart-line" data-id="' + id + '"><span class="no">' + (n + 1) + '</span><span class="nm">' + escapeHtml(it.name) + '</span><span class="amt">' + money(it.price * l.qty - (l.disc || 0)) + '</span><button type="button" class="fm-remove line-rm" aria-label="' + t.rm + '">&times;</button>' +
        '<div class="ctrl"><div class="qty-box"><button type="button" class="qty-btn" data-n="-1">−</button><input class="lq" type="number" step="any" min="0" value="' + l.qty + '"><button type="button" class="qty-btn" data-n="1">+</button></div>' +
        '<span class="each">× ' + money(it.price) + '</span><input class="form-control form-control-sm ld" type="number" min="0" step="any" placeholder="' + t.disc + '" value="' + (l.disc || '') + '">' +
        '</div></div>';
    }).join('');
    $('cart-empty').classList.toggle('d-none', ids.length > 0);
    $('checkout').classList.toggle('d-none', ids.length === 0);
    var tt = totals();
    $('subtotal').textContent = money(tt.sub) + (tt.ld ? ' (−' + money(tt.ld) + ')' : '');
    $('total').textContent = money(tt.total);
    $('total-mini').textContent = money(tt.total);
    $('count').textContent = ids.reduce(function (s, id) { return s + cart[id].qty; }, 0);
    var pays = $('payments').querySelectorAll('.pay-row');
    if (pays.length === 1 && !pays[0].dataset.touched) pays[0].querySelector('.pa').value = tt.total;
    var paid = Array.from(pays).reduce(function (s, r) { return s + (parseFloat(r.querySelector('.pa').value) || 0); }, 0);
    $('change').textContent = money(Math.max(0, paid - tt.total));
    var over = tt.sub > 0 && (tt.ld + tt.od) / tt.sub * 100 > maxDisc + 0.01;
    showError(over ? t.over : '');
    grid();
  }
  function showError(msg) { $('error').textContent = msg; $('error').classList.toggle('d-none', !msg); }
  function payRow(method) {
    var div = document.createElement('div');
    div.className = 'pay-row input-group mb-2';
    div.innerHTML = '<select class="form-select no-s2 pm" style="max-width:140px">' + Object.keys(methods).map(function (k) { return '<option value="' + k + '"' + (k === method ? ' selected' : '') + '>' + methods[k] + '</option>'; }).join('') + '</select><input class="form-control pa" type="number" min="0" step="any" placeholder="0"><input class="form-control pr" placeholder="Ref" style="max-width:90px"><button class="btn btn-light rm" type="button">&times;</button>';
    $('payments').appendChild(div);
  }

  $('grid').addEventListener('click', function (e) { var b = e.target.closest('.pos-item'); if (b) add(b.dataset.id, 1); });
  $('cats').addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (b) { cat = b.dataset.cat; cats(); grid(); } });
  $('search').addEventListener('input', function () { q = this.value.toLowerCase(); grid(); });
  $('lines').addEventListener('click', function (e) {
    var b = e.target.closest('.qty-btn'); if (b) add(b.closest('.cart-line').dataset.id, +b.dataset.n);
    var r = e.target.closest('.line-rm'); if (r) { delete cart[r.closest('.cart-line').dataset.id]; render(); }
  });
  $('lines').addEventListener('change', function (e) {
    var id = e.target.closest('.cart-line').dataset.id, it = find(id);
    if (e.target.classList.contains('lq')) { cart[id].qty = Math.min(it.stock, Math.max(0, parseFloat(e.target.value) || 0)); if (!cart[id].qty) delete cart[id]; }
    if (e.target.classList.contains('ld')) { cart[id].disc = Math.max(0, parseFloat(e.target.value) || 0); }
    render();
  });
  $('odisc').addEventListener('input', render); $('odisc-type').addEventListener('change', render);
  $('payments').addEventListener('input', function (e) { if (e.target.classList.contains('pa')) e.target.closest('.pay-row').dataset.touched = 1; render(); });
  $('payments').addEventListener('click', function (e) { if (e.target.classList.contains('rm') && $('payments').children.length > 1) { e.target.closest('.pay-row').remove(); render(); } });
  $('add-pay').addEventListener('click', function () { $('payments').querySelectorAll('.pay-row').forEach(function (r) { r.dataset.touched = 1; }); payRow('mpesa'); });
  $('clear').addEventListener('click', function () { cart = {}; $('odisc').value = 0; render(); });
  $('open-cart').addEventListener('click', function () { $('cart').classList.add('open'); });
  $('close-cart').addEventListener('click', function () { $('cart').classList.remove('open'); });

  $('pay').addEventListener('click', function () {
    var tt = totals(), btn = this;
    var body = {
      customer_id: $('customer').value || null, order_discount: tt.od,
      items: Object.keys(cart).map(function (id) { return { product_id: +id, qty: cart[id].qty, discount: cart[id].disc || 0 }; }),
      payments: Array.from($('payments').querySelectorAll('.pay-row')).map(function (r) { return { method: r.querySelector('.pm').value, amount: parseFloat(r.querySelector('.pa').value) || 0, reference: r.querySelector('.pr').value || null }; })
    };
    btn.disabled = true; showError('');
    fetch(@json(route('pos.store', $station)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok) { showError(res.j.errors ? Object.values(res.j.errors).flat().join(' ') : (res.j.message || 'Error')); return; }
        Object.keys(cart).forEach(function (id) { var it = find(id); it.stock = +(it.stock - cart[id].qty).toFixed(3); });
        items = items.filter(function (i) { return i.stock > 0; });
        cart = {}; $('odisc').value = 0; $('customer').value = ''; window.s2refresh && s2refresh($('customer'));
        $('payments').innerHTML = ''; payRow('cash');
        $('done-title').textContent = t.sold.replace(':ref', res.j.reference);
        $('done-change').textContent = money(res.j.change);
        $('done-receipt').href = res.j.receipt_url;
        $('cart').classList.remove('open');
        render(); cats();
        new bootstrap.Modal($('done')).show();
      })
      .catch(function () { btn.disabled = false; showError(t.net); });
  });

  payRow('cash'); cats(); render();
})();
</script>
@endpush
