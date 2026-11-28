<?php

namespace App\Seo\Providers;

use App\Seo\Contracts\SeoDataProvider;
use App\Seo\Data\KeywordMetrics;
use App\Seo\Data\KeywordReport;
use App\Seo\Data\Market;
use App\Seo\Data\ProviderResult;

/**
 * Date inventate, dar stabile (același cuvânt dă mereu aceleași cifre),
 * pentru dezvoltare locală fără cont DataForSEO. Nu costă nimic.
 */
class FakeSeoDataProvider implements SeoDataProvider
{
    private const MODIFIERS = ['ieftin', 'pret', 'online', 'bucuresti', 'cluj', 'recenzii', 'cel mai bun', 'oferta', 'magazin', 'pareri', '2026', 'cum aleg'];

    private const INTENTS = ['informational', 'commercial', 'transactional', 'navigational'];

    public function name(): string
    {
        return 'fake';
    }

    public function keywordReport(string $keyword, Market $market, int $limit = 50): ProviderResult
    {
        $suggestions = [];
        foreach (array_slice(self::MODIFIERS, 0, $limit) as $i => $modifier) {
            $suggestions[] = $this->metrics($i % 2 ? "$modifier $keyword" : "$keyword $modifier", $market);
        }

        usort($suggestions, fn ($a, $b) => $b->searchVolume <=> $a->searchVolume);

        return new ProviderResult(new KeywordReport($this->metrics($keyword, $market), $suggestions), 0.0);
    }

    private function metrics(string $keyword, Market $market): KeywordMetrics
    {
        $seed = crc32($market->key.'|'.mb_strtolower($keyword));
        mt_srand($seed);

        $volume = (int) round(mt_rand(10, 40000) / (1 + substr_count($keyword, ' ')), -1);
        $monthly = [];
        for ($m = 0; $m < 12; $m++) {
            $monthly[] = max(0, (int) round($volume * (0.7 + mt_rand(0, 60) / 100), -1));
        }

        $result = new KeywordMetrics(
            keyword: $keyword,
            searchVolume: $volume,
            cpc: mt_rand(5, 300) / 100,
            competition: mt_rand(0, 100) / 100,
            difficulty: mt_rand(0, 100),
            intent: self::INTENTS[mt_rand(0, 3)],
            monthlySearches: $monthly,
        );

        mt_srand();

        return $result;
    }
}
