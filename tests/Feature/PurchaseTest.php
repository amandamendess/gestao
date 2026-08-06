<?php

namespace Tests\Feature;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create([
            'usu_name' => 'Usuário Compras ' . uniqid(),
            'usu_email' => 'purchase_' . uniqid() . '@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);
    }

    private function makeSupplier(bool $active = true): Supplier
    {
        return Supplier::factory()->create([
            'name' => 'Fornecedor compra ' . uniqid(),
            'status' => $active,
        ]);
    }

    private function makeProduct(bool $allowsDecimal, string $stock = '20.000'): Product
    {
        $category = ProductCategory::factory()->create(['status' => true]);
        $unit = MeasurementUnit::factory()->create([
            'name' => 'Unidade compra ' . uniqid(),
            'abbreviation' => strtoupper(substr(uniqid(), -3)),
            'allows_decimal' => $allowsDecimal,
            'status' => true,
        ]);

        $product = Product::factory()->create([
            'name' => 'Produto compra ' . uniqid(),
            'sku' => 'COM-' . strtoupper(substr(uniqid(), -5)),
            'product_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'status' => true,
            'cost_price' => '9.50',
        ]);

        ProductStock::query()->updateOrCreate([
            'product_id' => $product->getKey(),
        ], [
            'quantity' => $stock,
        ]);

        return $product;
    }

    private function draftPayload(int $supplierId, int $productId, string $quantity = '2.000', string $unitCost = '10.00'): array
    {
        return [
            'supplier_id' => $supplierId,
            'purchase_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(2)->toDateString(),
            'discount' => '0.00',
            'surcharge' => '0.00',
            'freight' => '0.00',
            'items' => [
                [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'discount' => '0.00',
                ],
            ],
            'payments' => [],
        ];
    }

    public function test_guest_cannot_access_purchase_routes(): void
    {
        $this->getJson('/api/purchases')->assertStatus(401);
        $this->postJson('/api/purchases', [])->assertStatus(401);
    }

    public function test_authenticated_user_can_list_purchases(): void
    {
        $user = $this->makeUser();
        Purchase::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/purchases')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_can_create_purchase_draft(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true);

        $response = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey()));

        $response->assertStatus(201)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('result.status', 'draft');
    }

    public function test_supplier_is_required_and_must_be_active(): void
    {
        $user = $this->makeUser();
        $inactive = $this->makeSupplier(false);
        $product = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload(0, $product->getKey()))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['supplier_id']);

        $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($inactive->id, $product->getKey()))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['supplier_id']);
    }

    public function test_integer_unit_rejects_decimal_quantity(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(false);

        $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '1.500'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_decimal_unit_accepts_fractional_quantity(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true);

        $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '1.500'))
            ->assertStatus(201);
    }

    public function test_cannot_confirm_purchase_without_items(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);

        $create = $this->actingAs($user)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'discount' => '0.00',
            'surcharge' => '0.00',
            'freight' => '0.00',
            'items' => [],
            'payments' => [],
        ]);

        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)
            ->postJson('/api/purchases/' . $purchaseId . '/confirm')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_confirm_does_not_change_stock(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '4.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)
            ->postJson('/api/purchases/' . $purchaseId . '/confirm')
            ->assertStatus(200)
            ->assertJsonPath('result.status', 'ordered');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '10.000',
        ]);
    }

    public function test_receive_increases_stock_and_creates_entry_movement_with_purchase_source(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '4.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);
        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/receive', [])->assertStatus(200)->assertJsonPath('result.status', 'received');

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '14.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->getKey(),
            'type' => StockMovement::TYPE_ENTRY,
            'source_type' => Purchase::class,
            'source_id' => $purchaseId,
        ]);
    }

    public function test_received_purchase_cannot_receive_again(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '2.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);
        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/receive', [])->assertStatus(200);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/receive', [])
            ->assertStatus(422);
    }

    public function test_partial_receive_only_moves_requested_quantity_and_updates_status(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '10.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');
        $itemId = (int) $create->json('result.items.0.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/receive', [
            'items' => [
                [
                    'purchase_item_id' => $itemId,
                    'receive_quantity' => '4.000',
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('result.status', 'partially_received');

        $this->assertDatabaseHas('purchase_items', [
            'id' => $itemId,
            'received_quantity' => '4.000',
        ]);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->getKey(),
            'quantity' => '14.000',
        ]);
    }

    public function test_cancel_requires_reason_and_received_purchase_cannot_be_cancelled(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '2.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/cancel', [
            'reason' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['reason']);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);
        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/receive', [])->assertStatus(200);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/cancel', [
            'reason' => 'Tentativa de cancelamento',
        ])->assertStatus(422);
    }

    public function test_payment_partial_and_full_updates_payment_status(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '5.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/payments', [
            'payment_method' => 'cash',
            'amount' => '20.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(201)->assertJsonPath('result.payment_status', 'partially_paid');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/payments', [
            'payment_method' => 'pix',
            'amount' => '30.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(201)->assertJsonPath('result.payment_status', 'paid');
    }

    public function test_payment_above_pending_is_rejected(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '10.000');

        $create = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '1.000', '10.00'));
        $purchaseId = (int) $create->json('result.id');

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/confirm')->assertStatus(200);

        $this->actingAs($user)->postJson('/api/purchases/' . $purchaseId . '/payments', [
            'payment_method' => 'cash',
            'amount' => '11.00',
            'paid_at' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_search_filters_and_pagination_work(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true, '100.000');

        $first = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey(), '1.000', '10.00'));
        $purchaseId = (int) $first->json('result.id');

        Purchase::factory()->count(20)->create();

        $number = Purchase::query()->findOrFail($purchaseId)->number;

        $search = $this->actingAs($user)->getJson('/api/purchases?search=' . urlencode($number));
        $search->assertStatus(200);
        $this->assertSame($number, $search->json('data.0.number'));

        $status = $this->actingAs($user)->getJson('/api/purchases?status=draft');
        $status->assertStatus(200);

        $pagination = $this->actingAs($user)->getJson('/api/purchases?per_page=10&page=1');
        $pagination->assertStatus(200);
        $this->assertCount(10, $pagination->json('data'));
    }

    public function test_purchase_number_is_generated_by_backend_and_unique(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true);

        $first = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey()));
        $second = $this->actingAs($user)->postJson('/api/purchases', $this->draftPayload($supplier->id, $product->getKey()));

        $firstNumber = $first->json('result.number');
        $secondNumber = $second->json('result.number');

        $this->assertNotEquals($firstNumber, $secondNumber);
        $this->assertStringStartsWith('COM-' . now()->year, $firstNumber);
    }

    public function test_can_create_draft_with_freight_and_installments_when_sum_matches_total(): void
    {
        $user = $this->makeUser();
        $supplier = $this->makeSupplier(true);
        $product = $this->makeProduct(true);

        $payload = $this->draftPayload($supplier->id, $product->getKey(), '1.000', '100.00');
        $payload['freight'] = '20.00';
        $payload['payments'] = [
            [
                'payment_method' => 'bank_slip',
                'amount' => '60.00',
                'due_date' => now()->addDays(30)->toDateString(),
                'installment_number' => 1,
            ],
            [
                'payment_method' => 'bank_slip',
                'amount' => '60.00',
                'due_date' => now()->addDays(60)->toDateString(),
                'installment_number' => 2,
            ],
        ];

        $response = $this->actingAs($user)->postJson('/api/purchases', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('result.total', '120.00');
    }
}
