<?php

namespace App\Seo\Exceptions;

use RuntimeException;

abstract class SeoException extends RuntimeException
{
    /** Mesaj sigur de arătat utilizatorului. */
    abstract public function userMessage(): string;
}
