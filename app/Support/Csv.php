<?php

namespace App\Support;

class Csv
{
    /** @param resource $stream */
    public static function write($stream, array $fields): void
    {
        $safeFields = array_map(static function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^[=+@\-\t\r\n]|^\s+[=+@\-]/u', $value)) {
                return "'".$value;
            }

            return $value;
        }, $fields);

        fputcsv($stream, $safeFields, ',', '"', '');
    }
}
