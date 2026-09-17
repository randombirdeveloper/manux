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
            $headers[] = $col->label;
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
                    $line[] = is_string($enc) ? $enc : '';
                } else {
                    $line[] = (string)$val;
                }
            }
            fputcsv($output, $line, ',', '"', "\\");
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return is_string($csv) ? $csv : '';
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
