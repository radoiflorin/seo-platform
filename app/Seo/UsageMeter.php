<?php

namespace App\Seo;

use App\Models\SeoRequest;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Socotește consumul: câte cereri plătite a făcut un utilizator luna
 * aceasta și cât a cheltuit platforma azi, în total.
 */
class UsageMeter
{
    /** Cereri care consumă din limită (cele din cache nu se numără). */
    public function usedThisMonth(User $user, string $feature): int
    {
        return SeoRequest::query()
            ->where('user_id', $user->id)
            ->where('feature', $feature)
            ->where('from_cache', false)
            ->where('created_at', '>=', Carbon::now()->startOfMonth())
            ->count();
    }

    public function remaining(User $user, string $feature): ?int
    {
        $limit = $user->limitFor($feature);

        return $limit === null ? null : max(0, $limit - $this->usedThisMonth($user, $feature));
    }

    public function spentTodayUsd(): float
    {
        return (float) SeoRequest::query()
            ->where('created_at', '>=', Carbon::now('UTC')->startOfDay())
            ->sum('cost_usd');
    }

    public function spentThisMonthUsd(): float
    {
        return (float) SeoRequest::query()
            ->where('created_at', '>=', Carbon::now('UTC')->startOfMonth())
            ->sum('cost_usd');
    }

    /**
     * Rezumatul pentru dashboard: folosit / limită pe fiecare funcție
     * contorizată în seo_requests.
     *
     * @return array<string, array{used: int, limit: int|null}>
     */
    public function summary(User $user, array $features): array
    {
        $summary = [];
        foreach ($features as $feature) {
            $summary[$feature] = [
                'used' => $this->usedThisMonth($user, $feature),
                'limit' => $user->limitFor($feature),
            ];
        }

        return $summary;
    }
}
