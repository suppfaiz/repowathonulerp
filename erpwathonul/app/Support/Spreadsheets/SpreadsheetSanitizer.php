<?php

namespace App\Support\Spreadsheets;

/**
 * Neutralizes spreadsheet formula injection (CSV/XLSX) by prefixing dangerous leading characters.
 */
class SpreadsheetSanitizer
{
    private const DANGEROUS_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        $trimmed = ltrim($value, ' ');
        $firstChar = mb_substr($value, 0, 1);
        $firstNonSpace = $trimmed !== '' ? mb_substr($trimmed, 0, 1) : '';

        if (in_array($firstChar, self::DANGEROUS_PREFIXES, true) || in_array($firstNonSpace, self::DANGEROUS_PREFIXES, true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    public function sanitizeRow(array $row): array
    {
        return array_map(fn (mixed $cell): mixed => $this->sanitizeCell($cell), $row);
    }
}
