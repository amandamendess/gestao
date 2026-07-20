<?php

namespace Tests\Feature;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create([
            'usu_name' => 'User ' . uniqid(),
            'usu_email' => 'user_' . uniqid() . '@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);
    }

    private function makeCategory(bool $active = true): ProductCategory
    {
        return ProductCategory::factory()->create([
            'name' => 'Categoria ' . uniqid(),
            'status' => $active,
        ]);
    }

    private function makeUnit(bool $active = true, bool $allowsDecimal = true): MeasurementUnit
    {
        return MeasurementUnit::factory()->create([
            'name' => 'Unidade ' . uniqid(),
            'abbreviation' => strtoupper(substr(uniqid(), -4)),
            'status' => $active,
            'allows_decimal' => $allowsDecimal,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        $category = $this->makeCategory();
        $unit = $this->makeUnit(true, true);

        return array_merge([
            'name' => 'Produto ' . uniqid(),
            'description' => 'Descrição de produto',
            'sku' => 'PRD-' . strtoupper(substr(uniqid(), -6)),
            'barcode' => fake()->numerify('###########'),
            'product_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'cost_price' => 10.5,
            'sale_price' => 15.9,
            'minimum_stock' => 2.5,
            'notes' => 'Observações de teste',
            'status' => true,
        ], $overrides);
    }

    public function test_guest_cannot_access_products_routes(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_list_products(): void
    {
        $user = $this->makeUser();
        Product::factory()->count(2)->create();

        $this->actingAs($user)->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_product_can_be_created(): void
    {
        $user = $this->makeUser();
        $payload = $this->payload([
            'sku' => 'prod-0001',
        ]);

        $response = $this->actingAs($user)->postJson('/api/products', $payload);

        $response
            ->assertStatus(201)
            ->assertJsonPath('result.sku', 'PROD-0001');

        $this->assertDatabaseHas('products', [
            'sku' => 'PROD-0001',
        ]);
    }

    public function test_name_and_sku_are_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'name' => '',
            'sku' => '',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['name', 'sku']);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $user = $this->makeUser();
        Product::factory()->create(['sku' => 'SKU-001']);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'sku' => 'SKU-001',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['sku']);
    }

    public function test_duplicate_barcode_is_rejected(): void
    {
        $user = $this->makeUser();
        Product::factory()->create(['barcode' => '7891234567890']);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'barcode' => '7891234567890',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['barcode']);
    }

    public function test_inactive_category_is_rejected_on_store(): void
    {
        $user = $this->makeUser();
        $inactiveCategory = $this->makeCategory(false);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'product_category_id' => $inactiveCategory->id,
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['product_category_id']);
    }

    public function test_inactive_measurement_unit_is_rejected_on_store(): void
    {
        $user = $this->makeUser();
        $inactiveUnit = $this->makeUnit(false);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'measurement_unit_id' => $inactiveUnit->id,
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['measurement_unit_id']);
    }

    public function test_negative_prices_and_minimum_stock_are_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'cost_price' => -1,
            'sale_price' => -2,
            'minimum_stock' => -3,
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['cost_price', 'sale_price', 'minimum_stock']);
    }

    public function test_integer_minimum_stock_is_required_when_unit_does_not_allow_decimal(): void
    {
        $user = $this->makeUser();
        $unit = $this->makeUnit(true, false);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'measurement_unit_id' => $unit->id,
            'minimum_stock' => 10.5,
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['minimum_stock']);
    }

    public function test_decimal_minimum_stock_is_accepted_when_unit_allows_decimal(): void
    {
        $user = $this->makeUser();
        $unit = $this->makeUnit(true, true);

        $response = $this->actingAs($user)->postJson('/api/products', $this->payload([
            'measurement_unit_id' => $unit->id,
            'minimum_stock' => 2.5,
        ]));

        $response->assertStatus(201)->assertJsonPath('result.minimum_stock', '2.500');
    }

    public function test_product_can_be_viewed_and_response_does_not_expose_sensitive_data(): void
    {
        $user = $this->makeUser();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/products/' . $product->getKey());

        $response->assertStatus(200);
        $payload = $response->json('result');

        $this->assertArrayNotHasKey('deleted_at', $payload);
        $this->assertArrayNotHasKey('created_by', $payload);
        $this->assertArrayNotHasKey('updated_by', $payload);
    }

    public function test_product_can_be_updated_and_keep_own_sku_and_barcode(): void
    {
        $user = $this->makeUser();
        $product = Product::factory()->create([
            'sku' => 'SKU-KEEP',
            'barcode' => '7891234560000',
        ]);

        $payload = $this->payload([
            'sku' => 'SKU-KEEP',
            'barcode' => '7891234560000',
            'name' => 'Produto atualizado',
            'product_category_id' => $product->product_category_id,
            'measurement_unit_id' => $product->measurement_unit_id,
            'minimum_stock' => 2,
        ]);

        $response = $this->actingAs($user)->putJson('/api/products/' . $product->getKey(), $payload);

        $response->assertStatus(200)->assertJsonPath('result.name', 'Produto atualizado');
    }

    public function test_inactive_current_category_can_remain_on_update(): void
    {
        $user = $this->makeUser();
        $category = $this->makeCategory(false);
        $product = Product::factory()->create(['product_category_id' => $category->id]);

        $response = $this->actingAs($user)->putJson('/api/products/' . $product->getKey(), $this->payload([
            'product_category_id' => $category->id,
            'measurement_unit_id' => $product->measurement_unit_id,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'minimum_stock' => 2,
        ]));

        $response->assertStatus(200);
    }

    public function test_inactive_current_measurement_unit_can_remain_on_update(): void
    {
        $user = $this->makeUser();
        $unit = $this->makeUnit(false, true);
        $product = Product::factory()->create(['measurement_unit_id' => $unit->id]);

        $response = $this->actingAs($user)->putJson('/api/products/' . $product->getKey(), $this->payload([
            'product_category_id' => $product->product_category_id,
            'measurement_unit_id' => $unit->id,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'minimum_stock' => 2,
        ]));

        $response->assertStatus(200);
    }

    public function test_product_can_be_activated_and_inactivated(): void
    {
        $user = $this->makeUser();
        $product = Product::factory()->create(['status' => true]);

        $this->actingAs($user)
            ->patchJson('/api/products/' . $product->getKey() . '/status', ['status' => false])
            ->assertStatus(200)
            ->assertJsonPath('result.status', false);

        $this->actingAs($user)
            ->patchJson('/api/products/' . $product->getKey() . '/status', ['status' => true])
            ->assertStatus(200)
            ->assertJsonPath('result.status', true);
    }

    public function test_product_can_be_soft_deleted_and_not_listed(): void
    {
        $user = $this->makeUser();
        $product = Product::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/products/' . $product->getKey())
            ->assertStatus(200);

        $this->assertSoftDeleted('products', ['prod_cod' => $product->getKey()]);

        $response = $this->actingAs($user)->getJson('/api/products');
        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertNotContains($product->getKey(), $ids);
    }

    public function test_search_filters_pagination_and_safe_sort_work(): void
    {
        $user = $this->makeUser();

        $categoryA = $this->makeCategory();
        $categoryB = $this->makeCategory();
        $unitA = $this->makeUnit(true, true);
        $unitB = $this->makeUnit(true, false);

        Product::factory()->create([
            'name' => 'Café especial',
            'sku' => 'CAF-001',
            'barcode' => '12345678',
            'product_category_id' => $categoryA->id,
            'measurement_unit_id' => $unitA->id,
            'sale_price' => 25,
            'status' => true,
        ]);

        Product::factory()->create([
            'name' => 'Produto inativo',
            'sku' => 'INAT-001',
            'product_category_id' => $categoryB->id,
            'measurement_unit_id' => $unitB->id,
            'sale_price' => 5,
            'status' => false,
        ]);

        $search = $this->actingAs($user)->getJson('/api/products?search=CAF-001');
        $search->assertStatus(200);
        $this->assertSame('CAF-001', $search->json('data.0.sku'));

        $categoryFilter = $this->actingAs($user)->getJson('/api/products?product_category_id=' . $categoryA->id);
        $this->assertEquals([$categoryA->id], collect($categoryFilter->json('data'))->pluck('category.id')->unique()->values()->all());

        $unitFilter = $this->actingAs($user)->getJson('/api/products?measurement_unit_id=' . $unitB->id);
        $this->assertEquals([$unitB->id], collect($unitFilter->json('data'))->pluck('measurement_unit.id')->unique()->values()->all());

        $statusFilter = $this->actingAs($user)->getJson('/api/products?status=inactive');
        $this->assertEquals([false], collect($statusFilter->json('data'))->pluck('status')->unique()->values()->all());

        $priceFilter = $this->actingAs($user)->getJson('/api/products?min_price=20&max_price=30');
        $prices = collect($priceFilter->json('data'))->pluck('sale_price')->map(fn ($price) => (float) $price)->all();
        $this->assertTrue(collect($prices)->every(fn ($price) => $price >= 20 && $price <= 30));

        Product::factory()->count(18)->create();
        $pagination = $this->actingAs($user)->getJson('/api/products?per_page=10&page=1');
        $pagination->assertStatus(200);
        $this->assertCount(10, $pagination->json('data'));

        $this->actingAs($user)
            ->getJson('/api/products?sort_by=name;drop table users')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_created_by_and_updated_by_use_authenticated_user(): void
    {
        $user = $this->makeUser();

        $create = $this->actingAs($user)->postJson('/api/products', $this->payload());
        $create->assertStatus(201);

        $productId = (int) $create->json('result.id');
        $product = Product::findOrFail($productId);

        $this->assertEquals($user->usu_cod, $product->created_by);
        $this->assertEquals($user->usu_cod, $product->updated_by);

        $this->actingAs($user)
            ->putJson('/api/products/' . $product->getKey(), $this->payload([
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'product_category_id' => $product->product_category_id,
                'measurement_unit_id' => $product->measurement_unit_id,
            ]))
            ->assertStatus(200);

        $product->refresh();
        $this->assertEquals($user->usu_cod, $product->updated_by);
    }

    public function test_dashboard_returns_correct_products_totals(): void
    {
        $user = $this->makeUser();

        Product::factory()->count(2)->create(['status' => true]);
        Product::factory()->count(1)->create(['status' => false]);

        $expectedTotal = Product::query()->count();
        $expectedActive = Product::query()->where('status', true)->count();
        $expectedInactive = Product::query()->where('status', false)->count();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.summary.products.available', true)
            ->assertJsonPath('data.summary.products.value', $expectedTotal)
            ->assertJsonPath('data.summary.products_active.value', $expectedActive)
            ->assertJsonPath('data.summary.products_inactive.value', $expectedInactive)
            ->assertJsonPath('data.summary.low_stock.available', false);
    }
}
