<?php

namespace Tests\Feature\Seo;

use App\Models\SeoRequest;
use App\Models\User;
use App\Seo\Contracts\SeoDataProvider;
use App\Seo\Data\KeywordReport;
use App\Seo\Data\Market;
use App\Seo\Data\ProviderResult;
use App\Seo\Exceptions\DailyBudgetExceededException;
use App\Seo\Exceptions\QuotaExceededException;
use App\Seo\SeoGateway;
use App\Seo\UsageMeter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoGatewayTest extends TestCase
{
    use RefreshDatabase;

    private object $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new class implements SeoDataProvider
        {
            public int $calls = 0;

            public function name(): string
            {
                return 'test';
            }

            public function keywordReport(string $keyword, Market $market, int $limit = 50): ProviderResult
            {
                $this->calls++;

                return new ProviderResult(new KeywordReport(null, []), 0.02);
            }
        };

        $this->app->instance(SeoDataProvider::class, $this->provider);
        $this->app->forgetInstance(SeoGateway::class);
        config(['seo.daily_budget_usd' => 5]);
    }

    private function gateway(): SeoGateway
    {
        return $this->app->make(SeoGateway::class);
    }

    public function test_paid_request_is_recorded_with_its_cost(): void
    {
        $user = User::factory()->create(['plan' => 'start']);

        $result = $this->gateway()->keywordReport($user, '  Vopsea  Lavabilă ', Market::fromKey('ro'));

        $this->assertFalse($result->fromCache);
        $this->assertSame(1, $this->provider->calls);
        $this->assertDatabaseHas('seo_requests', [
            'user_id' => $user->id,
            'query' => 'vopsea lavabilă',
            'market' => 'ro',
            'from_cache' => false,
        ]);
        $this->assertEqualsWithDelta(0.02, SeoRequest::first()->cost_usd, 0.00001);
    }

    public function test_repeated_request_comes_from_cache_and_does_not_count(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->gateway()->keywordReport($user, 'vopsea', Market::fromKey('ro'));
        $second = $this->gateway()->keywordReport($other, 'VOPSEA', Market::fromKey('ro'));

        $this->assertTrue($second->fromCache);
        $this->assertSame(1, $this->provider->calls);
        $this->assertSame(0, app(UsageMeter::class)->usedThisMonth($other, SeoGateway::KEYWORD_LOOKUPS));
    }

    public function test_cache_is_separate_per_market(): void
    {
        $user = User::factory()->create(['plan' => 'pro']);

        $this->gateway()->keywordReport($user, 'vopsea', Market::fromKey('ro'));
        $this->gateway()->keywordReport($user, 'vopsea', Market::fromKey('md'));

        $this->assertSame(2, $this->provider->calls);
    }

    public function test_monthly_plan_limit_blocks_new_paid_requests(): void
    {
        $user = User::factory()->create(); // free: 10 căutări

        for ($i = 0; $i < 10; $i++) {
            $this->gateway()->keywordReport($user, "cuvant $i", Market::fromKey('ro'));
        }

        $this->expectException(QuotaExceededException::class);
        $this->gateway()->keywordReport($user, 'cuvant nou', Market::fromKey('ro'));
    }

    public function test_cached_results_still_work_after_limit_is_reached(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->gateway()->keywordReport($user, "cuvant $i", Market::fromKey('ro'));
        }

        $this->assertTrue($this->gateway()->keywordReport($user, 'cuvant 3', Market::fromKey('ro'))->fromCache);
    }

    public function test_limits_from_last_month_do_not_count(): void
    {
        $user = User::factory()->create();
        SeoRequest::insert(array_fill(0, 10, [
            'user_id' => $user->id, 'feature' => SeoGateway::KEYWORD_LOOKUPS, 'provider' => 'test',
            'query' => 'vechi', 'market' => 'ro', 'from_cache' => false, 'cost_usd' => 0,
            'created_at' => now()->subMonthNoOverflow()->startOfMonth(),
        ]));

        $this->gateway()->keywordReport($user, 'nou', Market::fromKey('ro'));

        $this->assertSame(1, $this->provider->calls);
    }

    public function test_daily_budget_stops_paid_requests_for_everyone(): void
    {
        config(['seo.daily_budget_usd' => 0.05]);
        SeoRequest::create(['user_id' => null, 'feature' => 'keyword_lookups', 'provider' => 'test', 'query' => 'x', 'cost_usd' => 0.05]);

        $user = User::factory()->create(['plan' => 'agency']);

        $this->expectException(DailyBudgetExceededException::class);
        try {
            $this->gateway()->keywordReport($user, 'vopsea', Market::fromKey('ro'));
        } finally {
            $this->assertSame(0, $this->provider->calls);
        }
    }
}
