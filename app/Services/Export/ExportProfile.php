<?php

namespace App\Services\Export;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Un profilo di esportazione letto da config/crm_export.php.
 *
 * Tutto cio che distingue un profilo dall'altro sta nel config: qui c'e
 * solo il modo di interrogarlo.
 */
class ExportProfile
{
    private function __construct(
        public readonly string $key,
        private readonly array $definition,
    ) {}

    /**
     * @return array<string, self>
     */
    public static function all(): array
    {
        $profiles = [];

        foreach ((array) config('crm_export', []) as $key => $definition) {
            if (is_array($definition)) {
                $profiles[$key] = new self((string) $key, $definition);
            }
        }

        return $profiles;
    }

    public static function exists(?string $key): bool
    {
        return $key !== null && is_array(config("crm_export.{$key}"));
    }

    public static function find(string $key): self
    {
        $definition = config("crm_export.{$key}");

        if (! is_array($definition)) {
            throw new InvalidArgumentException("Profilo di esportazione sconosciuto: {$key}");
        }

        return new self($key, $definition);
    }

    /**
     * Il profilo da mostrare quando non ne e stato scelto nessuno.
     */
    public static function first(): self
    {
        $profiles = self::all();

        if ($profiles === []) {
            throw new InvalidArgumentException('Nessun profilo di esportazione configurato.');
        }

        return reset($profiles);
    }

    public static function labelFor(string $key): string
    {
        return (string) config("crm_export.{$key}.label", $key);
    }

    public function label(): string
    {
        return (string) ($this->definition['label'] ?? $this->key);
    }

    public function description(): ?string
    {
        return $this->definition['description'] ?? null;
    }

    public function sheetName(): string
    {
        return (string) ($this->definition['sheet_name'] ?? $this->label());
    }

    /**
     * @return array<int, string>
     */
    public function formats(): array
    {
        $formats = $this->definition['formats'] ?? ['xlsx'];

        return array_values(array_filter($formats, 'is_string'));
    }

    public function supportsFormat(?string $format): bool
    {
        return $format !== null && in_array($format, $this->formats(), true);
    }

    public function defaultFormat(): string
    {
        return $this->formats()[0] ?? 'xlsx';
    }

    public function newQuery(): Builder
    {
        return ($this->definition['query'])();
    }

    // --- Filtri -------------------------------------------------------------

    /**
     * @return array<string, array<string, mixed>>
     */
    public function filterDefinitions(): array
    {
        return $this->definition['filters'] ?? [];
    }

    /**
     * Le voci del menu a tendina di un filtro, risolte adesso: le anagrafiche
     * cambiano a runtime, quindi non possono essere un elenco fisso.
     *
     * @return array<int|string, string>
     */
    public function filterOptions(string $key): array
    {
        $options = $this->filterDefinitions()[$key]['options'] ?? [];

        return is_callable($options) ? $options() : (array) $options;
    }

    /**
     * Applica alla query i soli filtri valorizzati.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed> i filtri effettivamente applicati
     */
    public function applyFilters(Builder $query, array $values): array
    {
        $applied = [];

        foreach ($this->filterDefinitions() as $key => $definition) {
            $value = $values[$key] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '' || ! isset($definition['apply'])) {
                continue;
            }

            ($definition['apply'])($query, $value);

            $applied[$key] = $value;
        }

        return $applied;
    }

    /**
     * I filtri in forma leggibile, per il foglio Informazioni e lo storico.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public function describeFilters(array $values): array
    {
        $described = [];

        foreach ($values as $key => $value) {
            $definition = $this->filterDefinitions()[$key] ?? null;

            if ($definition === null) {
                $described[$key] = (string) $value;

                continue;
            }

            $label = (string) ($definition['label'] ?? $key);
            $options = ($definition['type'] ?? 'text') === 'select' ? $this->filterOptions($key) : [];

            $described[$label] = (string) ($options[$value] ?? $value);
        }

        return $described;
    }

    // --- Colonne ------------------------------------------------------------

    /**
     * @return array<string, array<string, mixed>>
     */
    public function columnDefinitions(): array
    {
        return $this->definition['columns'] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function columnKeys(): array
    {
        return array_keys($this->columnDefinitions());
    }

    /**
     * @return array<int, string>
     */
    public function defaultColumnKeys(): array
    {
        $keys = [];

        foreach ($this->columnDefinitions() as $key => $definition) {
            if (($definition['default'] ?? false) === true) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Le colonne richieste, ridotte a quelle dichiarate e rimesse nell'ordine
     * del config: l'ordine delle colonne nel file non dipende da quello in
     * cui l'utente le ha spuntate.
     *
     * @param  array<int, string>|null  $requested
     * @return array<int, string>
     */
    public function resolveColumnKeys(?array $requested): array
    {
        if ($requested === null || $requested === []) {
            return $this->defaultColumnKeys();
        }

        $requested = array_filter($requested, 'is_string');

        $keys = array_values(array_intersect($this->columnKeys(), $requested));

        return $keys === [] ? $this->defaultColumnKeys() : $keys;
    }

    public function columnLabel(string $key): string
    {
        return (string) ($this->columnDefinitions()[$key]['label'] ?? $key);
    }

    public function columnType(string $key): string
    {
        return (string) ($this->columnDefinitions()[$key]['type'] ?? 'text');
    }

    public function isDefaultColumn(string $key): bool
    {
        return ($this->columnDefinitions()[$key]['default'] ?? false) === true;
    }

    public function valueFor(string $key, object $model): mixed
    {
        $value = $this->columnDefinitions()[$key]['value'] ?? null;

        return is_callable($value) ? $value($model) : null;
    }
}
