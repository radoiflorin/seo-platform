<?php

namespace App\Seo\Exceptions;

class QuotaExceededException extends SeoException
{
    public function __construct(public readonly string $feature, public readonly int $limit)
    {
        parent::__construct("Limita lunară pentru $feature ($limit) a fost atinsă.");
    }

    public function userMessage(): string
    {
        return "Ai folosit toate cele {$this->limit} căutări incluse luna aceasta în planul tău. Poți trece la un plan superior sau aștepta luna viitoare.";
    }
}
