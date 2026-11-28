<?php

namespace App\Seo\Data;

final readonly class KeywordMetrics
{
    /**
     * @param  array<int, int>  $monthlySearches  ultimele 12 luni, de la cea mai veche la cea mai nouă
     */
    public function __construct(
        public string $keyword,
        public ?int $searchVolume,
        public ?float $cpc,
        public ?float $competition,
        public ?int $difficulty,
        public ?string $intent,
        public array $monthlySearches = [],
    ) {}

    public function toArray(): array
    {
        return [
            'keyword' => $this->keyword,
            'search_volume' => $this->searchVolume,
            'cpc' => $this->cpc,
            'competition' => $this->competition,
            'difficulty' => $this->difficulty,
            'intent' => $this->intent,
            'monthly_searches' => $this->monthlySearches,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['keyword'],
            $data['search_volume'],
            $data['cpc'],
            $data['competition'],
            $data['difficulty'],
            $data['intent'],
            $data['monthly_searches'] ?? [],
        );
    }
}
