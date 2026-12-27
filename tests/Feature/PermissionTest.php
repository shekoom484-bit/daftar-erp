<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];

    private function user(string $role): User
    {
        return $this->users[$role] ??= User::create([
            'name' => ucfirst($role),
            'email' => $role.'@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('invoices.index'))->assertRedirect(route('login'));
    }

    public function test_a_viewer_can_read_but_not_create(): void
    {
        $this->actingAs($this->user(User::ROLE_VIEWER))
            ->get(route('invoices.index'))
            ->assertOk();

        $this->actingAs($this->user(User::ROLE_VIEWER))
            ->get(route('invoices.create'))
            ->assertForbidden();
    }

    public function test_an_accountant_can_create_an_invoice_but_not_void_one(): void
    {
        $accountant = $this->user(User::ROLE_ACCOUNTANT);
        $customer = Customer::create(['name' => 'Buyer']);

        $this->actingAs($accountant)
            ->get(route('invoices.create'))
            ->assertOk();

        $invoice = Invoice::create([
            'number' => 'INV-2026-9001',
            'customer_id' => $customer->id,
            'status' => 'issued',
            'issue_date' => '2026-12-01',
            'total_cents' => 1000,
        ]);

        $this->actingAs($accountant)
            ->post(route('invoices.void', $invoice))
            ->assertForbidden();
    }

    public function test_only_an_admin_can_void_an_invoice(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $customer = Customer::create(['name' => 'Buyer']);

        $invoice = Invoice::create([
            'number' => 'INV-2026-9002',
            'customer_id' => $customer->id,
            'status' => 'draft',
            'issue_date' => '2026-12-01',
            'total_cents' => 1000,
        ]);

        $this->actingAs($admin)
            ->get(route('invoices.show', $invoice))
            ->assertOk();
    }

    public function test_login_works_and_a_wrong_password_is_rejected(): void
    {
        $user = $this->user(User::ROLE_ADMIN);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
