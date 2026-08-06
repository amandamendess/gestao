<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\Sale;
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
            'users' => $this->metric('Usuários', 'users', fn () => User::query()->count()),
            'sales' => $this->salesCountMetric(),
            'sales_total' => $this->salesTotalMetric(),
            'sales_pending' => $this->salesPendingMetric(),
            'sales_avg_ticket' => $this->salesAverageTicketMetric(),
            'out_of_stock' => $this->outOfStockMetric(),
            'low_stock' => $this->lowStockMetric(),
            'accounts_receivable' => $this->missingMetric('Contas a receber'),
            'accounts_payable' => $this->missingMetric('Contas a pagar'),
            'purchases' => $this->purchasesCountMetric(),
            'purchases_total' => $this->purchasesTotalMetric(),
            'purchases_waiting_receipt' => $this->purchasesWaitingReceiptMetric(),
            'purchases_pending_payment' => $this->purchasesPendingPaymentMetric(),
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
        if (! Schema::hasTable('product_stocks') || ! Schema::hasTable('products')) {
            return $this->missingMetric('Estoque baixo');
        }

        $value = ProductStock::query()
            ->join('products', 'products.prod_cod', '=', 'product_stocks.product_id')
            ->whereNull('products.deleted_at')
            ->where('product_stocks.quantity', '>', 0)
            ->where('products.minimum_stock', '>', 0)
            ->whereColumn('product_stocks.quantity', '<=', 'products.minimum_stock')
            ->count();

        return [
            'label' => 'Estoque baixo',
            'available' => true,
            'value' => $value,
        ];
    }

    private function outOfStockMetric(): array
    {
        if (! Schema::hasTable('product_stocks') || ! Schema::hasTable('products')) {
            return $this->missingMetric('Produtos sem estoque');
        }

        $value = ProductStock::query()
            ->join('products', 'products.prod_cod', '=', 'product_stocks.product_id')
            ->whereNull('products.deleted_at')
            ->where('product_stocks.quantity', '<=', 0)
            ->count();

        return [
            'label' => 'Produtos sem estoque',
            'available' => true,
            'value' => $value,
        ];
    }

    private function salesCountMetric(): array
    {
        if (! Schema::hasTable('sales')) {
            return $this->missingMetric('Vendas do mês');
        }

        $value = Sale::query()
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year)
            ->where('status', '!=', SaleStatus::Cancelled->value)
            ->count();

        return [
            'label' => 'Vendas do mês',
            'available' => true,
            'value' => $value,
        ];
    }

    private function salesTotalMetric(): array
    {
        if (! Schema::hasTable('sales')) {
            return $this->missingMetric('Valor vendido no mês');
        }

        $value = (float) Sale::query()
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year)
            ->where('status', '!=', SaleStatus::Cancelled->value)
            ->sum('total');

        return [
            'label' => 'Valor vendido no mês',
            'available' => true,
            'value' => number_format($value, 2, '.', ''),
        ];
    }

    private function salesPendingMetric(): array
    {
        if (! Schema::hasTable('sales')) {
            return $this->missingMetric('Vendas pendentes de pagamento');
        }

        $value = Sale::query()
            ->whereIn('status', [SaleStatus::Confirmed->value, SaleStatus::PartiallyPaid->value])
            ->count();

        return [
            'label' => 'Vendas pendentes de pagamento',
            'available' => true,
            'value' => $value,
        ];
    }

    private function salesAverageTicketMetric(): array
    {
        if (! Schema::hasTable('sales')) {
            return $this->missingMetric('Ticket médio');
        }

        $query = Sale::query()
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year)
            ->where('status', '!=', SaleStatus::Cancelled->value);

        $count = (int) $query->count();
        $sum = (float) $query->sum('total');

        $ticket = $count > 0 ? $sum / $count : 0;

        return [
            'label' => 'Ticket médio',
            'available' => true,
            'value' => number_format($ticket, 2, '.', ''),
        ];
    }

    private function missingMetric(string $label): array
    {
        return [
            'label' => $label,
            'available' => false,
            'value' => null,
        ];
    }

    private function purchasesCountMetric(): array
    {
        if (! Schema::hasTable('purchases')) {
            return $this->missingMetric('Compras do mês');
        }

        $value = Purchase::query()
            ->whereMonth('purchase_date', now()->month)
            ->whereYear('purchase_date', now()->year)
            ->whereIn('status', ['ordered', 'partially_received', 'received'])
            ->count();

        return [
            'label' => 'Compras do mês',
            'available' => true,
            'value' => $value,
        ];
    }

    private function purchasesTotalMetric(): array
    {
        if (! Schema::hasTable('purchases')) {
            return $this->missingMetric('Valor comprado no mês');
        }

        $value = (float) Purchase::query()
            ->whereMonth('purchase_date', now()->month)
            ->whereYear('purchase_date', now()->year)
            ->whereIn('status', ['ordered', 'partially_received', 'received'])
            ->sum('total');

        return [
            'label' => 'Valor comprado no mês',
            'available' => true,
            'value' => number_format($value, 2, '.', ''),
        ];
    }

    private function purchasesWaitingReceiptMetric(): array
    {
        if (! Schema::hasTable('purchases')) {
            return $this->missingMetric('Compras aguardando recebimento');
        }

        $value = Purchase::query()
            ->whereIn('status', ['ordered', 'partially_received'])
            ->count();

        return [
            'label' => 'Compras aguardando recebimento',
            'available' => true,
            'value' => $value,
        ];
    }

    private function purchasesPendingPaymentMetric(): array
    {
        if (! Schema::hasTable('purchases')) {
            return $this->missingMetric('Compras com pagamento pendente');
        }

        $value = Purchase::query()
            ->whereIn('payment_status', ['pending', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->count();

        return [
            'label' => 'Compras com pagamento pendente',
            'available' => true,
            'value' => $value,
        ];
    }
}
