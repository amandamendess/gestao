<?php

namespace Tests\Feature;

use App\Models\MeasurementUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MeasurementUnitTest extends TestCase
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
            'name' => 'Unidade ' . uniqid(),
            'abbreviation' => strtoupper(substr(uniqid(), -3)),
            'description' => 'Descricao da unidade',
            'allows_decimal' => false,
            'status' => true,
        ], $overrides);
    }

    public function test_guest_cannot_access_measurement_units_routes(): void
    {
        $this->getJson('/api/measurement-units')->assertStatus(401);
    }

    public function test_authenticated_user_can_list_measurement_units(): void
    {
        $user = $this->makeUser();
        MeasurementUnit::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/measurement-units');

        $response->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_measurement_unit_can_be_created(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload());

        $response->assertStatus(201)->assertJsonPath('status', 'ok');
    }

    public function test_name_is_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload(['name' => '']));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_abbreviation_is_required(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload(['abbreviation' => '']));

        $response->assertStatus(422)->assertJsonValidationErrors(['abbreviation']);
    }

    public function test_duplicate_name_is_rejected(): void
    {
        $user = $this->makeUser();
        $name = 'Quilograma ' . uniqid();
        MeasurementUnit::factory()->create(['name' => $name, 'abbreviation' => strtoupper(substr(uniqid(), -4))]);

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload([
            'name' => $name,
            'abbreviation' => 'QG2',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_duplicate_abbreviation_is_rejected(): void
    {
        $user = $this->makeUser();
        $abbreviation = strtoupper(substr(uniqid(), -4));
        MeasurementUnit::factory()->create(['name' => 'Quilo A ' . uniqid(), 'abbreviation' => $abbreviation]);

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload([
            'name' => 'Quilo B ' . uniqid(),
            'abbreviation' => $abbreviation,
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors(['abbreviation']);
    }

    public function test_abbreviation_is_normalized_to_uppercase(): void
    {
        $user = $this->makeUser();
        $suffix = substr(uniqid(), -3);
        $abbrLower = strtolower($suffix);
        $abbrUpper = strtoupper($suffix);

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload([
            'name' => 'Quilograma ' . uniqid(),
            'abbreviation' => $abbrLower,
        ]));

        $response->assertStatus(201)->assertJsonPath('result.abbreviation', $abbrUpper);
    }

    public function test_measurement_unit_can_allow_decimal_quantity(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload([
            'allows_decimal' => true,
        ]));

        $response->assertStatus(201)->assertJsonPath('result.allows_decimal', true);
    }

    public function test_measurement_unit_can_block_decimal_quantity(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload([
            'allows_decimal' => false,
        ]));

        $response->assertStatus(201)->assertJsonPath('result.allows_decimal', false);
    }

    public function test_measurement_unit_can_be_updated(): void
    {
        $user = $this->makeUser();
        $unit = MeasurementUnit::factory()->create();

        $response = $this->actingAs($user)->putJson('/api/measurement-units/' . $unit->id, $this->payload([
            'name' => 'Unidade Atualizada',
            'abbreviation' => $unit->abbreviation,
        ]));

        $response->assertStatus(200)->assertJsonPath('result.name', 'Unidade Atualizada');
    }

    public function test_measurement_unit_can_be_activated(): void
    {
        $user = $this->makeUser();
        $unit = MeasurementUnit::factory()->create(['status' => false]);

        $this->actingAs($user)
            ->patchJson('/api/measurement-units/' . $unit->id . '/status', ['status' => true])
            ->assertStatus(200)
            ->assertJsonPath('result.status', true);
    }

    public function test_measurement_unit_can_be_inactivated(): void
    {
        $user = $this->makeUser();
        $unit = MeasurementUnit::factory()->create(['status' => true]);

        $this->actingAs($user)
            ->patchJson('/api/measurement-units/' . $unit->id . '/status', ['status' => false])
            ->assertStatus(200)
            ->assertJsonPath('result.status', false);
    }

    public function test_soft_delete_works_for_measurement_units(): void
    {
        $user = $this->makeUser();
        $unit = MeasurementUnit::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/measurement-units/' . $unit->id)
            ->assertStatus(200);

        $this->assertSoftDeleted('measurement_units', ['id' => $unit->id]);
    }

    public function test_search_works_for_measurement_units(): void
    {
        $user = $this->makeUser();
        $unit = MeasurementUnit::factory()->create(['name' => 'Quilograma Especial']);

        $response = $this->actingAs($user)->getJson('/api/measurement-units?search=quilo');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($unit->id, $ids);
    }

    public function test_status_filter_works_for_measurement_units(): void
    {
        $user = $this->makeUser();
        MeasurementUnit::factory()->create(['status' => true]);
        MeasurementUnit::factory()->create(['status' => false]);

        $response = $this->actingAs($user)->getJson('/api/measurement-units?status=inactive');

        $statuses = collect($response->json('data'))->pluck('status')->unique()->values()->all();
        $this->assertEquals([false], $statuses);
    }

    public function test_decimal_filter_works_for_measurement_units(): void
    {
        $user = $this->makeUser();
        MeasurementUnit::factory()->create(['allows_decimal' => true]);
        MeasurementUnit::factory()->create(['allows_decimal' => false]);

        $response = $this->actingAs($user)->getJson('/api/measurement-units?allows_decimal=true');

        $flags = collect($response->json('data'))->pluck('allows_decimal')->unique()->values()->all();
        $this->assertEquals([true], $flags);
    }

    public function test_pagination_works_for_measurement_units(): void
    {
        $user = $this->makeUser();
        MeasurementUnit::factory()->count(12)->create();

        $response = $this->actingAs($user)->getJson('/api/measurement-units?per_page=10&page=1');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    public function test_invalid_sort_field_is_rejected_for_measurement_units(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/measurement-units?sort_by=id;drop table users');

        $response->assertStatus(422)->assertJsonValidationErrors(['sort_by']);
    }

    public function test_created_by_and_updated_by_use_authenticated_user_for_measurement_units(): void
    {
        $user = $this->makeUser();

        $create = $this->actingAs($user)->postJson('/api/measurement-units', $this->payload());
        $create->assertStatus(201);

        $unitId = (int) $create->json('result.id');
        $unit = MeasurementUnit::findOrFail($unitId);

        $this->assertEquals($user->usu_cod, $unit->created_by);
        $this->assertEquals($user->usu_cod, $unit->updated_by);

        $this->actingAs($user)
            ->putJson('/api/measurement-units/' . $unit->id, $this->payload([
                'name' => 'Unidade Alterada',
                'abbreviation' => $unit->abbreviation,
            ]))
            ->assertStatus(200);

        $unit->refresh();
        $this->assertEquals($user->usu_cod, $unit->updated_by);
    }
}
