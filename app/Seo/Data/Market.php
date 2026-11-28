<?php

namespace App\Seo\Data;

use InvalidArgumentException;

final readonly class Market
{
    public function __construct(
        public string $key,
        public string $label,
        public int $locationCode,
        public string $languageCode,
    ) {}

    public static function fromKey(string $key): self
    {
        $market = config("seo.markets.$key");

        if (! $market) {
            throw new InvalidArgumentException("Piață necunoscută: $key");
        }

        return new self($key, $market['label'], $market['location_code'], $market['language_code']);
    }
}
