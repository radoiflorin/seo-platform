<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoRequest extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'feature', 'provider', 'query', 'market', 'from_cache', 'cost_usd'];

    protected function casts(): array
    {
        return [
            'from_cache' => 'boolean',
            'cost_usd' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
