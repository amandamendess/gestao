<?php

namespace Tests\Feature;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StockTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create([
            'usu_name' => 'Usuário Estoque ' . uniqid(),
            'usu_email' => 'stock_' . uniqid() . '@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);
    }

    private function makeCategory(): ProductCategory
    {
        return ProductCategory::factory()->create([
            'name' => 'Categoria estoque ' . uniqid(),
            'status' => true,
        ]);
    }

    private function makeUnit(bool $allowsDecimal): MeasurementUnit
    {
        return MeasurementUnit::factory()->create([
            'name' => 'Unidade estoque ' . uniqid(),
            'abbreviation' => strtoupper(substr(uniqid(), -3)),
            'allows_decimal' => $allowsDecimal,
            'status' => true,
        ]);
    }

    private function makeProduct(bool $allowsDecimal = true): Product
    {
        $category = $this->makeCategory();
        $unit = $this->makeUnit($allowsDecimal);

        return Product::factory()->create([
            'name' => 'Produto estoque ' . uniqid(),
            'sku' => 'EST-' . strtoupper(substr(uniqid(), -5)),
            'product_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'minimum_stock' => $allowsDecimal ? 2.500 : 2,
            'status' => true,
        ]);
    }

    public function test_guest_cannot_access_stock_routes(): void
    {
        $this->getJson('/api/stock')->assertStatus(401);
        $this->getJson('/api/stock/movements')->assertStatus(401);
        $this->postJson('/api/stock/entries', [])->assertStatus(401);
    }

    public function test_authenticated_user_can_view_stock_overview(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        ProductStock::query()->updateOrCreate(['product_id' => $product->getKey()], ['quantity' => 5]);

        $this->actingAs($user)
            ->getJson('/api/stock')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_new_product_has_zero_stock_record(): void
    {
        $product = $this->makeProduct();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '0.000',
        ]);
    }

    public function test_stock_initialize_command_creates_missing_stock_rows_without_overwrite(): void
    {
        $productA = $this->makeProduct();
        $productB = $this->makeProduct();

        ProductStock::query()->where('product_id', $productA->getKey())->delete();
        ProductStock::query()->updateOrCreate(['product_id' => $productB->getKey()], ['quantity' => 9]);

        $this->artisan('stock:initialize')->assertSuccessful();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $productA->getKey(),
            'quantity' => '0.000',
        ]);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $productB->getKey(),
            'quantity' => '9.000',
        ]);
    }

    public function test_entry_increases_stock_and_records_authenticated_user(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);

        $response = $this->actingAs($user)->postJson('/api/stock/entries', [
            'product_id' => $product->getKey(),
            'quantity' => '10,500',
            'unit_cost' => '5,20',
            'reason' => 'Compra',
            'notes' => 'Entrada inicial',
            'created_by' => 999,
        ]);

        $response->assertStatus(201)->assertJsonPath('movement.type', 'entry');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '10.500',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->getKey(),
            'type' => 'entry',
            'previous_stock' => '0.000',
            'new_stock' => '10.500',
            'created_by' => $user->usu_cod,
        ]);
    }

    public function test_exit_reduces_stock_and_rejects_negative_balance(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);
        ProductStock::query()->where('product_id', $product->getKey())->update(['quantity' => '7.000']);

        $this->actingAs($user)->postJson('/api/stock/exits', [
            'product_id' => $product->getKey(),
            'quantity' => '3',
            'reason' => 'Consumo interno',
        ])->assertStatus(201);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '4.000',
        ]);

        $this->actingAs($user)->postJson('/api/stock/exits', [
            'product_id' => $product->getKey(),
            'quantity' => '10',
            'reason' => 'Consumo interno',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '4.000',
        ]);
    }

    public function test_adjustment_updates_stock_and_supports_same_value(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);
        ProductStock::query()->where('product_id', $product->getKey())->update(['quantity' => '7.000']);

        $this->actingAs($user)->postJson('/api/stock/adjustments', [
            'product_id' => $product->getKey(),
            'new_stock' => '12',
            'reason' => 'Contagem de inventário',
        ])->assertStatus(201)->assertJsonPath('difference', '5.000');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '12.000',
        ]);

        $this->actingAs($user)->postJson('/api/stock/adjustments', [
            'product_id' => $product->getKey(),
            'new_stock' => '12',
            'reason' => 'Correção de cadastro',
        ])->assertStatus(201)
            ->assertJsonPath('difference', '0.000');
    }

    public function test_adjustment_requires_reason_and_non_negative_new_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/stock/adjustments', [
            'product_id' => $product->getKey(),
            'new_stock' => '-1',
            'reason' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['new_stock', 'reason']);
    }

    public function test_integer_unit_rejects_decimal_and_decimal_unit_accepts(): void
    {
        $user = $this->makeUser();
        $integerProduct = $this->makeProduct(false);
        $decimalProduct = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/stock/entries', [
            'product_id' => $integerProduct->getKey(),
            'quantity' => '1,5',
            'reason' => 'Compra',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->actingAs($user)->postJson('/api/stock/entries', [
            'product_id' => $decimalProduct->getKey(),
            'quantity' => '1,5',
            'reason' => 'Compra',
        ])->assertStatus(201);
    }

    public function test_stock_movements_cannot_be_updated_or_deleted_by_route(): void
    {
        $user = $this->makeUser();
        $movement = StockMovement::factory()->create();

        $this->actingAs($user)->patchJson('/api/stock/movements/' . $movement->id, [
            'reason' => 'Alteração indevida',
        ])->assertStatus(405);

        $this->actingAs($user)->deleteJson('/api/stock/movements/' . $movement->id)
            ->assertStatus(405);
    }

    public function test_stock_search_filters_pagination_and_safe_sort_work(): void
    {
        $user = $this->makeUser();
        $productA = $this->makeProduct(true);
        $productB = $this->makeProduct(true);

        $productA->update(['name' => 'Café torrado 500 g', 'sku' => 'CAF-500G']);
        $productB->update(['name' => 'Açúcar', 'sku' => 'ACU-1KG']);

        ProductStock::query()->where('product_id', $productA->getKey())->update(['quantity' => '1.000']);
        ProductStock::query()->where('product_id', $productB->getKey())->update(['quantity' => '0.000']);

        $this->actingAs($user)->postJson('/api/stock/entries', [
            'product_id' => $productA->getKey(),
            'quantity' => '2',
            'reason' => 'Compra',
        ])->assertStatus(201);

        $this->actingAs($user)->postJson('/api/stock/exits', [
            'product_id' => $productA->getKey(),
            'quantity' => '1',
            'reason' => 'Consumo interno',
        ])->assertStatus(201);

        $search = $this->actingAs($user)->getJson('/api/stock?search=CAF-500G');
        $search->assertStatus(200);
        $this->assertSame('CAF-500G', $search->json('data.0.product.sku'));

        $stockFilter = $this->actingAs($user)->getJson('/api/stock?stock_status=out_of_stock');
        $this->assertTrue(collect($stockFilter->json('data'))->every(fn ($item) => $item['stock_status'] === 'out_of_stock'));

        $movementsByProduct = $this->actingAs($user)->getJson('/api/stock/movements?product_id=' . $productA->getKey());
        $this->assertTrue(collect($movementsByProduct->json('data'))->every(fn ($item) => $item['product']['id'] === $productA->getKey()));

        $movementsByType = $this->actingAs($user)->getJson('/api/stock/movements?type=entry');
        $this->assertTrue(collect($movementsByType->json('data'))->every(fn ($item) => $item['type'] === 'entry'));

        $today = now()->toDateString();
        $movementsByDate = $this->actingAs($user)->getJson('/api/stock/movements?date_from=' . $today . '&date_to=' . $today);
        $movementsByDate->assertStatus(200);

        Product::factory()->count(20)->create();
        $this->artisan('stock:initialize')->assertSuccessful();

        $pagination = $this->actingAs($user)->getJson('/api/stock?per_page=10&page=1');
        $pagination->assertStatus(200);
        $this->assertCount(10, $pagination->json('data'));

        $this->actingAs($user)->getJson('/api/stock?sort_by=name;drop table users')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_deleted_product_cannot_receive_new_movement(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);
        $product->delete();

        $this->actingAs($user)->postJson('/api/stock/entries', [
            'product_id' => $product->getKey(),
            'quantity' => '1',
            'reason' => 'Compra',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_sequential_competing_exits_keep_balance_consistent(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);
        ProductStock::query()->where('product_id', $product->getKey())->update(['quantity' => '10.000']);

        $this->actingAs($user)->postJson('/api/stock/exits', [
            'product_id' => $product->getKey(),
            'quantity' => '7',
            'reason' => 'Consumo interno',
        ])->assertStatus(201);

        $this->actingAs($user)->postJson('/api/stock/exits', [
            'product_id' => $product->getKey(),
            'quantity' => '7',
            'reason' => 'Consumo interno',
        ])->assertStatus(422);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '3.000',
        ]);
    }

    public function test_dashboard_returns_stock_metrics_and_no_sensitive_data_in_stock_payload(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(true);

        ProductStock::query()->where('product_id', $product->getKey())->update(['quantity' => '0.000']);

        $dashboard = $this->actingAs($user)->getJson('/api/dashboard/summary');
        $dashboard->assertStatus(200)
            ->assertJsonPath('data.summary.out_of_stock.available', true)
            ->assertJsonPath('data.summary.low_stock.available', true);

        $stock = $this->actingAs($user)->getJson('/api/stock');
        $stock->assertStatus(200);

        $first = $stock->json('data.0');
        $this->assertArrayNotHasKey('created_by', $first ?? []);
        $this->assertArrayNotHasKey('updated_by', $first ?? []);
        $this->assertArrayNotHasKey('deleted_at', $first ?? []);
}

    }
