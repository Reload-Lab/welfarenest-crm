<?php

namespace App\Services\Export\Writers;

use App\Services\Export\ExportDataset;
use App\Services\Export\ValueFormatter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV per Excel italiano: separatore ';' e BOM in testa.
 *
 * Senza BOM gli accenti arrivano corrotti — e un problema gia visto con i
 * nomi dell'importazione, non un'ipotesi.
 *
 * Il CSV non ha un foglio Informazioni: una riga di commento in testa
 * romperebbe qualunque parser. Per questo formato la tracciabilita vive
 * nel nome del file e in export_runs.
 */
class CsvWriter implements ExportWriter
{
    public const BOM = "\xEF\xBB\xBF";

    public const DELIMITER = ';';

    public function extension(): string
    {
        return 'csv';
    }

    public function download(ExportDataset $dataset, string $fileName, array $meta): StreamedResponse
    {
        $types = $dataset->types();

        return response()->streamDownload(function () use ($dataset, $types) {
            $handle = fopen('php://output', 'wb');

            fwrite($handle, self::BOM);

            // L'escape e passato esplicitamente: dalla 8.4 ometterlo e
            // deprecato, e il server di produzione gira su php83.
            fputcsv($handle, $dataset->headers(), self::DELIMITER, '"', '\\');

            foreach ($dataset->rows() as $row) {
                fputcsv($handle, ValueFormatter::rowToText($row, $types), self::DELIMITER, '"', '\\');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
