<?php

namespace App\Seo\Data;

/**
 * Răspunsul complet pentru Keyword Explorer: cuvântul căutat și sugestiile.
 */
final readonly class KeywordReport
{
    /**
     * @param  list<KeywordMetrics>  $suggestions
     */
    public function __construct(
        public ?KeywordMetrics $overview,
        public array $suggestions,
    ) {}

    public function toArray(): array
    {
        return [
            'overview' => $this->overview?->toArray(),
            'suggestions' => array_map(fn (KeywordMetrics $k) => $k->toArray(), $this->suggestions),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['overview'] ? KeywordMetrics::fromArray($data['overview']) : null,
            array_map(fn (array $k) => KeywordMetrics::fromArray($k), $data['suggestions']),
        );
    }
}
