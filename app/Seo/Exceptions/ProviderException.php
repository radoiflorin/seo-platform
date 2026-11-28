<?php

namespace App\Seo\Exceptions;

class ProviderException extends SeoException
{
    public function userMessage(): string
    {
        return 'Furnizorul de date nu a răspuns corect. Încearcă din nou peste câteva minute.';
    }
}
