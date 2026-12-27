<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_page_reconciles_seeded_data(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@daftar.test')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Reconciled');
        $response->assertDontSee('Differs');
    }

    public function test_dashboard_and_every_index_page_render(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@daftar.test')->firstOrFail();

        foreach (['dashboard', 'invoices.index', 'customers.index', 'products.index', 'stock.index', 'reports.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }
}
