<?php

namespace App\Seo\Data;

/**
 * Orice apel la furnizor întoarce datele și costul real, în dolari,
 * ca punctul central să poată ține evidența cheltuielilor.
 */
final readonly class ProviderResult
{
    public function __construct(
        public mixed $data,
        public float $costUsd,
    ) {}
}
