<?php

namespace App\Services\Export\Writers;

use App\Services\Export\ExportDataset;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ExportWriter
{
    public function extension(): string;

    /**
     * @param  array<string, string>  $meta  righe del foglio Informazioni
     */
    public function download(ExportDataset $dataset, string $fileName, array $meta): StreamedResponse;
}
