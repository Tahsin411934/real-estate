<?php

namespace Modules\Projects\Services;

use Illuminate\Validation\ValidationException;

class SubscriptionRate
{
    public const RULE = 'regex:/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/';

    public static function agreed(object $plan, mixed $amount = null): int
    {
        if ($amount === null || $amount === '') return (int) $plan->monthly_amount_minor;
        if (!is_scalar($amount) || !preg_match('/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/', (string) $amount)) {
            throw ValidationException::withMessages(['monthly_amount' => 'Enter a valid BDT amount with up to two decimal places.']);
        }
        [$whole, $fraction] = array_pad(explode('.', (string) $amount), 2, '');
        $minor = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if (((int) $plan->monthly_amount_minor === 0 && $minor !== 0) || ((int) $plan->monthly_amount_minor > 0 && $minor === 0)) {
            throw ValidationException::withMessages(['monthly_amount' => 'Free plans must stay free. A paid plan requires a positive monthly amount.']);
        }
        return $minor;
    }
}
