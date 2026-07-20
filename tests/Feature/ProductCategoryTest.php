<?php

namespace Tests\Feature;

use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Categoria ' . uniqid(),
            'description' => 'Descricao da categoria',
            'status' => true,
        ], $overrides);
    }

    public function test_guest_cannot_access_product_categories_routes(): void
    {
        $this->getJson('/api/product-categories')->assertStatus(401);
    }

    public function test_authenticated_user_can_list_product_categories(): void
    {
        $user = $this->makeUser();
        ProductCategory::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/product-categories');

        $response->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_product_category_can_be_created(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/product-categories', $this->payload());

        $response->assertStatus(201)->assertJsonPath('status', 'ok');
    }

    public function test_name_is_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/product-categories', $this->payload(['name' => '']));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_duplicate_name_is_rejected(): void
    {
        $user = $this->makeUser();
        ProductCategory::factory()->create(['name' => 'Duplicada']);

        $response = $this->actingAs($user)->postJson('/api/product-categories', $this->payload(['name' => 'Duplicada']));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_slug_is_generated_automatically(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/product-categories', $this->payload([
            'name' => 'Material de Escritorio',
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('result.slug', 'material-de-escritorio');
    }

    public function test_slug_conflict_is_resolved(): void
    {
        $user = $this->makeUser();

        ProductCategory::factory()->create([
            'name' => 'Material de Escritorio',
            'slug' => 'material-de-escritorio',
        ]);

        $response = $this->actingAs($user)->postJson('/api/product-categories', $this->payload([
            'name' => 'Material de Escritorio !!',
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('result.slug', 'material-de-escritorio-2');
    }

    public function test_product_category_can_be_updated(): void
    {
        $user = $this->makeUser();
        $category = ProductCategory::factory()->create();

        $response = $this->actingAs($user)->putJson('/api/product-categories/' . $category->id, $this->payload([
            'name' => 'Categoria Atualizada',
        ]));

        $response->assertStatus(200)->assertJsonPath('result.name', 'Categoria Atualizada');
    }

    public function test_product_category_can_be_inactivated(): void
    {
        $user = $this->makeUser();
        $category = ProductCategory::factory()->create(['status' => true]);

        $this->actingAs($user)
            ->patchJson('/api/product-categories/' . $category->id . '/status', ['status' => false])
            ->assertStatus(200)
            ->assertJsonPath('result.status', false);
    }

    public function test_product_category_can_be_activated(): void
    {
        $user = $this->makeUser();
        $category = ProductCategory::factory()->create(['status' => false]);

        $this->actingAs($user)
            ->patchJson('/api/product-categories/' . $category->id . '/status', ['status' => true])
            ->assertStatus(200)
            ->assertJsonPath('result.status', true);
    }

    public function test_product_category_can_be_soft_deleted_and_not_listed(): void
    {
        $user = $this->makeUser();
        $category = ProductCategory::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/product-categories/' . $category->id)
            ->assertStatus(200);

        $this->assertSoftDeleted('product_categories', ['id' => $category->id]);

        $list = $this->actingAs($user)->getJson('/api/product-categories');
        $ids = collect($list->json('data'))->pluck('id')->all();

        $this->assertNotContains($category->id, $ids);
    }

    public function test_search_works(): void
    {
        $user = $this->makeUser();
        $category = ProductCategory::factory()->create(['name' => 'Eletronicos Xpto']);

        $response = $this->actingAs($user)->getJson('/api/product-categories?search=eletronicos');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($category->id, $ids);
    }

    public function test_status_filter_works(): void
    {
        $user = $this->makeUser();
        ProductCategory::factory()->create(['status' => true]);
        ProductCategory::factory()->create(['status' => false]);

        $response = $this->actingAs($user)->getJson('/api/product-categories?status=inactive');

        $statuses = collect($response->json('data'))->pluck('status')->unique()->values()->all();
        $this->assertEquals([false], $statuses);
    }

    public function test_pagination_works(): void
    {
        $user = $this->makeUser();
        ProductCategory::factory()->count(12)->create();

        $response = $this->actingAs($user)->getJson('/api/product-categories?per_page=10&page=1');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    public function test_invalid_sort_field_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/product-categories?sort_by=id;drop table users');

        $response->assertStatus(422)->assertJsonValidationErrors(['sort_by']);
    }

    public function test_created_by_and_updated_by_use_authenticated_user(): void
    {
        $user = $this->makeUser();

        $create = $this->actingAs($user)->postJson('/api/product-categories', $this->payload());
        $create->assertStatus(201);

        $categoryId = (int) $create->json('result.id');
        $category = ProductCategory::findOrFail($categoryId);

        $this->assertEquals($user->usu_cod, $category->created_by);
        $this->assertEquals($user->usu_cod, $category->updated_by);

        $this->actingAs($user)
            ->putJson('/api/product-categories/' . $category->id, $this->payload(['name' => 'Nome alterado']))
            ->assertStatus(200);

        $category->refresh();
        $this->assertEquals($user->usu_cod, $category->updated_by);
    }
}
