@extends('layouts.app')
@section('title', __('POS').' · '.$station->name)
@push('css')
<style>
  .pos { display: grid; grid-template-columns: 1fr 380px; gap: 16px; }
  .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
  .pos-item { border: 1px solid #eee; border-radius: 14px; background: #fff; padding: 0; text-align: left; overflow: hidden; cursor: pointer; position: relative; }
  .pos-item:active { transform: scale(.97); }
  .pos-item .pic { aspect-ratio: 4/3; background: var(--brand-light); display: grid; place-items: center; font-size: 28px; font-weight: 700; color: var(--brand); }
  .pos-item .pic img { width: 100%; height: 100%; object-fit: cover; }
  .pos-item .b { padding: 8px 10px; }
  .pos-item .n { font-weight: 600; font-size: 14px; line-height: 1.2; }
  .pos-item .p { color: var(--brand); font-weight: 700; }
  .pos-item .s { position: absolute; top: 6px; right: 6px; background: rgba(0,0,0,.6); color: #fff; border-radius: 10px; padding: 1px 8px; font-size: 12px; }
  .pos-item .in-cart { position: absolute; top: 6px; left: 6px; background: var(--brand); color: #fff; border-radius: 10px; padding: 1px 8px; font-size: 12px; font-weight: 700; }
  .cart { position: sticky; top: 90px; }
  .cart-line { border-bottom: 1px solid #f0f0f0; padding: 8px 0; }
  .qty-btn { width: 32px; height: 32px; padding: 0; border-radius: 50%; }
  .cats { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 6px; }
  .cats button { white-space: nowrap; }
  .cart-toggle { display: none; }
  @media (max-width: 991px) {
    .pos { grid-template-columns: 1fr; }
    .cart { position: fixed; left: 0; right: 0; bottom: 0; top: auto; z-index: 1050; max-height: 88vh; overflow-y: auto; border-radius: 18px 18px 0 0; transform: translateY(110%); transition: transform .25s; margin: 0; }
    .cart.open { transform: none; box-shadow: 0 -10px 40px rgba(0,0,0,.25); }
    .cart-toggle { display: flex; position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 1040; justify-content: space-between; border-radius: 14px; padding: 14px 18px; font-size: 16px; }
    .page-body { padding-bottom: 90px !important; }
  }
</style>
@endpush
@section('content')
<div class="pos">
  <div>
    <div class="d-flex gap-2 mb-2">
      <input class="form-control" id="search" placeholder="{{ __('Search product...') }}" autocomplete="off">
    </div>
    <div class="cats mb-2" id="cats"></div>
    <div class="pos-grid" id="grid"></div>
    <p class="text-muted text-center mt-4 d-none" id="empty">{{ __('No stock at this station. Receive a dispatch from the kitchen first.') }}</p>
  </div>

  <div class="card cart" id="cart">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
      <h5 class="mb-0">{{ __('Cart') }}</h5>
      <div><button class="btn btn-sm btn-light" id="clear">{{ __('Clear') }}</button> <button class="btn btn-sm btn-light d-lg-none" id="close-cart">&times;</button></div>
    </div>
    <div class="card-body pt-2">
      <div id="lines"></div>
      <p class="text-muted text-center my-3" id="cart-empty">{{ __('Tap a product to add it.') }}</p>

      <div id="checkout" class="d-none">
        <div class="d-flex justify-content-between mt-2"><span>{{ __('Subtotal') }}</span><b id="subtotal"></b></div>
        <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
          <span>{{ __('Discount on total') }}</span>
          <div class="input-group input-group-sm" style="max-width:170px">
            <input class="form-control" type="number" min="0" step="any" id="odisc" value="0">
            <select class="form-select no-s2" id="odisc-type" style="max-width:62px"><option value="amt">{{ $station->tenant->currency ?? 'TSh' }}</option><option value="pct">%</option></select>
          </div>
        </div>
        <div class="d-flex justify-content-between mt-2 fs-5"><span>{{ __('Total') }}</span><b id="total" class="text-primary"></b></div>
        <small class="text-muted">{{ __('Your discount limit: :max%', ['max' => $maxDiscount]) }}</small>

        <div class="mt-3">
          <label class="form-label small mb-1">{{ __('Customer (optional)') }}</label>
          <select class="form-select form-select-sm" id="customer" data-quick-add="customer"><option value="">{{ __('Walk-in customer') }}</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>@endforeach</select>
        </div>

        <label class="form-label small mt-3 mb-1">{{ __('Payment') }}</label>
        <div id="payments"></div>
        <button class="btn btn-sm btn-link px-0" id="add-pay">+ {{ __('Split payment') }}</button>
        <div class="d-flex justify-content-between"><span>{{ __('Change') }}</span><b id="change">0</b></div>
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
  var t = { all: @json(__('All')), left: @json(__('left')), disc: @json(__('Discount')), sold: @json(__('Sale :ref saved')), net: @json(__('Network error. Check the connection and try again.')), over: @json(__('Discount is above your limit.')) };
  var cart = {}, cat = '', q = '';
  var $ = function (id) { return document.getElementById(id); };

  function cats() {
    var list = [''].concat(Array.from(new Set(items.map(function (i) { return i.category; }).filter(Boolean))));
    $('cats').innerHTML = list.length < 2 ? '' : list.map(function (c) { return '<button class="btn btn-sm ' + (c === cat ? 'btn-primary' : 'btn-light') + '" data-cat="' + (c || '') + '">' + (c || t.all) + '</button>'; }).join('');
  }
  function grid() {
    var shown = items.filter(function (i) { return (!cat || i.category === cat) && (!q || i.name.toLowerCase().indexOf(q) >= 0); });
    $('empty').classList.toggle('d-none', items.length > 0);
    $('grid').innerHTML = shown.map(function (i) {
      var inCart = cart[i.id] ? '<span class="in-cart">' + cart[i.id].qty + '</span>' : '';
      var pic = i.image ? '<img src="' + i.image + '" alt="">' : i.name.charAt(0);
      return '<button type="button" class="pos-item" data-id="' + i.id + '"><div class="pic">' + pic + '</div>' + inCart + '<span class="s">' + fmt.format(i.stock) + '</span><div class="b"><div class="n">' + escapeHtml(i.name) + '</div><div class="p">' + money(i.price) + '</div></div></button>';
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
    $('lines').innerHTML = ids.map(function (id) {
      var it = find(id), l = cart[id];
      return '<div class="cart-line" data-id="' + id + '"><div class="d-flex justify-content-between"><b>' + escapeHtml(it.name) + '</b><span>' + money(it.price * l.qty - (l.disc || 0)) + '</span></div>' +
        '<div class="d-flex align-items-center gap-2 mt-1"><button class="btn btn-light qty-btn" data-n="-1">−</button><input class="form-control form-control-sm text-center lq" style="width:64px" type="number" step="any" min="0" value="' + l.qty + '"><button class="btn btn-light qty-btn" data-n="1">+</button>' +
        '<small class="text-muted">× ' + money(it.price) + '</small><input class="form-control form-control-sm ms-auto ld" style="width:90px" type="number" min="0" step="any" placeholder="' + t.disc + '" value="' + (l.disc || '') + '"></div></div>';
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
    div.className = 'pay-row input-group input-group-sm mb-2';
    div.innerHTML = '<select class="form-select no-s2 pm" style="max-width:140px">' + Object.keys(methods).map(function (k) { return '<option value="' + k + '"' + (k === method ? ' selected' : '') + '>' + methods[k] + '</option>'; }).join('') + '</select><input class="form-control pa" type="number" min="0" step="any" placeholder="0"><input class="form-control pr" placeholder="Ref" style="max-width:90px"><button class="btn btn-light rm" type="button">&times;</button>';
    $('payments').appendChild(div);
  }

  $('grid').addEventListener('click', function (e) { var b = e.target.closest('.pos-item'); if (b) add(b.dataset.id, 1); });
  $('cats').addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (b) { cat = b.dataset.cat; cats(); grid(); } });
  $('search').addEventListener('input', function () { q = this.value.toLowerCase(); grid(); });
  $('lines').addEventListener('click', function (e) { var b = e.target.closest('.qty-btn'); if (b) add(b.closest('.cart-line').dataset.id, +b.dataset.n); });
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
