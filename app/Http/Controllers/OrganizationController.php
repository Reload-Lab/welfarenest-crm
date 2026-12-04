<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Organization;
use App\Models\OrganizationNature;
use App\Models\OrganizationSector;
use App\Models\OrganizationSize;
use App\Models\OrganizationType;
use App\Models\OrganizationRole;
use App\Models\Person;
use App\Models\Qualification;
use App\Models\ContactType;
use App\Models\ContactUsage;
use App\Models\AddressType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));

        $organizations = Organization::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('legal_name', 'like', "%{$term}%");
                });
            })
            ->orderByRaw('COALESCE(name, legal_name)')
            ->limit(10)
            ->get(['id', 'name', 'legal_name'])
            ->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'text' => $organization->name ?: $organization->legal_name ?: ('#' . $organization->id),
            ])
            ->values();

        return response()->json($organizations);
    }

public function show(Request $request, Organization $organization)
{
    $organization->load([
        'organizationType',
        'organizationNature',
        'organizationSize',
        'organizationSector',

        'notes' => function ($query) {
            $query->with('author')
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at');
        },

        'personOrganizationRelations' => function ($query) {
            $query->with([
                'person',
                'qualification',
                'department',
                'contactPoints.contactType',
                'contactPoints.contactUsage',
            ])->orderByDesc('is_active')
              ->orderBy('id');
        },
        'contactPoints' => function ($query) {
            $query->with([
                'contactType',
                'contactUsage',
            ])->orderByDesc('is_primary')
              ->orderByDesc('is_active')
              ->orderBy('id');
        },
        'addresses' => function ($query) {
            $query->with('addressType')
                ->orderByDesc('is_primary')
                ->orderBy('address_type_id')
                ->orderBy('city')
                ->orderBy('id');
        },
    ]);

    $selectedPerson = null;

    if ($personId = $request->old('person_id')) {
        $selectedPerson = Person::query()->find($personId);
    }

    $qualifications = Qualification::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

    $departments = Department::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

    $contactTypes = ContactType::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

    $contactUsages = ContactUsage::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

    $addressTypes = AddressType::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();


    $activeNotes = $organization->notes()
        ->where('status', \App\Models\Note::STATUS_ACTIVE)
        ->latest('created_at')
        ->get();

    $archivedNotes = $organization->notes()
        ->where('status', \App\Models\Note::STATUS_ARCHIVED)
        ->latest('created_at')
        ->get();

    $featuredNote = $activeNotes->firstWhere('is_pinned', true) ?? $activeNotes->first();


    return view('organizations.show', compact(
        'organization',
        'selectedPerson',
        'qualifications',
        'departments',
        'contactTypes',
        'contactUsages',
        'addressTypes',
        'activeNotes',
        'archivedNotes',
        'featuredNote',
    ));
}

    public function clients(Request $request)
    {
        return $this->organizationIndexByScope($request, 'client');
    }

    public function suppliers(Request $request)
    {
        return $this->organizationIndexByScope($request, 'supplier');
    }

    public function institutions(Request $request)
    {
        return $this->organizationIndexByScope($request, 'institution');
    }

    public function index(Request $request)
    {
        return $this->organizationIndexByScope($request, null);
    }

    protected function organizationIndexByScope(Request $request, ?string $scope = null)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');
        $organizationTypeId = $request->input('organization_type_id');
        $organizationNatureId = $request->input('organization_nature_id');
        $organizationSizeId = $request->input('organization_size_id');
        $organizationSectorId = $request->input('organization_sector_id');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');
        $perPage = (int) $request->input('per_page', 50);

        $allowedSorts = [
            'name',
            'legal_name',
            'vat_number',
            'tax_code',
            'is_active',
            'created_at',
            'relations_count',
        ];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        if (! in_array($perPage, [10, 20, 50], true)) {
            $perPage = 10;
        }

        $query = Organization::query()
            ->with('organizationType')
            ->withCount([
                'personOrganizationRelations as relations_count',
            ]);

        // Lo scope coincide con il code del ruolo in anagrafica: aggiungerne
        // uno nuovo non richiede di toccare questa query.
        if ($scope !== null) {
            $query->whereHas('organizationRoles', function ($q) use ($scope) {
                $q->where('code', $scope);
            });
        }

        $organizations = $query
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('legal_name', 'like', "%{$search}%")
                        ->orWhere('vat_number', 'like', "%{$search}%")
                        ->orWhere('tax_code', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                if ($status === 'active') {
                    $query->where('is_active', true);
                }

                if ($status === 'inactive') {
                    $query->where('is_active', false);
                }
            })->when($organizationTypeId !== null && $organizationTypeId !== '', function ($query) use ($organizationTypeId) {
                $query->where('organization_type_id', $organizationTypeId);
            })
            ->when($organizationNatureId !== null && $organizationNatureId !== '', function ($query) use ($organizationNatureId) {
                $query->where('organization_nature_id', $organizationNatureId);
            })
            ->when($organizationSizeId !== null && $organizationSizeId !== '', function ($query) use ($organizationSizeId) {
                $query->where('organization_size_id', $organizationSizeId);
            })
            ->when($organizationSectorId !== null && $organizationSectorId !== '', function ($query) use ($organizationSectorId) {
                $query->where('organization_sector_id', $organizationSectorId);
            })
            ->orderBy($sort, $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $pageTitle = 'Organizzazioni';
        $pageSubtitle = 'Gestione anagrafiche organizzazioni';
        $pageHeading = 'Organizzazioni';
        $createLabel = 'Nuova organizzazione';
        $indexRoute = 'organizations.index';

        if ($scope === 'client') {
            $pageTitle = 'Clienti';
            $pageSubtitle = 'Gestione anagrafiche clienti';
            $pageHeading = 'Anagrafiche clienti';
            $createLabel = 'Nuovo cliente';
            $indexRoute = 'clients.index';
        }

        if ($scope === 'supplier') {
            $pageTitle = 'Fornitori';
            $pageSubtitle = 'Gestione anagrafiche fornitori';
            $pageHeading = 'Anagrafiche fornitori';
            $createLabel = 'Nuovo fornitore';
            $indexRoute = 'suppliers.index';
        }

        if ($scope === 'institution') {
            $pageTitle = 'Istituzioni';
            $pageSubtitle = 'Gestione anagrafiche istituzioni';
            $pageHeading = 'Anagrafiche istituzioni';
            $createLabel = 'Nuova istituzione';
            $indexRoute = 'institutions.index';
        }

        // Nei filtri si mostrano anche le voci disattivate: dopo la revisione
        // del 04/12/2026 una parte delle organizzazioni resta agganciata a
        // tipologie uscite dall'elenco, e il filtro e il modo con cui si
        // trovano per smistarle.
        $organizationTypes = OrganizationType::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $organizationNatures = $this->activeTaxonomy(OrganizationNature::class);
        $organizationSizes = $this->activeTaxonomy(OrganizationSize::class);
        $organizationSectors = $this->activeTaxonomy(OrganizationSector::class);

        return view('organizations.index', compact(
            'organizations',
            'search',
            'status',
            'sort',
            'direction',
            'perPage',
            'scope',
            'pageTitle',
            'pageSubtitle',
            'pageHeading',
            'createLabel',
            'indexRoute',
            'organizationTypeId',
            'organizationTypes',
            'organizationNatureId',
            'organizationNatures',
            'organizationSizeId',
            'organizationSizes',
            'organizationSectorId',
            'organizationSectors',
        ));
    }

    /**
     * Voci attive di una tabella di classificazione, nell'ordine deciso
     * dalle Anagrafiche.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    protected function activeTaxonomy(string $model)
    {
        return $model::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Tipologie selezionabili nel form.
     *
     * Le disattivate non si propongono, ma quella gia assegnata va sempre
     * inclusa: senza questo, aprire e salvare una delle organizzazioni
     * rimaste su una tipologia disattivata ne cambierebbe il tipo in
     * silenzio, che e lo stesso difetto gia corretto sui ruoli a settembre.
     */
    protected function organizationTypeOptions(?Organization $organization = null)
    {
        return OrganizationType::query()
            ->where(function ($query) use ($organization) {
                $query->where('is_active', true);

                if ($organization?->organization_type_id !== null) {
                    $query->orWhere('id', $organization->organization_type_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * La dimensione si compila solo quando la natura e "azienda".
     *
     * Il vincolo vive in tre punti e nessuno dei tre e ridondante: qui
     * perche l'utente deve vedere un errore invece di una correzione
     * silenziosa, nel form perche il campo non vada nemmeno proposto, e
     * nel model (Organization::booted) perche l'invariante regga anche
     * quando a scrivere e un comando artisan.
     *
     * A livello di database non c'e e non deve esserci: un CHECK dovrebbe
     * riferirsi all'id della riga "azienda", e gli id delle anagrafiche fra
     * dev e prod sono gia divergenti.
     */
    protected function sizeRequiresCompanyNature(Request $request): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) use ($request): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! OrganizationNature::isCompany($request->input('organization_nature_id'))) {
                $fail('La dimensione si compila solo per le organizzazioni di natura Azienda.');
            }
        };
    }

    public function create()
    {
        return view('organizations.create', [
            'organizationTypes' => $this->organizationTypeOptions(),
            'organizationNatures' => $this->activeTaxonomy(OrganizationNature::class),
            'organizationSizes' => $this->activeTaxonomy(OrganizationSize::class),
            'organizationSectors' => $this->activeTaxonomy(OrganizationSector::class),
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'organization_type_id' => ['required', 'exists:organization_types,id'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'tax_code' => ['nullable', 'string', 'max:50'],
            'sdi_code' => ['nullable', 'string', 'max:20'],
            'is_split_payment' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'organization_nature_id' => ['nullable', 'exists:organization_natures,id'],
            'organization_size_id' => ['nullable', 'exists:organization_sizes,id', $this->sizeRequiresCompanyNature($request)],
            'organization_sector_id' => ['nullable', 'exists:organization_sectors,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['in:client,supplier,institution'],
        ]);

        if (blank($validated['name'] ?? null) && blank($validated['legal_name'] ?? null)) {
            return back()
                ->withErrors([
                    'name' => 'Compila almeno Nome oppure Ragione sociale.',
                ])
                ->withInput();
        }

        $validated['is_split_payment'] = $request->boolean('is_split_payment');
        $validated['is_active'] = $request->boolean('is_active');

        $organization = Organization::create($validated);

        $roleIds = OrganizationRole::query()
            ->whereIn('code', $request->input('roles', []))
            ->pluck('id');

        $organization->organizationRoles()->sync($roleIds);

        return redirect()
            ->route('organizations.show', $organization)
            ->with('success', 'Organizzazione creata con successo.');
    }


    public function edit(Organization $organization)
    {
        return view('organizations.edit', [
            'organization' => $organization,
            'organizationTypes' => $this->organizationTypeOptions($organization),
            'organizationNatures' => $this->activeTaxonomy(OrganizationNature::class),
            'organizationSizes' => $this->activeTaxonomy(OrganizationSize::class),
            'organizationSectors' => $this->activeTaxonomy(OrganizationSector::class),
        ]);
    }

    public function update(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'organization_type_id' => ['required', 'exists:organization_types,id'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'tax_code' => ['nullable', 'string', 'max:50'],
            'sdi_code' => ['nullable', 'string', 'max:20'],
            'is_split_payment' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'organization_nature_id' => ['nullable', 'exists:organization_natures,id'],
            'organization_size_id' => ['nullable', 'exists:organization_sizes,id', $this->sizeRequiresCompanyNature($request)],
            'organization_sector_id' => ['nullable', 'exists:organization_sectors,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['in:client,supplier,institution'],
        ], [
            'roles.required' => 'Seleziona almeno un ruolo tra Cliente e Fornitore.',
            'roles.array' => 'Il ruolo selezionato non è valido.',
            'roles.min' => 'Seleziona almeno un ruolo tra Cliente e Fornitore.',
            'roles.*.in' => 'Il ruolo selezionato non è valido.',
        ]);

        if (blank($validated['name'] ?? null) && blank($validated['legal_name'] ?? null)) {
            return back()
                ->withErrors([
                    'name' => 'Compila almeno Nome oppure Ragione sociale.',
                ])
                ->withInput();
        }

        $validated['is_split_payment'] = $request->boolean('is_split_payment');
        $validated['is_active'] = $request->boolean('is_active');

        $organization->update($validated);

        $roleIds = OrganizationRole::query()
            ->whereIn('code', $request->input('roles', []))
            ->pluck('id');

        $organization->organizationRoles()->sync($roleIds);        

        return redirect()
            ->route('organizations.show', $organization)
            ->with('success', 'Organizzazione aggiornata con successo.');
    }

    public function destroy(Organization $organization)
    {
        $organization->delete();

        return redirect()
            ->route('organizations.index')
            ->with('success', 'Organizzazione eliminata con successo.');
    }
}
