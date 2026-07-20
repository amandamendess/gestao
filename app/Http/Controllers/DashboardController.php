<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $summary = [
            'customers' => $this->metric('Clientes', 'customers', fn () => Customer::query()->count()),
            'suppliers' => $this->metric('Fornecedores', 'suppliers', fn () => Supplier::query()->count()),
            'products' => $this->metric('Produtos', 'products', fn () => Product::query()->count()),
            'products_active' => $this->metric('Produtos ativos', 'products', fn () => Product::query()->where('status', true)->count()),
            'products_inactive' => $this->metric('Produtos inativos', 'products', fn () => Product::query()->where('status', false)->count()),
            'users' => $this->metric('Usuarios', 'users', fn () => User::query()->count()),
            'sales' => $this->missingMetric('Vendas'),
            'sales_total' => $this->missingMetric('Valor total de vendas'),
            'low_stock' => $this->lowStockMetric(),
            'accounts_receivable' => $this->missingMetric('Contas a receber'),
            'accounts_payable' => $this->missingMetric('Contas a pagar'),
        ];

        return response()->json([
            'status' => 'ok',
            'data' => [
                'summary' => $summary,
                'recent_activities' => [],
            ],
        ]);
    }

    private function metric(string $label, string $table, Closure $query): array
    {
        if (! Schema::hasTable($table)) {
            return $this->missingMetric($label);
        }

        return [
            'label' => $label,
            'available' => true,
            'value' => $query(),
        ];
    }

    private function lowStockMetric(): array
    {
        return $this->missingMetric('Estoque baixo');
    }

    private function missingMetric(string $label): array
    {
        return [
            'label' => $label,
            'available' => false,
            'value' => null,
        ];
    }
}
