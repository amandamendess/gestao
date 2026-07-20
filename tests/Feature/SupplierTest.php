<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierTest extends TestCase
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
            'name' => 'Fornecedor ' . uniqid(),
            'trade_name' => null,
            'document' => $this->generateCpf(),
            'state_registration' => null,
            'email' => 'fornecedor_' . uniqid() . '@erp.test',
            'phone' => '(18) 3333-4444',
            'mobile' => '(18) 99999-8888',
            'contact_name' => 'Contato ' . uniqid(),
            'contact_email' => 'contato_' . uniqid() . '@erp.test',
            'contact_phone' => '(18) 99999-7777',
            'zip_code' => '19000-000',
            'street' => 'Rua Exemplo',
            'number' => '100',
            'complement' => null,
            'neighborhood' => 'Centro',
            'city' => 'Presidente Prudente',
            'state' => 'sp',
            'payment_terms' => '30 dias',
            'notes' => 'Fornecedor de teste',
            'status' => true,
        ], $overrides);
    }

    public function test_guest_cannot_access_suppliers_routes(): void
    {
        $this->getJson('/api/suppliers')->assertStatus(401);
    }

    public function test_authenticated_user_can_list_suppliers(): void
    {
        $user = $this->makeUser();

        Supplier::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/suppliers');

        $response->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_authenticated_user_can_create_individual_supplier(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload());

        $response->assertStatus(201)->assertJsonPath('result.type', 'individual');
    }

    public function test_authenticated_user_can_create_company_supplier(): void
    {
        $user = $this->makeUser();

        $payload = $this->payload([
            'type' => 'company',
            'name' => 'Distribuidora XPTO Ltda',
            'trade_name' => 'XPTO',
            'document' => $this->generateCnpj(),
            'state_registration' => '12345678',
        ]);

        $response = $this->actingAs($user)->postJson('/api/suppliers', $payload);

        $response->assertStatus(201)->assertJsonPath('result.type', 'company');
    }

    public function test_name_is_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload(['name' => '']));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_invalid_type_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload(['type' => 'other']));

        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_invalid_cpf_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload(['document' => '111.111.111-11']));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_invalid_cnpj_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload([
            'type' => 'company',
            'document' => '00.000.000/0000-00',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_duplicate_document_is_rejected(): void
    {
        $user = $this->makeUser();
        $document = $this->generateCpf();

        Supplier::factory()->create(['document' => $document, 'type' => 'individual']);

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload(['document' => $document]));

        $response->assertStatus(422)->assertJsonValidationErrors(['document']);
    }

    public function test_same_document_as_customer_is_accepted_for_supplier(): void
    {
        $user = $this->makeUser();
        $document = $this->generateCpf();

        Customer::factory()->create(['document' => $document, 'type' => 'individual']);

        $response = $this->actingAs($user)->postJson('/api/suppliers', $this->payload(['document' => $document]));

        $response->assertStatus(201)->assertJsonPath('result.document', $document);
    }

    public function test_supplier_can_be_viewed(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/suppliers/' . $supplier->id);

        $response->assertStatus(200)->assertJsonPath('result.id', $supplier->id);
    }

    public function test_supplier_can_be_updated(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->individual()->create();

        $payload = $this->payload([
            'document' => $supplier->document,
            'name' => 'Fornecedor Atualizado',
        ]);

        $response = $this->actingAs($user)->putJson('/api/suppliers/' . $supplier->id, $payload);

        $response->assertStatus(200)->assertJsonPath('result.name', 'Fornecedor Atualizado');
    }

    public function test_own_document_does_not_block_update(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->individual()->create();

        $payload = $this->payload([
            'document' => $supplier->document,
            'name' => 'Mesmo Documento',
            'type' => $supplier->type,
        ]);

        $response = $this->actingAs($user)->putJson('/api/suppliers/' . $supplier->id, $payload);

        $response->assertStatus(200);
    }

    public function test_supplier_can_be_activated(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create(['status' => false]);

        $this->actingAs($user)
            ->patchJson('/api/suppliers/' . $supplier->id . '/status', ['status' => true])
            ->assertStatus(200)
            ->assertJsonPath('result.status', true);
    }

    public function test_supplier_can_be_inactivated(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create(['status' => true]);

        $this->actingAs($user)
            ->patchJson('/api/suppliers/' . $supplier->id . '/status', ['status' => false])
            ->assertStatus(200)
            ->assertJsonPath('result.status', false);
    }

    public function test_supplier_can_be_soft_deleted_and_not_listed(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/suppliers/' . $supplier->id)
            ->assertStatus(200);

        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $list = $this->actingAs($user)->getJson('/api/suppliers');
        $ids = collect($list->json('data'))->pluck('id')->all();

        $this->assertNotContains($supplier->id, $ids);
    }

    public function test_search_by_name_works(): void
    {
        $user = $this->makeUser();
        $uniqueName = 'Fornecedor Busca ' . uniqid();

        Supplier::factory()->create(['name' => $uniqueName]);
        Supplier::factory()->create(['name' => 'Outro Nome']);

        $response = $this->actingAs($user)->getJson('/api/suppliers?search=' . urlencode($uniqueName));

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains($uniqueName, $names);
    }

    public function test_search_by_trade_name_works(): void
    {
        $user = $this->makeUser();
        $tradeName = 'Fantasia Unica ' . uniqid();

        Supplier::factory()->company()->create(['trade_name' => $tradeName]);

        $response = $this->actingAs($user)->getJson('/api/suppliers?search=' . urlencode($tradeName));

        $returnedTradeNames = collect($response->json('data'))->pluck('trade_name')->all();
        $this->assertContains($tradeName, $returnedTradeNames);
    }

    public function test_search_by_document_works(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create(['document' => $this->generateCpf()]);

        $response = $this->actingAs($user)->getJson('/api/suppliers?search=' . $supplier->document);

        $response->assertStatus(200);
        $this->assertEquals($supplier->id, $response->json('data.0.id'));
    }

    public function test_search_by_contact_works(): void
    {
        $user = $this->makeUser();
        $contactName = 'Contato Busca ' . uniqid();

        Supplier::factory()->create(['contact_name' => $contactName]);

        $response = $this->actingAs($user)->getJson('/api/suppliers?search=' . urlencode($contactName));

        $contacts = collect($response->json('data'))->pluck('contact.name')->all();
        $this->assertContains($contactName, $contacts);
    }

    public function test_filter_by_type_works(): void
    {
        $user = $this->makeUser();
        Supplier::factory()->individual()->create();
        Supplier::factory()->company()->create();

        $response = $this->actingAs($user)->getJson('/api/suppliers?type=company');

        $types = collect($response->json('data'))->pluck('type')->unique()->values()->all();
        $this->assertEquals(['company'], $types);
    }

    public function test_filter_by_status_works(): void
    {
        $user = $this->makeUser();
        Supplier::factory()->create(['status' => true]);
        Supplier::factory()->create(['status' => false]);

        $response = $this->actingAs($user)->getJson('/api/suppliers?status=inactive');

        $statuses = collect($response->json('data'))->pluck('status')->unique()->values()->all();
        $this->assertEquals([false], $statuses);
    }

    public function test_filter_by_state_works(): void
    {
        $user = $this->makeUser();
        Supplier::factory()->create(['state' => 'SP']);
        Supplier::factory()->create(['state' => 'PR']);

        $response = $this->actingAs($user)->getJson('/api/suppliers?state=SP');

        $states = collect($response->json('data'))->pluck('address.state')->unique()->values()->all();
        $this->assertEquals(['SP'], $states);
    }

    public function test_pagination_works(): void
    {
        $user = $this->makeUser();
        Supplier::factory()->count(12)->create();

        $response = $this->actingAs($user)->getJson('/api/suppliers?per_page=10&page=1');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    public function test_invalid_sort_field_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/suppliers?sort_by=id;drop table users');

        $response->assertStatus(422)->assertJsonValidationErrors(['sort_by']);
    }

    public function test_created_by_and_updated_by_use_authenticated_user(): void
    {
        $user = $this->makeUser();

        $create = $this->actingAs($user)->postJson('/api/suppliers', $this->payload());
        $create->assertStatus(201);

        $supplierId = (int) $create->json('result.id');
        $supplier = Supplier::findOrFail($supplierId);

        $this->assertEquals($user->usu_cod, $supplier->created_by);
        $this->assertEquals($user->usu_cod, $supplier->updated_by);

        $this->actingAs($user)->putJson('/api/suppliers/' . $supplier->id, $this->payload([
            'document' => $supplier->document,
            'name' => 'Atualizado por usuario',
        ]))->assertStatus(200);

        $supplier->refresh();
        $this->assertEquals($user->usu_cod, $supplier->updated_by);
    }

    public function test_supplier_response_does_not_expose_sensitive_data(): void
    {
        $user = $this->makeUser();
        $supplier = Supplier::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/suppliers/' . $supplier->id);

        $response->assertStatus(200);
        $payload = $response->json('result');

        $this->assertArrayNotHasKey('deleted_at', $payload);
        $this->assertArrayNotHasKey('created_by', $payload);
        $this->assertArrayNotHasKey('updated_by', $payload);
    }

    public function test_dashboard_returns_correct_suppliers_total(): void
    {
        $user = $this->makeUser();

        Supplier::factory()->count(2)->create();
        Supplier::factory()->create(['status' => false]);
        $deleted = Supplier::factory()->create();
        $deleted->delete();

        $expected = Supplier::query()->count();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.summary.suppliers.available', true)
            ->assertJsonPath('data.summary.suppliers.value', $expected);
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
