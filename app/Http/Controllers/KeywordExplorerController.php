<?php

namespace App\Http\Controllers;

use App\Seo\Data\Market;
use App\Seo\Exceptions\SeoException;
use App\Seo\SeoGateway;
use App\Seo\UsageMeter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KeywordExplorerController extends Controller
{
    public function __invoke(Request $request, SeoGateway $gateway, UsageMeter $meter): Response
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:120'],
            'market' => ['nullable', 'string', Rule::in(array_keys(config('seo.markets')))],
        ]);

        $user = $request->user();
        $keyword = SeoGateway::normalizeKeyword($validated['keyword'] ?? '');
        $marketKey = $validated['market'] ?? config('seo.default_market');

        $report = null;
        $fromCache = false;
        $error = null;

        if ($keyword !== '') {
            try {
                $result = $gateway->keywordReport($user, $keyword, Market::fromKey($marketKey));
                $report = $result->data->toArray();
                $fromCache = $result->fromCache;
            } catch (SeoException $e) {
                report($e);
                $error = $e->userMessage();
            }
        }

        return Inertia::render('keywords/index', [
            'markets' => collect(config('seo.markets'))->map(fn ($m, $key) => ['key' => $key, 'label' => $m['label']])->values(),
            'filters' => ['keyword' => $keyword, 'market' => $marketKey],
            'report' => $report,
            'fromCache' => $fromCache,
            'error' => $error,
            'usage' => [
                'used' => $meter->usedThisMonth($user, SeoGateway::KEYWORD_LOOKUPS),
                'limit' => $user->limitFor(SeoGateway::KEYWORD_LOOKUPS),
            ],
        ]);
    }
}
