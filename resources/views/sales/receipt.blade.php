<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $sale->reference }}</title>
<style>
  body { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 13px; margin: 0; background: #f3f3f3; }
  .r { width: 76mm; max-width: 100%; margin: 12px auto; background: #fff; padding: 12px; box-sizing: border-box; }
  .c { text-align: center; } .row { display: flex; justify-content: space-between; gap: 8px; }
  hr { border: 0; border-top: 1px dashed #999; margin: 8px 0; } img { max-height: 56px; }
  .actions { text-align: center; margin: 10px; } .actions button, .actions a { font: inherit; padding: 8px 14px; margin: 0 4px; }
  @media print { body { background: #fff; } .r { margin: 0; width: 100%; } .actions { display: none; } }
</style>
</head>
<body>
<div class="r">
  <div class="c"><img src="{{ $tenant->logoUrl() }}" alt=""><br><b>{{ $tenant->name }}</b><br>{{ $sale->station->name }}@if($tenant->phone)<br>{{ $tenant->phone }}@endif</div>
  <hr>
  <div class="row"><span>{{ $sale->reference }}</span><span>{{ $sale->created_at->format('d/m/Y H:i') }}</span></div>
  <div>{{ __('Served by') }}: {{ $sale->user?->name }}</div>
  @if($sale->customer)<div>{{ __('Customer') }}: {{ $sale->customer->name }}</div>@endif
  <hr>
  @foreach($sale->items as $i)
    <div>{{ $i->product->name }}</div>
    <div class="row"><span>{{ qty($i->qty) }} × {{ number_format($i->price) }}</span><span>{{ number_format($i->qty * $i->price) }}</span></div>
    @if($i->discount > 0)<div class="row"><span>&nbsp; {{ __('Discount') }}</span><span>-{{ number_format($i->discount) }}</span></div>@endif
  @endforeach
  <hr>
  <div class="row"><span>{{ __('Subtotal') }}</span><span>{{ number_format($sale->subtotal) }}</span></div>
  @if($sale->line_discount + $sale->order_discount > 0)<div class="row"><span>{{ __('Discount') }}</span><span>-{{ number_format($sale->line_discount + $sale->order_discount) }}</span></div>@endif
  <div class="row" style="font-size:16px"><b>{{ __('Total') }}</b><b>{{ money($sale->total) }}</b></div>
  @foreach($sale->payments as $p)<div class="row"><span>{{ __(\App\Models\SalePayment::METHODS[$p->method] ?? $p->method) }} {{ $p->reference }}</span><span>{{ number_format($p->amount) }}</span></div>@endforeach
  @if($sale->change > 0)<div class="row"><span>{{ __('Change') }}</span><span>{{ number_format($sale->change) }}</span></div>@endif
  <hr>
  <div class="c">{{ $tenant->receipt_footer ?: __('Thank you for buying from us!') }}</div>
</div>
<div class="actions"><button onclick="window.print()">{{ __('Print') }}</button>
  @if($w = $tenant->whatsappLink())<a href="https://wa.me/?text={{ rawurlencode($tenant->name.' '.$sale->reference.': '.money($sale->total)) }}" target="_blank">WhatsApp</a>@endif
</div>
</body>
</html>
