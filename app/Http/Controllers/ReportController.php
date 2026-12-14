<?php

namespace App\Http\Controllers;

use App\Models\BatchInput;
use App\Models\BatchOutput;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Station;
use App\Models\StationStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const TABS = ['sales' => 'Sales', 'pnl' => 'Profit & loss', 'products' => 'Products & profit', 'production' => 'Production', 'stock' => 'Stock', 'invoices' => 'Invoices'];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'sales';
        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->toDateString();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->toDateString();
        $stationId = $request->integer('station_id') ?: null;

        $data = $this->{$tab}($request->user()->tenant_id, $from, $to, $stationId);

        if ($request->query('export') === 'csv') {
            return $this->csv("$tab-$from-$to.csv", $data['table']);
        }

        return view('reports.index', compact('tab', 'from', 'to', 'stationId', 'data') + ['stations' => Station::orderBy('name')->get()]);
    }

    private function sales(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $sales = Sale::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->when($stationId, fn ($q) => $q->where('station_id', $stationId));
        $invoices = Invoice::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->when($stationId, fn ($q) => $q->where('station_id', $stationId));

        $byStation = (clone $sales)->selectRaw('station_id, COUNT(*) as n, SUM(total) as total, SUM(line_discount + order_discount) as discount, SUM(cost) as cost')->groupBy('station_id')->get()->keyBy('station_id');
        $invByStation = (clone $invoices)->selectRaw('station_id, COUNT(*) as n, SUM(total) as total, SUM(discount) as discount, SUM(cost) as cost')->groupBy('station_id')->get()->keyBy('station_id');
        $names = Station::pluck('name', 'id');

        $rows = [];
        foreach ($names as $id => $name) {
            $s = $byStation->get($id);
            $i = $invByStation->get($id);
            if (! $s && ! $i) {
                continue;
            }
            $revenue = (float) ($s->total ?? 0) + (float) ($i->total ?? 0);
            $cost = (float) ($s->cost ?? 0) + (float) ($i->cost ?? 0);
            $rows[] = [__('Station') => $name, __('POS sales') => (int) ($s->n ?? 0), __('POS amount') => (float) ($s->total ?? 0), __('Invoices') => (int) ($i->n ?? 0), __('Invoice amount') => (float) ($i->total ?? 0), __('Discounts') => (float) ($s->discount ?? 0) + (float) ($i->discount ?? 0), __('Cost') => round($cost, 2), __('Gross profit') => round($revenue - $cost, 2)];
        }

        $methods = SalePayment::query()->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.tenant_id', $tenantId)->whereDate('sales.date', '>=', $from)->whereDate('sales.date', '<=', $to)
            ->when($stationId, fn ($q) => $q->where('sales.station_id', $stationId))
            ->selectRaw('sale_payments.method, SUM(sale_payments.amount) as amount')->groupBy('sale_payments.method')->pluck('amount', 'method');
        $byUser = (clone $sales)->with('user')->selectRaw('user_id, COUNT(*) as n, SUM(total) as total')->groupBy('user_id')->get();
        $daily = (clone $sales)->selectRaw('date, SUM(total) as total')->groupBy('date')->orderBy('date')->pluck('total', 'date');

        return [
            'totals' => [
                'POS sales' => (float) (clone $sales)->sum('total'),
                'Invoiced' => (float) (clone $invoices)->sum('total'),
                'Discounts' => (float) (clone $sales)->sum(\DB::raw('line_discount + order_discount')) + (float) (clone $invoices)->sum('discount'),
                'Gross profit' => collect($rows)->sum(__('Gross profit')),
            ],
            'table' => $rows,
            'methods' => $methods,
            'byUser' => $byUser,
            'daily' => $daily,
        ];
    }

    /** Profit & loss: revenue - cost of goods sold = gross profit; minus running expenses = net profit. */
    private function pnl(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $range = fn ($q) => $q->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->when($stationId, fn ($w) => $w->where('station_id', $stationId));
        $pos = $range(Sale::query())->selectRaw('COALESCE(SUM(total), 0) as total, COALESCE(SUM(cost), 0) as cost')->first();
        $inv = $range(Invoice::query())->selectRaw('COALESCE(SUM(total), 0) as total, COALESCE(SUM(cost), 0) as cost')->first();
        $expenses = $range(Expense::query())->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->pluck('total', 'category')->map(fn ($v) => (float) $v);

        $revenue = (float) $pos->total + (float) $inv->total;
        $cogs = (float) $pos->cost + (float) $inv->cost;
        $gross = $revenue - $cogs;
        $spent = (float) $expenses->sum();
        $net = $gross - $spent;

        $line = fn ($item, $amount) => [__('Item') => $item, __('Amount') => round($amount, 2)];
        $table = [$line(__('POS sales'), (float) $pos->total), $line(__('Invoiced sales'), (float) $inv->total), $line(__('Total revenue'), $revenue), $line(__('Cost of goods sold'), -$cogs), $line(__('Gross profit'), $gross)];
        foreach ($expenses as $cat => $amount) {
            $table[] = $line(__(Expense::CATEGORIES[$cat] ?? $cat), -$amount);
        }
        $table[] = $line(__('Total expenses'), -$spent);
        $table[] = $line(__('Net profit'), $net);

        return [
            'totals' => ['Total revenue' => $revenue, 'Gross profit' => $gross, 'Expenses' => $spent, 'Net profit' => $net],
            'table' => $table,
            'pnl' => compact('pos', 'inv', 'revenue', 'cogs', 'gross', 'expenses', 'spent', 'net'),
        ];
    }

    private function products(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $pick = function (string $items, string $parent, string $fk) use ($tenantId, $from, $to, $stationId) {
            return \DB::table($items)->join($parent, "$parent.id", '=', "$items.$fk")
                ->where("$parent.tenant_id", $tenantId)->whereDate("$parent.date", '>=', $from)->whereDate("$parent.date", '<=', $to)
                ->when($stationId, fn ($q) => $q->where("$parent.station_id", $stationId))
                ->when($parent === 'invoices', fn ($q) => $q->whereNotIn('invoices.status', Invoice::DRAFT))
                ->selectRaw("$items.product_id, SUM($items.qty) as qty, SUM($items.total) as revenue, SUM($items.qty * $items.unit_cost) as cost")
                ->groupBy("$items.product_id")->get()->keyBy('product_id');
        };
        $pos = $pick('sale_items', 'sales', 'sale_id');
        $inv = $pick('invoice_items', 'invoices', 'invoice_id');
        $names = Product::pluck('name', 'id');

        $rows = [];
        foreach ($pos->keys()->merge($inv->keys())->unique() as $pid) {
            $qty = (float) ($pos[$pid]->qty ?? 0) + (float) ($inv[$pid]->qty ?? 0);
            $rev = (float) ($pos[$pid]->revenue ?? 0) + (float) ($inv[$pid]->revenue ?? 0);
            $cost = (float) ($pos[$pid]->cost ?? 0) + (float) ($inv[$pid]->cost ?? 0);
            $rows[] = [__('Product') => $names[$pid] ?? '#'.$pid, __('Qty sold') => $qty, __('Revenue') => round($rev, 2), __('Cost') => round($cost, 2), __('Gross profit') => round($rev - $cost, 2), __('Margin %') => $rev > 0 ? round(($rev - $cost) / $rev * 100, 1) : 0];
        }
        usort($rows, fn ($a, $b) => $b[__('Revenue')] <=> $a[__('Revenue')]);

        return ['table' => $rows];
    }

    private function production(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $outputs = BatchOutput::query()->join('production_batches', 'production_batches.id', '=', 'batch_outputs.production_batch_id')
            ->where('production_batches.tenant_id', $tenantId)->whereDate('production_batches.date', '>=', $from)->whereDate('production_batches.date', '<=', $to)
            ->selectRaw('batch_outputs.product_id, SUM(batch_outputs.qty) as qty, SUM(batch_outputs.waste_qty) as waste, SUM(batch_outputs.total_cost) as cost')->groupBy('batch_outputs.product_id')->get();
        $names = Product::pluck('name', 'id');
        $rows = $outputs->map(fn ($o) => [__('Product') => $names[$o->product_id] ?? '#', __('Produced') => (float) $o->qty, __('Waste') => (float) $o->waste, __('Material cost') => round((float) $o->cost, 2), __('Cost per piece') => $o->qty > 0 ? round($o->cost / $o->qty, 2) : 0])->values()->all();

        $materials = BatchInput::query()->join('production_batches', 'production_batches.id', '=', 'batch_inputs.production_batch_id')
            ->where('production_batches.tenant_id', $tenantId)->whereDate('production_batches.date', '>=', $from)->whereDate('production_batches.date', '<=', $to)
            ->selectRaw('batch_inputs.material_id, SUM(batch_inputs.qty) as qty, SUM(batch_inputs.expected_qty) as expected, SUM(batch_inputs.line_cost) as cost')->groupBy('batch_inputs.material_id')->get();
        $mats = Material::get()->keyBy('id');

        return [
            'table' => $rows,
            'materials' => $materials->map(fn ($m) => ['name' => $mats[$m->material_id]->name ?? '#', 'unit' => $mats[$m->material_id]->base_unit ?? '', 'qty' => (float) $m->qty, 'expected' => $m->expected !== null ? (float) $m->expected : null, 'cost' => (float) $m->cost]),
        ];
    }

    private function stock(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $rows = Product::where('is_active', true)->orderBy('name')->get()->map(function ($p) use ($stationId) {
            $stations = StationStock::where('product_id', $p->id)->when($stationId, fn ($q) => $q->where('station_id', $stationId))->sum('qty');

            return [__('Product') => $p->name, __('Kitchen') => (float) $p->kitchen_stock, __('Stations') => (float) $stations, __('Cost per piece') => round($p->avg_cost, 2), __('Stock value') => round(($p->kitchen_stock + $stations) * $p->avg_cost, 2)];
        })->all();

        return [
            'table' => $rows,
            'materials' => Material::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function invoices(int $tenantId, string $from, string $to, ?int $stationId): array
    {
        $open = Invoice::with('customer')->where('status', '!=', 'paid')->when($stationId, fn ($q) => $q->where('station_id', $stationId))->orderBy('due_date')->get();
        $bucket = function (Invoice $i) {
            $days = $i->daysOverdue();

            return $days === 0 ? 'Current' : ($days <= 30 ? '1-30 days' : ($days <= 60 ? '31-60 days' : '60+ days'));
        };
        $rows = $open->map(fn ($i) => [__('Invoice') => $i->reference, __('Customer') => $i->customer->name, __('Date') => $i->date->toDateString(), __('Due') => $i->due_date?->toDateString(), __('Total') => $i->total, __('Paid') => $i->paid, __('Balance') => $i->balance(), __('Age') => __($bucket($i))])->values()->all();

        return ['table' => $rows, 'aging' => $open->groupBy($bucket)->map(fn ($g) => $g->sum(fn ($i) => $i->balance()))];
    }

    private function csv(string $name, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($rows) {
                fputcsv($out, array_keys($rows[0]));
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row));
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
