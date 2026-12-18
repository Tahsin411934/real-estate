<?php

namespace Modules\Projects\Services;

use Illuminate\Validation\ValidationException;

class PropertyPricing
{
    public static function apply(array $data): array
    {
        if (($data['type'] ?? 'flat') !== 'flat' || ($data['price_per_sqft'] ?? null) === null || $data['price_per_sqft'] === '') return $data;
        $data['asking_price'] = self::total((string) $data['area_sqft'], (string) $data['price_per_sqft']);
        return $data;
    }

    public static function total(string $area, string $rate): string
    {
        $scaled = function (string $value): string {
            if (!preg_match('/^[0-9]+(?:[.][0-9]{1,2})?$/', $value)) {
                throw ValidationException::withMessages(['price_per_sqft' => 'Area and rate must be positive decimals with at most two decimal places.']);
            }
            [$whole, $fraction] = array_pad(explode('.', $value), 2, '');
            return ltrim($whole.str_pad($fraction, 2, '0'), '0') ?: '0';
        };
        $a = $scaled($area); $b = $scaled($rate);
        $digits = array_fill(0, strlen($a) + strlen($b), 0);
        for ($i = strlen($a) - 1; $i >= 0; $i--) {
            for ($j = strlen($b) - 1; $j >= 0; $j--) {
                $sum = $digits[$i + $j + 1] + ((int) $a[$i] * (int) $b[$j]);
                $digits[$i + $j + 1] = $sum % 10;
                $digits[$i + $j] += intdiv($sum, 10);
            }
        }
        $product = str_pad(ltrim(implode('', $digits), '0') ?: '0', 3, '0', STR_PAD_LEFT);
        $cents = ltrim(substr($product, 0, -2), '0') ?: '0';
        if (strlen($cents) > 16) throw ValidationException::withMessages(['price_per_sqft' => 'Calculated price exceeds the supported amount.']);
        $cents = (int) $cents + ((int) substr($product, -2) >= 50 ? 1 : 0);
        if ($cents > 9999999999999999) throw ValidationException::withMessages(['price_per_sqft' => 'Calculated price exceeds the supported amount.']);
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
