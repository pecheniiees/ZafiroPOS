<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'organization_name' => 'Demo Store',
            'organization_type' => Organization::TYPE_CAFE,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $organization = Organization::query()->where('name', 'Demo Store')->firstOrFail();
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->assertSame($organization->id, $user->organization_id);
        $this->assertSame(Organization::TYPE_CAFE, $organization->type);
        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->role);
    }
}
