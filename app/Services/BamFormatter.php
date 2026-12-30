<?php

namespace App\Services;

final class BamFormatter
{
    public function format(float $amount, string $locale = 'bs'): string
    {
        return number_format(
            $amount,
            2,
            $locale === 'en' ? '.' : ',',
            $locale === 'en' ? ',' : '.',
        ).' KM';
    }

    public function percent(float $value): string
    {
        return number_format($value, 1, app()->getLocale() === 'en' ? '.' : ',', '.').'%';
    }
}
