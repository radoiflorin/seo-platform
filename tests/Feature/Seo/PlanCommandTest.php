<?php

namespace Tests\Feature\Seo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_start_on_free_plan(): void
    {
        $this->post('/register', [
            'name' => 'Test', 'email' => 'test@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'plan' => 'agency',
        ]);

        $this->assertSame('free', User::where('email', 'test@example.com')->first()->plan);
    }

    public function test_command_changes_plan(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:plan', ['email' => $user->email, 'plan' => 'pro'])->assertSuccessful();
        $this->artisan('user:plan', ['email' => $user->email, 'plan' => 'gold'])->assertFailed();

        $this->assertSame('pro', $user->fresh()->plan);
    }

    public function test_spend_command_runs(): void
    {
        $this->artisan('seo:spend')->assertSuccessful();
    }
}
