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
  .cust-chip { margin-top: 8px; border-radius: 10px; padding: 8px 12px; font-size: 13px; background: #f8f9fa; display: flex; justify-content: space-between; gap: 8px; }
  .cust-chip.owes { background: #fff4e5; color: #8a5300; }
  .cust-chip a { font-weight: 600; }
  .mode-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  .mode-seg button { display: flex; gap: 10px; align-items: center; text-align: left; border: 1.5px solid #e6edef; background: #fff; border-radius: 12px; padding: 10px 12px; color: #495057; font-weight: 600; transition: all .15s; }
  .mode-seg button i { font-size: 18px; width: 22px; text-align: center; color: #adb5bd; }
  .mode-seg button small { display: block; font-weight: 400; font-size: 11px; color: #8a9399; }
  .mode-seg button.on { border-color: var(--brand); background: var(--brand-light); color: var(--brand); }
  .mode-seg button.on i { color: var(--brand); }
  .mode-seg button:disabled { opacity: .55; cursor: not-allowed; }
  .meth { display: flex; gap: 6px; flex-wrap: wrap; margin: 14px 0 12px; }
  .meth button { border: 1.5px solid #e6edef; background: #fff; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; color: #495057; }
  .meth button.on { background: #2b2b2b; border-color: #2b2b2b; color: #fff; }
  .recv-lbl { font-size: 12px; color: #6c757d; font-weight: 600; margin-bottom: 4px; }
  .recv { display: flex; align-items: center; border: 2px solid #e6edef; border-radius: 14px; padding: 4px 14px; transition: border-color .15s; }
  .recv:focus-within { border-color: var(--brand); }
  .recv span { color: #8a9399; font-weight: 600; margin-right: 8px; }
  .recv input { border: 0; outline: 0; width: 100%; font-size: 28px; font-weight: 700; height: 52px; font-variant-numeric: tabular-nums; background: transparent; }
  .quick { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
  .quick button { border: 1px dashed #ced4da; background: #fff; border-radius: 8px; padding: 5px 10px; font-size: 12.5px; font-weight: 600; color: #495057; }
  .quick button:hover { border-color: var(--brand); color: var(--brand); }
  .change-card { margin-top: 14px; border-radius: 14px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; background: #e9f7ef; color: #1e7b4a; }
  .change-card span { font-weight: 600; font-size: 14px; }
  .change-card b { font-size: 26px; font-variant-numeric: tabular-nums; }
  .change-card.short { background: #fdecea; color: #b42318; }
  .change-card.even { background: #f1f3f5; color: #495057; }
  .inv-note { margin-top: 14px; background: #eef4ff; color: #1d4ed8; border-radius: 12px; padding: 12px 14px; font-size: 13px; line-height: 1.45; }
  .pay-btn { display: flex; justify-content: space-between; align-items: center; border-radius: 14px; padding: 14px 18px; }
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

        <div class="cart-sec">{{ __('Customer') }}</div>
        <select class="form-select" id="customer" data-quick-add="customer"><option value="">{{ __('Walk-in customer') }}</option>@foreach($customers as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}{{ $c['phone'] ? ' · '.$c['phone'] : '' }}</option>@endforeach</select>
        <div class="cust-chip d-none" id="cust-chip"></div>

        <div class="cart-sec">{{ __('How will they pay?') }}</div>
        <div class="mode-seg" role="tablist">
          <button type="button" class="on" data-mode="sale"><i class="fa fa-money"></i><span>{{ __('Pay now') }}<small>{{ __('Cash, M-Pesa, card') }}</small></span></button>
          <button type="button" data-mode="invoice" id="mode-inv"><i class="fa fa-file-text-o"></i><span>{{ __('Invoice') }}<small id="inv-sub">{{ __('Choose a customer first') }}</small></span></button>
        </div>

        <div id="pane-sale">
          <div class="meth" id="meth">@foreach(\App\Models\SalePayment::METHODS as $k => $l)<button type="button" data-m="{{ $k }}" class="{{ $k === 'cash' ? 'on' : '' }}">{{ __($l) }}</button>@endforeach</div>
          <label class="recv-lbl" for="recv">{{ __('Amount received') }}</label>
          <div class="recv"><span>{{ $station->tenant->currency ?? 'TSh' }}</span><input type="number" inputmode="decimal" min="0" step="any" id="recv" placeholder="0"></div>
          <div class="quick" id="quick"></div>
          <input class="form-control mt-2 d-none" id="ref" placeholder="{{ __('Reference (e.g. M-Pesa code)') }}" maxlength="60">
          <div id="payments"></div>
          <button type="button" class="btn btn-link btn-sm p-0 mt-2" id="add-pay">+ {{ __('Split payment') }}</button>
          <div class="change-card" id="change-card"><span id="change-lbl">{{ __('Change') }}</span><b id="change">0</b></div>
        </div>

        <div id="pane-invoice" class="d-none">
          <div class="inv-note"><i class="fa fa-info-circle"></i> <span id="inv-note"></span></div>
          <div class="row g-2 mt-1">
            <div class="col-6"><label class="form-label small text-muted mb-1">{{ __('Due date (optional)') }}</label><input class="form-control" type="date" id="due" min="{{ now()->toDateString() }}"></div>
            <div class="col-6"><label class="form-label small text-muted mb-1">{{ __('Notes') }}</label><input class="form-control" id="inv-notes" maxlength="500" placeholder="{{ __('e.g. Order for Saturday') }}"></div>
          </div>
        </div>

        <div class="alert alert-danger mt-3 mb-0 d-none" id="error"></div>
        <button class="btn btn-primary btn-lg w-100 mt-3 pay-btn" id="pay"><span id="pay-lbl">{{ __('Complete sale') }}</span> <b id="pay-amt"></b></button>
      </div>
    </div>
  </div>
</div>
<button class="btn btn-primary cart-toggle" id="open-cart"><span>{{ __('Cart') }} (<b id="count">0</b>)</span><b id="total-mini">0</b></button>

<div class="modal fade" id="done" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content text-center p-4">
  <i class="fa fa-check-circle fa-3x text-success mb-2"></i>
  <h4 id="done-title"></h4>
  <p class="fs-5 mb-1" id="done-line"></p>
  <div class="d-flex gap-2 justify-content-center mt-3">
    <a class="btn btn-outline-primary" id="done-receipt" target="_blank"></a>
    <button class="btn btn-primary" data-bs-dismiss="modal">{{ __('New sale') }}</button>
  </div>
</div></div></div>
@endsection
@push('page-scripts')
@php $posText = [
    'all' => __('All'), 'disc' => __('Discount'), 'sold' => __('Sale :ref saved'), 'net' => __('Network error. Check the connection and try again.'),
    'over' => __('Discount is above your limit.'), 'rm' => __('Remove'), 'change' => __('Change'), 'short' => __('Still to pay'), 'exact' => __('Exact'),
    'complete' => __('Complete sale'), 'proforma' => __('Create proforma'), 'pfDone' => __('Proforma :ref created'), 'pfLine' => __('For :name · :amount'),
    'open' => __('Open to print or send'), 'receipt' => __('Print receipt'), 'owes' => __('Owes :amount'), 'clear' => __('No debt'), 'limit' => __('limit :amount'),
    'invNote' => __(':name gets a proforma invoice. Send it to them; when they agree, open it and press Confirm. Only then do the goods leave the station and the debt is added.'),
    'invFor' => __('Proforma for :name'), 'pickCust' => __('Choose a customer first'), 'statement' => __('Statement'),
  ]; @endphp
@php $methodNames = collect(\App\Models\SalePayment::METHODS)->map(fn ($l) => __($l)); @endphp
<script>
(function () {
  var items = @json($items), customers = @json($customers->keyBy('id')), methods = @json($methodNames), maxDisc = {{ (float) $maxDiscount }};
  var cur = @json(auth()->user()->tenant->currency), fmt = new Intl.NumberFormat();
  var money = function (v) { return cur + ' ' + fmt.format(Math.round(v)); };
  var t = @json($posText);
  var custUrl = @json(route('customers.show', '__id__'));
  var cart = {}, cat = '', q = '', mode = 'sale', method = 'cash', recvTouched = false;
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
      var pic = i.image ? '<img src="' + i.image + '" alt="">' : escapeHtml(i.name.charAt(0));
      return '<button type="button" class="pos-item' + (cart[i.id] ? ' picked' : '') + '" data-id="' + i.id + '"><div class="pic">' + pic + '</div>' + inCart + '<span class="s">' + fmt.format(i.stock) + '</span><div class="b"><div class="n">' + escapeHtml(i.name) + '</div><div class="p">' + money(i.price) + '</div></div></button>';
    }).join('');
  }
  function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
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
  function extras() {
    return Array.from($('payments').querySelectorAll('.pay-row')).map(function (r) { return { method: r.querySelector('.pm').value, amount: parseFloat(r.querySelector('.pa').value) || 0, reference: r.querySelector('.pr').value || null }; });
  }
  function quickCash(total) {
    if (method !== 'cash' || total <= 0) return '';
    var notes = [total], steps = [500, 1000, 2000, 5000, 10000, 20000, 50000];
    steps.forEach(function (s) { var v = Math.ceil(total / s) * s; if (v > total && notes.indexOf(v) < 0) notes.push(v); });
    return notes.sort(function (a, b) { return a - b; }).slice(0, 5).map(function (v, i) { return '<button type="button" data-v="' + v + '">' + (i === 0 ? t.exact : fmt.format(v)) + '</button>'; }).join('');
  }
  function customerChip() {
    var c = customers[$('customer').value], chip = $('cust-chip');
    $('mode-inv').disabled = !c;
    $('inv-sub').textContent = c ? t.invFor.replace(':name', c.name) : t.pickCust;
    if (!c && mode === 'invoice') setMode('sale');
    if (!c) { chip.classList.add('d-none'); return; }
    var owes = c.owes > 0.005;
    chip.className = 'cust-chip' + (owes ? ' owes' : '');
    chip.innerHTML = '<span>' + (owes ? t.owes.replace(':amount', money(c.owes)) : t.clear) + (c.limit > 0 ? ' · ' + t.limit.replace(':amount', money(c.limit)) : '') + '</span><a href="' + custUrl.replace('__id__', c.id) + '" target="_blank">' + t.statement + ' →</a>';
    $('inv-note').textContent = t.invNote.replace(':name', c.name);
  }
  function setMode(m) {
    mode = m;
    document.querySelectorAll('.mode-seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.mode === m); });
    $('pane-sale').classList.toggle('d-none', m !== 'sale');
    $('pane-invoice').classList.toggle('d-none', m !== 'invoice');
    render();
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

    var other = extras().reduce(function (s, p) { return s + p.amount; }, 0);
    if (!recvTouched) $('recv').value = Math.max(0, tt.total - other) || '';
    $('quick').innerHTML = quickCash(Math.max(0, tt.total - other));
    $('ref').classList.toggle('d-none', method === 'cash');
    var paid = (parseFloat($('recv').value) || 0) + other, diff = Math.round((paid - tt.total) * 100) / 100;
    $('change-card').className = 'change-card' + (diff < 0 ? ' short' : diff === 0 ? ' even' : '');
    $('change-lbl').textContent = diff < 0 ? t.short : t.change;
    $('change').textContent = money(Math.abs(diff));

    $('pay-lbl').textContent = mode === 'invoice' ? t.proforma : t.complete;
    $('pay-amt').textContent = money(tt.total);
    var over = tt.sub > 0 && (tt.ld + tt.od) / tt.sub * 100 > maxDisc + 0.01;
    showError(over ? t.over : '');
    grid();
  }
  function showError(msg) { $('error').textContent = msg; $('error').classList.toggle('d-none', !msg); }
  function payRow(m) {
    var div = document.createElement('div');
    div.className = 'pay-row input-group mt-2';
    div.innerHTML = '<select class="form-select no-s2 pm" style="max-width:130px">' + Object.keys(methods).map(function (k) { return '<option value="' + k + '"' + (k === m ? ' selected' : '') + '>' + methods[k] + '</option>'; }).join('') + '</select><input class="form-control pa" type="number" min="0" step="any" placeholder="0"><input class="form-control pr" placeholder="Ref" style="max-width:90px"><button class="btn btn-light rm" type="button">&times;</button>';
    $('payments').appendChild(div);
  }
  function reset() {
    cart = {}; $('odisc').value = 0; $('recv').value = ''; $('ref').value = ''; $('due').value = ''; $('inv-notes').value = '';
    recvTouched = false; $('payments').innerHTML = ''; $('customer').value = ''; window.s2refresh && s2refresh($('customer'));
    customerChip(); setMode('sale');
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
  $('customer').addEventListener('change', function () { customerChip(); render(); });
  document.addEventListener('quickadd:created', function (e) { if (e.detail.type === 'customer') { customers[e.detail.item.id] = { id: e.detail.item.id, name: e.detail.item.name, owes: 0, limit: 0 }; setTimeout(function () { customerChip(); render(); }, 0); } });
  document.querySelector('.mode-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && !b.disabled) setMode(b.dataset.mode); });
  $('meth').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    method = b.dataset.m; this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
    render();
  });
  $('recv').addEventListener('input', function () { recvTouched = this.value !== ''; render(); });
  $('quick').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { $('recv').value = b.dataset.v; recvTouched = true; render(); } });
  $('payments').addEventListener('input', render);
  $('payments').addEventListener('click', function (e) { if (e.target.classList.contains('rm')) { e.target.closest('.pay-row').remove(); render(); } });
  $('add-pay').addEventListener('click', function () { payRow(method === 'cash' ? 'mpesa' : 'cash'); render(); });
  $('clear').addEventListener('click', function () { cart = {}; $('odisc').value = 0; recvTouched = false; render(); });
  $('open-cart').addEventListener('click', function () { $('cart').classList.add('open'); });
  $('close-cart').addEventListener('click', function () { $('cart').classList.remove('open'); });

  $('pay').addEventListener('click', function () {
    var tt = totals(), btn = this;
    var body = {
      mode: mode, customer_id: $('customer').value || null, order_discount: tt.od,
      items: Object.keys(cart).map(function (id) { return { product_id: +id, qty: cart[id].qty, discount: cart[id].disc || 0 }; })
    };
    if (mode === 'invoice') { body.due_date = $('due').value || null; body.notes = $('inv-notes').value || null; }
    else { body.payments = [{ method: method, amount: parseFloat($('recv').value) || 0, reference: $('ref').value || null }].concat(extras()); }
    btn.disabled = true; showError('');
    fetch(@json(route('pos.store', $station)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok) { showError(res.j.errors ? Object.values(res.j.errors).flat().join(' ') : (res.j.message || 'Error')); return; }
        if (res.j.mode === 'invoice') {
          $('done-title').textContent = t.pfDone.replace(':ref', res.j.reference);
          $('done-line').textContent = t.pfLine.replace(':name', res.j.customer).replace(':amount', money(res.j.total));
          $('done-receipt').textContent = t.open; $('done-receipt').href = res.j.invoice_url;
        } else {
          Object.keys(cart).forEach(function (id) { var it = find(id); it.stock = +(it.stock - cart[id].qty).toFixed(3); });
          items = items.filter(function (i) { return i.stock > 0; });
          $('done-title').textContent = t.sold.replace(':ref', res.j.reference);
          $('done-line').innerHTML = escapeHtml(t.change) + ': <b>' + money(res.j.change) + '</b>';
          $('done-receipt').textContent = t.receipt; $('done-receipt').href = res.j.receipt_url;
        }
        $('cart').classList.remove('open');
        reset(); cats();
        new bootstrap.Modal($('done')).show();
      })
      .catch(function () { btn.disabled = false; showError(t.net); });
  });

  customerChip(); cats(); render();
})();
</script>
@endpush
