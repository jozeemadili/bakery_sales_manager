<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SalePayment;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Running costs: record, filter, edit and total them by category. */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->toDateString();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->toDateString();
        $category = array_key_exists((string) $request->query('category'), Expense::CATEGORIES) ? $request->query('category') : null;
        $stationId = $request->integer('station_id') ?: null;

        $query = Expense::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($stationId, fn ($q) => $q->where('station_id', $stationId))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('description', 'like', "%$t%")->orWhere('reference', 'like', "%$t%")));

        $byCategory = (clone $query)->selectRaw('category, SUM(amount) as total, COUNT(*) as n')->groupBy('category')->orderByDesc('total')->get();
        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $total = (float) $byCategory->sum('total');

        return view('expenses.index', [
            'expenses' => (clone $query)->with(['station', 'user'])->orderByDesc('date')->orderByDesc('id')->paginate(30)->withQueryString(),
            'byCategory' => $byCategory,
            'totals' => ['total' => $total, 'count' => (int) $byCategory->sum('n'), 'perDay' => $days > 0 ? $total / $days : 0],
            'from' => $from,
            'to' => $to,
            'stations' => Station::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Expense::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return back()->with('success', __('Expense saved.'));
    }

    public function edit(Expense $expense)
    {
        return view('expenses.edit', [
            'expense' => $expense,
            'stations' => Station::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('expenses.index')->with('success', __('Expense saved.'));
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', __('Expense deleted.'));
    }

    private function validated(Request $request): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:190'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'method' => ['required', Rule::in(array_keys(SalePayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:60'],
            'station_id' => ['nullable', Rule::exists('stations', 'id')->where('tenant_id', $tenantId)],
        ]);
    }
}
