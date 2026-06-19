<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_from_users_page(): void
    {
        $this
            ->get(route('users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_view_employees_page(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
        $employee = User::factory()->create([
            'name' => 'Кассир',
            'role' => User::ROLE_CASHIER,
        ]);

        $this
            ->actingAs($user)
            ->get(route('users.index', ['search' => 'Кассир']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->has('roles', 3)
                ->where('users.data.0.id', $employee->id)
            );
    }

    public function test_authenticated_users_can_create_employee_with_role(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('users.store'), [
                'name' => 'Менеджер магазина',
                'email' => 'manager@example.com',
                'role' => User::ROLE_MANAGER,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $employee = User::query()
            ->where('email', 'manager@example.com')
            ->firstOrFail();

        $this->assertSame(User::ROLE_MANAGER, $employee->role);
        $this->assertNotNull($employee->email_verified_at);
        $this->assertTrue(Hash::check('Password123!', $employee->password));
    }

    public function test_employee_role_is_required_and_must_be_known(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this
            ->actingAs($user)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Оператор',
                'email' => 'operator@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('role')
            ->assertRedirect(route('users.create'));

        $this
            ->actingAs($user)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Оператор',
                'email' => 'operator@example.com',
                'role' => 'owner',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('role')
            ->assertRedirect(route('users.create'));

        $this->assertDatabaseMissing('users', [
            'email' => 'operator@example.com',
        ]);
    }

    public function test_authenticated_users_can_update_employee_without_changing_password(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);
        $employee = User::factory()->create([
            'name' => 'Старое имя',
            'email' => 'cashier@example.com',
            'role' => User::ROLE_CASHIER,
        ]);

        $this
            ->actingAs($user)
            ->patch(route('users.update', $employee), [
                'name' => 'Старший кассир',
                'email' => 'senior-cashier@example.com',
                'role' => User::ROLE_MANAGER,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $employee->refresh();

        $this->assertSame('Старший кассир', $employee->name);
        $this->assertSame('senior-cashier@example.com', $employee->email);
        $this->assertSame(User::ROLE_MANAGER, $employee->role);
        $this->assertTrue(Hash::check('password', $employee->password));
    }
}
