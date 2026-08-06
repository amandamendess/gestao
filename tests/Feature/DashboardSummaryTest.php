<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create([
            'usu_name' => 'Dashboard User',
            'usu_email' => 'dash_' . uniqid() . '@erp.test',
            'usu_password' => 'password',
            'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);
    }

    public function test_guest_cannot_access_dashboard_summary_endpoint(): void
    {
        $response = $this->getJson('/api/dashboard/summary');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_access_dashboard_summary_endpoint(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'status',
                'data' => [
                    'summary' => [
                        'users' => ['label', 'available', 'value'],
                        'products' => ['label', 'available', 'value'],
                    ],
                ],
            ]);
    }

    public function test_dashboard_summary_returns_correct_total_users_value(): void
    {
        $user = $this->makeUser();
        $expected = User::query()->count();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response
            ->assertStatus(200)
            ->assertJsonPath('data.summary.users.available', true)
            ->assertJsonPath('data.summary.users.value', $expected);
    }

    public function test_existing_module_with_no_records_returns_available_true_and_zero_value(): void
    {
        $user = $this->makeUser();

        DB::table('sale_items')->delete();
        DB::table('purchase_items')->delete();
        DB::table('stock_movements')->delete();
        DB::table('product_stocks')->delete();
        DB::table('products')->delete();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response
            ->assertStatus(200)
            ->assertJsonPath('data.summary.products.available', true)
            ->assertJsonPath('data.summary.products.value', 0);
    }

    public function test_suppliers_metric_returns_available_true(): void
    {
        $user = $this->makeUser();
        $expected = Supplier::query()->count();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response
            ->assertStatus(200)
            ->assertJsonPath('data.summary.suppliers.available', true)
            ->assertJsonPath('data.summary.suppliers.value', $expected);
    }

    public function test_dashboard_summary_response_does_not_expose_sensitive_data(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/dashboard/summary');

        $response->assertStatus(200);

        $usersMetric = $response->json('data.summary.users');

        $this->assertArrayNotHasKey('password', $usersMetric);
        $this->assertArrayNotHasKey('usu_password', $usersMetric);
        $this->assertArrayNotHasKey('token', $usersMetric);
    }
}
