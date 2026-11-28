<?php

namespace Tests\Feature\Seo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KeywordExplorerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['seo.provider' => 'fake']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/keywords')->assertRedirect('/login');
    }

    public function test_empty_page_shows_form_and_usage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/keywords')
            ->assertInertia(fn (Assert $page) => $page
                ->component('keywords/index')
                ->where('report', null)
                ->where('usage.used', 0)
                ->where('usage.limit', 10)
                ->has('markets', 6));
    }

    public function test_search_returns_report(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/keywords?keyword=Vopsea&market=ro')
            ->assertInertia(fn (Assert $page) => $page
                ->component('keywords/index')
                ->where('filters.keyword', 'vopsea')
                ->where('report.overview.keyword', 'vopsea')
                ->has('report.suggestions', 12)
                ->where('fromCache', false)
                ->where('usage.used', 1));
    }

    public function test_quota_error_is_shown_instead_of_crashing(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->get("/keywords?keyword=k$i");
        }

        $this->actingAs($user)->get('/keywords?keyword=altul')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report', null)
                ->where('error', fn ($e) => str_contains($e, '10 căutări')));
    }

    public function test_unknown_market_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/keywords?keyword=x&market=zz')->assertSessionHasErrors('market');
    }

    public function test_dashboard_shows_plan_and_usage(): void
    {
        $user = User::factory()->create(['plan' => 'pro']);
        $this->actingAs($user)->get('/keywords?keyword=vopsea');

        $this->actingAs($user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('plan.name', 'Pro')
                ->where('usage.0.used', 1)
                ->where('usage.0.limit', 150)
                ->where('recentSearches.0.query', 'vopsea'));
    }
}
