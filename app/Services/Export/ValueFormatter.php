<?php

namespace App\Services\Export;

use DateTimeInterface;

/**
 * Conversione dei valori grezzi in testo, per i formati che conoscono solo
 * stringhe (CSV) e per il foglio Informazioni.
 */
final class ValueFormatter
{
    public const DATE = 'd/m/Y';

    public const DATETIME = 'd/m/Y H:i';

    public static function toText(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($type === 'boolean' || is_bool($value)) {
            return $value ? 'Sì' : 'No';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format($type === 'date' ? self::DATE : self::DATETIME);
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn ($item) => self::toText($item, 'text'), $value));
        }

        return (string) $value;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<int, string>  $types
     * @return array<int, string>
     */
    public static function rowToText(array $row, array $types): array
    {
        $text = [];

        foreach ($row as $index => $value) {
            $text[] = self::toText($value, $types[$index] ?? 'text');
        }

        return $text;
    }
}
