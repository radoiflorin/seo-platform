<?php

namespace App\Seo;

final readonly class GatewayResult
{
    public function __construct(
        public mixed $data,
        public bool $fromCache,
    ) {}
}
