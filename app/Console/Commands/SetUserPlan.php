<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Schimbă manual planul unui utilizator, până când adăugăm plățile Stripe.
 */
class SetUserPlan extends Command
{
    protected $signature = 'user:plan {email} {plan}';

    protected $description = 'Setează planul de abonament al unui utilizator (free, start, pro, agency)';

    public function handle(): int
    {
        $plan = $this->argument('plan');
        $plans = array_keys(config('plans.plans'));

        if (! in_array($plan, $plans, true)) {
            $this->error('Plan necunoscut. Variante: '.implode(', ', $plans));

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Nu există utilizator cu acest e-mail.');

            return self::FAILURE;
        }

        $user->forceFill(['plan' => $plan])->save();
        $this->info("{$user->email} are acum planul $plan.");

        return self::SUCCESS;
    }
}
