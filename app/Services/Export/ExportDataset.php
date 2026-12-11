<?php

namespace App\Services\Export;

use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Le righe da scrivere: intestazioni, tipi e un generatore di righe.
 *
 * I valori escono grezzi (Carbon, bool, int, string, null): la formattazione
 * e responsabilita del writer, perche xlsx e csv formattano in modo diverso.
 */
class ExportDataset
{
    /**
     * @param  array<int, string>  $columnKeys
     */
    public function __construct(
        private readonly ExportProfile $profile,
        private readonly Builder $query,
        private readonly array $columnKeys,
    ) {}

    public function profile(): ExportProfile
    {
        return $this->profile;
    }

    /**
     * @return array<int, string>
     */
    public function columnKeys(): array
    {
        return $this->columnKeys;
    }

    /**
     * @return array<int, string>
     */
    public function headers(): array
    {
        return array_map(fn (string $key) => $this->profile->columnLabel($key), $this->columnKeys);
    }

    /**
     * @return array<int, string>
     */
    public function types(): array
    {
        return array_map(fn (string $key) => $this->profile->columnType($key), $this->columnKeys);
    }

    /**
     * Il conteggio va fatto senza ordinamento: con ONLY_FULL_GROUP_BY un
     * SELECT COUNT(*) che si porta dietro un ORDER BY su colonna non
     * aggregata fallisce.
     */
    public function count(): int
    {
        return (clone $this->query)->reorder()->count();
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    public function rows(): Generator
    {
        // lazy() e non cursor(): cursor() non applica gli eager load, e senza
        // quelli ogni riga farebbe una query per tipo, natura, ruoli,
        // indirizzi e recapiti. lazy() pagina mantenendo l'ordinamento.
        foreach ($this->query->lazy(500) as $model) {
            $row = [];

            foreach ($this->columnKeys as $key) {
                $row[] = $this->profile->valueFor($key, $model);
            }

            yield $row;
        }
    }
}
