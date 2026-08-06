<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Console\Command;

class InitializeProductStocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:initialize';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cria saldos de estoque ausentes para produtos já cadastrados.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $products = Product::query()
            ->select('prod_cod')
            ->whereNull('deleted_at')
            ->get();

        $created = 0;

        foreach ($products as $product) {
            $stock = ProductStock::query()->firstOrCreate(
                ['product_id' => $product->getKey()],
                ['quantity' => 0]
            );

            if ($stock->wasRecentlyCreated) {
                $created++;
            }
        }

        $this->info("Saldos criados: {$created}");
        $this->info('Processo concluído com sucesso.');

        return self::SUCCESS;
    }
}
