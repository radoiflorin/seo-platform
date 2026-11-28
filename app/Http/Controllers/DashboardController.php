<?php

namespace App\Http\Controllers;

use App\Seo\SeoGateway;
use App\Seo\UsageMeter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const FEATURE_LABELS = [
        SeoGateway::KEYWORD_LOOKUPS => 'Căutări de cuvinte cheie',
    ];

    public function __invoke(Request $request, UsageMeter $meter): Response
    {
        $user = $request->user();
        $plan = $user->planConfig();

        $usage = collect($meter->summary($user, SeoGateway::METERED_FEATURES))
            ->map(fn ($u, $feature) => $u + ['feature' => $feature, 'label' => self::FEATURE_LABELS[$feature] ?? $feature])
            ->values();

        $recent = $user->seoRequests()
            ->where('feature', SeoGateway::KEYWORD_LOOKUPS)
            ->latest('id')
            ->limit(10)
            ->get(['id', 'query', 'market', 'from_cache', 'created_at']);

        return Inertia::render('dashboard', [
            'plan' => ['key' => $user->plan, 'name' => $plan['name'], 'price_eur' => $plan['price_eur']],
            'usage' => $usage,
            'recentSearches' => $recent,
        ]);
    }
}
