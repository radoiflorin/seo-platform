<?php

namespace App\Console\Commands;

use App\Models\SeoRequest;
use App\Seo\UsageMeter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Arată cât am cheltuit pe date SEO: azi, luna aceasta și pe funcții.
 */
class SeoSpend extends Command
{
    protected $signature = 'seo:spend';

    protected $description = 'Cheltuiala pe datele SEO (azi și luna curentă)';

    public function handle(UsageMeter $meter): int
    {
        $this->line(sprintf('Azi:          $%.4f din plafonul de $%.2f', $meter->spentTodayUsd(), config('seo.daily_budget_usd')));
        $this->line(sprintf('Luna aceasta: $%.4f', $meter->spentThisMonthUsd()));

        $rows = SeoRequest::query()
            ->where('created_at', '>=', Carbon::now('UTC')->startOfMonth())
            ->selectRaw('feature, count(*) as total, sum(case when from_cache then 1 else 0 end) as cached, sum(cost_usd) as cost')
            ->groupBy('feature')
            ->get()
            ->map(fn ($r) => [$r->feature, $r->total, $r->cached, sprintf('$%.4f', $r->cost)]);

        $this->table(['Funcție', 'Cereri', 'Din cache', 'Cost'], $rows);

        return self::SUCCESS;
    }
}
