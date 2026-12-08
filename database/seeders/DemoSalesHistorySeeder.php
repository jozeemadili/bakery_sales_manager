<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the DEMO bakery with 60 days of sample POS sales and credit invoices,
 * so the dashboard charts and reports have something to show.
 * Demo only: it writes sales history directly and does not move stock.
 *
 *   php artisan db:seed --class=DemoSalesHistorySeeder
 */
class DemoSalesHistorySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Refusing to add demo sales in production.');

            return;
        }

        $owner = User::where('email', 'owner@demo-bakery.test')->first();
        if (! $owner) {
            $this->command?->error('Run the main DatabaseSeeder first (demo bakery not found).');

            return;
        }
        auth()->setUser($owner);

        if (Sale::where('reference', 'like', 'DEMO-%')->exists()) {
            $this->command?->info('Demo sales history is already there.');

            return;
        }

        mt_srand(42); // same history every run
        $products = Product::where('is_active', true)->get();
        $stations = Station::where('is_active', true)->get();
        $customer = Customer::first();
        $methods = ['cash' => 46, 'mpesa' => 30, 'tigopesa' => 10, 'airtelmoney' => 7, 'halopesa' => 4, 'bank' => 3];
        $popularity = ['Maandazi' => 9, 'Chapati' => 7, 'Buns' => 6, 'Kachori' => 4, 'Kababu' => 3, 'Bread loaf' => 3];

        $pick = function (array $weights) {
            $r = mt_rand(1, array_sum($weights));
            foreach ($weights as $k => $w) {
                if (($r -= $w) <= 0) {
                    return $k;
                }
            }

            return array_key_first($weights);
        };

        DB::transaction(function () use ($products, $stations, $customer, $methods, $popularity, $pick, $owner) {
            $n = 0;
            for ($ago = 60; $ago >= 1; $ago--) {
                $date = now()->subDays($ago);
                $busy = in_array($date->dayOfWeek, [5, 6]) ? 1.35 : 1.0;   // Fri/Sat busier
                $trend = 1 + (60 - $ago) / 140;                             // slow growth
                foreach ($stations as $si => $station) {
                    $count = (int) round(mt_rand(9, 15) * $busy * $trend * ($si === 0 ? 1 : 0.55));
                    for ($s = 0; $s < $count; $s++) {
                        $lines = [];
                        foreach (range(1, mt_rand(1, 3)) as $_) {
                            $p = $products->firstWhere('name', $pick($popularity)) ?? $products->random();
                            $qty = $p->default_price >= 1000 ? mt_rand(1, 2) : mt_rand(2, 10);
                            $lines[$p->id] = ['product' => $p, 'qty' => ($lines[$p->id]['qty'] ?? 0) + $qty];
                        }
                        $subtotal = collect($lines)->sum(fn ($l) => $l['qty'] * $l['product']->default_price);
                        $discount = mt_rand(1, 12) === 1 ? round($subtotal * 0.05, -1) : 0;
                        $total = $subtotal - $discount;
                        $cost = round($total * mt_rand(52, 60) / 100);
                        $sale = Sale::create([
                            'reference' => 'DEMO-'.str_pad(++$n, 5, '0', STR_PAD_LEFT), 'station_id' => $station->id, 'user_id' => $owner->id,
                            'date' => $date->toDateString(), 'subtotal' => $subtotal, 'order_discount' => $discount,
                            'total' => $total, 'paid' => $total, 'change' => 0, 'cost' => $cost,
                        ]);
                        foreach ($lines as $l) {
                            $lt = $l['qty'] * $l['product']->default_price;
                            $sale->items()->create(['product_id' => $l['product']->id, 'qty' => $l['qty'], 'price' => $l['product']->default_price,
                                'total' => $lt, 'unit_cost' => round($l['product']->default_price * 0.56, 2)]);
                        }
                        $sale->payments()->create(['method' => $pick($methods), 'amount' => $total]);
                    }
                }

                // A school canteen order on credit about twice a week.
                if ($customer && mt_rand(1, 7) <= 2) {
                    $p = $products->firstWhere('name', 'Maandazi') ?? $products->first();
                    $qty = mt_rand(8, 20) * 10;
                    $total = $qty * $p->default_price;
                    $paid = $ago > 14 ? $total : ($ago > 7 ? round($total / 2) : 0);
                    $inv = Invoice::create([
                        'reference' => 'DEMO-INV-'.$date->format('md'), 'station_id' => $stations->first()->id, 'customer_id' => $customer->id,
                        'user_id' => $owner->id, 'date' => $date->toDateString(), 'due_date' => $date->copy()->addDays(10)->toDateString(),
                        'subtotal' => $total, 'total' => $total, 'paid' => $paid, 'cost' => round($total * 0.55),
                        'status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                    ]);
                    $inv->items()->create(['product_id' => $p->id, 'qty' => $qty, 'price' => $p->default_price, 'total' => $total]);
                }
            }
            $this->command?->info("Added {$n} demo sales.");
        });

        auth()->forgetUser();
    }
}
