<?php

namespace App\Support\Matching;

use App\Models\Organization;
use Illuminate\Support\Collection;

/**
 * Cerca le organizzazioni già in anagrafica che potrebbero corrispondere a
 * un nome dichiarato (dal lead o, in futuro, da una riga di import).
 *
 * Nessun match viene mai applicato da solo: la classe restituisce candidati
 * con il motivo e un livello di certezza, la decisione resta all'operatore.
 *
 * Il confronto sui nomi avviene in PHP su tutta la tabella: alle dimensioni
 * di questo archivio (centinaia di righe) è irrilevante. Se un giorno le
 * organizzazioni diventassero decine di migliaia, va introdotta una colonna
 * con il nome normalizzato e un indice.
 */
class OrganizationMatcher
{
    public const CERTAIN = 'certain';
    public const PROBABLE = 'probable';
    public const SUSPECT = 'suspect';

    protected const SIMILARITY_THRESHOLD = 85.0;

    /**
     * @return Collection<int, array{organization: Organization, level: string, reason: string}>
     */
    public function candidatesFor(?string $name, ?string $vatNumber = null, ?string $taxCode = null): Collection
    {
        $normalizedName = NameNormalizer::organization($name);
        $vatNumber = $this->digits($vatNumber);
        $taxCode = NameNormalizer::basic($taxCode);

        if ($normalizedName === '' && $vatNumber === '' && $taxCode === '') {
            return collect();
        }

        $results = collect();

        Organization::query()
            ->with('organizationType')
            ->orderByRaw('COALESCE(name, legal_name)')
            ->get()
            ->each(function (Organization $organization) use ($results, $normalizedName, $vatNumber, $taxCode) {
                $match = $this->evaluate($organization, $normalizedName, $vatNumber, $taxCode);

                if ($match !== null) {
                    $results->push($match);
                }
            });

        $order = [self::CERTAIN => 1, self::PROBABLE => 2, self::SUSPECT => 3];

        return $results
            ->sortBy(fn (array $row) => $order[$row['level']])
            ->values();
    }

    /**
     * Esiste già un'organizzazione con questa partita IVA?
     * Usato per bloccare la creazione al volo di un duplicato certo.
     */
    public function findByVatNumber(?string $vatNumber): ?Organization
    {
        $vatNumber = $this->digits($vatNumber);

        if ($vatNumber === '') {
            return null;
        }

        return Organization::query()
            ->whereNotNull('vat_number')
            ->get(['id', 'name', 'legal_name', 'vat_number', 'organization_type_id'])
            ->first(fn (Organization $organization) => $this->digits($organization->vat_number) === $vatNumber);
    }

    /**
     * @return array{organization: Organization, level: string, reason: string}|null
     */
    protected function evaluate(Organization $organization, string $normalizedName, string $vatNumber, string $taxCode): ?array
    {
        if ($vatNumber !== '' && $this->digits($organization->vat_number) === $vatNumber) {
            return $this->row($organization, self::CERTAIN, 'Stessa partita IVA');
        }

        if ($taxCode !== '' && NameNormalizer::basic($organization->tax_code) === $taxCode) {
            return $this->row($organization, self::CERTAIN, 'Stesso codice fiscale');
        }

        if ($normalizedName === '') {
            return null;
        }

        $candidates = array_filter([
            NameNormalizer::organization($organization->name),
            NameNormalizer::organization($organization->legal_name),
        ]);

        foreach ($candidates as $candidate) {
            if ($candidate === $normalizedName) {
                return $this->row($organization, self::PROBABLE, 'Stesso nome');
            }
        }

        foreach ($candidates as $candidate) {
            $similarity = NameNormalizer::similarity($candidate, $normalizedName);

            if ($similarity >= self::SIMILARITY_THRESHOLD) {
                return $this->row(
                    $organization,
                    self::SUSPECT,
                    'Nome simile (' . round($similarity) . '%)'
                );
            }
        }

        return null;
    }

    protected function row(Organization $organization, string $level, string $reason): array
    {
        return [
            'organization' => $organization,
            'level' => $level,
            'reason' => $reason,
        ];
    }

    protected function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }
}
