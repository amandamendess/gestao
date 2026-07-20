<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerTest extends TestCase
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
            'type' => 'individual',
            'name' => 'Cliente ' . uniqid(),
            'trade_name' => null,
            'document' => $this->generateCpf(),
            'state_registration' => null,
            'email' => 'cliente_' . uniqid() . '@erp.test',
            'phone' => '(18) 3333-4444',
            'mobile' => '(18) 99999-8888',
            'zip_code' => '19000-000',
            'street' => 'Rua Exemplo',
            'number' => '100',
            'complement' => null,
            'neighborhood' => 'Centro',
            'city' => 'Presidente Prudente',
            'state' => 'sp',
            'notes' => 'Cliente de teste',
            'status' => true,
        ], $overrides);
    }

    public function test_guest_cannot_access_customers_routes(): void
    {
        $this->getJson('/api/customers')->assertStatus(401);
    }

    public function test_authenticated_user_can_list_customers(): void
    {
        $user = $this->makeUser();

        Customer::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/customers');

        $response->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_authenticated_user_can_create_individual_customer(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload());

        $response->assertStatus(201)->assertJsonPath('result.type', 'individual');
    }

    public function test_authenticated_user_can_create_company_customer(): void
    {
        $user = $this->makeUser();

        $payload = $this->payload([
            'type' => 'company',
            'name' => 'Empresa XPTO Ltda',
            'trade_name' => 'XPTO',
            'document' => $this->generateCnpj(),
            'state_registration' => '12345678',
        ]);

        $response = $this->actingAs($user)->postJson('/api/customers', $payload);

        $response->assertStatus(201)->assertJsonPath('result.type', 'company');
    }

    public function test_customer_response_does_not_expose_sensitive_user_data(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/customers/' . $customer->id);

        $response->assertStatus(200);
        $payload = $response->json('result');

        $this->assertArrayNotHasKey('password', $payload);
        $this->assertArrayNotHasKey('usu_password', $payload);
    }

    public function test_name_is_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload(['name' => '']));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_invalid_type_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload(['type' => 'other']));

        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_invalid_cpf_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload(['document' => '111.111.111-11']));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_invalid_cnpj_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload([
            'type' => 'company',
            'document' => '00.000.000/0000-00',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_duplicate_document_is_rejected(): void
    {
        $user = $this->makeUser();
        $document = $this->generateCpf();

        Customer::factory()->create(['document' => $document, 'type' => 'individual']);

        $response = $this->actingAs($user)->postJson('/api/customers', $this->payload(['document' => $document]));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_customer_can_be_viewed(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/customers/' . $customer->id);

        $response->assertStatus(200)->assertJsonPath('result.id', $customer->id);
    }

    public function test_customer_can_be_updated(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->individual()->create();

        $payload = $this->payload([
            'document' => $customer->document,
            'name' => 'Nome Atualizado',
        ]);

        $response = $this->actingAs($user)->putJson('/api/customers/' . $customer->id, $payload);

        $response->assertStatus(200)->assertJsonPath('result.name', 'Nome Atualizado');
    }

    public function test_own_document_does_not_block_update(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->individual()->create();

        $payload = $this->payload([
            'document' => $customer->document,
            'name' => 'Mesmo Documento',
            'type' => $customer->type,
        ]);

        $response = $this->actingAs($user)->putJson('/api/customers/' . $customer->id, $payload);

        $response->assertStatus(200);
    }

    public function test_customer_status_can_be_toggled(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->create(['status' => true]);

        $this->actingAs($user)
            ->patchJson('/api/customers/' . $customer->id . '/status', ['status' => false])
            ->assertStatus(200)
            ->assertJsonPath('result.status', false);

        $this->actingAs($user)
            ->patchJson('/api/customers/' . $customer->id . '/status', ['status' => true])
            ->assertStatus(200)
            ->assertJsonPath('result.status', true);
    }

    public function test_customer_can_be_soft_deleted_and_not_listed(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/customers/' . $customer->id)
            ->assertStatus(200);

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $list = $this->actingAs($user)->getJson('/api/customers');
        $ids = collect($list->json('data'))->pluck('id')->all();

        $this->assertNotContains($customer->id, $ids);
    }

    public function test_search_by_name_works(): void
    {
        $user = $this->makeUser();
        $uniqueName = 'Maria Busca ' . uniqid();

        Customer::factory()->create(['name' => $uniqueName]);
        Customer::factory()->create(['name' => 'Joao']);

        $response = $this->actingAs($user)->getJson('/api/customers?search=' . urlencode($uniqueName));

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains($uniqueName, $names);
    }

    public function test_search_by_document_works(): void
    {
        $user = $this->makeUser();
        $customer = Customer::factory()->create(['document' => $this->generateCpf()]);

        $response = $this->actingAs($user)->getJson('/api/customers?search=' . $customer->document);

        $response->assertStatus(200);
        $this->assertEquals($customer->id, $response->json('data.0.id'));
    }

    public function test_filter_by_type_works(): void
    {
        $user = $this->makeUser();
        Customer::factory()->individual()->create();
        Customer::factory()->company()->create();

        $response = $this->actingAs($user)->getJson('/api/customers?type=company');

        $types = collect($response->json('data'))->pluck('type')->unique()->values()->all();

        $this->assertEquals(['company'], $types);
    }

    public function test_filter_by_status_works(): void
    {
        $user = $this->makeUser();
        Customer::factory()->create(['status' => true]);
        Customer::factory()->create(['status' => false]);

        $response = $this->actingAs($user)->getJson('/api/customers?status=inactive');

        $statuses = collect($response->json('data'))->pluck('status')->unique()->values()->all();

        $this->assertEquals([false], $statuses);
    }

    public function test_pagination_works(): void
    {
        $user = $this->makeUser();
        Customer::factory()->count(12)->create();

        $response = $this->actingAs($user)->getJson('/api/customers?per_page=10&page=1');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    public function test_invalid_sort_field_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/customers?sort_by=id;drop table users');

        $response->assertStatus(422)->assertJsonValidationErrors(['sort_by']);
    }

    public function test_created_by_and_updated_by_use_authenticated_user(): void
    {
        $user = $this->makeUser();

        $create = $this->actingAs($user)->postJson('/api/customers', $this->payload());
        $create->assertStatus(201);

        $customerId = (int) $create->json('result.id');
        $customer = Customer::findOrFail($customerId);

        $this->assertEquals($user->usu_cod, $customer->created_by);
        $this->assertEquals($user->usu_cod, $customer->updated_by);

        $this->actingAs($user)->putJson('/api/customers/' . $customer->id, $this->payload([
            'document' => $customer->document,
            'name' => 'Atualizado por usuario',
        ]))->assertStatus(200);

        $customer->refresh();
        $this->assertEquals($user->usu_cod, $customer->updated_by);
    }

    private function generateCpf(): string
    {
        $numbers = [];

        for ($i = 0; $i < 9; $i++) {
            $numbers[] = random_int(0, 9);
        }

        $numbers[] = $this->cpfDigit($numbers, 10);
        $numbers[] = $this->cpfDigit($numbers, 11);

        return implode('', $numbers);
    }

    private function cpfDigit(array $numbers, int $factor): int
    {
        $sum = 0;

        foreach ($numbers as $number) {
            $sum += $number * $factor;
            $factor--;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }

    private function generateCnpj(): string
    {
        $numbers = [];

        for ($i = 0; $i < 12; $i++) {
            $numbers[] = random_int(0, 9);
        }

        $numbers[] = $this->cnpjDigit($numbers, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $numbers[] = $this->cnpjDigit($numbers, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);

        return implode('', $numbers);
    }

    private function cnpjDigit(array $numbers, array $weights): int
    {
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += $numbers[$index] * $weight;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
