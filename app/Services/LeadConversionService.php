<?php

namespace App\Services;

use App\Models\Consent;
use App\Models\ContactPoint;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Note;
use App\Models\Organization;
use App\Models\Person;
use App\Models\PersonOrganizationRelation;
use App\Support\Matching\OrganizationMatcher;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Conversione di un lead in anagrafica.
 *
 * Eccezione consapevole al divieto di service layer previsto da CLAUDE.md:
 * l'operazione è transazionale e scrive su cinque tabelle. Il precedente è
 * ConsentService.
 *
 * I recapiti e i consensi non vengono copiati ma **spostati**: si riscrive
 * owner_type/owner_id sui record esistenti, così data di acquisizione,
 * versione dell'informativa e prova restano quelli originali.
 */
class LeadConversionService
{
    public function __construct(protected OrganizationMatcher $organizationMatcher)
    {
    }

    /**
     * @param  array{
     *     organization_mode: string,
     *     organization_id?: int|null,
     *     new_organization?: array<string, mixed>,
     *     person_mode: string,
     *     person_id?: int|null,
     *     new_person?: array<string, mixed>,
     *     qualification_id?: int|null,
     *     department_id?: int|null,
     *     job_title?: string|null,
     * }  $input
     * @return array{person: Person, organization: Organization|null, organization_created: bool}
     */
    public function convert(Lead $lead, array $input, ?int $userId): array
    {
        if ($lead->isConverted()) {
            throw new RuntimeException('Questo lead è già stato convertito.');
        }

        $wonStatus = LeadStatus::query()
            ->where('is_won', true)
            ->orderBy('sort_order')
            ->first();

        if (! $wonStatus) {
            throw new RuntimeException(
                'Non esiste uno stato lead marcato come "vinto": impossibile chiudere la conversione. Controlla gli stati in Anagrafiche.'
            );
        }

        return DB::transaction(function () use ($lead, $input, $userId, $wonStatus) {
            $organizationCreated = false;
            $organization = $this->resolveOrganization($input, $organizationCreated);
            $person = $this->resolvePerson($input);

            $this->moveContactPoints($lead, $person);
            $this->moveConsents($lead, $person);

            if ($organization) {
                $this->ensureRelation($person, $organization, $input);
            }

            if ($organization && $organizationCreated) {
                $this->traceOrganizationOrigin($organization, $lead, $userId);
            }

            $lead->forceFill([
                'person_id' => $person->id,
                'organization_id' => $organization?->id,
                'lead_status_id' => $wonStatus->id,
                'converted_at' => now(),
                'converted_by_user_id' => $userId,
                'closed_at' => $lead->closed_at ?? now(),
                'lost_reason' => null,
            ])->save();

            return [
                'person' => $person,
                'organization' => $organization,
                'organization_created' => $organizationCreated,
            ];
        });
    }

    protected function resolveOrganization(array $input, bool &$created): ?Organization
    {
        $mode = $input['organization_mode'] ?? 'none';

        if ($mode === 'none') {
            return null;
        }

        if ($mode === 'existing') {
            return Organization::query()->findOrFail($input['organization_id']);
        }

        $attributes = $input['new_organization'] ?? [];

        // La deduplica è già girata in fase di anteprima, ma la partita IVA
        // va ricontrollata qui: l'operatore può averla digitata nel form
        // dopo aver visto i candidati.
        $duplicate = $this->organizationMatcher->findByVatNumber($attributes['vat_number'] ?? null);

        if ($duplicate) {
            throw new RuntimeException(
                'Esiste già un\'organizzazione con questa partita IVA: ' . $duplicate->display_name . '. Selezionala invece di crearne una nuova.'
            );
        }

        $organization = Organization::create([
            'name' => $attributes['name'] ?? null,
            'organization_type_id' => $attributes['organization_type_id'] ?? null,
            'vat_number' => $attributes['vat_number'] ?? null,
            'is_active' => true,
        ]);

        $created = true;

        $this->copyContactValue($organization, 'organization', 'email', $attributes['email'] ?? null);
        $this->copyContactValue($organization, 'organization', 'phone', $attributes['phone'] ?? null);

        return $organization;
    }

    protected function resolvePerson(array $input): Person
    {
        if (($input['person_mode'] ?? 'new') === 'existing') {
            return Person::query()->findOrFail($input['person_id']);
        }

        $attributes = $input['new_person'] ?? [];

        return Person::create([
            'first_name' => $attributes['first_name'] ?? '',
            'last_name' => $attributes['last_name'] ?? '',
        ]);
    }

    /**
     * Sposta i recapiti dal lead alla persona. Se la persona ha già lo
     * stesso valore per lo stesso tipo, il recapito del lead viene scartato
     * invece di creare un doppione.
     */
    protected function moveContactPoints(Lead $lead, Person $person): void
    {
        $existing = ContactPoint::query()
            ->where('owner_type', 'person')
            ->where('owner_id', $person->id)
            ->get()
            ->map(fn (ContactPoint $point) => $point->contact_type_id . '|' . mb_strtolower(trim($point->value)))
            ->all();

        ContactPoint::query()
            ->where('owner_type', 'lead')
            ->where('owner_id', $lead->id)
            ->get()
            ->each(function (ContactPoint $point) use ($person, $existing) {
                $key = $point->contact_type_id . '|' . mb_strtolower(trim($point->value));

                if (in_array($key, $existing, true)) {
                    $point->delete();

                    return;
                }

                $point->forceFill([
                    'owner_type' => 'person',
                    'owner_id' => $person->id,
                    // Il recapito era primario sul lead: su una persona che
                    // ne ha già uno dello stesso tipo non deve scalzarlo.
                    'is_primary' => false,
                ])->save();
            });
    }

    /**
     * Sposta i consensi raccolti sul lead alla persona, conservando
     * granted_at, versione dell'informativa ed evidenza.
     */
    protected function moveConsents(Lead $lead, Person $person): void
    {
        Consent::query()
            ->where('owner_type', 'lead')
            ->where('owner_id', $lead->id)
            ->update([
                'owner_type' => 'person',
                'owner_id' => $person->id,
                'updated_at' => now(),
            ]);
    }

    protected function ensureRelation(Person $person, Organization $organization, array $input): void
    {
        $existing = PersonOrganizationRelation::query()
            ->where('person_id', $person->id)
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->first();

        if ($existing) {
            return;
        }

        PersonOrganizationRelation::create([
            'person_id' => $person->id,
            'organization_id' => $organization->id,
            'qualification_id' => $input['qualification_id'] ?? null,
            'department_id' => $input['department_id'] ?? null,
            'job_title' => $input['job_title'] ?? null,
            'is_primary' => false,
            'is_active' => true,
        ]);
    }

    /**
     * Un'organizzazione creata in conversione nasce incompleta: niente
     * indirizzo, niente codice fiscale, niente ruoli. La nota serve a
     * ritrovarla dopo, senza aggiungere una colonna di stato dedicata.
     */
    protected function traceOrganizationOrigin(Organization $organization, Lead $lead, ?int $userId): void
    {
        Note::create([
            'owner_type' => 'organization',
            'owner_id' => $organization->id,
            'author_user_id' => $userId,
            'content' => sprintf(
                'Creata dalla conversione del lead #%d del %s. Anagrafica da completare: indirizzo, codice fiscale, ruoli.',
                $lead->id,
                now()->format('d/m/Y')
            ),
            'status' => Note::STATUS_ACTIVE,
            'is_pinned' => false,
        ]);
    }

    protected function copyContactValue(Organization $organization, string $ownerType, string $typeCode, ?string $value): void
    {
        $value = trim((string) $value);

        if ($value === '') {
            return;
        }

        $type = \App\Models\ContactType::query()->where('code', $typeCode)->first();

        if (! $type) {
            return;
        }

        ContactPoint::create([
            'owner_type' => $ownerType,
            'owner_id' => $organization->id,
            'contact_type_id' => $type->id,
            'value' => $value,
            'is_primary' => true,
            'is_active' => true,
        ]);
    }
}
