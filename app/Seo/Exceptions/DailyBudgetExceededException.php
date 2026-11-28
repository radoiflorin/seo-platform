<?php

namespace App\Seo\Exceptions;

class DailyBudgetExceededException extends SeoException
{
    public function userMessage(): string
    {
        return 'Serviciul de date este temporar indisponibil pentru căutări noi. Rezultatele salvate merg în continuare. Încearcă din nou mâine.';
    }
}
