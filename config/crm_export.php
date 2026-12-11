<?php

use App\Models\ContactPoint;
use App\Models\Organization;
use App\Models\OrganizationNature;
use App\Models\OrganizationRole;
use App\Models\OrganizationSector;
use App\Models\OrganizationSize;
use App\Models\OrganizationType;
use Illuminate\Database\Eloquent\Builder;

/*
|--------------------------------------------------------------------------
| Profili di esportazione
|--------------------------------------------------------------------------
|
| Ogni voce descrive che cosa si esporta, come si filtra e quali colonne
| escono. Per aggiungere un profilo basta aggiungere una voce qui: non
| servono controller, viste o writer dedicati.
|
| - query: closure che restituisce la query di partenza, gia con gli eager
|   load necessari. Senza, trecento organizzazioni diventano qualche
|   migliaio di query.
| - filters: chiave => [label, type, options, apply]. 'apply' riceve la
|   query e il valore non vuoto. 'options' e una closure perche le
|   anagrafiche cambiano a runtime.
| - columns: chiave => [label, default, type, value]. 'default' decide le
|   spuntate di partenza; l'ordine delle colonne nel file e quello di
|   dichiarazione qui, non quello in cui l'utente le spunta.
|
| Tipi di colonna riconosciuti dai writer: text, forced_text (testo anche
| se sembra un numero: CAP, P.IVA, telefoni), number, boolean, date,
| datetime.
|
| NB: questo file contiene closure, quindi non e serializzabile da
| "php artisan config:cache" — come config/taxonomies.php e
| config/crm_pages.php, che lo sono gia da prima.
|
*/

/**
 * L'indirizzo principale: la relazione addresses() e gia ordinata per
 * is_primary discendente, quindi il primo e quello giusto.
 */
$primaryAddress = fn (Organization $organization) => $organization->addresses->first();

/**
 * Il recapito attivo di un tipo, preferendo quello marcato principale.
 * Un recapito disattivato non e "l'email dell'organizzazione".
 */
$contactValue = fn (Organization $organization, string $typeCode): ?string => $organization->contactPoints
    ->filter(fn (ContactPoint $point) => $point->is_active && $point->contactType?->code === $typeCode)
    ->sortByDesc('is_primary')
    ->first()?->value;

/**
 * Le anagrafiche attive, per i menu a tendina dei filtri.
 *
 * @return array<int|string, string>
 */
$activeOptions = fn (string $model): array => $model::query()
    ->where('is_active', true)
    ->orderBy('sort_order')
    ->orderBy('name')
    ->pluck('name', 'id')
    ->all();

return [

    'organizations' => [
        'label' => 'Organizzazioni — elenco',
        'description' => 'Una riga per organizzazione, con il tipo, i ruoli, i dati fiscali e i recapiti principali.',
        'sheet_name' => 'Organizzazioni',
        'formats' => ['xlsx', 'csv'],

        'query' => fn (): Builder => Organization::query()
            ->with([
                'organizationType',
                'organizationNature',
                'organizationSize',
                'organizationSector',
                'organizationRoles',
                'addresses',
                'contactPoints.contactType',
            ])
            ->withCount([
                'personOrganizationRelations as relations_count',
                'addresses as addresses_count',
                'contactPoints as contact_points_count',
            ])
            ->orderByRaw('COALESCE(name, legal_name)'),

        'filters' => [

            'search' => [
                'label' => 'Ricerca',
                'type' => 'text',
                'placeholder' => 'Nome, ragione sociale, P.IVA, codice fiscale...',
                'apply' => fn (Builder $query, string $value) => $query->where(
                    fn (Builder $inner) => $inner
                        ->where('name', 'like', "%{$value}%")
                        ->orWhere('legal_name', 'like', "%{$value}%")
                        ->orWhere('vat_number', 'like', "%{$value}%")
                        ->orWhere('tax_code', 'like', "%{$value}%")
                ),
            ],

            'role' => [
                'label' => 'Ruolo',
                'type' => 'select',
                'empty' => 'Tutti',
                // Lo scope delle pagine Clienti / Fornitori / Istituzioni e
                // il code del ruolo: qui vale la stessa regola.
                'options' => fn (): array => OrganizationRole::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->pluck('name', 'code')
                    ->all(),
                'apply' => fn (Builder $query, string $value) => $query->whereHas(
                    'organizationRoles',
                    fn (Builder $role) => $role->where('code', $value)
                ),
            ],

            'status' => [
                'label' => 'Stato',
                'type' => 'select',
                'empty' => 'Tutti',
                'options' => fn (): array => ['active' => 'Attive', 'inactive' => 'Non attive'],
                'apply' => fn (Builder $query, string $value) => $query->where('is_active', $value === 'active'),
            ],

            'organization_type_id' => [
                'label' => 'Tipo di attività',
                'type' => 'select',
                'empty' => 'Tutti',
                // Anche le tipologie disattivate, come nell'elenco
                // organizzazioni: dopo la revisione del 04/12/2026 e il modo
                // con cui si trovano le schede ancora da smistare.
                'options' => fn (): array => OrganizationType::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'is_active'])
                    ->mapWithKeys(fn ($type) => [
                        $type->id => $type->is_active ? $type->name : $type->name.' (non attiva)',
                    ])
                    ->all(),
                'apply' => fn (Builder $query, string $value) => $query->where('organization_type_id', $value),
            ],

            'organization_nature_id' => [
                'label' => 'Categoria',
                'type' => 'select',
                'empty' => 'Tutte',
                'options' => fn (): array => $activeOptions(OrganizationNature::class),
                'apply' => fn (Builder $query, string $value) => $query->where('organization_nature_id', $value),
            ],

            'organization_size_id' => [
                'label' => 'Dimensione',
                'type' => 'select',
                'empty' => 'Tutte',
                'options' => fn (): array => $activeOptions(OrganizationSize::class),
                'apply' => fn (Builder $query, string $value) => $query->where('organization_size_id', $value),
            ],

            'organization_sector_id' => [
                'label' => 'Settore merceologico',
                'type' => 'select',
                'empty' => 'Tutti',
                'options' => fn (): array => $activeOptions(OrganizationSector::class),
                'apply' => fn (Builder $query, string $value) => $query->where('organization_sector_id', $value),
            ],

        ],

        'columns' => [

            'id' => [
                'label' => 'Id',
                'type' => 'number',
                'default' => true,
                'value' => fn (Organization $o) => $o->id,
            ],
            'name' => [
                'label' => 'Denominazione',
                'default' => true,
                'value' => fn (Organization $o) => $o->name,
            ],
            'legal_name' => [
                'label' => 'Ragione sociale',
                'default' => true,
                'value' => fn (Organization $o) => $o->legal_name,
            ],
            'organization_type' => [
                'label' => 'Tipo di attività',
                'default' => true,
                'value' => fn (Organization $o) => $o->organizationType?->name,
            ],
            'organization_nature' => [
                'label' => 'Categoria',
                'default' => true,
                'value' => fn (Organization $o) => $o->organizationNature?->name,
            ],
            'organization_size' => [
                'label' => 'Dimensione',
                'default' => true,
                'value' => fn (Organization $o) => $o->organizationSize?->name,
            ],
            'organization_sector' => [
                'label' => 'Settore merceologico',
                'default' => true,
                'value' => fn (Organization $o) => $o->organizationSector?->name,
            ],
            'roles' => [
                'label' => 'Ruoli',
                'default' => true,
                'value' => fn (Organization $o) => $o->organizationRoles->pluck('name')->implode(', '),
            ],
            'is_active' => [
                'label' => 'Attiva',
                'type' => 'boolean',
                'default' => true,
                'value' => fn (Organization $o) => $o->is_active,
            ],
            'vat_number' => [
                'label' => 'P.IVA',
                'type' => 'forced_text',
                'default' => true,
                'value' => fn (Organization $o) => $o->vat_number,
            ],
            'tax_code' => [
                'label' => 'Codice fiscale',
                'type' => 'forced_text',
                'default' => true,
                'value' => fn (Organization $o) => $o->tax_code,
            ],
            'sdi_code' => [
                'label' => 'Codice SDI',
                'type' => 'forced_text',
                'default' => true,
                'value' => fn (Organization $o) => $o->sdi_code,
            ],
            'city' => [
                'label' => 'Città',
                'default' => true,
                'value' => fn (Organization $o) => $primaryAddress($o)?->city,
            ],
            'province' => [
                'label' => 'Provincia',
                'type' => 'forced_text',
                'default' => true,
                'value' => fn (Organization $o) => $primaryAddress($o)?->province,
            ],
            'email' => [
                'label' => 'Email principale',
                'default' => true,
                'value' => fn (Organization $o) => $contactValue($o, 'email'),
            ],
            'pec' => [
                'label' => 'PEC',
                'default' => true,
                'value' => fn (Organization $o) => $contactValue($o, 'pec'),
            ],
            'phone' => [
                'label' => 'Telefono principale',
                'type' => 'forced_text',
                'default' => true,
                'value' => fn (Organization $o) => $contactValue($o, 'phone'),
            ],
            'website' => [
                'label' => 'Sito web',
                'default' => true,
                'value' => fn (Organization $o) => $contactValue($o, 'website'),
            ],

            // --- Non predefinite -------------------------------------------

            'is_split_payment' => [
                'label' => 'Split payment',
                'type' => 'boolean',
                'value' => fn (Organization $o) => $o->is_split_payment,
            ],
            'mobile' => [
                'label' => 'Cellulare',
                'type' => 'forced_text',
                'value' => fn (Organization $o) => $contactValue($o, 'mobile'),
            ],
            'linkedin' => [
                'label' => 'LinkedIn',
                'value' => fn (Organization $o) => $contactValue($o, 'linkedin'),
            ],
            'address_type' => [
                'label' => 'Tipo indirizzo principale',
                'value' => fn (Organization $o) => $primaryAddress($o)?->addressType?->name,
            ],
            'street' => [
                'label' => 'Via',
                'value' => fn (Organization $o) => $primaryAddress($o)?->street,
            ],
            'street_number' => [
                'label' => 'Civico',
                'type' => 'forced_text',
                'value' => fn (Organization $o) => $primaryAddress($o)?->street_number,
            ],
            'postal_code' => [
                'label' => 'CAP',
                'type' => 'forced_text',
                'value' => fn (Organization $o) => $primaryAddress($o)?->postal_code,
            ],
            'region' => [
                'label' => 'Regione',
                'value' => fn (Organization $o) => $primaryAddress($o)?->region,
            ],
            'country' => [
                'label' => 'Paese',
                'value' => fn (Organization $o) => $primaryAddress($o)?->country,
            ],
            'relations_count' => [
                'label' => 'N. persone collegate',
                'type' => 'number',
                'value' => fn (Organization $o) => $o->relations_count,
            ],
            'addresses_count' => [
                'label' => 'N. indirizzi',
                'type' => 'number',
                'value' => fn (Organization $o) => $o->addresses_count,
            ],
            'contact_points_count' => [
                'label' => 'N. recapiti',
                'type' => 'number',
                'value' => fn (Organization $o) => $o->contact_points_count,
            ],
            'created_at' => [
                'label' => 'Creata il',
                'type' => 'datetime',
                'value' => fn (Organization $o) => $o->created_at,
            ],
            'updated_at' => [
                'label' => 'Aggiornata il',
                'type' => 'datetime',
                'value' => fn (Organization $o) => $o->updated_at,
            ],

        ],
    ],

];
