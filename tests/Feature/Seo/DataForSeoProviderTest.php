<?php

namespace Tests\Feature\Seo;

use App\Seo\Data\Market;
use App\Seo\Exceptions\ProviderException;
use App\Seo\Providers\DataForSeoProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DataForSeoProviderTest extends TestCase
{
    private function provider(): DataForSeoProvider
    {
        return new DataForSeoProvider('login', 'secret', 'https://api.dataforseo.test/v3');
    }

    private function item(string $keyword, int $volume, int $difficulty): array
    {
        return [
            'keyword' => $keyword,
            'keyword_info' => [
                'search_volume' => $volume,
                'cpc' => 0.4567,
                'competition' => 0.31,
                'monthly_searches' => [
                    ['year' => 2026, 'month' => 10, 'search_volume' => 200],
                    ['year' => 2026, 'month' => 9, 'search_volume' => 100],
                ],
            ],
            'keyword_properties' => ['keyword_difficulty' => $difficulty],
            'search_intent_info' => ['main_intent' => 'commercial'],
        ];
    }

    public function test_it_maps_keyword_suggestions_and_reports_cost(): void
    {
        Http::fake([
            'api.dataforseo.test/*' => Http::response([
                'status_code' => 20000,
                'cost' => 0.0125,
                'tasks' => [[
                    'status_code' => 20000,
                    'result' => [[
                        'seed_keyword_data' => $this->item('vopsea', 5400, 42),
                        'items' => [$this->item('vopsea lavabila', 1900, 30)],
                    ]],
                ]],
            ]),
        ]);

        $result = $this->provider()->keywordReport('vopsea', Market::fromKey('ro'), 20);

        $this->assertSame(0.0125, $result->costUsd);
        $this->assertSame(5400, $result->data->overview->searchVolume);
        $this->assertSame(42, $result->data->overview->difficulty);
        $this->assertSame(0.46, $result->data->overview->cpc);
        $this->assertSame([100, 200], $result->data->overview->monthlySearches);
        $this->assertSame('vopsea lavabila', $result->data->suggestions[0]->keyword);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.dataforseo.test/v3/dataforseo_labs/google/keyword_suggestions/live'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('login:secret'))
                && $request[0]['location_code'] === 2642
                && $request[0]['language_code'] === 'ro'
                && $request[0]['limit'] === 20;
        });
    }

    public function test_task_errors_raise_provider_exception(): void
    {
        Http::fake([
            'api.dataforseo.test/*' => Http::response([
                'status_code' => 20000,
                'cost' => 0,
                'tasks' => [['status_code' => 40501, 'status_message' => 'Invalid Field']],
            ]),
        ]);

        $this->expectException(ProviderException::class);
        $this->provider()->keywordReport('vopsea', Market::fromKey('ro'));
    }

    public function test_http_errors_raise_provider_exception(): void
    {
        Http::fake(['api.dataforseo.test/*' => Http::response(['status_code' => 40100, 'status_message' => 'Unauthorized'], 401)]);

        $this->expectException(ProviderException::class);
        $this->provider()->keywordReport('vopsea', Market::fromKey('ro'));
    }
}
