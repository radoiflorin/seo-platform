<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Planul nu se poate seta prin formulare (mass assignment); se schimbă
     * doar din cod, de exemplu: php artisan user:plan email@exemplu.ro pro
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'plan' => 'free',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Configurația planului curent din config/plans.php.
     *
     * @return array{name: string, price_eur: float|int, limits: array<string, int|null>}
     */
    public function planConfig(): array
    {
        return config("plans.plans.{$this->plan}") ?? config('plans.plans.'.config('plans.default'));
    }

    /** Limita lunară pentru o funcție; null înseamnă fără limită. */
    public function limitFor(string $feature): ?int
    {
        $limits = $this->planConfig()['limits'];

        return array_key_exists($feature, $limits) ? $limits[$feature] : 0;
    }

    public function seoRequests(): HasMany
    {
        return $this->hasMany(SeoRequest::class);
    }
}
