<?php

namespace App\Support;

class BrazilianDocument
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public static function isValidCpf(?string $value): bool
    {
        $cpf = self::digits($value);

        if (strlen($cpf) !== 11 || self::allDigitsEqual($cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;

            for ($i = 0; $i < $t; $i++) {
                $sum += ((int) $cpf[$i]) * (($t + 1) - $i);
            }

            $digit = ((10 * $sum) % 11) % 10;

            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function isValidForType(?string $type, ?string $value): bool
    {
        if ($type === 'individual') {
            return self::isValidCpf($value);
        }

        if ($type === 'company') {
            return self::isValidCnpj($value);
        }

        return false;
    }

    public static function isValidCnpj(?string $value): bool
    {
        $cnpj = self::digits($value);

        if (strlen($cnpj) !== 14 || self::allDigitsEqual($cnpj)) {
            return false;
        }

        $weightsFirst = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weightsSecond = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $firstDigit = self::calculateCnpjDigit($cnpj, $weightsFirst);
        $secondDigit = self::calculateCnpjDigit($cnpj, $weightsSecond);

        return $cnpj[12] == (string) $firstDigit && $cnpj[13] == (string) $secondDigit;
    }

    public static function format(string $document): string
    {
        $digits = self::digits($document);

        if (strlen($digits) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $digits;
        }

        if (strlen($digits) === 14) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits) ?? $digits;
        }

        return $digits;
    }

    private static function allDigitsEqual(string $value): bool
    {
        return preg_match('/^(\d)\1+$/', $value) === 1;
    }

    private static function calculateCnpjDigit(string $cnpj, array $weights): int
    {
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += ((int) $cnpj[$index]) * $weight;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
