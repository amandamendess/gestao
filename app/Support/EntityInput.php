<?php

namespace App\Support;

class EntityInput
{
    public const TYPES = ['individual', 'company'];

    public const STATES = [
        'AC',
        'AL',
        'AP',
        'AM',
        'BA',
        'CE',
        'DF',
        'ES',
        'GO',
        'MA',
        'MT',
        'MS',
        'MG',
        'PA',
        'PB',
        'PR',
        'PE',
        'PI',
        'RJ',
        'RN',
        'RS',
        'RO',
        'RR',
        'SC',
        'SP',
        'SE',
        'TO',
    ];

    public static function normalizeBase(array $data): array
    {
        $data['document'] = self::digits($data['document'] ?? null);
        $data['zip_code'] = self::digits($data['zip_code'] ?? null);
        $data['phone'] = self::digits($data['phone'] ?? null);
        $data['mobile'] = self::digits($data['mobile'] ?? null);

        if (array_key_exists('contact_phone', $data)) {
            $data['contact_phone'] = self::digits($data['contact_phone']);
        }

        foreach (['email', 'contact_email'] as $emailField) {
            if (array_key_exists($emailField, $data)) {
                $data[$emailField] = isset($data[$emailField])
                    ? strtolower((string) $data[$emailField])
                    : null;
            }
        }

        if (array_key_exists('state', $data)) {
            $data['state'] = isset($data['state']) ? strtoupper((string) $data['state']) : null;
        }

        return self::emptyStringsToNull($data);
    }

    public static function trimInputs(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            }
        }

        return $data;
    }

    public static function normalizeText(?string $value): string
    {
        $trimmed = trim((string) $value);

        return preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed;
    }

    public static function emptyStringsToNull(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($value === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }

    public static function digits(?string $value): string
    {
        return BrazilianDocument::digits($value);
    }
}
