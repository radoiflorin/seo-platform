<?php

namespace App\Seo;

use App\Models\SeoRequest;
use App\Models\User;
use App\Seo\Contracts\SeoDataProvider;
use App\Seo\Data\KeywordReport;
use App\Seo\Data\Market;
use App\Seo\Exceptions\DailyBudgetExceededException;
use App\Seo\Exceptions\QuotaExceededException;
use Closure;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Log;

/**
 * Punctul central prin care trece orice cerere de date SEO.
 *
 * Ordinea verificărilor, pentru fiecare cerere:
 *   1. cache: dacă avem răspunsul, îl întoarcem gratuit, fără să consumăm din limită;
 *   2. limita lunară a planului utilizatorului;
 *   3. plafonul global zilnic al contului DataForSEO;
 *   4. apelul la furnizor, apoi salvăm răspunsul în cache și costul în seo_requests.
 */
class SeoGateway
{
    public const KEYWORD_LOOKUPS = 'keyword_lookups';

    /** Funcțiile contorizate de gateway, afișate pe dashboard. */
    public const METERED_FEATURES = [self::KEYWORD_LOOKUPS];

    public function __construct(
        private readonly SeoDataProvider $provider,
        private readonly UsageMeter $meter,
        private readonly Cache $cache,
    ) {}

    public function keywordReport(User $user, string $keyword, Market $market): GatewayResult
    {
        $keyword = self::normalizeKeyword($keyword);

        return $this->run(
            user: $user,
            feature: self::KEYWORD_LOOKUPS,
            query: $keyword,
            market: $market,
            fetch: fn () => $this->provider->keywordReport($keyword, $market),
            serialize: fn (KeywordReport $r) => $r->toArray(),
            hydrate: fn (array $a) => KeywordReport::fromArray($a),
        );
    }

    public static function normalizeKeyword(string $keyword): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($keyword)));
    }

    private function run(User $user, string $feature, string $query, ?Market $market, Closure $fetch, Closure $serialize, Closure $hydrate): GatewayResult
    {
        $cacheKey = implode(':', ['seo', $this->provider->name(), $feature, $market?->key ?? '-', sha1($query)]);

        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            $this->record($user, $feature, $query, $market, fromCache: true, cost: 0);

            return new GatewayResult($hydrate($cached), fromCache: true);
        }

        $limit = $user->limitFor($feature);
        if ($limit !== null && $this->meter->usedThisMonth($user, $feature) >= $limit) {
            throw new QuotaExceededException($feature, $limit);
        }

        $budget = (float) config('seo.daily_budget_usd');
        $spent = $this->meter->spentTodayUsd();
        if ($spent >= $budget) {
            Log::critical('SEO: plafonul zilnic DataForSEO a fost atins', ['spent_usd' => $spent, 'budget_usd' => $budget]);
            throw new DailyBudgetExceededException("Daily budget of \${$budget} reached");
        }

        $result = $fetch();

        $ttlHours = config("seo.cache_ttl_hours.$feature", 24);
        $this->cache->put($cacheKey, $serialize($result->data), now()->addHours($ttlHours));
        $this->record($user, $feature, $query, $market, fromCache: false, cost: $result->costUsd);

        if ($spent + $result->costUsd >= $budget * 0.8 && $spent < $budget * 0.8) {
            Log::warning('SEO: 80% din plafonul zilnic DataForSEO a fost consumat', ['spent_usd' => $spent + $result->costUsd, 'budget_usd' => $budget]);
        }

        return new GatewayResult($result->data, fromCache: false);
    }

    private function record(User $user, string $feature, string $query, ?Market $market, bool $fromCache, float $cost): void
    {
        SeoRequest::create([
            'user_id' => $user->id,
            'feature' => $feature,
            'provider' => $this->provider->name(),
            'query' => mb_substr($query, 0, 255),
            'market' => $market?->key,
            'from_cache' => $fromCache,
            'cost_usd' => $cost,
        ]);
    }
}
