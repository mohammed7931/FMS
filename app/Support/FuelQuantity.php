<?php

namespace App\Support;

use InvalidArgumentException;

/** Convert decimal liters to integer centiliters without floating-point rounding. */
final class FuelQuantity
{
    public static function parse(string $value): int
    {
        if (!preg_match('/\A\d{1,9}(?:\.\d{1,2})?\z/', $value)) {
            throw new InvalidArgumentException('أدخل كمية صحيحة بحد أقصى منزلتين عشريتين.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');
        $amount = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($amount <= 0) {
            throw new InvalidArgumentException('الكمية يجب أن تكون أكبر من صفر.');
        }
        return $amount;
    }

    public static function preview(string $value): int
    {
        try {
            return self::parse($value);
        } catch (InvalidArgumentException) {
            return 0;
        }
    }
}
