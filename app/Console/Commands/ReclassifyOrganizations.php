<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\OrganizationNature;
use App\Models\OrganizationRole;
use App\Models\OrganizationSector;
use App\Models\OrganizationType;
use App\Support\AuditContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rimappatura delle organizzazioni dopo lo scorporo della classificazione
 * (revisione del foglio TAG_CRM.xlsx, dicembre 2026).
 *
 * Il comando fa solo cio che e meccanicamente sicuro:
 *
 *  - rinomina le tipologie rimaste (il seeder e insert-only e non tocca
 *    le righe gia in archivio);
 *  - assegna il ruolo "istituzione" alle organizzazioni che avevano la
 *    tipologia Istituzione ma non il ruolo;
 *  - compila natura e settore quando sono deducibili dalla vecchia
 *    tipologia in modo univoco, e solo se il campo e ancora vuoto;
 *  - sposta le organizzazioni della tipologia duplicata "comunizazione"
 *    sulla voce buona;
 *  - disattiva le tipologie uscite dall'elenco.
 *
 * Quello che NON fa, di proposito: inventare una tipologia nuova per le
 * organizzazioni la cui vecchia voce non ha un corrispondente. Quelle
 * restano agganciate alla tipologia disattivata e finiscono nel CSV di
 * lavorazione. Vale il principio gia adottato per l'importazione:
 * l'incompletezza si tollera, la scorrettezza no. Spostare trenta
 * istituzioni su "Altro" sarebbe una perdita di informazione
 * irreversibile fatta da un comando, non una decisione di chi conosce
 * quelle organizzazioni.
 *
 * Le scritture passano dai model, non da DB::table(), cosi il trait
 * Auditable registra ogni modifica in audit_logs. AuditContext::within()
 * marca le righe con origin "console" e il nome del comando: l'utente
 * resta NULL, ma si sa che cosa ha agito sul dato.
 */
class ReclassifyOrganizations extends Command
{
    protected $signature = 'organizations:reclassify
                            {--apply : Esegue le modifiche. Senza questa opzione il comando non scrive nulla}
                            {--report= : Percorso del CSV con le organizzazioni da smistare a mano}';

    protected $description = 'Rimappa le organizzazioni sulla nuova classificazione (natura, dimensione, settore, tipo di attività)';

    /**
     * Nuovo nome delle tipologie che restano. Il code non cambia mai: e
     * la ragione per cui 230 organizzazioni su 300 non vengono toccate.
     *
     * @var array<string, string>
     */
    private const RENAMES = [
        'societa_di_comunicazione' => 'Comunicazione e servizi',
        'formazione' => 'Formazione',
        'broker' => 'Intermediario assicurativo',
        'erogatore_sanitario' => 'Erogatore sanitario / Clinica',
        'sms' => 'SMS',
        'societa_it' => 'IT',
        'tpa' => 'TPA',
    ];

    /**
     * Per ogni tipologia esistente: che cosa se ne deduce.
     *
     * 'type'   => code della tipologia di destinazione, null = resta dov'e
     * 'nature' => natura del soggetto deducibile senza ambiguita, null = da decidere a mano
     * 'sector' => settore merceologico deducibile senza ambiguita
     * 'review' => motivo per cui le organizzazioni vanno riviste a mano
     *
     * I null non sono dimenticanze. 'altra_azienda' non assegna natura
     * perche fra le quattro organizzazioni che la usano c'e una cassa di
     * assistenza, e 'da_classificare' non la assegna perche il nome stesso
     * dice che nessuno le ha ancora guardate.
     *
     * @var array<string, array{type?: ?string, nature?: ?string, sector?: ?string, review?: string}>
     */
    private const MAP = [
        // --- Tipologie che restano ---------------------------------------
        'fondo_sanitario'              => ['nature' => 'ente'],
        'sms'                          => ['nature' => 'ente'],
        'ente_bilaterale'              => ['nature' => 'ente'],
        'fondo_pensione'               => ['nature' => 'ente'],
        'cassa_di_previdenza'          => ['nature' => 'ente'],
        'universita_centro_di_ricerca' => ['nature' => 'ente'],
        'formazione'                   => ['nature' => 'ente'],
        'erogatore_sanitario'          => ['nature' => 'azienda', 'sector' => 'terziario'],
        'tpa'                          => ['nature' => 'azienda', 'sector' => 'terziario'],
        'societa_it'                   => ['nature' => 'azienda', 'sector' => 'terziario'],
        'societa_di_comunicazione'     => ['nature' => 'azienda', 'sector' => 'terziario'],
        'cooperativa'                  => ['nature' => 'azienda'],
        'broker'                       => ['nature' => 'azienda', 'sector' => 'credito_assicurazioni'],
        'compagnia_di_assicurazione'   => ['nature' => 'azienda', 'sector' => 'credito_assicurazioni'],
        'sgr'                          => ['nature' => 'azienda', 'sector' => 'credito_assicurazioni'],
        'banca'                        => ['nature' => 'azienda', 'sector' => 'credito_assicurazioni'],
        'big_pharma'                   => ['nature' => 'azienda', 'sector' => 'chimico'],
        'studio_attuariale'            => ['nature' => 'azienda', 'sector' => 'studi_professionali'],
        'studio_legale'                => ['nature' => 'azienda', 'sector' => 'studi_professionali'],
        'studio_commercialista'        => ['nature' => 'azienda', 'sector' => 'studi_professionali'],
        'studio_consulenza_del_lavoro' => ['nature' => 'azienda', 'sector' => 'studi_professionali'],

        // --- Tipologie che escono dall'elenco ----------------------------
        // Doppione esatto: la voce buona e societa_di_comunicazione.
        'comunizazione' => [
            'type' => 'societa_di_comunicazione',
            'nature' => 'azienda',
            'sector' => 'terziario',
        ],

        // "Istituzione" diventa un ruolo, non una tipologia. Il ruolo lo
        // assegna il passo dedicato; il tipo di attivita resta da scegliere
        // perche nel nuovo elenco non esiste una voce per ministeri,
        // fondazioni e associazioni di categoria.
        'istituzione' => [
            'nature' => 'ente',
            'review' => 'Istituzione: ruolo assegnato, manca il tipo di attività',
        ],

        'societa_di_consulenza' => [
            'nature' => 'azienda',
            'review' => 'Società di consulenza non è più in elenco',
        ],

        'lavoro' => [
            'nature' => 'azienda',
            'review' => 'Agenzia per il Lavoro non è più in elenco',
        ],

        'ets' => [
            'nature' => 'ets',
            'review' => 'ETS è diventato una natura: manca il tipo di attività',
        ],

        'libero' => [
            'nature' => 'libero_professionista',
            'review' => 'Libero professionista è diventato una natura: manca il tipo di attività',
        ],

        'altra_azienda' => [
            'review' => 'Altra azienda non è più in elenco (fra queste c\'è una cassa di assistenza classificata male)',
        ],

        'utility' => [
            'review' => 'Utility non è più in elenco (entrambe sembrano classificate male)',
        ],

        'da_classificare' => [
            'review' => 'Mai classificata: il nuovo elenco ha la voce Welfare Aziendale',
        ],

        'studio_professionale' => ['review' => 'Studio professionale non è più in elenco'],
        'hr'                   => ['review' => 'Risorse Umane non è più in elenco'],
        'location'             => ['review' => 'Location Eventi non è più in elenco'],
        'pwelfare'             => ['review' => 'Provider Welfare non è più in elenco'],
        'pmi'                  => ['review' => 'PMI non è più in elenco'],
    ];

    /**
     * Tipologie da disattivare. da_classificare non e qui: e gia
     * disattivata ed e il ripiego su cui poggia il modulo di importazione.
     *
     * @var array<int, string>
     */
    private const RETIRED = [
        'altra_azienda',
        'comunizazione',
        'ets',
        'hr',
        'istituzione',
        'lavoro',
        'libero',
        'location',
        'pmi',
        'pwelfare',
        'societa_di_consulenza',
        'studio_professionale',
        'utility',
    ];

    private bool $apply = false;

    /** @var array<int, array<string, string>> */
    private array $toReview = [];

    /** @var array<string, int> */
    private array $counters = [
        'tipologie rinominate' => 0,
        'ruoli istituzione assegnati' => 0,
        'organizzazioni spostate di tipologia' => 0,
        'nature assegnate' => 0,
        'settori assegnati' => 0,
        'tipologie disattivate' => 0,
    ];

    public function handle(): int
    {
        $this->apply = (bool) $this->option('apply');

        if (! $this->preflight()) {
            return self::FAILURE;
        }

        if (! $this->apply) {
            $this->warn('Esecuzione di prova: non verrà scritto nulla. Aggiungi --apply per applicare.');
            $this->newLine();
        }

        AuditContext::within(
            ['origin' => AuditContext::ORIGIN_CONSOLE, 'command' => 'organizations:reclassify'],
            function (): void {
                DB::transaction(function (): void {
                    $this->renameTypes();
                    $this->assignInstitutionRole();
                    $this->reclassifyOrganizations();
                    $this->retireTypes();
                });
            }
        );

        $this->report();

        return self::SUCCESS;
    }

    /**
     * Senza le anagrafiche nuove il comando non ha dove scrivere. Meglio
     * fermarsi con un messaggio che dice che cosa manca.
     */
    private function preflight(): bool
    {
        $missing = [];

        foreach (['organization_natures', 'organization_sizes', 'organization_sectors'] as $table) {
            if (DB::table($table)->count() === 0) {
                $missing[] = $table;
            }
        }

        foreach (['welfare_aziendale', 'altro'] as $code) {
            if (! OrganizationType::query()->where('code', $code)->exists()) {
                $missing[] = "organization_types.{$code}";
            }
        }

        if ($missing === []) {
            return true;
        }

        $this->error('Anagrafiche non pronte: ' . implode(', ', $missing));
        $this->line('Esegui prima: php artisan db:seed --class=OrganizationNatureSeeder (e gli altri seeder della classificazione).');

        return false;
    }

    private function renameTypes(): void
    {
        foreach (self::RENAMES as $code => $name) {
            $type = OrganizationType::query()->where('code', $code)->first();

            if ($type === null || $type->name === $name) {
                continue;
            }

            $this->line("  rinomina  {$code}: «{$type->name}» → «{$name}»");
            $this->counters['tipologie rinominate']++;

            if ($this->apply) {
                $type->update(['name' => $name]);
            }
        }
    }

    /**
     * Delle 36 organizzazioni con tipologia Istituzione, quasi tutte hanno
     * gia il ruolo: senza questo passo le poche che non ce l'hanno
     * sparirebbero da ogni elenco nel momento in cui la tipologia viene
     * disattivata.
     */
    private function assignInstitutionRole(): void
    {
        $institutionType = OrganizationType::query()->where('code', 'istituzione')->first();
        $institutionRole = OrganizationRole::query()->where('code', 'institution')->first();

        if ($institutionType === null || $institutionRole === null) {
            return;
        }

        $organizations = Organization::query()
            ->where('organization_type_id', $institutionType->id)
            ->whereDoesntHave('organizationRoles', fn ($query) => $query->where('code', 'institution'))
            ->get();

        foreach ($organizations as $organization) {
            $this->line("  ruolo     #{$organization->id} {$organization->display_name}: + Istituzionale");
            $this->counters['ruoli istituzione assegnati']++;

            if ($this->apply) {
                $organization->organizationRoles()->syncWithoutDetaching([$institutionRole->id]);
            }
        }
    }

    private function reclassifyOrganizations(): void
    {
        $typesByCode = OrganizationType::query()->get()->keyBy('code');
        $typesById = $typesByCode->keyBy('id');
        $natures = OrganizationNature::query()->pluck('id', 'code');
        $sectors = OrganizationSector::query()->pluck('id', 'code');

        Organization::query()->chunkById(100, function ($organizations) use ($typesByCode, $typesById, $natures, $sectors): void {
            foreach ($organizations as $organization) {
                $currentCode = $typesById->get($organization->organization_type_id)?->code;

                if ($currentCode === null) {
                    continue;
                }

                $rule = self::MAP[$currentCode] ?? [];
                $changes = [];

                if (($targetCode = $rule['type'] ?? null) !== null && isset($typesByCode[$targetCode])) {
                    $changes['organization_type_id'] = $typesByCode[$targetCode]->id;
                    $this->counters['organizzazioni spostate di tipologia']++;
                }

                // Solo i campi ancora vuoti: il comando deve poter girare
                // due volte senza cancellare quello che nel frattempo
                // qualcuno ha corretto a mano dall'interfaccia.
                if ($organization->organization_nature_id === null
                    && ($natureCode = $rule['nature'] ?? null) !== null
                    && isset($natures[$natureCode])) {
                    $changes['organization_nature_id'] = $natures[$natureCode];
                    $this->counters['nature assegnate']++;
                }

                if ($organization->organization_sector_id === null
                    && ($sectorCode = $rule['sector'] ?? null) !== null
                    && isset($sectors[$sectorCode])) {
                    $changes['organization_sector_id'] = $sectors[$sectorCode];
                    $this->counters['settori assegnati']++;
                }

                if (isset($rule['review'])) {
                    $this->toReview[] = [
                        'id' => (string) $organization->id,
                        'organizzazione' => (string) $organization->display_name,
                        'tipologia_attuale' => (string) ($typesById->get($organization->organization_type_id)?->name ?? ''),
                        'natura_assegnata' => (string) ($rule['nature'] ?? ''),
                        'da_fare' => $rule['review'],
                    ];
                }

                if ($changes !== [] && $this->apply) {
                    $organization->update($changes);
                }
            }
        });
    }

    private function retireTypes(): void
    {
        foreach (self::RETIRED as $code) {
            $type = OrganizationType::query()->where('code', $code)->first();

            if ($type === null || ! $type->is_active) {
                continue;
            }

            $used = Organization::query()->where('organization_type_id', $type->id)->count();

            $this->line("  disattiva {$code} ({$used} organizzazioni ancora collegate)");
            $this->counters['tipologie disattivate']++;

            if ($this->apply) {
                $type->update(['is_active' => false]);
            }
        }
    }

    private function report(): void
    {
        $this->newLine();
        $this->info($this->apply ? 'Modifiche applicate' : 'Modifiche che verrebbero applicate');

        $rows = [];

        foreach ($this->counters as $label => $value) {
            $rows[] = [$label, $value];
        }

        $this->table(['', 'n'], $rows);

        $this->newLine();
        $this->info('Organizzazioni da smistare a mano: ' . count($this->toReview));

        if ($this->toReview === []) {
            return;
        }

        $path = $this->option('report')
            ?: storage_path('app/organizzazioni-da-smistare-' . now()->format('Ymd-His') . '.csv');

        $handle = fopen($path, 'w');

        if ($handle === false) {
            $this->error("Impossibile scrivere il report in {$path}");

            return;
        }

        fputcsv($handle, ['id', 'organizzazione', 'tipologia_attuale', 'natura_assegnata', 'da_fare'], ';');

        foreach ($this->toReview as $row) {
            fputcsv($handle, array_values($row), ';');
        }

        fclose($handle);

        $this->line("Report: {$path}");
    }
}
