{{-- Credit at the station: needs $inv (DayClosingController::invoiceSummary) --}}
<style>
  .cr-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
  .cr-grid div { background: #f8f9fa; border-radius: 12px; padding: 12px 14px; }
  .cr-grid small { display: block; color: #6c757d; font-size: 12px; font-weight: 600; }
  .cr-grid b { font-size: 18px; font-variant-numeric: tabular-nums; }
  .cr-grid span { display: block; font-size: 12px; color: #6c757d; }
  .cr-grid .out { background: #fff4e5; }
  .cr-grid .out b { color: #b54708; }
</style>
<div class="cr-grid">
  <div><small>{{ __('Invoices made today') }}</small><b>{{ $inv['issued_count'] }}</b><span>{{ money($inv['issued_total']) }}</span></div>
  <div><small>{{ __('Not paid from today') }}</small><b class="{{ $inv['issued_unpaid'] > 0 ? 'text-danger' : '' }}">{{ money($inv['issued_unpaid']) }}</b></div>
  <div><small>{{ __('Collected on invoices today') }}</small><b class="text-success">{{ money($inv['collected']) }}</b><span>{{ __('in the payments above') }}</span></div>
  <div><small>{{ __('Proformas waiting') }}</small><b>{{ $inv['proforma_count'] }}</b><span>{{ money($inv['proforma_total']) }}</span></div>
  <div class="out"><small>{{ __('Money outside (all unpaid invoices)') }}</small><b>{{ money($inv['outstanding']) }}</b><span>{{ trans_choice(':count invoice|:count invoices', $inv['open_count']) }} · {{ trans_choice(':count customer|:count customers', $inv['customers_owing']) }}</span></div>
</div>
