<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a query as a CSV download (opens cleanly in Excel / Google Sheets).
 * Rows are read in chunks so large exports use little memory.
 */
class CsvExport
{
    /**
     * @param  array<string, callable(Model): mixed>  $columns  header => value resolver
     */
    public static function download(Builder|Relation $query, array $columns, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly
            fputcsv($out, array_keys($columns));

            // lazy() keeps the query's own ordering (e.g. by date) while reading in chunks.
            foreach ($query->lazy(500) as $model) {
                fputcsv($out, array_map(fn (callable $value) => self::safe($value($model)), array_values($columns)));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise spreadsheet formulas (CSV injection): a cell typed by a user
     * that starts with = + - @ would otherwise be executed by Excel.
     */
    private static function safe(mixed $value): string
    {
        $value = match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'Yes' : 'No',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
            default => (string) $value,
        };

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
