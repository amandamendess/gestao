<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create([
            'usu_name' => 'Usuário Vendas ' . uniqid(),
            'usu_email' => 'sale_' . uniqid() . '@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);
    }

    private function makeCustomer(bool $active = true): Customer
    {
        return Customer::factory()->create([
            'name' => 'Cliente venda ' . uniqid(),
            'status' => $active,
        ]);
    }

    private function makeProduct(bool $allowsDecimal, string $stock = '20.000'): Product
    {
        $category = ProductCategory::factory()->create(['status' => true]);
        $unit = MeasurementUnit::factory()->create([
            'name' => 'Unidade venda ' . uniqid(),
            'abbreviation' => strtoupper(substr(uniqid(), -3)),
            'allows_decimal' => $allowsDecimal,
            'status' => true,
        ]);

        $product = Product::factory()->create([
            'name' => 'Produto venda ' . uniqid(),
            'sku' => 'VEN-' . strtoupper(substr(uniqid(), -5)),
            'product_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'status' => true,
            'sale_price' => '10.00',
        ]);

        ProductStock::query()->updateOrCreate([
            'product_id' => $product->getKey(),
        ], [
            'quantity' => $stock,
        ]);

        return $product;
    }

    private function draftPayload(int $customerId, int $productId, string $quantity = '2.000', string $unitPrice = '10.00'): array
    {
        return [
            'customer_id' => $customerId,
            'sale_date' => now()->toDateString(),
            'discount' => '0.00',
            'surcharge' => '0.00',
            'items' => [
                [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount' => '0.00',
                ],
            ],
            'payments' => [],
        ];
    }

    public function test_guest_cannot_access_sales_routes(): void
    {
        $this->getJson('/api/sales')->assertStatus(401);
        $this->postJson('/api/sales', [])->assertStatus(401);
    }

    public function test_authenticated_user_can_list_sales(): void
    {
        $user = $this->makeUser();
        Sale::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/sales')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_can_create_sale_draft(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true);

        $response = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey()));

        $response->assertStatus(201)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('result.status', 'draft');

        $this->assertDatabaseHas('sales', [
            'id' => $response->json('result.id'),
            'status' => 'draft',
            'created_by' => $user->usu_cod,
        ]);
    }

    public function test_customer_is_required_and_must_be_active(): void
    {
        $user = $this->makeUser();
        $inactive = $this->makeCustomer(false);
        $product = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/sales', $this->draftPayload(0, $product->getKey()))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id']);

        $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($inactive->id, $product->getKey()))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id']);
    }

    public function test_integer_unit_rejects_decimal_quantity(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(false);

        $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '1.500'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_decimal_unit_accepts_fractional_quantity(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '1.500'))
            ->assertStatus(201);
    }

    public function test_cannot_confirm_sale_without_items(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);

        $create = $this->actingAs($user)->postJson('/api/sales', [
            'customer_id' => $customer->id,
            'sale_date' => now()->toDateString(),
            'discount' => '0.00',
            'surcharge' => '0.00',
            'items' => [],
            'payments' => [],
        ]);

        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)
            ->postJson('/api/sales/' . $saleId . '/confirm')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_confirm_reduces_stock_and_creates_exit_movement_with_sale_source(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '4.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)
            ->postJson('/api/sales/' . $saleId . '/confirm')
            ->assertStatus(200)
            ->assertJsonPath('result.status', 'confirmed');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '6.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->getKey(),
            'type' => 'exit',
            'source_type' => Sale::class,
            'source_id' => $saleId,
        ]);
    }

    public function test_insufficient_stock_blocks_confirmation_and_keeps_sale_draft(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '2.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '4.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)
            ->postJson('/api/sales/' . $saleId . '/confirm')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseHas('sales', [
            'id' => $saleId,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '2.000',
        ]);
    }

    public function test_confirmed_sale_cannot_edit_items_but_draft_can(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '20.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey()));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)->putJson('/api/sales/' . $saleId, $this->draftPayload($customer->id, $product->getKey(), '3.000'))
            ->assertStatus(200);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->putJson('/api/sales/' . $saleId, $this->draftPayload($customer->id, $product->getKey(), '2.000'))
            ->assertStatus(422);
    }

    public function test_register_partial_and_full_payment_updates_sale_status(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '20.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '5.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/payments', [
            'payment_method' => 'cash',
            'amount' => '20.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(201)
            ->assertJsonPath('result.status', 'partially_paid');

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/payments', [
            'payment_method' => 'pix',
            'amount' => '30.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(201)
            ->assertJsonPath('result.status', 'paid');
    }

    public function test_payment_above_pending_is_rejected(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '20.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '1.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/payments', [
            'payment_method' => 'cash',
            'amount' => '11.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_cancel_requires_reason_and_returns_stock_with_compensatory_entry(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '4.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/cancel', [
            'reason' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/cancel', [
            'reason' => 'Cliente desistiu da compra',
        ])->assertStatus(200)
            ->assertJsonPath('result.status', 'cancelled');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '10.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->getKey(),
            'type' => 'entry',
            'source_type' => Sale::class,
            'source_id' => $saleId,
        ]);
    }

    public function test_paid_payments_are_preserved_when_sale_is_cancelled(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '2.000', '10.00'));
        $saleId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/payments', [
            'payment_method' => 'cash',
            'amount' => '20.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(201);

        $this->actingAs($user)->postJson('/api/sales/' . $saleId . '/cancel', [
            'reason' => 'Cancelamento após pagamento',
        ])->assertStatus(200);

        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $saleId,
            'status' => 'paid',
        ]);
    }

    public function test_sale_search_filter_and_pagination_work(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '200.000');

        $first = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '1.000', '10.00'));
        $saleId = (int) $first->json('result.id');

        Sale::factory()->count(20)->create();

        $number = Sale::query()->findOrFail($saleId)->number;

        $search = $this->actingAs($user)->getJson('/api/sales?search=' . urlencode($number));
        $search->assertStatus(200);
        $this->assertSame($number, $search->json('data.0.number'));

        $status = $this->actingAs($user)->getJson('/api/sales?status=draft');
        $status->assertStatus(200);
        $this->assertTrue(collect($status->json('data'))->every(fn ($item) => $item['status'] === 'draft'));

        $pagination = $this->actingAs($user)->getJson('/api/sales?per_page=10&page=1');
        $pagination->assertStatus(200);
        $this->assertCount(10, $pagination->json('data'));

        $this->actingAs($user)->getJson('/api/sales?sort_by=id;drop table users')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_sale_number_is_unique_and_generated_by_backend(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true);

        $first = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey()));
        $second = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey()));

        $firstNumber = $first->json('result.number');
        $secondNumber = $second->json('result.number');

        $this->assertNotEquals($firstNumber, $secondNumber);
        $this->assertStringStartsWith('VEN-' . now()->year, $firstNumber);
    }

    public function test_sequential_competing_confirmations_do_not_make_stock_negative(): void
    {
        $user = $this->makeUser();
        $customer = $this->makeCustomer(true);
        $product = $this->makeProduct(true, '5.000');

        $saleA = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '4.000'));
        $saleB = $this->actingAs($user)->postJson('/api/sales', $this->draftPayload($customer->id, $product->getKey(), '4.000'));

        $saleAId = (int) $saleA->json('result.id');
        $saleBId = (int) $saleB->json('result.id');

        $this->actingAs($user)->postJson('/api/sales/' . $saleAId . '/confirm')->assertStatus(200);
        $this->actingAs($user)->postJson('/api/sales/' . $saleBId . '/confirm')->assertStatus(422);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '1.000',
        ]);

        $this->assertEquals(1, StockMovement::query()->where('source_type', Sale::class)->where('source_id', $saleAId)->where('type', 'exit')->count());
    }
}
