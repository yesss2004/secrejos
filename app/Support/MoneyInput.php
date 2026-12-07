<?php

namespace App\Support;

class MoneyInput
{
    public static function normalize(mixed $value): mixed
    {
        if (!is_scalar($value)) {
            return $value;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $value)) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }

        if (preg_match('/^\d+(?:,\d{1,2})$/', $value)) {
            return str_replace(',', '.', $value);
        }

        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            return $value;
        }

        return $value;
    }
}
