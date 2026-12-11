<?php

namespace App\Services\Export;

use App\Models\ExportRun;
use App\Services\Export\Writers\CsvWriter;
use App\Services\Export\Writers\ExportWriter;
use App\Services\Export\Writers\XlsxWriter;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * L'unico punto d'ingresso dell'esportazione.
 *
 * Il controller sceglie profilo, filtri, colonne e formato; da qui in poi
 * il percorso e sempre lo stesso: query, conteggio, registrazione, scrittura.
 */
class ExportService
{
    /**
     * Quante righe produrrebbe questa combinazione di filtri. Serve a far
     * vedere il numero prima di generare il file.
     *
     * @param  array<string, mixed>  $filters
     */
    public function count(ExportProfile $profile, array $filters): int
    {
        $query = $profile->newQuery();
        $profile->applyFilters($query, $filters);

        return (new ExportDataset($profile, $query, $profile->defaultColumnKeys()))->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>|null  $columns
     */
    public function download(ExportProfile $profile, array $filters, ?array $columns, string $format): StreamedResponse
    {
        $query = $profile->newQuery();
        $applied = $profile->applyFilters($query, $filters);
        $columnKeys = $profile->resolveColumnKeys($columns);

        $dataset = new ExportDataset($profile, $query, $columnKeys);
        $rowCount = $dataset->count();

        $writer = $this->writerFor($format);
        $fileName = $this->fileName($profile, $writer->extension());

        $run = ExportRun::create([
            'user_id' => Auth::id(),
            'profile' => $profile->key,
            'format' => $writer->extension(),
            'filters_json' => $applied === [] ? null : $applied,
            'columns_json' => $columnKeys,
            'row_count' => $rowCount,
            'file_name' => $fileName,
        ]);

        ActivityLogger::log(ActivityLogger::DATA_EXPORTED, $run, [
            'profile' => $profile->label(),
            'format' => $writer->extension(),
            'rows' => $rowCount,
            'file_name' => $fileName,
        ]);

        return $writer->download($dataset, $fileName, $this->meta($profile, $applied, $columnKeys, $rowCount));
    }

    private function writerFor(string $format): ExportWriter
    {
        return match ($format) {
            'xlsx' => new XlsxWriter,
            'csv' => new CsvWriter,
            default => throw new InvalidArgumentException("Formato di esportazione non gestito: {$format}"),
        };
    }

    private function fileName(ExportProfile $profile, string $extension): string
    {
        return sprintf('wn-crm-%s-%s.%s', str_replace('_', '-', $profile->key), now()->format('Ymd-Hi'), $extension);
    }

    /**
     * Il contenuto del foglio Informazioni: a che cosa si sta guardando, chi
     * l'ha prodotto e quando. E l'unico modo per capire, mesi dopo, da dove
     * viene un file trovato su un desktop.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $columnKeys
     * @return array<string, string>
     */
    private function meta(ExportProfile $profile, array $filters, array $columnKeys, int $rowCount): array
    {
        $described = $profile->describeFilters($filters);

        $filterText = $described === []
            ? 'Nessuno: esportazione completa'
            : collect($described)->map(fn ($value, $label) => "{$label}: {$value}")->implode(' · ');

        return [
            'Profilo' => $profile->label(),
            'Generato da' => Auth::user()?->name ?? 'Sistema',
            'Data e ora' => now()->format(ValueFormatter::DATETIME),
            'Filtri applicati' => $filterText,
            'Colonne' => collect($columnKeys)->map(fn (string $key) => $profile->columnLabel($key))->implode(' · '),
            'Righe' => (string) $rowCount,
            'Avvertenza' => 'File di sola lettura. Non e reimportabile nel CRM: le modifiche alle anagrafiche si fanno nel CRM.',
        ];
    }
}
