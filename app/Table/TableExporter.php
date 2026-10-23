<?php

declare(strict_types=1);

namespace App\Table;

class TableExporter
{
    public static function toCsv(array $columns, array $rows): string
    {
        $output = fopen('php://temp', 'r+');
        if ($output === false) {
            return '';
        }

        $headers = [];
        foreach ($columns as $key => $col) {
            if ($key === 'actions') {
                continue;
            }
            $headers[] = self::escapeCsvCell((string)$col->label);
        }
        fputcsv($output, $headers, ',', '"', "\\");

        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $key => $col) {
                if ($key === 'actions') {
                    continue;
                }
                $val = $row[$key] ?? '';
                if (is_array($val) || is_object($val)) {
                    $enc = json_encode($val);
                    $cell = is_string($enc) ? $enc : '';
                } else {
                    $cell = (string)$val;
                }
                $line[] = self::escapeCsvCell($cell);
            }
            fputcsv($output, $line, ',', '"', "\\");
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return is_string($csv) ? $csv : '';
    }

    private static function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    public static function toJson(array $columns, array $rows): string
    {
        $cleanRows = [];
        foreach ($rows as $row) {
            $cleanRow = [];
            foreach ($columns as $key => $col) {
                if ($key === 'actions') {
                    continue;
                }
                $cleanRow[$key] = $row[$key] ?? null;
            }
            $cleanRows[] = $cleanRow;
        }

        $json = json_encode($cleanRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return is_string($json) ? $json : '[]';
    }
}
