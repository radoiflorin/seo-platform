<?php

namespace App\Seo\Providers;

use App\Seo\Contracts\SeoDataProvider;
use App\Seo\Data\KeywordMetrics;
use App\Seo\Data\KeywordReport;
use App\Seo\Data\Market;
use App\Seo\Data\ProviderResult;
use App\Seo\Exceptions\ProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Implementarea SeoDataProvider peste API-ul DataForSEO (v3).
 *
 * Documentație: https://docs.dataforseo.com/v3/
 */
class DataForSeoProvider implements SeoDataProvider
{
    public function __construct(
        private readonly string $login,
        private readonly string $password,
        private readonly string $baseUrl = 'https://api.dataforseo.com/v3',
        private readonly int $timeout = 60,
    ) {}

    public function name(): string
    {
        return 'dataforseo';
    }

    public function keywordReport(string $keyword, Market $market, int $limit = 50): ProviderResult
    {
        // Un singur apel: sugestiile includ și datele cuvântului căutat
        // (include_seed_keyword), deci plătim o singură sarcină.
        $response = $this->post('dataforseo_labs/google/keyword_suggestions/live', [
            'keyword' => $keyword,
            'location_code' => $market->locationCode,
            'language_code' => $market->languageCode,
            'limit' => $limit,
            'include_seed_keyword' => true,
            'order_by' => ['keyword_info.search_volume,desc'],
        ]);

        $result = $response['result'][0] ?? [];
        $seed = $result['seed_keyword_data'] ?? null;

        $report = new KeywordReport(
            overview: $seed ? $this->mapKeyword($seed + ['keyword' => $keyword]) : null,
            suggestions: array_values(array_map(
                fn (array $item) => $this->mapKeyword($item),
                $result['items'] ?? [],
            )),
        );

        return new ProviderResult($report, (float) ($response['cost'] ?? 0));
    }

    private function mapKeyword(array $item): KeywordMetrics
    {
        $info = $item['keyword_info'] ?? [];

        $monthly = collect($info['monthly_searches'] ?? [])
            ->sortBy(fn ($m) => sprintf('%04d%02d', $m['year'], $m['month']))
            ->pluck('search_volume')
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();

        return new KeywordMetrics(
            keyword: $item['keyword'],
            searchVolume: isset($info['search_volume']) ? (int) $info['search_volume'] : null,
            cpc: isset($info['cpc']) ? round((float) $info['cpc'], 2) : null,
            competition: isset($info['competition']) ? round((float) $info['competition'], 2) : null,
            difficulty: isset($item['keyword_properties']['keyword_difficulty'])
                ? (int) $item['keyword_properties']['keyword_difficulty'] : null,
            intent: $item['search_intent_info']['main_intent'] ?? null,
            monthlySearches: $monthly,
        );
    }

    /**
     * Trimite o sarcină și întoarce sarcina din răspuns, cu costul total
     * al cererii în cheia "cost".
     */
    private function post(string $endpoint, array $task): array
    {
        try {
            $response = Http::withBasicAuth($this->login, $this->password)
                ->baseUrl($this->baseUrl)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post($endpoint, [$task]);
        } catch (ConnectionException $e) {
            Log::error('DataForSEO: conexiune eșuată', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            throw new ProviderException('DataForSEO connection failed', previous: $e);
        }

        $body = $response->json() ?? [];
        $taskData = $body['tasks'][0] ?? null;

        if ($response->failed() || ($body['status_code'] ?? 0) !== 20000 || ! $taskData || ($taskData['status_code'] ?? 0) !== 20000) {
            Log::error('DataForSEO: răspuns cu eroare', [
                'endpoint' => $endpoint,
                'http' => $response->status(),
                'status_code' => $taskData['status_code'] ?? $body['status_code'] ?? null,
                'status_message' => $taskData['status_message'] ?? $body['status_message'] ?? null,
            ]);
            throw new ProviderException('DataForSEO error: '.($taskData['status_message'] ?? $body['status_message'] ?? 'unknown'));
        }

        return $taskData + ['cost' => $body['cost'] ?? ($taskData['cost'] ?? 0)];
    }
}
