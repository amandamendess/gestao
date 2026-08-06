<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = Supplier::query()->where('status', true)->whereNull('deleted_at')->limit(5)->get();
        $products = Product::query()->where('status', true)->whereNull('deleted_at')->with('measurementUnit')->limit(20)->get();

        if ($suppliers->isEmpty() || $products->isEmpty()) {
            return;
        }

        foreach ($suppliers as $supplier) {
            $purchase = Purchase::factory()->create([
                'supplier_id' => $supplier->id,
            ]);

            $selectedProducts = $products->shuffle()->take(random_int(1, min(4, $products->count())));

            $subtotal = 0;

            foreach ($selectedProducts as $product) {
                $allowsDecimal = (bool) optional($product->measurementUnit)->allows_decimal;
                $quantity = $allowsDecimal
                    ? number_format(random_int(1000, 5000) / 1000, 3, '.', '')
                    : number_format((float) random_int(1, 5), 3, '.', '');

                $unitCost = number_format((float) ($product->cost_price ?? 1), 2, '.', '');
                $lineSubtotal = number_format((float) $quantity * (float) $unitCost, 2, '.', '');

                $purchase->items()->create([
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'measurement_unit' => $product->measurementUnit?->abbreviation,
                    'quantity' => $quantity,
                    'received_quantity' => '0.000',
                    'unit_cost' => $unitCost,
                    'discount' => '0.00',
                    'subtotal' => $lineSubtotal,
                    'total' => $lineSubtotal,
                ]);

                $subtotal += (float) $lineSubtotal;
            }

            $purchase->update([
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'total' => number_format($subtotal, 2, '.', ''),
            ]);
        }
    }
}
