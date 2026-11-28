<?php

namespace App\Seo\Contracts;

use App\Seo\Data\Market;
use App\Seo\Data\ProviderResult;

/**
 * Interfața comună peste furnizorii de date SEO. Codul aplicației vorbește
 * doar cu această interfață, deci DataForSEO poate fi înlocuit fără să
 * atingem controllerele sau paginile.
 *
 * Nu apela furnizorul direct din controllere: treci prin SeoGateway, care
 * verifică limitele, cache-ul și plafonul zilnic.
 */
interface SeoDataProvider
{
    public function name(): string;

    /**
     * Metricile cuvântului căutat plus cuvinte înrudite.
     * ProviderResult::$data este un App\Seo\Data\KeywordReport.
     */
    public function keywordReport(string $keyword, Market $market, int $limit = 50): ProviderResult;
}
